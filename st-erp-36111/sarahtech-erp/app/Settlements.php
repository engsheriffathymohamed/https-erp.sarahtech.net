<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;

final class Settlements
{
    public const BILLS=['sale','rep','purchase'];
    public const FUNDS=['receipt','payment','discount'];
    public array $bills=[],$funds=[],$items=[],$void=[],$last=[],$used=[],$applied=[],$pending=[];

    // Resolve original links and dated allocations through the same cutoff for all screens.
    public function __construct(Connection $db,string $day,?int $party=null){
        $query=$db->table('documents')->where('date','<=',$day)
            ->whereIn('type',[...self::BILLS,...self::FUNDS,'void','return'])->orderBy('date')->orderBy('id');
        if($party)$query->where('party',$party);
        foreach($query->get(['id','date','total','paid','type','party','currency','original']) as $d){
            if(in_array($d->type,['void','return'],true))$this->void[$d->original]=$d->date;
            elseif(in_array($d->type,self::BILLS,true))$this->bills[$d->id]=$d;
            else $this->funds[$d->id]=$d;
        }
        foreach($this->funds as $f)if($f->original)$this->link($f->id,$f->original,$f->total,$f->date);
        if(FinData::exists($db)){
            foreach($db->table('fin_inputs')->where('kind','allocation')->orderBy('id')->cursor() as $row){
                $a=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
                if($a['date']<=$day && isset($this->funds[$a['fund']]))$this->link($a['fund'],$a['bill'],$a['amount'],$a['date']);
            }
        }
        foreach($this->funds as $id=>$f){
            if(isset($this->void[$id]))continue;
            $left=$this->available($id);
            if($left>0)$this->pending[self::key($f)][$id]=$left;
        }
    }
    private function link(int $fund,int $bill,int $amount,string $date):void{
        $this->last[$fund]=max($this->last[$fund]??'',$date);
        $this->last[$bill]=max($this->last[$bill]??'',$date,$this->void[$fund]??'');
        if(isset($this->void[$fund]))return;
        $this->items[$bill][$fund]=($this->items[$bill][$fund]??0)+$amount;
        $this->used[$fund]=($this->used[$fund]??0)+$amount;
        $this->applied[$bill]=($this->applied[$bill]??0)+$amount;
    }
    public static function key(object $d):string{
        return $d->party.'/'.$d->currency.'/'.(in_array($d->type,['purchase','payment'],true)?'buy':'sell');
    }
    public function due(int $id):int{
        $b=$this->bills[$id]??null;
        return !$b||isset($this->void[$id])?0:$b->total-$b->paid-($this->applied[$id]??0);
    }
    public function available(int $id):int{
        return isset($this->void[$id])?0:$this->funds[$id]->total-($this->used[$id]??0);
    }
    public static function target(Connection $db,int $bill,int $party,string $cur,string $type,string $day,int $amount):int{
        $state=new self($db,'9999-12-31',$party);
        $b=$state->bills[$bill]??null;
        FinData::require($b && $b->currency===$cur && $b->date<=$day && (($type==='payment')===($b->type==='purchase')),'راجع الفاتورة والطرف والعملة والتاريخ.');
        FinData::require($day>=($state->last[$bill]??'') && $amount<=$state->due($bill),'راجع تاريخ آخر تسوية والمتبقي على الفاتورة، فقد تكون معكوسة.');
        return $bill;
    }
    public static function canReverse(Connection $db,object $src,string $day):bool{
        if(in_array($src->type,['void','return'],true))return false;
        if(!$src->party)return !$db->table('documents')->where('original',$src->id)->exists();
        $s=new self($db,'9999-12-31',$src->party);
        return !isset($s->void[$src->id]) && ($s->applied[$src->id]??0)===0 && $day>=($s->last[$src->id]??'');
    }
    public static function save(Request $r,Connection $db,object $branch,object $user,string $base){
        $v=$r->validate(['fund'=>'required|integer|min:1','bill'=>'required|integer|min:1','amount'=>'required|string|max:15',
            'date'=>'required|date_format:Y-m-d|before_or_equal:today','memo'=>'required|string|max:200',
            'rev'=>'required|string|size:64','book'=>'required|string','release'=>'nullable|in:1']);
        $bill=(int)$v['bill'];$fund=(int)$v['fund'];$day=$v['date'];$slug=$branch->slug;
        $amount=Ledger::cents($v['amount']);
        FinData::require($v['book']===$slug && $amount>0 && (!$branch->closed||$day>$branch->closed),'راجع الفرع والمبلغ والفترة المقفلة.');
        $release=$r->boolean('release');
        FinData::install($db);
        $db->transaction(function()use($v,$db,$user,$slug,$bill,$fund,$day,$amount,$release){
            FinData::require(FinData::revision($db,$slug)===$v['rev'],'تغيّرت التسويات. حدّث الصفحة.');
            $b=$db->table('documents')->find($bill);
            FinData::require($b && in_array($b->type,self::BILLS,true),'راجع الفاتورة.');
            $s=new self($db,'9999-12-31',$b->party);
            $f=$s->funds[$fund]??null;
            FinData::require($f && !$f->original && !isset($s->void[$fund]) && !isset($s->void[$bill]) && self::key($f)===self::key($b),'راجع الطرف والعملة ونوع السند وحالة المستندين.');
            FinData::require($day>=max($b->date,$f->date,$s->last[$bill]??'',$s->last[$fund]??''),'يجب ألا يسبق التاريخ أيًا من المستندين وآخر تسوية لهما.');
            $limit=$release?($s->items[$bill][$fund]??0):min($s->due($bill),$s->available($fund));
            FinData::require($amount<=$limit,'المبلغ يتجاوز الرصيد المتاح للتخصيص أو لفك الربط.');
            $actor=$user->login;
            $data=['fund'=>$fund,'bill'=>$bill,'date'=>$day,'amount'=>$release?-$amount:$amount,'memo'=>$v['memo']];
            $db->table('fin_inputs')->insert(compact('actor')+['kind'=>'allocation','ref'=>bin2hex(random_bytes(12)),'payload'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $db->table('history')->insert(compact('actor')+['event'=>$release?'فك تخصيص':'تخصيص سند','details'=>"#".$fund." / #".$bill.' · '.Reports::money($amount).' · '.$v['memo']]);
        });
        return redirect($base.'/detail?id='.$bill)->with('ok','حُدّث تخصيص الرصيد دون تكرار القيد.');
    }
}
