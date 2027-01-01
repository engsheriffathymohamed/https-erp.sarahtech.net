<?php
namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Selection is presentation state. Rebuild membership from current grants on every request. */
final class WorkScope
{
    public array $options=[], $members=[], $roles=[];
    public string $key, $label;
    public ?string $center=null;
    public bool $group=false;
    public Organization $tree;
    public const BOOKS=['dashboard','ledger','trial','cash','accounts','journal','documents','inventory','valuation_usd','overview'];

    public function __construct(public CenterSystem $flow,$branches,?string $choice)
    {
        $this->tree=new Organization;
        $user=$flow->user;
        $grants=$user->owner?[]:DB::table('grants')->where('staff_id',$user->id)->pluck('role','branch')->all();
        $leaves=[];$parents=[];
        foreach($branches as $slug=>$branch){
            $role=$user->owner?'manager':($grants[$slug]??null);
            if(!$role)continue;
            $this->roles[$slug]=$role;
            $db=$slug===$flow->slug?$flow->db:Branches::open($slug);
            if(!CenterSystem::exists($db)||!$db->table('cc_state')->value('enabled'))continue;
            $cards=$slug===$flow->slug?$flow->cards:CenterSystem::cardsFor($db);
            foreach($cards as $id=>$card){
                if(!$card['active']||(!$user->owner&&empty($card['people'][$user->id])))continue;
                $code=$this->tree->linked[$slug][$id]??null;
                $node=$code!==null?$this->tree->nodes[$code]:null;
                $chain=[];
                while($node&&$node->active){
                    $chain[]=$node->code;
                    $node=$this->tree->nodes[$node->parent]??null;
                }
                if($node)continue;
                $key="c:$slug:$id";
                $leaves[$key]=[$slug,(string)$id,$card,$code];
                foreach($chain as $ancestor)$parents[$ancestor][$key]=true;
            }
        }
        $this->options['all']=['عرض مجمّع','الكل · جميع المراكز',$flow->slug];
        foreach($this->tree->groups as $code=>$node){
            if(!$node->active||(!$user->owner&&empty($parents[$code])))continue;
            $this->options['g:'.$code]=[$node->parent===null?'الإدارة العليا':'المجموعات الإدارية',$code.' · '.$node->path,$flow->slug];
        }
        foreach($branches as $slug=>$branch){
            if(!isset($this->roles[$slug]))continue;
            $this->options["b:$slug"]=['المنشآت والورش',$branch->name.' · '.$branch->currency,$slug];
        }
        foreach($leaves as $key=>[$slug,$id,$card,$code]){
            $this->options[$key]=[$card['kind']==='hq'?'المركز الرئيسي':'مراكز التشغيل',
                $branches[$slug]->name.' / '.$card['name'].' · '.($code??(CenterSystem::name($id).' · بانتظار الربط')),$slug];
        }
        $choice??='b:'.$flow->slug;
        abort_unless(isset($this->options[$choice])&&$this->options[$choice][2]===$flow->slug,403);
        $this->key=$choice;
        $this->label=$this->options[$choice][1];
        $this->group=$choice==='all'||str_starts_with($choice,'g:');
        $this->center=$leaves[$choice][1]??null;
        foreach($leaves as $key=>[$slug,$id,$card]){
            if($choice==='all'||$key===$choice||$choice==="b:$slug"||
               (str_starts_with($choice,'g:')&&isset($parents[substr($choice,2)][$key]))){
                $this->members[$slug][$id]=$card;
            }
        }
    }

