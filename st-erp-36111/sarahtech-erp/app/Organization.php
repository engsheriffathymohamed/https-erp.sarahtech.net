<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Administrative codes never replace the local (branch,center) key on a posting. */
final class Organization
{
    public array $nodes=[];
    public array $groups=[];
    public array $linked=[];
    public array $members=[];
    public string $revision;

    private static function exists(string $table):bool
    {
        return DB::table('sqlite_master')->where(['type'=>'table','name'=>$table])->exists();
    }

    public function __construct()
    {
        $root=(object)['code'=>'1','parent'=>null,'name'=>'الإدارة العليا','branch'=>null,'center'=>null,'active'=>1];
        $rows=self::exists('erp_org')?DB::table('erp_org')->orderBy('code')->get()->all():[$root];
        $this->revision=hash('sha256',CenterSystem::json($rows));
        $children=[];
        foreach($rows as $row)$children[$row->parent??''][]=$row;
        $walk=function(string $parent,array $ancestors,string $path)use(&$walk,$children){
            foreach($children[$parent]??[] as $row){
                if(isset($this->nodes[$row->code])||count($ancestors)>10)throw new \RuntimeException('Invalid center hierarchy');
                $row->level=count($ancestors)+1;
                $row->path=$path.$row->name;
                $this->nodes[$row->code]=$row;
                if($row->branch===null){
                    $this->groups[$row->code]=$row;
                    $walk($row->code,[...$ancestors,$row->code],$row->path.' / ');
                }else{
                    $this->linked[$row->branch][$row->center]=$row->code;
                    foreach([...$ancestors,$row->code] as $code)$this->members[$code][$row->branch][]=$row->center;
                }
            }
        };
        $walk('',[],'');
        if(count($rows)!==count($this->nodes)||!isset($this->groups[1]))throw new \RuntimeException('Unreachable center');
    }

    public function next(string $parent):string
    {
        for($i=1;$i<=999;$i++){
            $candidate=$parent.$i;
            if(strlen($candidate)>10)break;
            if(!isset($this->nodes[$candidate]))return $candidate;
        }
        return '';
    }

    // Only expose ancestors of centers already visible through the branch ACL.
    public function local(Connection $db,array $visible):array
    {
        $slug=substr($db->getName(),strlen('branch_'));
        $out=[];
        foreach($this->groups as $code=>$group){
            $ids=array_values(array_intersect($this->members[$code][$slug]??[],array_keys($visible)));
            if($ids)$out['g'.$code]=(object)['code'=>'g'.$code,'name'=>'تجميع · '.$group->path,'active'=>1,'ids'=>$ids];
        }
        return $out;
    }

    public static function lock(bool $exclusive,callable $fn){
        $path=Branches::root().'/org-write.lock';
        if(is_link($path)||!($fp=fopen($path,'c')))abort(503);
        try{
            FinData::require(flock($fp,($exclusive?LOCK_EX:LOCK_SH)|LOCK_NB),'تحديث متزامن للدليل. أعد المحاولة بعد لحظات.');
            return $fn();
        }finally{fclose($fp);}
    }

    public static function snapshot():void
    {
        $dir=Branches::backup();
        $files=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
        FinData::require(isset($files['master'])&&count($files)===DB::table('branches')->count()+1,'لم تكتمل نسخة الأمان.');
        foreach($files as $slug=>$hash)FinData::require(hash_file('sha256',"$dir/$slug.sqlite")===$hash,'فشلت مراجعة نسخة الأمان.');
    }

    public static function save(Request $request,CenterSystem $flow)
    {
        abort_unless($flow->user->owner,403);
        $v=$request->validate([
            'op'=>'required|in:add,edit','code'=>'nullable|string|regex:/^1[0-9]{1,9}$/D',
            'parent'=>'required|string|regex:/^1[0-9]{0,9}$/D','name'=>'required|string|max:90',
            'center'=>'nullable|string|regex:/^[1-9][0-9]{0,8}$/D','revision'=>'required|string|size:64',
            'active'=>'required|in:1,0'
        ]);
        $tree=new self;
        FinData::require(hash_equals($tree->revision,$v['revision']),'تغير الهيكل. أعد فتح الشجرة.');
        $parent=$v['parent'];
        $code=$v['code']??$tree->next($parent);
        $target=$tree->groups[$parent]??null;
        FinData::require($target&&$target->active&&$target->level<10,'اختر مجموعة أم نشطة ضمن العمق المسموح.');
        $old=$tree->nodes[$code]??null;
        $edit=$v['op']==='edit';
        FinData::require($code!==$parent&&str_starts_with($code,$parent),'يجب أن يبدأ الرمز برقم المجموعة الأم ويتبعه رقم فرعي.');
        FinData::require($code!==''&&($edit?(bool)$old:!$old),'الرمز مستخدم أو غير متاح.');
        $local=$v['center']??null;
        if($edit){
            FinData::require(!$local&&$old->parent===$parent,'لا يمكن نقل مركز قائم أو تغيير رابطته التاريخية.');
            $local=$old->center;
        }elseif($local){
            FinData::require(isset($flow->cards[$local])&&!isset($tree->linked[$flow->slug][$local]),'اختر بطاقة لم ترتبط بالهيكل بعد.');
        }
        if(!$v['active']){
            FinData::require($edit&&!$local&&!collect($tree->nodes)->contains(fn($n)=>$n->parent===$code),'يُوقَف التجميع الفارغ فقط. أوقف الورشة من بطاقتها.');
        }
        FinData::require(!preg_match('/^[=+@-]|[\p{Cc}\p{Cf}]/u',$v['name']),'راجع اسم المركز.');
        foreach($tree->nodes as $row)FinData::require($row->code===$code||$row->parent!==$parent||mb_strtolower($row->name)!==mb_strtolower($v['name']),'الاسم مكرر تحت هذه المجموعة.');
        $data=['code'=>$code,'parent'=>$parent,'name'=>$v['name'],'branch'=>$local?($old->branch??$flow->slug):null,'center'=>$local,'active'=>(int)$v['active']];
        if(!self::exists('erp_org'))self::snapshot();
        DB::transaction(function()use($data,$tree,$old,$flow){
            FinData::require((new self)->revision===$tree->revision,'تغير الهيكل.');
            if(!self::exists('erp_org')){
                DB::statement('CREATE TABLE erp_org(code TEXT PRIMARY KEY,parent TEXT REFERENCES erp_org(code),name TEXT NOT NULL,branch TEXT REFERENCES branches(slug),center TEXT,active INTEGER NOT NULL CHECK(active IN (0,1)),UNIQUE(branch,center),CHECK((branch IS NULL)=(center IS NULL)))');
                DB::table('erp_org')->insert(['code'=>'1','name'=>'الإدارة العليا','active'=>1]);
            }
            if(!$old)DB::table('erp_org')->insert($data);
            else DB::table('erp_org')->where('code',$data['code'])->update(['active'=>$data['active'],'name'=>$data['name']]);
            DB::table('admin_log')->insert(['actor'=>$flow->user->login,'event'=>'شجرة مراكز التكلفة','details'=>CenterSystem::json([$old,$data])]);
        });
        return redirect($flow->base.'/workshops#org-tree')->with('ok','حُفظ الهيكل الإداري دون تغيير القيود.');
    }
}
