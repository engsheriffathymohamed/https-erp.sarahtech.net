<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class Catalog
{
    // Sequence is scoped by the connected branch database and the entity kind.
    public const PREFIX=['employee'=>'EMP','asset'=>'AST','bank'=>'BNK','customer'=>'CUS','supplier'=>'SUP','rep'=>'REP','item'=>'ITM','store'=>'STR','cash'=>'CSH'];
    public const LABEL=['employee'=>'موظف','asset'=>'أصل','bank'=>'حساب بنكي','customer'=>'عميل','supplier'=>'مورد','rep'=>'مندوب','item'=>'صنف','store'=>'مخزن','cash'=>'خزنة'];

    private static function nextCode(Connection $db,string $kind):string
    {
        $prefix=self::PREFIX[$kind].'-';
        $start=strlen($prefix)+1;
        $tail="substr(trim(code), $start)";
        $max=$db->table('entities')->where('kind',$kind)
            ->whereRaw('upper(substr(trim(code),1,?)) = ?', [strlen($prefix),$prefix])
            ->whereRaw("length($tail) BETWEEN 5 AND 12 AND $tail NOT GLOB '*[^0-9]*' AND (length($tail)=5 OR substr($tail,1,1)<>'0')")
            ->selectRaw("MAX(CAST($tail AS INTEGER)) AS highest")->first()->highest;
        $n=(int)$max+1;
        if($n>999999999999){
            $n=1;
            while($db->table('entities')->where('kind',$kind)->whereRaw('upper(trim(code))=?',[$prefix.str_pad((string)$n,5,'0',STR_PAD_LEFT)])->exists())$n++;
        }
        return $prefix.str_pad((string)$n,5,'0',STR_PAD_LEFT);
    }

    public static function listing(Connection $db,Request $r,string $kind,bool $write):array
    {
        $q=$r->query('q','');
        $page=$r->query('p','1');
        abort_unless(is_string($q) && mb_strlen($q)<=150 && is_string($page) && preg_match('/^[1-9][0-9]{0,8}$/D',$page),422);
        $q=trim($q);
        $counts=$db->table('entities')->selectRaw('kind, count(*) as records')->groupBy('kind')->pluck('records','kind')->all();
        $filter=$db->table('entities')->where('kind',$kind);
        if($q!==''){
            $ascii=strtr($q,array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'),str_split('0123456789')));
            $filter->where(function($query)use($q,$ascii){
                $query->whereRaw('instr(lower(name), lower(?))>0',[$q])
                      ->orWhereRaw('instr(lower(code), lower(?))>0',[$q])
                      ->orWhereRaw('instr(phone, ?)>0',[$q]);
                if($ascii!==$q)$query->orWhereRaw('instr(lower(code),lower(?))>0',[$ascii]);
                $digits=preg_replace('/[() +.-]/','',$ascii);
                if($digits!=='' && ctype_digit($digits))$query->orWhereRaw("instr(replace(replace(replace(replace(replace(phone,' ',''),'-',''),'+',''),'(',''),')',''), ?) > 0",[$digits]);
            });
        }
        $size=25;
        $total=$q===''?($counts[$kind]??0):$filter->count();
        $pages=max(1,(int)ceil($total/$size));
        $page=min((int)$page,$pages);
        $records=$filter->orderByDesc('id')->forPage($page,$size)->get(['id','name','code','phone','actor']);
        $suggestion=$write?self::nextCode($db,$kind):null;
        $label=self::LABEL[$kind];
        $contact=in_array($kind,['customer','supplier','rep'],true);
        return compact('counts','records','total','size','pages','page','q','suggestion','label','contact');
    }

    public static function create(Connection $db,Request $r,string $actor,string $slug,string $base)
    {
        $v=$r->validate([
            'kind'=>'required|string|in:'.implode(',',array_keys(self::PREFIX)),
            'book'=>'sometimes|required|string|in:'.$slug,
            'name'=>'required|string|max:150','code'=>'nullable|string|max:50','phone'=>'nullable|string|max:35',
        ],['book.in'=>'تغيّرت المنشأة. أعد فتح البيانات الأساسية.','name.required'=>'أدخل اسم السجل.',
            'name.max'=>'الاسم يتجاوز 150 حرفًا.','code.max'=>'الرمز يتجاوز 50 حرفًا.','phone.max'=>'الهاتف يتجاوز 35 حرفًا.']);
        $kind=$v['kind'];
        $name=trim(preg_replace('/\s+/u',' ',$v['name']));
        $manual=trim($v['code']??'');
        $phone=$v['phone']??null;
        if($name==='' || preg_match('/[\p{Cc}\p{Cf}]/u',$name.$manual.$phone))
            throw ValidationException::withMessages(['name'=>'راجع الاسم والرمز ورقم الهاتف.']);
        try{
            $code=$db->transaction(function()use($db,$kind,$name,$manual,$phone,$actor){
                // Older PHP SQLite drivers start deferred transactions. Acquire the write lock
                // before reading the sequence even on those drivers, without updating any row.
                if(PHP_VERSION_ID<80400)$db->statement('UPDATE entities SET code=code WHERE 0');
                if($db->table('entities')->where('kind',$kind)->whereRaw('trim(name)=? COLLATE NOCASE',[$name])->exists())
                    throw ValidationException::withMessages(['name'=>'الاسم مسجّل بالفعل في هذه الفئة. ابحث عنه قبل الإضافة.']);
                $code=$manual!==''?$manual:self::nextCode($db,$kind);
                if($db->table('entities')->where('kind',$kind)->whereRaw('trim(code)=? COLLATE NOCASE',[$code])->exists())
                    throw ValidationException::withMessages(['code'=>'هذا الرمز مستخدم في الفئة. اختر رمزًا آخر أو اترك الحقل فارغًا للترقيم التلقائي.']);
                $db->table('entities')->insert(compact('kind','name','code','phone','actor'));
                $db->table('history')->insert(['actor'=>$actor,'event'=>'إضافة بيانات','details'=>self::LABEL[$kind].' · '.$name.' · '.$code]);
                return $code;
            },3);
        }catch(QueryException $ex){
            if(($ex->errorInfo[1]??null)===19)throw ValidationException::withMessages(['code'=>'تكرر الاسم أو الرمز. حدّث القائمة وراجع السجلات.']);
            if(in_array($ex->errorInfo[1]??0,[5,6],true))throw ValidationException::withMessages(['code'=>'تجري عملية حفظ أخرى. حاول مرة ثانية.']);
            throw $ex;
        }
        return redirect($base.'/catalog?kind='.$kind)->with('ok','تمت إضافة «'.$name.'» بالرمز '.$code);
    }
}