    public static function select(Request $r,array $ctx):self
    {
        $slug=$ctx['slug'];
        $saved=session('workRange');
        $choice=($saved['branch']??null)===$slug?$saved['choice']:null;
        if($r->query->has('range')){
            $choice=$r->query('range');
            abort_unless(is_string($choice)&&strlen($choice)<=100,403);
        }elseif($r->query('branches')==='all')$choice='all';
        // Invalidated permissions must not trap a user on an inaccessible selection.
        try{$self=new self($ctx['flow'],$ctx['branches'],$choice);}
        catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){
            if($e->getStatusCode()!==403||$r->query->has('range'))throw $e;
            $self=new self($ctx['flow'],$ctx['branches'],null);
            session()->now('rangeLost',true);
        }
        session(['workRange'=>['choice'=>$self->key,'branch'=>$slug]]);
        return $self;
    }

    public function url(string $key,string $page):string
    {
        $slug=$this->options[$key][2];
        $same=$slug===$this->flow->slug;
        $query=request()->only(['from','to','currency','gl','level','q','type','kind','scope','usd_only']);
        if($same&&$page==='detail')$query['id']=request('id');
        if($key===$this->key&&$page==='new'&&request()->filled('edit'))$query['edit']=request('edit');
        if(!$same)unset($query['currency']);
        return url("/b/$slug/$page").'?'.http_build_query(['range'=>$key]+$query);
    }

    public static function checkWrite(Request $r,CenterSystem $flow,string $action):void
    {
        if(!in_array($action,['post','cc-review','allocate','finance','closing','entity','cc-report'],true))return;
        $saved=session('workRange');
        $choice=$saved['choice']??'b:'.$flow->slug;
        $branch=$saved['branch']??$flow->slug;
        CenterSystem::check($branch===$flow->slug&&($choice==="b:$branch"||str_starts_with($choice,"c:$branch:")),
            'النطاق الحالي للعرض فقط. اختر منشأة أو مركزًا تشغيليًا وأعد فتح النموذج.');
        if($choice==="b:$branch")return;
        $id=substr($choice,strlen("c:$branch:"));
        CenterSystem::check(!empty($flow->allowed[$id]['active']),'لم تعد البطاقة متاحة لهذا المستخدم.');
        $target=match($action){
            'cc-review'=>$flow->db->table('cc_queue')->where('id',(int)$r->input('ticket'))->value('center'),
            'allocate'=>$flow->db->table('cc_queue')->where('doc',(int)$r->input('fund'))->value('center'),
            'post','entity'=>$r->input('center'),default=>null
        };
        CenterSystem::check($target!==null&&(string)$target===$id,'تغيّر نطاق العمل أو العملية خاصة بالمنشأة كاملة. راجع اختيارك قبل الحفظ.');
    }

    public function issues():array
    {
        $f=$this->flow;
        if(!CenterSystem::exists($f->db))return ['لم يبدأ تجهيز المنشأة. افتح بطاقات المراكز وابدأ التجهيز.'];
        $reasons=[];
        if(!$f->active)$reasons[]='لم تُفعّل المراجعة لهذه المنشأة. راجع البطاقات وتفويض مستخدم مستقل ثم فعّلها.';
        $cards=array_filter($f->allowed,fn($c)=>$c['active']);
        if(!$cards)$reasons[]='لا توجد بطاقة تشغيل نشطة متاحة لك. راجع التفعيل وتفويض المستخدم.';
        $wallets=FxLines::wallets($f);
        foreach($cards as $id=>$c){
            if($this->center!==null&&$this->center!=(string)$id)continue;
            $prefix=$c['name'].' · ';
            if(!isset($this->tree->linked[$f->slug][$id]))$reasons[]=$prefix.'البطاقة غير مرتبطة بأب في الشجرة الإدارية.';
            if($f->user->owner&&!$f->hasReviewer($id))$reasons[]=$prefix.'يلزم مستخدم مستقل مخوّل ونشط.';
            if($c['start']>date('Y-m-d'))$reasons[]=$prefix.'يبدأ التشغيل في '.$c['start'];
            $missing=array_diff(array_unique([...$c['units'],$c['local']]),array_keys(CenterSystem::rates($f->db,$id,$c,date('Y-m-d'))));
            if($missing)$reasons[]=$prefix.'أكمل معاملات اليوم عند الحاجة إلى '.implode('، ',$missing);
            foreach($f->db->table('entities')->whereIn('kind',['cash','bank'])->get(['id','name']) as $e)
                if(($f->links[$e->id]??null)==$id&&!isset($wallets[$e->id]))$reasons[]=$prefix.$e->name.' · راجع العملة الواحدة والتوجيه إلى حساب تفصيلي نشط.';
        }
        if($f->user->owner){
            $count=$f->db->table('entities')->whereNotIn('id',array_keys($f->links))->count();
            if($count)$reasons[]="$count سجلًا أساسيًا في المنشأة دون تبعية. اربطها بالبطاقات.";
        }
        return $reasons;
    }
}
