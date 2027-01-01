<?php
namespace App;

use Illuminate\Http\Request;

/** Management report. Each rate belongs to the posted ticket in its own branch. */
final class ScopeBook
{
    public array $lines=[], $summary=[], $notes=[], $totals=[], $filters;
    public int $count=0;
    public bool $complete=true;
    public string $from,$to;
    private const ZERO=[0,0,0,0,0,0,0,0];

    public function __construct(public WorkScope $scope,public string $page,Request $request)
    {
        $f=$this->filters=$request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'gl'=>'nullable|string|regex:/^[1-5][0-9]{0,9}$/D','currency'=>'nullable|string|regex:/^[A-Z]{3}$/D','q'=>'nullable|string|max:100']);
        $this->from=$f['from']??'';
        $this->to=$f['to']??date('Y-m-d');
        CenterSystem::check($this->to>=$this->from,'راجع الترتيب الزمني للفترة.');
        $chart=$scope->flow->chart;
        $this->totals=self::ZERO;
        foreach($scope->members as $slug=>$cards){
            if(in_array($page,['ledger','trial','valuation_usd','journal','overview'],true)&&$scope->roles[$slug]==='operator')continue;
            $db=Branches::open($slug);
            $label=$scope->options['b:'.$slug][1];
            $this->count+=count($cards);
            $posted=$db->table('cc_queue as t')->where('t.status','posted')->whereIn('t.center',array_keys($cards))->whereNotNull('t.doc');
            if($page==='inventory'){
                $items=$posted->join('stock as s','s.doc','=','t.doc')->join('entities as e','e.id','=','s.item')
                    ->join('entities as w','w.id','=','s.store')->where('t.day','<=',$this->to)
                    ->groupBy('t.center','w.id','e.id')->orderBy('t.center')->orderBy('w.id')->orderBy('e.id')
                    ->selectRaw('t.center,w.name as warehouse,e.name as item,sum(case when t.day < ? then s.qty else 0 end) opening,sum(case when t.day >= ? and s.qty>0 then s.qty else 0 end) incoming,sum(s.qty) balance',[$this->from,$this->from])->get();
                foreach($items as $item){
                    $row=[$label,$cards[$item->center]['name'],$item->warehouse,$item->item,$item->opening,$item->incoming,$item->opening+$item->incoming-$item->balance,$item->balance];
                    if(empty($f['q'])||mb_stripos(implode(' ',$row),$f['q'])!==false)$this->lines[]=$row;
                }
                continue;
            }
            if($page==='documents'){
                $docs=$posted->join('documents as d','d.id','=','t.doc')->whereBetween('d.date',[$this->from,$this->to])->orderByDesc('d.date')->orderByDesc('d.id')
                    ->get(['d.*','t.center','t.rates','t.ref']);
                foreach($docs as $doc){
                    $u=$doc->currency;$card=$cards[$doc->center];$local=$card['local'];
                    if(!empty($f['currency'])&&$u!==$f['currency'])continue;
                    $rate=CenterSystem::decode($doc->rates);
                    $row=[$label,$card['name'],$doc->date,$doc->ref,config('erp.types')[$doc->type]??$doc->type,$doc->memo,$u,Reports::money($doc->total),$local];
                    if(!empty($f['q'])&&mb_stripos(implode(' ',$row),$f['q'])===false)continue;
                    foreach([$local,'USD'] as $target){
                        if(isset($rate[$u],$rate[$target]))$row[]=Reports::money(CenterSystem::convert($doc->total,$rate,$u,$target));
                        else{$row[]='—';$this->complete=false;}
                    }
                    $this->lines[]=$row;
                }
                continue;
            }
            $entries=$db->query()->fromSub(FxLines::native($db),'e')->joinSub($posted,'t','t.doc','=','e.doc')
                ->join('documents as d','d.id','=','e.doc')->leftJoin('entities as n','n.id','=','e.entity')
                ->where('d.date','<=',$this->to)->orderBy('d.date')->orderBy('e.id')
                ->select(['e.*','d.date','d.memo','t.ref','t.rates','t.center','n.name','n.kind']);
            if(!empty($f['currency']))$entries->where('e.iso',$f['currency']);
            if($page==='cash')$entries->whereIn('n.kind',['bank','cash']);
            if($page==='accounts')$entries->whereNotNull('e.entity');
            foreach($entries->cursor() as $e){
                $code=$chart->code($e->account,$e->kind);
                if(!empty($f['gl'])&&!str_starts_with($code,$f['gl']))continue;
                $card=$cards[$e->center];$local=$card['local'];$rates=CenterSystem::decode($e->rates);
                $account=$code.' · '.$chart->nodes[$code]['name'];
                $name=$label.' / '.$card['name'];
                $subject=match($page){
                    'dashboard','overview'=>$name,
                    'cash','accounts'=>$name.' · '.$e->name,
                    'trial','valuation_usd'=>$account,
                    default=>$name.' · '.$account
                };
                if(!empty($f['q'])&&mb_stripos($subject.' '.$e->ref.' '.$e->name.' '.$e->memo,$f['q'])===false)continue;
                if(!isset($rates[$local],$rates[$e->iso],$rates['USD'])){
                    $this->complete=false;
                    $this->notes[$slug.'/'.$e->doc]=$name.' · '.$e->ref.' · معامل غير مكتمل';
                    continue;
                }
                $v=CenterSystem::convert($e->amount,$rates,$e->iso,$local);
                $usd=CenterSystem::convert($e->amount,$rates,$e->iso);
                $prior=$e->date<$this->from;
                $key=json_encode([$local,$subject,in_array($page,['trial','valuation_usd'])?null:[$slug,$e->center],in_array($page,['cash','accounts'])?$e->entity:null]);
                $this->summary[$key]??=[$subject,$local,self::ZERO];
                foreach([&$this->summary[$key][2],&$this->totals] as $slot=>&$pool){
                    $native=$slot===0?$v:0;
                    if($prior){$pool[0]+=$native;$pool[4]+=$usd;}
                    else{
                        $pool[1]+=max(0,$native);$pool[2]+=max(0,-$native);
                        $pool[5]+=max(0,$usd);$pool[6]+=max(0,-$usd);
                    }
                    $pool[3]+=$native;$pool[7]+=$usd;
                }
                unset($pool);
                if(!$prior&&in_array($page,['ledger','cash','journal','valuation_usd'])){
                    $net=$this->summary[$key][2];
                    $this->lines[]=[$name,$e->date,$e->ref,$account,$e->name,$e->memo,$e->iso,Reports::money($e->amount),$local,
                        ...array_map([Reports::class,'money'],[max(0,$v),max(0,-$v),$net[3],max(0,$usd),max(0,-$usd),$net[7]])];
                }
            }
        }
        if($this->summary)uasort($this->summary,fn($a,$b)=>[$a[0],$a[1]]<=>[$b[0],$b[1]]);
    }

    public function tables():array
    {
        if($this->page==='inventory')return [[['المنشأة','المركز','المخزن','الصنف','السابق','وارد','صادر','الرصيد'],$this->lines]];
        if($this->page==='documents')return [[['المنشأة','المركز','التاريخ','المرجع','النوع','البيان','العملة','المبلغ','المحلية','المقابل المحلي','USD'],$this->lines]];
        $rows=[];
        foreach($this->summary as [$subject,$local,$values])$rows[]=[$subject,$local,...array_map([Reports::class,'money'],$values)];
        if($rows&&$this->complete)$rows[]=['إجمالي النطاق بالدولار','','','','','',...array_map([Reports::class,'money'],array_slice($this->totals,4))];
        $out=[[['البيان','المحلية','افتتاحي','مدين','دائن','الرصيد','افتتاحي USD','مدين USD','دائن USD','الرصيد USD'],$rows]];
        if($this->lines)$out[]=[['المنشأة والمركز','التاريخ','المرجع','الحساب','الطرف','البيان','العملة','الأصلي','المحلية','مدين','دائن','الرصيد','مدين USD','دائن USD','الرصيد USD'],$this->lines];
        return $out;
    }

    public function export(){
        abort_unless($this->complete,422,'Incomplete rates');
        return response()->streamDownload(function(){
            $fp=fopen('php://output','w');echo "\xEF\xBB\xBF";
            foreach($this->tables() as [$header,$rows]){
                fputcsv($fp,$header,',','"','');
                foreach($rows as $row)fputcsv($fp,array_map(fn($x)=>!is_numeric($x)&&preg_match('/^\s*[=+@-]/u',(string)$x)?"'".$x:$x,$row),',','"','');
            }
            fclose($fp);
        },$this->page.'-centers.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
