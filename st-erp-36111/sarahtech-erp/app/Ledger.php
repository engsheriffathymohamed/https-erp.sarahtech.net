<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

final class Ledger
{
    public function __construct(public Connection $db, public object $branch, public string $actor, private ?array $flow=null) {}

    private static function check(bool $pass, string $message): void
    {
        if (!$pass) throw ValidationException::withMessages(['document'=>$message]);
    }

    // Integer hundredths only. No binary floating-point calculations on values being posted.
    public static function cents(mixed $value): int
    {
        self::check(is_scalar($value) && (bool)preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',(string)$value),'أدخل مبلغاً موجباً بحد أقصى منزلتين عشريتين.');
        [$a,$b]=array_pad(explode('.',(string)$value),2,'');
        return (int)$a*100+(int)str_pad($b,2,'0');
    }

    private function entity(mixed $id,array $kinds): int
    {
        self::check(is_scalar($id) && ctype_digit((string)$id) &&
            $this->db->table('entities')->where('id',$id)->whereIn('kind',$kinds)->exists(),
            'اختر بيانات صحيحة من هذا الفرع. راجع الطرف والصنف والمخزن والخزنة.');
        return (int)$id;
    }

    public function post(array $data): int
    {
        return $this->db->transaction(function() use($data){
            $db=$this->db;
            $token=$data['token'];
            $type=$data['type'];
            $date=$data['date'];
            $memo=$data['memo']??null;
            $actor=$this->actor;
            self::check(isset(config('erp.types')[$type]),'نوع الحركة غير معروف.');
            $previous=$db->table('documents')->where('token',$token)->first();
            if ($previous) {
                self::check($previous->actor===$actor && $previous->type===$type,'رمز مستخدم بالفعل.');
                return $previous->id;
            }
            self::check(!$this->branch->closed || $date>$this->branch->closed,'هذه الفترة مقفلة.');
            $posting=Chart::posting($type,$data["gl_code"]??null);
            $currency=$data['currency']??$this->branch->currency;
            $party=$original=null;
            $total=$paid=0;
            $lines=$stock=$entries=$dues=[];
            $entry=function(string $account,?int $entity,int $amount) use(&$entries){
                if($amount!==0) $entries[]=compact('account','entity','amount');
            };
            $move=function(int $item,int $store,int $qty) use(&$stock){$stock[]=compact('item','store','qty');};
            $reverse=in_array($type,['return','void'],true);
            $invoice=in_array($type,['sale','purchase','rep'],true);
            if ($reverse) {
                $original=(int)($data['original']??0);
                $src=$db->table('documents')->find($original);
                self::check($src && $date>=$src->date && !empty($memo),'اختر مستنداً أصلياً وأدخل السبب وتاريخاً صالحاً.');
                self::check(Settlements::canReverse($db,$src,$date),'راجع العكس السابق والتاريخ. اعكس الدفعات والخصومات المرتبطة أو فك تخصيصها أولًا.');
                self::check($type==='void'||in_array($src->type,['sale','purchase','rep']),'المرتجع متاح للفواتير فقط.');
                if($src->type==='expense'){
                    foreach(FinData::data($db)['asset']??[] as $a)self::check($a['doc']!==$original,'المصروف مرتبط بأصل. راجع دفتر الأصول قبل العكس.');
                }
                $currency=$src->currency; $party=$src->party; $total=$src->total; $paid=$src->paid;
                foreach($db->table('entries')->where('doc',$original)->orderBy('id')->get() as $row) $entry($row->account,$row->entity,-$row->amount);
                foreach($db->table('stock')->where('doc',$original)->orderBy('id')->get() as $row) $move($row->item,$row->store,-$row->qty);
                foreach($db->table('lines')->where('doc',$original)->orderBy('id')->get(['item','units','price']) as $row) $lines[]=(array)$row;
            } elseif(isset($this->flow['mixed'])){
                foreach($this->flow['mixed'] as $part){
                    $entry($part['account'],$part['entity'],$part['amount']);
                    $total+=max(0,$part['amount']);
                }
                self::check($total<100000000000000,'إجمالي القيد يتجاوز الحد.');
            } elseif(isset($this->flow['pair'])){
                $total=self::cents($data['amount']??null);
                self::check($total>0,'راجع المبلغ.');
                foreach($this->flow['pair'] as $i=>[$name,$eid])$entry($name,$eid,$i?-$total:$total);
                if(isset($this->flow['goods'])){
                    [$item,$store,$qty]=$this->flow['goods'];
                    $move($item,$store,$type==='send'?-$qty:$qty);
                    $lines[]=['item'=>$item,'units'=>$qty,'price'=>0];
                }
            } elseif ($invoice || in_array($type,['stock','transfer'])) {
                $store=$this->entity($data['store']??null,['store']);
                if ($type==='transfer') {
                    $dest=$this->entity($data['dest']??null,['store']);
                    self::check($dest!==$store,'يجب اختلاف المخزنين.');
                }
                $rows=$data['lines']??[];
                self::check(is_array($rows) && count($rows)>0 && count($rows)<=100,'أضف من بند واحد إلى ١٠٠ بند.');
                foreach($rows as $row) {
                    $item=$this->entity($row['item']??null,['item']);
                    $units=filter_var($row['units']??0,FILTER_VALIDATE_INT);
                    self::check($units>0 && $units<=1000000,'أدخل كمية صحيحة موجبة.');
                    $price=$invoice?self::cents($row['price']??null):0;
                    self::check(!$invoice||$price>0,'أدخل سعر كل صنف.');
                    $total+=$units*$price;
                    self::check($total<100000000000000,'قيمة المستند أكبر من الحد المتاح.');
                    $lines[]=compact('item','units','price');
                    $move($item,$store,in_array($type,['purchase','stock'])?$units:-$units);
                    if ($type==='transfer') $move($item,$dest,$units);
                }
                if ($invoice) {
                    $purchase=$type==='purchase';
                    $party=$this->entity($data['party']??null,[['sale'=>'customer','purchase'=>'supplier','rep'=>'rep'][$type]]);
                    $paid=self::cents($data['paid']??0);
                    self::check($paid<=$total,'المدفوع أكبر من الإجمالي.');
                    $sign=$purchase?-1:1;
                    $entry($posting,null,-$sign*$total);
                    $entry('party',$party,$sign*$total);
                    if ($paid) {
                        $cash=$this->entity($data['cash']??null,$this->flow?['cash','bank']:['cash']);
                    $cashKey=$db->table('entities')->where('id',$cash)->value('kind')==='bank'?'cash:110102':'cash';
                        $entry($cashKey,$cash,$sign*$paid);
                        $entry('party',$party,-$sign*$paid);
                    }
                    $count=(int)($data['months']??0);
                    $rest=$total-$paid;
                    if ($count) {
                        self::check($count>=1 && $count<=60 && $rest>=$count,'عدد الأقساط لا يتوافق مع المتبقي.');
                        for($i=1;$i<=$count;$i++){
                            $dues[]=['due_date'=>\Carbon\Carbon::parse($date)->addMonthsNoOverflow($i)->toDateString(),
                                'amount'=>intdiv($rest,$count)+($i<=$rest%$count?1:0)];
                        }
                    }
                }
            } else {
                $total=self::cents($data['amount']??null);
                self::check($total>0,'أدخل مبلغاً أكبر من صفر.');
                if ($type==='discount') {
                    $party=$this->entity($data['party']??null,['customer','rep']);
                    if(!empty($data['original']))$original=Settlements::target($db,(int)$data['original'],$party,$currency,$type,$date,$total);
                    $entry('party',$party,-$total);
                    $entry($posting,null,$total);
                } elseif($type==='opening'){
                    $party=$this->entity($data['party']??null,['customer','rep','supplier']);
                    $value=($data['side']??'debit')==='credit'?-$total:$total;
                    $entry('party',$party,$value); $entry('opening',null,-$value);
                } else {
                    $cash=$this->entity($data['cash']??null,$this->flow?['cash','bank']:['cash']);
                    $cashKey=$db->table('entities')->where('id',$cash)->value('kind')==='bank'?'cash:110102':'cash';
                    $value=in_array($type,['payment','expense','cash_transfer'])?-$total:$total;
                    $entry($cashKey,$cash,$value);
                    if (in_array($type,['receipt','payment'])) {
                        $party=$this->entity($data['party']??null,['customer','rep','supplier']);
                        if (!empty($data['original'])) {
                            $original=Settlements::target($db,(int)$data['original'],$party,$currency,$type,$date,$total);
                        }
                        $entry('party',$party,-$value);
                    } elseif ($type==='cash_transfer'){
                        $other=$this->entity($data['other']??null,['cash']);
                        self::check($cash!==$other,'اختر خزنة أخرى.');
                        $entry('cash',$other,-$value);
                    } else $entry($type==='deposit'?'opening':($posting??$type),$this->flow['employee']??null,-$value);
                }
            }
            self::check(($this->flow ? $currency===$this->flow['unit'] : in_array($currency,[$this->branch->currency,'USD'],true)),'العملة غير متاحة.');
            self::check(array_sum(array_column($entries,'amount'))===0,'القيد غير متوازن.');
            $doc=$db->table('documents')->insertGetId(compact('actor','date','type','total','party','currency','memo','token','paid','original')+(!empty($this->flow['created'])?['created_at'=>$this->flow['created']]:[]));
            $posted=[];
            $chart=new Chart;
            foreach($entries as $idx=>$line){
                if(!$reverse&&in_array($line['account'],['cash','cash:110102'],true)){
                    $key=TreasuryRoutes::posting($chart,$this->branch->slug,$this->flow['center']??'',(int)$line['entity'],$this->flow['mixed'][$idx]['unit']??$currency,$line['account']);
                    $selected=in_array($type,['deposit','cash_transfer'],true)?($data['cash']??null):
                        (in_array($type,['payment','receipt'],true)?($data['party']??null):null);
                    if($selected && (int)$selected===$line['entity'] && Chart::fund((string)($data['gl']??'')))
                        self::check($chart->code($key)===$data['gl'],'الحساب المختار لا يطابق توجيه العهدة والعملة.');
                    $line['account']=$key;
                }
                $entryId=$db->table('entries')->insertGetId(['doc'=>$doc]+$line);
                $posted[$entryId]=$line['amount'];
            }
            if($this->flow&&$reverse&&$posted&&!LocalBooks::split($db,$original)){
                $data['split']=[$this->flow['center']=>'100'];$data['split_branch']=$this->branch->slug;
                LocalBooks::distribute($db,'opening',$data,$original,$posted,$doc,$this->branch->slug);
            }else LocalBooks::distribute($db,$type,$data,$original,$posted,$doc,$this->branch->slug);
            foreach(compact('stock','lines','dues') as $table=>$rows){
                foreach ($rows as $row) $db->table($table)->insert(['doc'=>$doc]+$row);
            }
            if (!$this->branch->allow_negative) {
                foreach ($stock as $s) if ($s['qty']<0) {
                    $min=$db->selectOne('SELECT MIN(balance) AS lowest FROM (SELECT SUM(s.qty) OVER (ORDER BY d.date,d.id) AS balance FROM stock s JOIN documents d ON s.doc=d.id WHERE s.store=? AND s.item=?)',[$s['store'],$s['item']]);
                    self::check($min->lowest>=0,'الكمية غير متوفرة في المخزن في تاريخ الحركة أو بعدها. لم تُحفظ العملية.');
                }
            }
            if($reverse && count($stock))Financials::validateStock($db,$this->branch);
            $db->table('history')->insert(['actor'=>$actor,'event'=>config('erp.types')[$type],'details'=>"#".$doc.' '.$memo]);
            return $doc;
        });
    }
}
