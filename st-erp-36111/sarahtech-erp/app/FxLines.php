<?php
namespace App;

/** Original units for the treasury and USD for a mixed-currency journal. */
final class FxLines
{
    public static function exists($db):bool
    {
        return $db->table('sqlite_master')->where(['type'=>'table','name'=>'cc_entry_fx'])->exists();
    }
    public static function record($db,array $lines):void
    {
        if(!$lines)return;
        $db->statement('CREATE TABLE IF NOT EXISTS cc_entry_fx (
            entry_id INTEGER PRIMARY KEY REFERENCES entries(id), unit TEXT NOT NULL,
            native INTEGER NOT NULL CHECK(native<>0), rate TEXT NOT NULL, usd INTEGER NOT NULL)');
        $db->table('cc_entry_fx')->insert($lines);
    }
    public static function forDoc($db,$doc):array
    {
        if(!self::exists($db))return [];
        return $db->table('entries as e')->join('cc_entry_fx as f','f.entry_id','=','e.id')
            ->where('e.doc',$doc)->orderBy('e.id')->get(['f.*'])->keyBy('entry_id')->all();
    }
    public static function native($db)
    {
        $query=$db->table('entries as z')->join('documents as h','h.id','=','z.doc')
            ->select(['z.id','z.doc','z.account','z.entity']);
        if(!self::exists($db))return $query->addSelect(['z.amount','h.currency as iso']);
        return $query->leftJoin('cc_entry_fx as f','f.entry_id','=','z.id')
            ->selectRaw('coalesce(f.native,z.amount) as amount,coalesce(f.unit,h.currency) as iso');
    }
    public static function history($db):array
    {
        $out=[];
        foreach(self::native($db)->where(fn($q)=>$q->where('z.account','cash')->orWhere('z.account','like','cash:%'))
            ->distinct()->select('z.entity')->selectRaw(self::exists($db)?'coalesce(f.unit,h.currency) as iso':'h.currency as iso')->get() as $r)
            $out[$r->entity][$r->iso]=true;
        return $out;
    }
    public static function wallets(CenterSystem $flow):array
    {
        $past=self::history($flow->db);
        $map=[];
        foreach(TreasuryRoutes::list($flow->slug) as $r){
            if(!isset($flow->allowed[$r->center])||($flow->links[$r->entity]??null)!==$r->center)continue;
            $map[$r->entity][$r->unit]=$r->gl;
        }
        $out=[];
        foreach($flow->db->table('entities')->whereIn('kind',['cash','bank'])->get(['id','kind']) as $e){
            $id=$e->id;
            $card=$flow->allowed[$flow->links[$id]??'']??null;
            if(!$card)continue;
            $units=($map[$id]??[])+($past[$id]??[]);
            if(count($units)!==1)continue;
            $u=array_key_first($units);
            $root=$e->kind==='cash'?'110101':'110102';
            $gl=$flow->chart->nodes[$root]['group']?($map[$id][$u]??null):$root;
            if($gl&&in_array($u,$card['units'],true)&&in_array($gl,$card['accounts'],true))
                $out[$id]=[$u,$gl];
        }
        return $out;
    }
    public static function line(string $account,?int $entity,int $native,string $unit,array $rates):array
    {
        $amount=CenterSystem::convert($native,$rates,$unit);
        CenterSystem::check($amount!==0&&abs($amount)<100000000000000,'راجع المبلغ. يجب أن يكون مقابله دولارياً قابلاً للتمثيل بالسنت.');
        return compact('account','entity','amount','unit','native');
    }
    public static function exchange($flow,$d,$x,$target):array
    {
        $src=$x['unit'];$rates=$x['rates'];
        $sent=Ledger::cents($d['amount']??null);
        $got=Ledger::cents($d['received']??null);
        $fee=Ledger::cents($d['fee']??0);
        CenterSystem::check($sent>0&&$got>0&&$src!==$target,'حدّد المبلغ المرسل والمستلم بعملتين مختلفتين.');
        [[$to,$b],[$from,$a]]=$x['pair'];
        $lines=[self::line($to,$b,$got,$target,$rates),self::line($from,$a,-$sent,$src,$rates)];
        $diff=-array_sum(array_column($lines,'amount'));
        if($diff){
            $gl=$diff>0?'5603':'4205';
            CenterSystem::check(!empty($flow->chart->nodes[$gl]['system']),'راجع تعريف حساب فرق الصرف.');
            $lines[]=self::line('cc:'.$gl,null,$diff,'USD',$rates);
        }
        if($fee){
            $lines[]=self::line('cc:5501',null,$fee,$src,$rates);
            $lines[]=self::line($from,$a,-$fee,$src,$rates);
        }
        return $lines;
    }
}
