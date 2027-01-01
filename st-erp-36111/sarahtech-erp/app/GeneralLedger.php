<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class GeneralLedger
{
    public const PAGE_SIZE=100;
    public array $accounts=[];
    public array $choices=[];
    public array $filters;
    public array $controls=[];
    public int $debits=0, $credits=0, $movements=0, $slots=0;
    public string $heading;
    private int $lastDoc;
    private Chart $chart;
    public array $centers=[];
    public string $centerTitle='جميع المراكز';

    public function __construct(private Connection $db,object $branch,Request $request)
    {
        $this->chart=new Chart;
        $this->centers=LocalBooks::centers($db);
        $this->centers+=(new Organization)->local($db,$this->centers);
        foreach($this->chart->nodes as $code=>$node)if($kind=Chart::fund((string)$code))$this->controls[$code]=$kind;
        $v=$request->validate([
            'gl'=>'nullable|string|regex:/^[1-5][0-9]{0,9}$/D',
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'currency'=>'nullable|string|size:3','entity'=>'nullable|integer|min:1',
            'center'=>'nullable|string|max:12','p'=>'nullable|integer|min:1|max:100000000',
        ],['gl.regex'=>'رقم الحساب غير صحيح.','from.date_format'=>'راجع تاريخ البداية.','to.date_format'=>'راجع تاريخ النهاية.']);
        $from=$v['from']??'';
        $to=$v['to']??date('Y-m-d');
        $currency=$v['currency']??$branch->currency;
        $gl=$v['gl']??'';
        $entity=(int)($v['entity']??0);
        if ($from!=='' && $to<$from) self::invalid('اختر تاريخ نهاية يوافق تاريخ البداية أو يليه.');
        if (!in_array($currency,config('erp.units',[$branch->currency,'USD']),true)) self::invalid('هذه العملة غير متاحة في الفرع.');
        if ($gl!=='' && !isset($this->chart->nodes[$gl])) self::invalid('رقم الحساب غير موجود في الدليل.');
        foreach(['customer','supplier','rep','cash'] as $kind) {
            $this->controls[$this->chart->code($kind==='cash'?'cash':'party',$kind)]=$kind;
        }
        $this->controls+=['110102'=>'bank','110406'=>'employee','110401'=>'employee','5202'=>'employee'];
        $this->heading=$gl===''?'جميع الحسابات':$gl.' · '.$this->chart->nodes[$gl]['name'];
        if (isset($this->controls[$gl])) {
            $this->choices=$db->table('entities')->where('kind',$this->controls[$gl])->orderBy('name')->pluck('name','id')->all();
        }
        if ($entity && !isset($this->choices[$entity])) self::invalid('اختر طرفًا أو خزنة من الحساب المحدد في هذا الفرع.');
        $center=$v['center']??'';
        if($center==='unassigned')$this->centerTitle='غير موزّع';
        elseif($center!==''){
            if(!isset($this->centers[$center]))self::invalid('اختر مركز تكلفة من المنشأة الحالية.');
            $this->centerTitle=$center.' · '.$this->centers[$center]->name;
        }
        $this->filters=compact('gl','currency','from','to','center')+['entity'=>$entity?:null];
        // Documents are append-only. Exclude later postings even when backdated during a report.
        $this->lastDoc=(int)$db->table('documents')->max('id');
        $totals=$this->query()
            ->selectRaw('e.account, n.kind,
                SUM(CASE WHEN d.date < ? THEN e.amount ELSE 0 END) AS brought,
                SUM(CASE WHEN d.date >= ? AND e.amount > 0 THEN e.amount ELSE 0 END) AS dr,
                SUM(CASE WHEN d.date >= ? AND e.amount < 0 THEN -e.amount ELSE 0 END) AS cr,
                SUM(CASE WHEN d.date >= ? THEN 1 ELSE 0 END) AS num',[$from,$from,$from,$from])
            ->groupBy('e.account','n.kind')->get();
        $mapped=[];
        foreach($totals as $row){
            $code=$this->chart->code($row->account,$row->kind);
            if (!str_starts_with($code,$gl))continue;
            $mapped[$code][]=$row;
        }
        foreach($this->chart->nodes as $node){
            $code=$node['code'];
            if ($node['group'] || !str_starts_with($code,$gl))continue;
            $sources=$mapped[$code]??[];
            $opening=$dr=$cr=$count=0;
            foreach($sources as $source){
                $opening+=(int)$source->brought; $dr+=(int)$source->dr;
                $cr+=(int)$source->cr; $count+=(int)$source->num;
            }
            if(!$sources && $gl!==$code) continue;
            $closing=$opening+$dr-$cr;
            $this->accounts[$code]=compact('code','node','opening','dr','cr','count','closing','sources');
            $this->debits+=$dr;
            $this->credits+=$cr;
            $this->movements+=$count;
            $this->slots+=max(1,$count);
        }
        $this->dollarBalances();
        foreach($this->accounts as $key=>$a){
            if(!$a['count']&&!$a['opening']&&$a['openUsd']===0&&$gl!==$a['code']){
                unset($this->accounts[$key]);
                --$this->slots;
            }
        }
    }

    private static function invalid(string $message): never {
        throw ValidationException::withMessages(['ledger'=>$message]);
    }
    public function nodes():array {return $this->chart->nodes;}
    public static function side(int $net):string {return $net===0?'متزن':($net>0?'مدين':'دائن');}
    public function pages():int {return max(1,(int)ceil($this->slots/self::PAGE_SIZE));}
    private array $usdBalances=[];
    private array $usdAmounts=[];

    // Preserve the same order, account, center allocation and cutoff as the local ledger.
    private function dollarBalances():void {
        $unit=$this->filters['currency'];
        $from=$this->filters['from'];
        $history=CenterSystem::exists($this->db)?$this->db->table('cc_queue')->whereNotNull('doc')->pluck('rates','doc')->all():[];
        foreach($this->accounts as &$a)$a+=['openUsd'=>0,'drUsd'=>0,'crUsd'=>0,'closeUsd'=>0];
        unset($a);
        $q=$this->query()->select(['e.id','e.doc','e.account','e.amount','n.kind','d.date']);
        if(FxLines::exists($this->db))$q->leftJoin('cc_entry_fx as f','f.entry_id','=','e.id')->addSelect('f.usd');
        foreach($q->orderBy('d.date')->orderBy('d.id')->orderBy('e.id')->cursor() as $row){
            $code=$this->chart->code($row->account,$row->kind);
            if(!isset($this->accounts[$code]))continue;
            $a=&$this->accounts[$code];
            $rates=isset($history[$row->doc])?CenterSystem::decode($history[$row->doc]):[];
            $usd=$unit==='USD'?(int)$row->amount:($this->filters['center']===''?($row->usd??null):null);
            if($usd===null&&isset($rates[$unit]))$usd=CenterSystem::convert((int)$row->amount,$rates,$unit);
            $a['closeUsd']=($usd===null||$a['closeUsd']===null)?null:$a['closeUsd']+$usd;
            if($row->date<$from){$a['openUsd']=$a['closeUsd'];continue;}
            $key=$row->amount>0?'drUsd':'crUsd';
            $a[$key]=($usd===null||$a[$key]===null)?null:$a[$key]+abs($usd);
            $this->usdAmounts[$row->id]=$usd;
            $this->usdBalances[$row->id]=$a['closeUsd'];
        }
        unset($a);
    }

    private function query(){
        $q=LocalBooks::entries($this->db,$this->filters['center'])
            ->join('documents as d','d.id','=','e.doc')
            ->leftJoin('entities as n','n.id','=','e.entity')
            ->where('d.id','<=',$this->lastDoc)->where('d.currency',$this->filters['currency'])
            ->where('d.date','<=',$this->filters['to']);
        if($this->filters['entity'])$q->where('e.entity',$this->filters['entity']);
        return $q;
    }

    // Window balances include all prior lines, even where a page starts mid-account.
    private function lines(array $a,int $skip,int $take): \Generator {
        if(!$a['count'] || $take<1)return;
        $q=$this->query()->where('d.date','>=',$this->filters['from'])
            ->where(function($q) use($a){
                foreach($a['sources'] as $s){
                    $q->orWhere(function($q)use($s){
                        $q->where('e.account',$s->account)->where('n.kind',$s->kind);
                    });
                }
            })
            ->leftJoin('entities as party','party.id','=','d.party')
            ->select(['e.id','e.amount','e.entity','d.party','party.name as doc_party','d.id as doc','d.date','d.memo','d.type','d.actor','d.original','n.name'])
            ->selectRaw('SUM(e.amount) OVER (ORDER BY d.date,d.id,e.id ROWS UNBOUNDED PRECEDING) AS delta')
            ->orderBy('d.date')->orderBy('d.id')->orderBy('e.id')->offset($skip)->limit($take);
        if(FxLines::exists($this->db)){
            $q->leftJoin('cc_entry_fx as val','val.entry_id','=','e.id')
              ->addSelect(['val.native','val.unit','val.rate','val.usd']);
        }
        foreach($q->cursor() as $line){
            if($line->doc_party!==null && $line->entity!==$line->party){
                $line->name=$line->name===null?$line->doc_party:$line->name.' · '.$line->doc_party;
            }
            $line->movementUsd=$this->usdAmounts[$line->id]??null;
            $line->runningUsd=$this->usdBalances[$line->id]??null;
            $line->running=$a['opening']+(int)$line->delta;
            $line->debit=max(0,(int)$line->amount);
            $line->credit=max(0,-(int)$line->amount);
            $line->label=config('erp.types')[$line->type]??$line->type;
            yield $line;
        }
    }
    public function sections(int $page,bool $full):\Generator {
        $skip=$full?0:($page-1)*self::PAGE_SIZE;
        $remaining=$full?$this->slots:self::PAGE_SIZE;
        foreach ($this->accounts as $a) {
            if($remaining<1)break;
            $size=max(1,$a['count']);
            if($skip>=$size){$skip-=$size;continue;}
            $take=min($remaining,$size-$skip);
            $lines=iterator_to_array($this->lines($a,$skip,$take),false);
            $start=$lines?($lines[0]->running-(int)$lines[0]->amount):$a['opening'];
            $end=$lines?end($lines)->running:$start;
            $last=$skip+$take===$size;
            yield $a+compact('lines','skip','last','start','end');
            $remaining-=$take;$skip=0;
        }
    }
    public function export(string $slug){
        $f=$this->filters;
        return response()->streamDownload(function()use($slug,$f){
            $fp=fopen('php://output','w');
            fwrite($fp,"\xEF\xBB\xBF");
            $write=static function(array $row)use($fp){
                foreach($row as &$v) if(is_string($v) && !is_numeric($v) && preg_match('/^[\s\x{FEFF}]*[=+@-]/u',$v))$v="'".$v;
                fputcsv($fp,$row,',','"','');
            };
            $write(['الفرع','العملة','رقم الحساب','الحساب','التاريخ','المستند','الحركة','الطرف أو الخزنة','البيان','المستخدم','مدين','دائن','الرصيد','الجانب','المستند المرتبط','نطاق مراكز التكلفة','العملة الأصلية','المبلغ الأصلي الموقّع','المعامل','الحركة USD','الرصيد المتراكم USD']);
            $historical=CenterSystem::exists($this->db)?$this->db->table('cc_queue')->whereNotNull('doc')->pluck('rates','doc')->all():[];
            foreach($this->accounts as $a){
                $head=[$slug,$f['currency'],$a['code'],$a['node']['name']];
                $write([...$head,$f['from'],'','الرصيد السابق',$this->choices[$f['entity']]??'','','','','',Reports::money(abs($a['opening'])),self::side($a['opening']),'',$this->centerTitle,'','','','',$a['openUsd']===null?'':Reports::money($a['openUsd'])]);
                foreach($this->lines($a,0,$a['count']) as $l){
                    $rates=isset($historical[$l->doc])?CenterSystem::decode($historical[$l->doc]):[];
                    $rate=$l->rate??($f['currency']==='USD'?'1':($rates[$f['currency']]['rate']??''));
                    $usd=$l->movementUsd;
                    $write([...$head,$l->date,$l->doc,$l->label,$l->name,$l->memo,$l->actor,Reports::money($l->debit),Reports::money($l->credit),Reports::money(abs($l->running)),self::side($l->running),$l->original,$this->centerTitle,$l->unit??$f['currency'],Reports::money($l->native??$l->amount),$rate,$usd===null?'':Reports::money($usd),$l->runningUsd===null?'':Reports::money($l->runningUsd)]);
                }
                $write([...$head,$f['to'],'','إجمالي الفترة والرصيد الختامي',$this->choices[$f['entity']]??'','','',Reports::money($a['dr']),Reports::money($a['cr']),Reports::money(abs($a['closing'])),self::side($a['closing']),'',$this->centerTitle,'','','','',$a['closeUsd']===null?'':Reports::money($a['closeUsd'])]);
            }
            fclose($fp);
        },"$slug-general-ledger-".$f['currency'].'-'.$f['to'].'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
