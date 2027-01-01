<?php
namespace App;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Brick\Math\BigDecimal as Decimal;
use Brick\Math\RoundingMode as Round;

final class CenterSystem
{
    use CenterJournal, CenterReports;
    public const KINDS=['bank'=>'الحسابات البنكية','employee'=>'الموظفون','asset'=>'بطاقات الأصول'];
    public const TYPES=['manual'=>'قيد يومية','send'=>'إرسال لمركز','receive'=>'استلام من مركز'];
    public const PAGES=['currency_rates'=>'أسعار الصرف','workshops'=>'بطاقات المراكز','matching'=>'التحويلات بين المراكز','valuation_usd'=>'تقارير المراكز بالدولار','performance'=>'متابعة الإدخال والمراجعة'];
    public const DUTIES=['read'=>'اطلاع','enter'=>'إدخال','cash'=>'أمين خزينة','store'=>'أمين مخزن','review'=>'مراجعة','both'=>'إدخال ومراجعة'];
    public $db,$user,$branch,$role,$slug,$base,$chart;
    public array $cards=[],$allowed=[],$links=[],$duties=[],$currencies=[];
    public bool $active=false,$limited=false,$filterCenter=false;
    public static function exists($db):bool{
        return $db->table('sqlite_master')->where(['type'=>'table','name'=>'cc_state'])->exists();
    }
    public static function json($a):string{return json_encode($a,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
    public static function decode($a):array{return json_decode($a,true,512,JSON_THROW_ON_ERROR);}
    public static function check($ok,$msg):void{LocalBooks::check((bool)$ok,$msg);}
    public static function name($c){return 'CC-'.str_pad($c,3,'0',STR_PAD_LEFT);}
    public function __construct(array $ctx){
        foreach(['db','user','branch','role','slug','base'] as $key)$this->$key=$ctx[$key];
        $this->currencies=array_values(array_unique([$this->branch->currency,'USD']));
        if(!self::exists($this->db))return;
        $this->active=(bool)$this->db->table('cc_state')->value('enabled');
        $this->cards=self::cardsFor($this->db);
        $this->links=$this->db->table('cc_links')->pluck('center','entity')->all();
        foreach($this->cards as $id=>$c){
            $d=$this->user->owner?'both':($c['people'][$this->user->id]??null);
            if(!$d)continue;
            if($this->role==='viewer')$d='read';
            $this->duties[$id]=$d;
            $this->allowed[$id]=$c;
            $this->currencies=array_unique(array_merge($this->currencies,$c['units']));
        }
        $this->limited=$this->active&&!$this->user->owner;
        if($this->active){
            $units=$this->db->table('documents')->distinct()->pluck('currency')->all();
            $this->currencies=array_values(array_unique(array_merge($this->currencies,$units)));
        }
    }
    public static function cardsFor($db):array{
        $cards=[];
        if(!self::exists($db))return [];
        foreach($db->table('cc_profiles')->orderBy('center')->get() as $c)$cards[$c->center]=self::decode($c->body);
        return $cards;
    }
    public function can($id,$right='read',$type=''):bool{
        $d=$this->duties[$id]??'';
        if(!$d)return false;
        return match($right){
            'read'=>true,'review'=>in_array($d,['review','both']),
            'enter'=>in_array($d,['enter','both']) || ($d==='cash'&&in_array($type,['receipt','payment','deposit','cash_transfer','expense','income','send','receive'])) || ($d==='store'&&in_array($type,['stock','transfer','send','receive'])),
            default=>false
        };
    }
    public function event($what,$body){
        $this->db->table('history')->insert(['actor'=>$this->user->login,'event'=>$what,'details'=>self::json($body)]);
    }
    private function setup(){
        abort_unless($this->user->owner,403);
        $db=$this->db;
        self::check(!self::exists($db),'سبق التجهيز.');
        $snapshot=Branches::backup();
        $m=self::decode(file_get_contents($snapshot.'/manifest.json'));
        foreach($m as $s=>$hash)self::check(hash_file('sha256',"$snapshot/$s.sqlite")===$hash,'تعذر التحقق من النسخة.');
        LocalBooks::prepare($db,$this->slug);
        FinData::install($db);
        $db->transaction(function()use($db,$snapshot){
            $db->unprepared(<<<'SQL'
CREATE TABLE cc_state(enabled INTEGER NOT NULL DEFAULT 0, snapshot TEXT NOT NULL);
CREATE TABLE cc_profiles(center TEXT PRIMARY KEY REFERENCES work_centers(code), body TEXT NOT NULL);
CREATE TABLE cc_links(entity INTEGER PRIMARY KEY REFERENCES entities(id),center TEXT NOT NULL REFERENCES cc_profiles(center));
CREATE TABLE cc_rates(id INTEGER PRIMARY KEY,center TEXT NOT NULL REFERENCES cc_profiles(center),unit TEXT NOT NULL,rate TEXT NOT NULL, start TEXT NOT NULL,finish TEXT NOT NULL,effective TEXT NOT NULL,ref TEXT NOT NULL,reason TEXT,actor TEXT NOT NULL,created TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE INDEX cc_rates_idx ON cc_rates(center,unit,effective);
CREATE TABLE cc_queue(id INTEGER PRIMARY KEY,center TEXT NOT NULL REFERENCES cc_profiles(center),token TEXT UNIQUE NOT NULL,ref TEXT NOT NULL COLLATE NOCASE UNIQUE,kind TEXT NOT NULL,day TEXT NOT NULL,body TEXT NOT NULL,preview TEXT NOT NULL,rates TEXT NOT NULL,author INTEGER NOT NULL,actor TEXT NOT NULL,created TEXT DEFAULT CURRENT_TIMESTAMP,editor INTEGER,modified TEXT,version INTEGER NOT NULL DEFAULT 1,reviewer INTEGER,approved TEXT,review_name TEXT,doc INTEGER UNIQUE REFERENCES documents(id),peer TEXT,origin TEXT UNIQUE,status TEXT NOT NULL DEFAULT 'pending');
CREATE INDEX cc_work ON cc_queue(center,status,day);
CREATE TABLE cc_events(id INTEGER PRIMARY KEY,ticket INTEGER REFERENCES cc_queue(id),event TEXT NOT NULL,actor TEXT NOT NULL,details TEXT NOT NULL,created TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE cc_reports(id INTEGER PRIMARY KEY,actor TEXT NOT NULL,created TEXT DEFAULT CURRENT_TIMESTAMP,body TEXT NOT NULL,digest TEXT NOT NULL);
SQL);
            $db->table('cc_state')->insert(['snapshot'=>basename($snapshot)]);
            $this->event('تجهيز المراكز',basename($snapshot));
        });
    }
    public function rateRight($id):bool{
        return $this->user->owner||($this->role!=='viewer'&&isset($this->allowed[$id])&&in_array($this->user->id,$this->allowed[$id]['rate_users']??[],true));
    }
    public function configure(Request $r){
        $db=$this->db;$action=$r->input('op');
        abort_unless($this->user->owner||($action==='rate'&&$this->role!=='viewer'),403);
        if($action==='prepare'){
            $r->validate(['confirm'=>'accepted']);
            $this->setup();
            return redirect("$this->base/workshops")->with('ok','تم التحقق من النسخة وحفظها. راجع البطاقات قبل التفعيل.');
        }
        self::check(self::exists($db),'ابدأ بالتجهيز.');
        if($action==='enable'){
            $r->validate(['confirm'=>'accepted']);
            self::check(!$this->active&&collect($this->cards)->contains(fn($c)=>$c['active']),'أنشئ بطاقة نشطة أولًا.');
            foreach($this->cards as $id=>$c)if($c['active']){
                self::check($this->hasReviewer($id),'يلزم مستخدم نشط آخر للإدخال أو للمراجعة بجانب المالك لكل مركز نشط.');
            }
            $snap=Branches::backup();
            $manifest=self::decode(file_get_contents($snap.'/manifest.json'));
            self::check(hash_file('sha256',"$snap/$this->slug.sqlite")===$manifest[$this->slug],'النسخة غير مطابقة.');
            $db->transaction(function()use($db,$snap){
                $db->table('cc_state')->update(['enabled'=>1,'snapshot'=>basename($snap)]);
                $this->event('تفعيل المراجعة',basename($snap));
            });
        }elseif($action==='card'){
            $v=$r->validate(['center'=>'nullable|digits_between:1,9','name'=>'required|string|max:80','site'=>'required|string|max:100','lead'=>'required|string|max:100','start'=>'required|date_format:Y-m-d','kind'=>'required|in:hq,workshop,pos','active'=>'required|in:1,0','future'=>'nullable|regex:/^[A-Z]{3}$/D','accounts'=>'required|array|min:1','accounts.*'=>'required|digits_between:1,10|distinct','people'=>'nullable|array','people.*'=>'nullable|in:read,enter,cash,store,review,both','rate_users'=>'nullable|array','rate_users.*'=>'integer|min:1|distinct','whole'=>'nullable|array','whole.*'=>'integer|min:1','stamp'=>'required|string']);
            $centers=LocalBooks::centers($db);
            $id=$v['center']??null;
            if($id)self::check(isset($centers[$id]),'المركز غير موجود.');
            self::check($v['stamp']===hash('sha256',self::json([$this->cards,$centers])),'تغيّرت المراكز. أعد فتح الصفحة.');
            $id=(string)($id?:1+max([0,...array_map('intval',array_keys($centers))]));
            self::check((int)$id<=999999999,'نفدت أرقام المراكز.');
            $v['local']=$v['kind']==='hq'?'EGP':$this->branch->currency;
            self::check($v['local']===$this->branch->currency,'أنشئ الإدارة العليا ضمن منشأة عملتها الجنيه المصري EGP.');
            $units=['USD'];
            if($r->boolean('local')&&$v['local']!=='USD')$units[]=$v['local'];
            if($r->boolean('egypt'))$units[]='EGP';
            if(!empty($v['future'])){
                self::check(!in_array($v['future'],['USD','EGP',$v['local']]),'العملة المستقبلية مكررة.');
                $units[]=$v['future'];
            }
            self::check(count(array_unique($units))===count($units)&&count($units)<=4&&!$r->has('units'),'حد العملات أربع دون تكرار.');
            $v['units']=$units;
            $v['whole']=array_map('intval',$v['whole']??[]);
            $v['people']=array_filter($v['people']??[]);
            $v['rate_users']=array_map('intval',$v['rate_users']??[]);
            self::check(!array_diff($v['rate_users'],array_keys($v['people'])),'يجب منح مسؤول الأسعار وصولًا إلى المركز.');
            foreach($v['people'] as $uid=>$d){
                $role=DB::table('grants')->where(['branch'=>$this->slug,'staff_id'=>$uid])->value('role');
                self::check($role&&($role!=='viewer'||($d==='read'&&!in_array($uid,$v['rate_users']))),'راجع أدوار المستخدمين. المشاهدة لا تسمح بالاعتماد.');
            }
            $chart=new Chart;
            $v['accounts']=array_map('strval',$v['accounts']);
            TreasuryRoutes::compatible($this->slug,$id,$v);
            foreach($v['accounts'] as $a)self::check(isset($chart->nodes[$a])&&!$chart->nodes[$a]['archive']&&!$chart->nodes[$a]['group']&&$chart->nodes[$a]['active'],'اختر حسابات تفصيلية نشطة.');
            foreach($centers as $k=>$old)self::check($id===$old->code||mb_strtolower($old->name)!==mb_strtolower($v['name']),'اسم مكرر.');
            if($v['kind']==='hq'){
                foreach(DB::table('branches')->pluck('slug') as $s){
                    foreach(self::cardsFor(Branches::open($s)) as $k=>$card)self::check($card['kind']!=='hq'||($s===$this->slug&&$id==(string)$k),'بطاقة الإدارة موجودة بالفعل.');
                }
            }
            unset($v['stamp']);$v['center']=$id;
            $db->transaction(function()use($db,$id,$v){
                $db->table('work_centers')->updateOrInsert(['code'=>$id],['name'=>$v['name'],'active'=>(int)$v['active']]);
                $db->table('cc_profiles')->updateOrInsert(['center'=>$id],['body'=>self::json($v)]);
                $this->event('بطاقة مركز',[$this->cards[$id]??null,$v]);
            });
        }elseif($action==='assign'){
            $v=$r->validate(['center'=>'required|digits_between:1,9','ids'=>'required|array|min:1|max:500','ids.*'=>'integer|min:1|distinct']);
            self::check(isset($this->cards[$v['center']]),'اختر المركز.');
            $db->transaction(function()use($db,$v){
                foreach($v['ids'] as $id){
                    self::check(!isset($this->links[$id])&&$db->table('entities')->find($id),'راجع التبعية.');
                    $db->table('cc_links')->insert(['entity'=>$id,'center'=>$v['center']]);
                }
                $this->event('ربط بيانات بالمركز',$v);
            });
        }elseif($action==='rate'){
            $v=$r->validate(['center'=>'required|digits_between:1,9','unit'=>'required|regex:/^[A-Z]{3}$/D','rate'=>'required|regex:/^[0-9]{1,9}(\.[0-9]{1,8})?$/D','start'=>'required|date_format:Y-m-d','finish'=>'required|date_format:Y-m-d|after_or_equal:start','effective'=>'required|date_format:Y-m-d|after_or_equal:start|before_or_equal:finish','ref'=>'required|string|max:80','reason'=>'nullable|string|max:250']);
            $c=$this->allowed[$v['center']]??null;
            self::check($c&&$c['active']&&$v['unit']!=='USD'&&in_array($v['unit'],[...$c['units'],$c['local']])&&Decimal::of($v['rate'])->isPositive(),'راجع العملة والمعامل الموجب والتفويض.');
            self::check(!$this->branch->closed||$v['effective']>$this->branch->closed,'الفترة مقفلة.');
            $old=$db->table('cc_rates')->where(['center'=>$v['center'],'unit'=>$v['unit']])->where('effective','<=',$v['finish'])->where('finish','>=',$v['effective'])->exists();
            self::check(!$old||!empty($v['reason']),'اكتب سبب إصدار معامل جديد للفترة المتداخلة.');
            abort_unless($this->rateRight($v['center']),403);
            $db->transaction(function()use($db,$v){
                $rateId=$db->table('cc_rates')->insertGetId($v+['actor'=>$this->user->login]);
                $this->event('إصدار سعر صرف',[$rateId,$v]);
            });
            return redirect("$this->base/currency_rates")->with('ok','حُفظ إصدار جديد. لم تتغير أي قيود مرحلة.');
        }else abort(404);
        return redirect("$this->base/workshops")->with('ok','تم الحفظ. تبقى الحركات السابقة دون تغيير.');
    }
    public function hasReviewer($id){
        foreach($this->cards[$id]['people'] as $uid=>$d){
            if(in_array($d,['both','review','enter','cash','store'])&&DB::table('staff')->join('grants','staff.id','=','grants.staff_id')->where(['staff.id'=>$uid,'active'=>1,'branch'=>$this->slug])->where('role','!=','viewer')->exists())return true;
        }
        return false;
    }
    public static function rates($db,$id,$card,$day):array{
        $out=['USD'=>['rate'=>'1','id'=>0]];
        foreach(array_unique([...$card['units'],$card['local']]) as $unit){
            if($unit==='USD')continue;
            $x=$db->table('cc_rates')->where(['center'=>$id,'unit'=>$unit])->where('effective','<=',$day)->where('finish','>=',$day)->orderByDesc('id')->first();
            if($x)$out[$unit]=(array)$x;
        }
        return $out;
    }
    public static function convert(int $amt,array $rates,string $from,string $to='USD'):int{
        self::check(isset($rates[$from],$rates[$to]),'معامل غير متاح. راجع تاريخ السريان والفترة.');
        $n=Decimal::of($amt)->multipliedBy($rates[$to]['rate'])->dividedBy($rates[$from]['rate'],0,Round::HalfUp);
        self::check($n->abs()->isLessThan('9000000000000000'),'قيمة التحويل كبيرة جدًا.');
        return $n->toInt();
    }

    public function boot(){
        $this->chart=new Chart;
        config(['erp.types'=>['receipt'=>'إذن استلام نقدية','payment'=>'إذن صرف نقدية']+config('erp.types')+self::TYPES,
                'erp.kinds'=>config('erp.kinds')+self::KINDS,'erp.units'=>$this->currencies]);
    }
    public function scopeReads($page){
        if(!$this->limited&&!$this->filterCenter)return;
        if(in_array($page,['settings','history','admin','overview','owner','backups','consolidated']))abort(403);
        if(isset(FinancePages::PAGES[$page])){
            abort_unless($this->whole(),403);
            return;
        }
        $ids=implode(',',array_map('intval',array_keys($this->allowed)))?:'0';
        $db=$this->db;
        // Private connection for this request. Views filter reads only, never source tables.
        $db->statement("CREATE TEMP VIEW entities AS SELECT * FROM main.entities WHERE id IN (SELECT entity FROM main.cc_links WHERE CAST(center AS INTEGER) IN ($ids))");
        $db->statement("CREATE TEMP VIEW documents AS SELECT * FROM main.documents WHERE id IN (SELECT doc FROM main.cc_queue WHERE CAST(center AS INTEGER) IN ($ids) AND doc IS NOT NULL)");
        foreach(['entries','stock','dues','lines'] as $t)$db->statement("CREATE TEMP VIEW $t AS SELECT * FROM main.$t WHERE doc IN (SELECT id FROM temp.documents)");
        $db->statement("CREATE TEMP VIEW work_centers AS SELECT * FROM main.work_centers WHERE CAST(code AS INTEGER) IN ($ids)");
        if(FinData::exists($db))$db->statement("CREATE TEMP VIEW fin_inputs AS SELECT * FROM main.fin_inputs WHERE kind='allocation' AND CAST(json_extract(payload,'$.bill') AS INTEGER) IN (SELECT id FROM temp.documents) AND CAST(json_extract(payload,'$.fund') AS INTEGER) IN (SELECT id FROM temp.documents)");
    }
    public function whole(){
        if($this->user->owner)return true;
        if(!$this->allowed||count($this->allowed)!==count($this->cards))return false;
        foreach($this->allowed as $c)if(!in_array($this->user->id,$c['whole']??[]))return false;
        return true;
    }
    public function entity(Request $r){
        $id=$r->input('center');
        self::check(is_string($id)&&!empty($this->allowed[$id]['active'])&&in_array($this->duties[$id],['enter','both','store','cash']),'اختر مركزًا مسموحًا.');
        if($this->duties[$id]==='store')abort_unless(in_array($r->input('kind'),['store','item']),403);
        if($this->duties[$id]==='cash')abort_unless(in_array($r->input('kind'),['cash','bank']),403);
        return $this->db->transaction(function()use($r,$id){
            $response=Catalog::create($this->db,$r,$this->user->login,$this->slug,$this->base);
            $entity=$this->db->table('entities')->max('id');
            $this->db->table('cc_links')->insert(['entity'=>$entity,'center'=>$id]);
            $this->event('تسجيل تابع للمركز',[$id,$entity]);
            return $response;
        });
    }
    public function handle(Request $r,$action){
        if($action==='cc-config')return $this->configure($r);
        if(!$this->active){
            self::check(!in_array($action,['post','closing','allocate','entity','finance','settings','center','scope']),'توقف الإدخال حتى يكمل المالك تجهيز المراكز وتفعيل المراجعة.');
            abort_if(str_starts_with($action,'cc-')||($action==='post'&&isset(self::TYPES[$r->input('type')??''])),403);
            if($action==='center'&&self::exists($this->db))self::check(false,'استخدم بطاقات المراكز بعد التجهيز.');
            return null;
        }
        $this->boot();
        if($action==='entity')return $this->entity($r);
        if($action==='post')return $this->submit($r);
        if($action==='cc-review')return $this->review($r);
        if($action==='cc-report')return $this->signReport($r);
        if($action==='center')abort(403);
        if($action==='settings'){
            abort_unless($this->user->owner,403);
            if($r->filled('closed'))self::check(!$this->db->table('cc_queue')->where('status','pending')->where('day','<=',$r->input('closed'))->exists(),'توجد قيود معلقة حتى تاريخ الإقفال.');
        }
        if($action==='allocate'){
            foreach(['fund','bill'] as $key){
                $center=$this->db->table('cc_queue')->where('doc',(int)$r->input($key))->value('center');
                abort_unless(($center&&$this->can($center,'enter','receipt'))||(!$center&&$this->user->owner),403);
                if(isset($other))self::check(($center??'')===$other,'لا يمكن تخصيص سند من مركز آخر.');
                $other=$center??'';
            }
        }
        if($action==='finance'&&$r->input('kind')==='rate')abort_unless($this->user->owner,403);
        if(in_array($action,['closing','finance'])){
            abort_unless($this->whole(),403);
            if($action==='closing'&&in_array($r->input('mode'),['adjust','reverse']))return $this->adjustment($r);
        }
        return null;
    }
}
