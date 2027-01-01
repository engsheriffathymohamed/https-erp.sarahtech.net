<?php
namespace App;
use Illuminate\Database\Connection;

class Reports
{
    public function __construct(private Connection $db) {}

    public static function money(int $n): string {
        return ($n<0?'-':'').intdiv(abs($n),100).'.'.str_pad((string)(abs($n)%100),2,'0',STR_PAD_LEFT);
    }

    public function summary(){
        $native=FxLines::native($this->db)->toSql();
        $fx=FxLines::exists($this->db);
        $join=$fx?' LEFT JOIN cc_entry_fx fx ON fx.entry_id=e.id ':' ';
        $usd=$fx?'CASE WHEN e.iso=\'USD\' THEN e.amount ELSE fx.usd END':"CASE WHEN e.iso='USD' THEN e.amount END";
        $columns=[];
        foreach(['sales'=>["(account IN ('sales','discount') OR account LIKE 'sales:%' OR account LIKE 'discount:%' OR account LIKE 'cc:41%' OR account LIKE 'cc:43%' OR account LIKE 'cc:44%')",'-'],
                 'purchases'=>["(account='purchases' OR account LIKE 'purchases:%')",''],
                 'cash'=>["(account='cash' OR account LIKE 'cash:%')",''],
                 'due'=>["(account='party' AND en.kind IN ('customer','rep'))",'']] as $k=>[$condition,$sign]){
            $columns[]="CASE WHEN SUM(CASE WHEN $condition AND ($usd) IS NULL THEN 1 ELSE 0 END)=0 THEN ".$sign."SUM(CASE WHEN $condition THEN ($usd) ELSE 0 END) END AS usd_$k";
        }
        return $this->db->select("SELECT e.iso as currency,".implode(',',$columns).",
            -SUM(CASE WHEN (account IN ('sales','discount') OR account LIKE 'sales:%' OR account LIKE 'discount:%' OR account LIKE 'cc:41%' OR account LIKE 'cc:43%' OR account LIKE 'cc:44%') THEN amount ELSE 0 END) sales,
            SUM(CASE WHEN (account='purchases' OR account LIKE 'purchases:%') THEN amount ELSE 0 END) purchases,
            SUM(CASE WHEN (account='cash' OR account LIKE 'cash:%') THEN amount ELSE 0 END) cash,
            SUM(CASE WHEN account='party' AND en.kind IN ('customer','rep') THEN amount ELSE 0 END) due
            FROM ($native) e $join LEFT JOIN entities en ON en.id=e.entity GROUP BY e.iso ORDER BY e.iso");
    }

    public function dashboard(){
        $summary=collect($this->summary())->keyBy('currency');
        $recent=$this->db->table('documents')->orderByDesc('id')->limit(8)->get();
        $stats=$this->db->table('entities')->selectRaw('kind, count(*) AS n')->groupBy('kind')->pluck('n','kind');
        $units=$this->db->table('stock')->sum('qty');
        $trend=$this->db->select("SELECT date,currency,-SUM(amount) total FROM entries JOIN documents ON documents.id=entries.doc WHERE (account IN ('sales','discount') OR account LIKE 'sales:%' OR account LIKE 'discount:%' OR account LIKE 'cc:41%' OR account LIKE 'cc:43%' OR account LIKE 'cc:44%') AND date>=date('now','-6 day') GROUP BY date,currency");
        return compact('summary','recent','stats','units','trend');
    }

    public function detail(int $id){
        $doc=$this->db->table('documents')->find($id);
        abort_unless($doc,404);
        foreach(['lines','stock','entries','dues'] as $table) $$table=$this->db->table($table)->where('doc',$id)->get();
        $links=$this->db->table('documents')->where('original',$id)->get();
        return compact('doc','lines','stock','entries','dues','links');
    }

    public function table(string $page,array $filters){
        $db=$this->db;
        $money=fn($v)=>self::money((int)$v);
        $types=config('erp.types'); $kinds=config('erp.kinds');

        $rows=[];
        $from=$filters['from']??null;$to=$filters['to']??null;
        $entity=$filters['entity']??null;$currency=$filters['currency']??null;
        $query=$db->table('documents as d');
        if(in_array($page,['accounts','cash','journal'],true)){
            $query->joinSub(FxLines::native($db),'e','e.doc','=','d.id');
            if($currency)$query->where('e.iso',$currency);
        }elseif($currency && $page!=='inventory') $query->where('d.currency',$currency);
        if ($page!=='dues'){
            if($to) $query->where('d.date','<=',$to);
            if($from && !in_array($page,['inventory','accounts'])) $query->where('d.date','>=',$from);
        }
        if($page==='documents'){
            $headers=['رقم','التاريخ','النوع','الطرف','القيمة','عند الفوترة','العملة','المستخدم','البيان'];
            if($entity)$query->where(fn($q)=>$q->where('d.party',$entity)->orWhereExists(
                fn($p)=>$p->from('entries as p')->whereColumn('p.doc','d.id')->where('p.account','party')->where('p.entity',$entity)
            ));
            $linked=$db->table('entries as p')->join('entities as a','a.id','=','p.entity')->where('p.account','party')
                ->selectRaw('p.doc, group_concat(DISTINCT a.name) as parties')->groupBy('p.doc');
            foreach($query->leftJoin('entities as n','n.id','=','d.party')->leftJoinSub($linked,'l','l.doc','=','d.id')
                ->orderByDesc('d.id')->get(['d.*','n.name','l.parties']) as $x)
                $rows[]=[$x->id,$x->date,$types[$x->type],$x->name??$x->parties,$money($x->total),$money($x->paid),$x->currency,$x->actor,$x->memo];
        }elseif($page==='inventory'){
            $headers=['المخزن','الصنف','السابق','وارد','صادر','الرصيد'];
            if($entity)$query->where(fn($q)=>$q->where('s.item',$entity)->orWhere('s.store',$entity));
            $query->join('stock as s','s.doc','=','d.id')->join('entities as i','i.id','=','s.item')->join('entities as w','w.id','=','s.store');
            foreach($query->selectRaw("w.name warehouse,i.name item,SUM(CASE WHEN d.date<? THEN s.qty ELSE 0 END) prev,
                SUM(CASE WHEN d.date>=? AND s.qty>0 THEN s.qty ELSE 0 END) incoming,SUM(s.qty) balance",[$from??'',$from??''])
                ->groupBy('s.store','s.item')->orderBy('i.name')->get() as $x)
                $rows[]=[$x->warehouse,$x->item,$x->prev,$x->incoming,$x->prev+$x->incoming-$x->balance,$x->balance];
        }elseif($page==='accounts'){
            $headers=['الطرف','الفئة','العملة','السابق','مدين','دائن','الرصيد (مدين +)'];
            if($entity)$query->where('e.entity',$entity);
            $query->join('entities as n','n.id','=','e.entity')->where(fn($q)=>$q->whereIn('e.account',['party','cash','cc:110401','cc:110406'])->orWhere('e.account','like','cash:%'));
            foreach($query->selectRaw("n.name,n.kind,e.iso currency,SUM(CASE WHEN d.date<? THEN amount ELSE 0 END) prev,
                SUM(CASE WHEN d.date>=? AND amount>0 THEN amount ELSE 0 END) debit,SUM(amount) balance",[$from??'',$from??''])
                ->groupBy('n.id','e.iso')->orderBy('n.name')->get() as $x)
                $rows[]=[$x->name,$kinds[$x->kind],$x->currency,$money($x->prev),$money($x->debit),$money($x->prev+$x->debit-$x->balance),$money($x->balance)];
        }elseif(in_array($page,['cash','journal'])){
            $headers=['مستند','التاريخ','الحركة','الحساب','الاسم','مدين','دائن','العملة','البيان'];
            $query->leftJoin('entities as n','n.id','=','e.entity');
            if($page==='cash')$query->where(fn($q)=>$q->where('e.account','cash')->orWhere('e.account','like','cash:%'));
            if($entity)$query->where('e.entity',$entity);
            $chart=new Chart;
            foreach($query->select('d.id','d.type','d.date','d.memo','e.iso as currency','e.account','n.name','n.kind','e.amount')->orderByDesc('d.date')->orderByDesc('d.id')->orderBy('e.id')->get() as $x)
                if(empty($filters["gl"]) || str_starts_with($chart->code($x->account,$x->kind),$filters["gl"]))
                    $rows[]=[$x->id,$x->date,$types[$x->type],$chart->label($x->account,$x->kind),$x->name,$money(max(0,$x->amount)),$money(max(0,-$x->amount)),$x->currency,$x->memo];
        }elseif($page==='dues'){
            $headers=['الفاتورة','الطرف','الاستحقاق','القسط','المتبقي','العملة','الحالة','سندات غير مخصصة للطرف'];
            if($entity)$query->where('d.party',$entity);
            $asOf=$to??date('Y-m-d');
            $query->where('d.date','<=',$asOf)->join('dues as u','u.doc','=','d.id')->join('entities as n','n.id','=','d.party')
                ->whereNotExists(fn($q)=>$q->from('documents as a')->whereColumn('a.original','d.id')->whereIn('a.type',['void','return'])->where('a.date','<=',$asOf));
            $settled=new Settlements($db,$asOf,$entity?(int)$entity:null);
            $pending=[];
            foreach($query->selectRaw('d.id,n.name,d.currency,u.due_date,u.amount')
                 ->orderBy('u.due_date')->orderBy('u.id')->get() as $x){
                $pending[$x->id]??=$settled->applied[$x->id]??0;
                $unused=array_sum($settled->pending[Settlements::key($settled->bills[$x->id])]??[]);
                $left=max(0,$x->amount-$pending[$x->id]);
                $pending[$x->id]=max(0,$pending[$x->id]-$x->amount);
                if(($from && $x->due_date<$from)||($to && $x->due_date>$to)) continue;
                $rows[]=[$x->id,$x->name,$x->due_date,$money($x->amount),$money($left),$x->currency,$left?($unused?'راجع التخصيص':($x->due_date<$asOf?'متأخر':'مفتوح')):'مسدد',$unused?$money($unused):'—'];
            }
        }else{
            $headers=['الوقت UTC','المستخدم','الحركة','التفاصيل'];
            $log=$db->table('history');
            if($from)$log->where('created_at','>=',$from);
            if($to)$log->where('created_at','<=',$to.' 23:59:59');
            foreach($log->orderByDesc('id')->get() as $x)$rows[]=[$x->created_at,$x->actor,$x->event,$x->details];
        }
        if($term=$filters['q']??'')$rows=array_values(array_filter($rows,fn($r)=>mb_stripos(implode(' ',$r),$term)!==false));
        $linked=in_array($page,['cash','journal','documents','dues']);
        return compact('headers','rows','linked');
    }
}
