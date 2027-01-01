<?php
namespace App;

use Brick\Math\BigDecimal as Dec;
use Brick\Math\RoundingMode as Round;
use Illuminate\Database\Connection;
use Carbon\CarbonImmutable as Day;

// Reports are derived from immutable postings plus a separate, versioned set of inputs.
final class Financials
{
    public const PNL=['serviceCost'=>'تكلفة الخدمات المقدمة','nrv'=>'انخفاض المخزون وعكسه','creditLoss'=>'خسائر الائتمان','invest'=>'إيراد استثماري','interest'=>'تكلفة التمويل','currentTax'=>'ضريبة جارية','futureTax'=>'ضريبة مؤجلة','sales'=>'المبيعات','discount'=>'الخصم الممنوح','cost'=>'تكلفة البضاعة المباعة','other'=>'إيرادات أخرى','expense'=>'مصروفات التشغيل والتمويل','depr'=>'إهلاك الأصول','fx'=>'صافي فروق الصرف'];
    public const MONEY=['cash'=>'الخزائن','ar'=>'العملاء والمناديب','ap'=>'الموردون','interAR'=>'مستحق من المجموعة','interAP'=>'مستحق للمجموعة'];
    public const ASSETS=['cash'=>'النقدية','ar'=>'الذمم المدينة','ecl'=>'مخصص خسائر الائتمان','advances'=>'أرصدة الموردين المدينة','interAR'=>'مستحق من المجموعة','otherCurrent'=>'أصول متداولة أخرى',
        'inv'=>'المخزون بالتكلفة','reserve'=>'انخفاض المخزون','investments'=>'استثمارات طويلة الأجل','intangible'=>'صافي الأصول غير الملموسة','longAsset'=>'أصول أخرى غير متداولة','taxAsset'=>'أصول ضريبية مؤجلة','leaseAsset'=>'أصول حق الاستخدام','leaseAcc'=>'مجمع إهلاك حق الاستخدام','fixed'=>'التكلفة الإجمالية للأصول الثابتة','accum'=>'يخصم مجمع الإهلاك'];
    public const FUND=['ap'=>'ذمم الموردين','deposits'=>'أرصدة العملاء الدائنة','interAP'=>'مستحق للمجموعة','otherDue'=>'مستحقات ودائنون آخرون','taxDue'=>'ضرائب مستحقة','loans'=>'قروض متداولة','leaseDue'=>'التزامات إيجار متداولة','deferred'=>'إيرادات مقدمة',
        'longLoans'=>'قروض غير متداولة','leaseLong'=>'التزامات إيجار غير متداولة','deferredTax'=>'التزامات ضريبية مؤجلة','provisions'=>'مخصصات','draw'=>'مسحوبات وتوزيعات','oci'=>'احتياطي الدخل الشامل الآخر','capital'=>'حقوق الملكية ومقابل الأرصدة الافتتاحية','prior'=>'نتيجة الفترات السابقة','result'=>'نتيجة الفترة','boundary'=>'نتائج خارج نطاق السيطرة بانتظار تسوية الاستثمار','translation'=>'احتياطي ترجمة العملات'];
    public const FLOW=['start'=>'النقدية في بداية الفترة','initial'=>'أرصدة تأسيس خلال الفترة','operating'=>'صافي التشغيل','investing'=>'صافي الاستثمار','financing'=>'صافي التمويل','scope'=>'نقدية دخول وخروج المنشآت من النطاق','effect'=>'أثر العملة على النقدية','end'=>'النقدية في نهاية الفترة'];

    public array $facts,$inventory=[],$assets=[],$fx=[],$moves=[],$adjustments=[];
    public array $b=[],$p=[],$flow=[],$usdP=[],$usdFlow=[],$foreign=[],$historic=[];
    public int $returnVariance=0,$originalPurchases=0,$originalExpenses=0,$capitalized=0,$usdEquity=0;
    public string $currency;
    public array $lossRows=[];
    private array $unlinkedEquipment=[];
    public int $lossBefore=0,$lossEnd=0,$openingReserve=0,$writeDown=0,$reversal=0,$soldReserve=0,$assetAdditions=0;
    public bool $historyAvailable=false;
    public array $reviewFlags=[];
    private ?Chart $reportChart=null;
    private function mapped(string $code):?string{
        $chart=$this->reportChart??=new Chart;
        // An existing custom account may occupy a later template code.
        if(isset(ClosingBook::MAP[$code]) && empty($chart->nodes[$code]['system'])){
            return match(substr($code,0,2)){
                '42'=>'other','55'=>'expense',default=>null
            };
        }
        return ClosingBook::bucket($code);
    }
    private function reserveChange(int $change,string $date):void{
        if($date<$this->from)$this->openingReserve+=$change;
        elseif($change>0)$this->writeDown+=$change;
        else $this->reversal-=$change;
        $this->pnl('nrv',-$change,$date);
    }
    public array $advisories=[],$checks=[],$gross=[],$manual=[],$movements=['capital'=>0,'draw'=>0,'oci'=>0];
    private array $byParty=[],$measure=[],$usdReserves=['draw'=>0,'oci'=>0];
    private array $alloc=[],$assetDocs=[],$costs=[],$raw=[];
    private int $translatedProfit=0;
    private bool $group;
    private function __construct(private Connection $db,private object $branch,private string $from,private string $to,bool $group){
        $this->group=$group;
        $this->currency=$branch->currency;
        $this->facts=FinData::data($db);
        if(CenterSystem::exists($db))$this->tickets=$db->table('cc_queue')->whereNotNull('doc')->get(['doc','rates','center'])->keyBy('doc')->all();
        $this->p=array_fill_keys(array_keys(self::PNL),0);$this->usdP=$this->p;
        $this->flow=array_fill_keys(array_keys(self::FLOW),0);$this->usdFlow=$this->flow;
        $this->b=array_fill_keys(array_keys(self::ASSETS+self::FUND),0);
        $this->foreign=$this->historic=array_fill_keys(array_keys(self::MONEY),0);
    }
    public static function build(Connection $db,object $branch,string $from,string $to,bool $group=false):self{
        return $db->transaction(function()use($db,$branch,$from,$to,$group){
            $x=new self($db,$branch,$from,$to,$group);
            $x->run();
            return $x;
        });
    }
    // Validate a stock reversal inside its posting transaction. Only purchases need a price translation.
    public static function validateStock(Connection $db,object $branch):void{
        $x=new self($db,$branch,'','9999-12-31',false);
        foreach($x->facts['nrv']??[] as $m)$x->measure[$m['date']][]=$m;
        ksort($x->measure);
        $db->table('documents as d')->leftJoin('documents as o','o.id','=','d.original')
            ->whereExists(fn($q)=>$q->from('stock as s')->whereColumn('s.doc','d.id'))
            ->select('d.*','o.type as source')->orderBy('d.date')->orderBy('d.id')
            ->chunk(300,function($docs)use($db,$x){
                $ids=$docs->pluck('id')->all();
                $stock=$db->table('stock')->whereIn('doc',$ids)->orderBy('id')->get()->groupBy('doc');
                $lines=$db->table('lines')->whereIn('doc',$ids)->orderBy('id')->get()->groupBy('doc');
                foreach($docs as $d){
                    $x->setTicket($d->id);$x->measureBefore($d->date);
                    $type=$d->source??$d->type;
                    $reversed=in_array($d->type,['void','return'],true);
                    $v=$type==='purchase'?$x->local($reversed?-$d->total:$d->total,$d->currency,$d->date):0;
                    $x->stock($d,$type,$d->original??$d->id,$reversed,$stock[$d->id],$lines[$d->id]??[],$v);
                }
                $x->moves=[];
            });
        $x->measureBefore(null);
    }
    public static function ratio(int $x,int $n,int $d):int{
        return Dec::of($x)->multipliedBy($n)->dividedBy($d,0,Round::HalfUp)->toInt();
    }
    private function rate(string $date):string{
        if($this->currency==='USD')return '1';
        if($this->management&&$this->ticket){
            $fx=CenterSystem::decode($this->ticket->rates);
            if(isset($fx[$this->currency]))return $fx[$this->currency]['rate'];
        }
        $r=$this->facts['rate'][$date]['rate']??null;
        if(!$r&&$this->management&&$this->ccCards){
            $known=[];
            foreach($this->ccCards as $center=>$card)if($card['active']&&$date>=$card['start']){
                $rate=CenterSystem::rates($this->db,$center,$card,$date)[$this->currency]['rate']??null;
                if(!$rate){$known=[];break;}
                $known[(string)Dec::of($rate)->stripTrailingZeros()]=$rate;
            }
            if(count($known)===1)$r=reset($known);
        }
        FinData::require((bool)$r,"أدخل سعر الدولار مقابل {$this->currency} في $date.");
        return $r;
    }
    private array $tickets=[],$ccRates=[],$ccCards=[];
    private bool $management=false;
    private int $exchangeCashEffect=0;
    private array $grossUsd=[],$capitalUsd=['capital'=>0,'oci'=>0,'draw'=>0];
    // Separate display-only converter for schedules. Refuse ambiguous or missing prices.
    public static function displayUsd($db,$branch,$cutoff):\Closure{
        $context=new self($db,$branch,'',$cutoff,false);
        $context->management=true;
        $context->ccCards=CenterSystem::exists($db)?CenterSystem::cardsFor($db):[];
        $known=[];
        return static function(?int $amount,?string $date=null,?int $doc=null)use($context,$cutoff,&$known):string{
            if($amount===null)return '—';
            if($amount===0||$context->currency==='USD')return Reports::money($amount);
            $date??=$cutoff;
            try{
                $context->ticket=$doc?($context->tickets[$doc]??null):null;
                $key=$doc?'#'.$doc:$date;
                if(!array_key_exists($key,$known)){
                    $known[$key]=null;
                    $known[$key]=$context->rate($date);
                }
                if(!$known[$key])return '—';
                return Reports::money(Dec::of($amount)->dividedBy($known[$key],0,Round::HalfUp)->toInt());
            }catch(\Illuminate\Validation\ValidationException|\Brick\Math\Exception\MathException|\ArithmeticError $e){return '—';}
        };
    }
    public static function administrative($db,$branch,$from,$to):array{
        $x=new self($db,$branch,$from,$to,true);
        $x->management=true;
        $x->ccCards=CenterSystem::cardsFor($db);
        $x->run();
        ['b'=>$b,'p'=>$p,'f'=>$f]=$x->translated();
        $result=Statements::make($b,$p,$f,null);
        foreach(['operating','investing','financing'] as $bucket){
            $name=FinData::FLOWS[$bucket];
            $result['cashflows']["مقبوضات $name"]=$x->grossUsd[$bucket]['in']??0;
            $result['cashflows']["مدفوعات $name"]=$x->grossUsd[$bucket]['out']??0;
        }
        $m=$x->capitalUsd;
        $end=$result['position']['إجمالي حقوق الملكية'];
        $result['equity']+=['رأس المال والتأسيس أول الفترة'=>$b['capital']-$m['capital'],'المسحوبات والتوزيعات السابقة'=>$b['draw']-$m['draw'],
            'النتائج المتراكمة أول الفترة'=>$b['prior'],'الاحتياطي أول الفترة'=>$b['oci']-$m['oci'],
            'رصيد أول الفترة'=>$b['capital']+$b['prior']+$b['oci']+$b['draw']-array_sum($m),
            'حركة رأس المال وأرصدة التأسيس'=>$m['capital'],'توزيعات ومسحوبات الفترة'=>$m['draw'],'الربح أو الخسارة'=>$b['result'],
            'حركة الدخل الشامل الآخر'=>$m['oci'],'رأس المال والتأسيس آخر الفترة'=>$b['capital'],
            'رصيد المسحوبات والتوزيعات'=>$b['draw'],'نتائج متراكمة آخر الفترة'=>$b['prior']+$b['result'],
            'الاحتياطي آخر الفترة'=>$b['oci'],'احتياطي ترجمة العرض'=>$b['translation'],'حقوق الملكية آخر الفترة'=>$end];
        $result['comprehensive']['فائض إعادة التقييم بعد أثر الضريبة المسجل']=$m['oci'];
        $result['comprehensive']['إجمالي الدخل الشامل']=$b['result']+$m['oci'];
        $result['valuation']=['تكلفة المخزون قبل الانخفاض'=>$b['inv'],'انخفاض الرصيد'=>$b['reserve'],'قيمة المخزون في نهاية الفترة'=>$b['inv']+$b['reserve'],'تكلفة المبيعات خلال الفترة'=>-$p['cost']];
        $result['assets']=['تكلفة الأصول'=>$b['fixed'],'مجمع الإهلاك'=>-$b['accum'],'صافي القيمة الدفترية'=>$b['fixed']+$b['accum'],'إهلاك الفترة'=>-$p['depr']];
        $result['exchange']=['صافي ربح أو خسارة الصرف للفترة'=>$p['fx']];
        return $result;
    }
    private ?object $ticket=null;
    private function setTicket($id):void{
        $this->ticket=$this->tickets[$id]??null;
    }
    private function quote($center,$day,$unit){
        $rates=$this->ccRates[$center][$day]??=['USD'=>['rate'=>'1']];
        foreach([$unit,$this->currency] as $u){
            if(isset($rates[$u]))continue;
            $r=$this->db->table('cc_rates')->where(['center'=>$center,'unit'=>$u])->where('effective','<=',$day)->where('finish','>=',$day)->orderByDesc('id')->value('rate');
            FinData::require((bool)$r,"أكمل معامل $u للمركز $center بتاريخ $day.");
            $rates[$u]=['rate'=>$r];
        }
        return $this->ccRates[$center][$day]=$rates;
    }
    private function local(int $amt,string $cur,string $day):int{
        if(!$amt || $cur===$this->currency)return $amt;
        if(str_contains($cur,'/')){
            [$unit,$center]=explode('/',$cur);
            return CenterSystem::convert($amt,$this->quote($center,$day,$unit),$unit,$this->currency);
        }
        if($this->ticket)return CenterSystem::convert($amt,CenterSystem::decode($this->ticket->rates),$cur,$this->currency);
        FinData::require($cur==='USD',"عملة لا تطابق إعدادات الفرع في $day.");
        return Dec::of($amt)->multipliedBy($this->rate($day))->toScale(0,Round::HalfUp)->toInt();
    }
    private function usd(int $amount,string $date):int{
        if(!$amount)return 0;
        return Dec::of($amount)->dividedBy($this->rate($date),0,Round::HalfUp)->toInt();
    }
    private function pnl(string $key,int $amount,string $date):void{
        if(!$amount)return;
        // Positive sign is an increase in income, negative sign an expense.
        if($date<$this->from){$this->b['prior']+=$amount;}
        else $this->p[$key]+=$amount;
        if($this->group){
            $translated=$this->usd($amount,$date);
            if($date<$this->from)$this->translatedProfit+=$translated;
            else $this->usdP[$key]+=$translated;
        }
    }
    private function capital(int $n,string $date):void{
        $this->b['capital']+=$n;
        if($date>=$this->from)$this->movements['capital']+=$n;
        if($this->group)$this->usdEquity+=$this->usd($n,$date);
        if($this->management&&$date>=$this->from)$this->capitalUsd['capital']+=$this->usd($n,$date);
    }
    private function monetary(string $key,int $n,int $orig,string $currency):void{
        $this->b[$key] += ($key==='interAP'?-$n:$n);
        if($currency!==$this->currency){
            if($this->ticket)$key.=':'.$currency.'/'.$this->ticket->center;
            $this->foreign[$key]=($this->foreign[$key]??0)+$orig;
            $this->historic[$key]=($this->historic[$key]??0)+$n;
        }
    }
    private function revalue(string $date,bool $opening):int{
        $diff=0;
        foreach($this->foreign as $key=>$amount){
            [$bucket,$quote]=array_pad(explode(':',$key,2),2,'USD');
            $closing=$this->local($amount,$quote,$date);
            $delta=$closing-$this->historic[$key];
            $this->fx[$key][$opening?'before':'after']=[$amount,$this->historic[$key],$closing,$delta];
            if(!$opening)$this->b[$bucket] += ($bucket==='interAP'?-$delta:$delta);
            $diff+=$delta;
        }
        return $diff;
    }
    // Lifetime rates are owner estimates, effective from their measurement date.
    private function creditAllowance(string $day,bool $opening):int{
        $rates=[];$balances=[];$loss=0;$missing=0;
        foreach($this->facts['loss']??[] as $m){
            $id=$m['party'];
            if($m['date']<=$day && $m['date']>($rates[$id]['date']??''))$rates[$id]=$m;
        }
        foreach($this->byParty['ar']??[] as $cur=>$rows)foreach($rows as $id=>$n){
            if($n>0)$balances[$id]=($balances[$id]??0)+$this->local($n,$cur,$day);
        }
        foreach($balances as $id=>$amount){
            $r=$rates[$id]??null;
            $allowance=$r?self::ratio($amount,$r['bp'],10000):null;
            if(!$r || $r['date']!==$day)$missing++;
            $loss+=$allowance??0;
            if(!$opening)$this->lossRows[$id]=[$amount,$r['bp']??null,$allowance,$r['date']??null];
        }
        if($opening && $missing)$this->advisories[count($this->checks)]=true;
        if($missing)$this->checks[]="راجع نسب خسائر الائتمان في $day لعدد $missing من الأطراف. استُخدم آخر تقدير متاح، ولم يُحتسب مخصص لمن لا يملك تقديرًا.";
        return $loss;
    }
    private function cashFx($stage){
        $value=0;
        foreach($this->fx as $key=>$item)if(explode(':',$key)[0]==='cash')$value+=$item[$stage][3]??0;
        return $value;
    }
    private function opening():int{
        if(!$this->from)return 0;
        $yesterday=Day::parse($this->from)->subDay()->toDateString();
        $before=$this->revalue($yesterday,true);
        $this->lossBefore=$this->creditAllowance($yesterday,true);
        $this->pnl('creditLoss',-$this->lossBefore,$yesterday);
        $this->flow['start']=$this->b['cash']+$this->cashFx('before');
        if($this->group){
            $this->usdFlow['start']=$this->usd($this->flow['start'],$yesterday);
            $this->translatedProfit+=$this->usd($before,$yesterday);
        }
        return $before;
    }
    // Apply end-of-day estimates in date order after same-day movements.
    private function measureBefore(?string $date):void{
        while($this->measure){
            $day=array_key_first($this->measure);
            if($date!==null && $day>=$date)break;
            foreach($this->measure[$day] as $m){
                $key=$m['item'].'/'.$m['store'];
                $row=$this->inventory[$key]??null;
                if(!$row || $row['qty']===0)continue;
                $amount=max(0,$row['value']-self::ratio($m['unit'],$row['qty'],1));
                $this->reserveChange($amount-$row['reserve'],$day);
                $this->inventory[$key]['reserve']=$amount;
                $this->inventory[$key]['measured']=$day;
            }
            unset($this->measure[$day]);
        }
    }
    private function entriesForReporting():void{
        foreach($this->facts['adjust']??[] as $ref=>$a){
            $date=$a['date'];if($date>$this->to)continue;
            FinData::require(array_sum($a['lines'])===0 && count($a['lines'])>=2,"راجع توازن قيد التسوية $ref.");
            foreach($a['lines'] as $gl=>$amt){
                $this->historyAvailable=true;
                $bucket=$this->mapped((string)$gl);
                FinData::require($bucket!==null,"لا يوجد تصنيف للحساب $gl في القيد $ref.");
                $this->manual[$gl]??=[0,0,0];
                $this->manual[$gl][$date<$this->from?0:($amt>0?1:2)]+=$date<$this->from?$amt:abs($amt);
                if(isset(self::PNL[$bucket]))$this->pnl($bucket,-$amt,$date);
                elseif($bucket==='capital')$this->capital(-$amt,$date);
                else{
                    $this->b[$bucket]+=isset(self::ASSETS[$bucket])?$amt:-$amt;
                    if(isset($this->usdReserves[$bucket])){
                        if($date>=$this->from)$this->movements[$bucket]-=$amt;
                        if($this->group)$this->usdReserves[$bucket]-=$this->usd($amt,$date);
                        if($this->management&&$date>=$this->from)$this->capitalUsd[$bucket]-=$this->usd($amt,$date);
                    }
                }
            }
        }
        ksort($this->manual,SORT_STRING);
        if($this->b['ecl']>0 || -$this->b['ecl']>$this->b['ar'])$this->checks[]='راجع مخصص خسائر الائتمان مقارنة بإجمالي الذمم المدينة.';
    }
    private function run():void{
        $db=$this->db;
        foreach($this->facts['asset']??[] as $code=>$a)if($a['doc'])$this->assetDocs[$a['doc']]=$code;
        foreach($this->facts['nrv']??[] as $m)if($m['date']<=$this->to)$this->measure[$m['date']][]=$m;
        ksort($this->measure);
        $opened=false;$priorFX=0;
        $last=(int)$db->table('documents')->max('id');
        $db->table('documents')->where('id','<=',$last)->where('date','<=',$this->to)->orderBy('date')->orderBy('id')->chunk(300,function($docs)use(&$opened,&$priorFX,$db){
            $ids=$docs->pluck('id')->all();
            foreach(['entries','stock','lines'] as $table)$data[$table]=$db->table($table)->whereIn('doc',$ids)->orderBy('id')->get()->groupBy('doc');
            $native=FxLines::exists($db)?$db->table('cc_entry_fx as f')->join('entries as e','e.id','=','f.entry_id')
                ->whereIn('e.doc',$ids)->get(['f.*'])->keyBy('entry_id')->all():[];
            foreach($docs as $d){
                $this->measureBefore($d->date);
                if(!$opened && $d->date>=$this->from){$priorFX=$this->opening();$opened=true;}
                $this->historyAvailable=true;
                $this->setTicket($d->id);
                $this->record($d,$data['entries'][$d->id]??[],$data['stock'][$d->id]??[],$data['lines'][$d->id]??[],$native);
                $this->ticket=null;
            }
        });
        $this->measureBefore(null);
        if(!$opened)$priorFX=$this->opening();
        $this->b['prior']+=$priorFX;
        $totalFX=$this->revalue($this->to,false);
        $this->pnl('fx',$totalFX-$priorFX,$this->to);
        $this->depreciate();
        if($this->unlinkedEquipment)$this->checks[]='راجع أذونات شراء الأصول غير المرتبطة بسجل الإهلاك · '.implode('، ',array_keys($this->unlinkedEquipment));
        $this->b['inv']=array_sum(array_column($this->inventory,'value'));
        $this->b['ap']=-$this->b['ap'];
        foreach($this->byParty as $key=>$positions)foreach($positions as $cur=>$parties)foreach($parties as $amount){
            if($key==='ar' && $amount<0){
                $advance=-$this->local($amount,$cur,$this->to);
                if($cur!==$this->currency)$this->reviewFlags['foreignAdvances']=true;
                $this->b['ar']+=$advance;$this->b['deposits']+=$advance;
            }elseif($key==='ap' && $amount>0){
                $advance=$this->local($amount,$cur,$this->to);
                if($cur!==$this->currency)$this->reviewFlags['foreignAdvances']=true;
                $this->b['advances']+=$advance;$this->b['ap']+=$advance;
            }
        }
        $this->b['reserve']=-array_sum(array_column($this->inventory,'reserve'));
        FinData::require($this->openingReserve+$this->writeDown-$this->reversal-$this->soldReserve===-$this->b['reserve'],'حركة انخفاض المخزون لا تتطابق مع رصيد الإقفال.');
        $missing=0;
        foreach($this->inventory as $row)if($row['qty'] && ($row['measured']??'')!==$this->to)++$missing;
        if($missing)$this->checks[]="عدد أرصدة الأصناف والمخازن التي تحتاج مراجعة صافي القيمة القابلة للتحقق في تاريخ التقرير هو $missing.";
        $loss=$this->creditAllowance($this->to,false);
        $this->lossEnd=$loss;
        $this->b['ecl']=-$loss;
        $this->pnl('creditLoss',$this->lossBefore-$loss,$this->to);
        $this->entriesForReporting();
        $this->b['result']=array_sum($this->p);
        $this->flow['end']=$this->b['cash'];
        $this->flow['effect']=$this->exchangeCashEffect+$this->cashFx('after')-($this->cashFx('before')??0);
        self::checkTotals($this->b,$this->flow);
        foreach(FinData::FLOWS as $key=>$name){
            FinData::require(array_sum($this->gross[$key]??[])===$this->flow[$key],"راجع إجمالي المقبوضات والمدفوعات في $name.");
        }
        FinData::require(array_sum(array_column($this->assets,'cum'))===-$this->b['accum'] && array_sum(array_column($this->assets,'period'))===-$this->p['depr'],'إهلاك السجل غير مطابق للقوائم.');
        $this->adjustments=['من تكلفة المباع · فروق مرتجعات الشراء'=>-$this->returnVariance,'تغير انخفاض المخزون عبر النتيجة'=>$this->p['nrv'],'أثر خسائر الائتمان'=>$this->p['creditLoss'],'مشتريات الفترة المنقولة للمخزون'=>$this->originalPurchases,'تكلفة المبيعات المعترف بها'=>-$this->p['cost'],
            'مصروفات الفترة قبل الرسملة'=>$this->originalExpenses,'مصروفات أُعيد تصنيفها كأصول'=>$this->capitalized,'إهلاك الفترة'=>-$this->p['depr'],'فرق العملة للفترة'=>$this->p['fx']];
    }
    private function record(object $d,$entries,$stock,$lines,$native=[]):void{
        $id=$d->id;$date=$d->date;$in=$date>=$this->from;
        $reverse=in_array($d->type,['return','void'],true);
        $origin=$reverse?$d->original:$id;
        if($reverse)FinData::require(isset($this->raw[$origin]),"المستند #$id بلا أصل متاح.");
        $type=$reverse?$this->raw[$origin]['type']:$d->type;
        $this->raw[$id]=['type'=>$type];
        $stockOnly=in_array($type,['stock','transfer'],true);
        $shipment=in_array($type,['send','receive'])&&count($stock);
        $hasGoods=$shipment||$stockOnly||in_array($type,['sale','purchase','rep'],true);
        FinData::require($hasGoods===(count($stock)>0) && $hasGoods===(count($lines)>0) && ($stockOnly?count($entries)===0:count($entries)>=2),"مستند ناقص أو غير مطابق #$id.");
        $invoice=$hasGoods&&!$stockOnly&&!$shipment;
        $gross=0;$billed=0;
        if($invoice){
            $total=0;
            foreach($lines as $l)$total+=$l->price*$l->units;
            FinData::require($total===$d->total && $total>0,"إجمالي البنود لا يطابق الفاتورة #$id.");
        }
        $cash=0;$cashBase=0;$feeBase=0;$feeUsd=0;$sum=0;$translated=0;$purchase=0;
        $asset=isset($this->assetDocs[$origin]);
        $category=$asset?'investing':($this->facts['class'][$origin]['category']??($type==='deposit'?'initial':'operating'));
        foreach($entries as $e){
            $key=explode(':',$e->account,2)[0];
            $balance=(int)$e->amount;
            $original=$native[$e->id]->native??$balance;
            $iso=$native[$e->id]->unit??$d->currency;
            $v=$this->local($original,$iso,$date);
            if($balance>0)$gross+=$balance;
            if($key===($type==='purchase'?'purchases':'sales'))$billed+=$balance;
            $sum+=$balance;$translated+=$v;
            switch($key){
                case 'cc':
                    $gl=explode(':',$e->account)[1];
                    if($gl==='110301'&&$shipment)break;
                    if(in_array($type,['cash_transfer','send','receive'],true)&&$gl==='5501'){
                        $feeBase+=$v;
                        $feeUsd+=$balance;
                    }
                    $bucket=match($gl){
                        '110103','110302','110406'=>'otherCurrent',
                        '120101','120102','120103','120104','120105'=>'fixed',
                        default=>$this->mapped($gl)
                    };
                    FinData::require($bucket!==null,"راجع تصنيف الحساب $gl.");
                    if(in_array($bucket,['interAR','interAP'],true) && !$shipment){
                        // A cash advance is a monetary receivable/payable. Retain signed foreign amounts for FX.
                        $this->monetary($bucket,$v,$original,$iso);
                        if(in_array($type,['send','receive'],true) && !isset($this->facts['class'][$origin])){
                            $category=$type==='send'?'investing':'financing';
                            if($in)$this->checks[]="اعتمد تصنيف التحويل البيني #$origin في مدخلات التقارير. عُرض مؤقتًا كسلفة نقدية. راجع غرض التحويل.";
                        }
                    }elseif(isset(self::PNL[$bucket]))$this->pnl($bucket,-$v,$date);
                    elseif($bucket==='capital')$this->capital(-$v,$date);
                    else{
                        $this->b[$bucket]+=isset(self::ASSETS[$bucket])?$v:-$v;
                        if($bucket==='fixed'){
                            $category='investing';
                            if($type==='payment'){
                                if($in)$this->assetAdditions+=$v;
                                if($reverse){
                                    FinData::require(!$asset,"ألغِ ربط الأصل بالإذن المعكوس #$origin أولًا.");
                                    unset($this->unlinkedEquipment[$origin],$this->costs[$origin]);
                                }else{
                                    $this->costs[$origin]=$v;
                                    if(!$asset)$this->unlinkedEquipment[$origin]=true;
                                }
                            }
                        }
                        if(isset($this->usdReserves[$bucket])){
                            if($in)$this->movements[$bucket]-=$v;
                            if($this->group)$this->usdReserves[$bucket]-=$this->usd($v,$date);
                        if($this->management&&$date>=$this->from)$this->capitalUsd[$bucket]-=$this->usd($v,$date);
                        }
                    }
                    break;
                case 'cash':
                    $this->monetary('cash',$v,$original,$iso);$cash+=$balance;$cashBase+=$v;break;
                case 'party':
                    $kind=$this->alloc[$e->entity]??=$this->db->table('entities')->where('id',$e->entity)->value('kind');
                    FinData::require(in_array($kind,['customer','rep','supplier'],true),"طرف غير صحيح للمستند #$id.");
                    $k=$kind==='supplier'?'ap':'ar';
                    $unit=$this->ticket&&$this->currency!==$iso?$iso.'/'.$this->ticket->center:$iso;
                    $this->byParty[$k][$unit][$e->entity]=($this->byParty[$k][$unit][$e->entity]??0)+$original;
                    $this->monetary($k,$v,$original,$iso);break;
                case 'opening':$this->capital(-$v,$date);break;
                case 'purchases':$purchase+=$v;if($in)$this->originalPurchases+=$v;break;
                case 'sales':case 'discount':case 'income':
                    $categoryCode=explode(':',$e->account,2)[1]??null;
                    $line=$key==='income'?($categoryCode?($this->mapped($categoryCode)??'other'):'other'):$key;
                    FinData::require(in_array($line,['sales','discount','invest','fx','other'],true),"راجع تصنيف الإيراد #$id.");
                    $this->pnl($line,-$v,$date);break;
                case 'expense':
                    if($in)$this->originalExpenses+=$v;
                    if($asset){
                        FinData::require(!$reverse,"المصروف #$origin معكوس. صحح ربط الأصل أولًا.");
                        $this->b['fixed']+=$v;$this->costs[$origin]=$v;
                        if($in)$this->assetAdditions+=$v;
                        if($in)$this->capitalized+=$v;
                    }else{
                        $expenseCode=explode(':',$e->account,2)[1]??null;
                        $line=$expenseCode?($this->mapped($expenseCode)??'expense'):'expense';
                        FinData::require(in_array($line,['expense','interest'],true),"راجع تصنيف المصروف #$id.");
                        $this->pnl($line,-$v,$date);
                    }
                    break;
                default:FinData::require(false,"لا يوجد تصنيف للحركة #$id.");
            }
        }
        if(!$sum&&$translated&&$d->currency==='USD'&&in_array($type,['manual','cash_transfer','send','receive'],true)&&$this->ticket){
            $this->pnl('fx',$translated,$date);
            $this->advisories[count($this->checks)]=true;
            $this->checks[]="فرق تحويل إلى العملة الوظيفية #$id · ".Reports::money($translated)." $this->currency";
            $translated=0;
        }
        FinData::require(!$sum && !$translated,"المستند #$id غير متوازن.");
        FinData::require($gross===($d->total+($invoice?$d->paid:0)),"قيمة القيد لا تطابق المستند #$id.");
        if($invoice){
            $sign=($type==='purchase'?-1:1)*($reverse?-1:1);
            FinData::require($billed===-$sign*$d->total && $cash===$sign*$d->paid,"راجع الحساب والتحصيل في الفاتورة #$id.");
        }
        if($in&&$type==='cash_transfer'&&$d->currency==='USD'&&$this->ticket){
            // The principal stays in cash. Only the separate fee enters cash flows.
            $this->exchangeCashEffect+=$cashBase+$feeBase;
            $cashBase=-$feeBase;
            $cash=-$feeUsd;
        }
        if($in&&$feeBase&&in_array($type,['send','receive'],true)){
            // Split the actual bank cash into principal and bank charges exactly once.
            $this->flow['operating']-=$feeBase;
            $this->gross['operating']['out']=($this->gross['operating']['out']??0)-$feeBase;
            if($this->group)$this->usdFlow['operating']-=$feeUsd;
            $this->grossUsd['operating']['out']=($this->grossUsd['operating']['out']??0)-$feeUsd;
            $cashBase+=$feeBase;
            $cash+=$feeUsd;
        }
        if($in && ($cash||$cashBase)){
            if(!$asset && !isset($this->facts['class'][$origin]) && in_array($type,['income','expense','receipt','payment','deposit','manual'],true)){
                $this->reviewFlags['uncategorized']=($this->reviewFlags['uncategorized']??0)+1;
            }
            $this->flow[$category]+=$cashBase;
            $sign=$cashBase>0?'in':'out';
            $this->gross[$category][$sign]=($this->gross[$category][$sign]??0)+$cashBase;
            if($this->group){
                $converted=$d->currency==='USD'?$cash:$this->usd($cashBase,$date);
                $this->usdFlow[$category]+=$converted;
                $this->grossUsd[$category][$sign]=($this->grossUsd[$category][$sign]??0)+$converted;
            }
        }
        if(count($stock))$this->stock($d,$type,$origin,$reverse,$stock,$lines,$purchase);
    }

    private function stock(object $doc,string $type,int $origin,bool $reverse,$stock,$lines,int $purchase):void{
        $id=$doc->id;$date=$doc->date;
        $mult=$type==='transfer'?2:1;
        FinData::require(count($lines)*$mult===count($stock),"عدد بنود المخزون غير مطابق في #$id.");
        $cumulative=0;$assigned=0;$added=0;$historical=0;
        foreach($lines as $i=>$line){
            $s=$stock[$i*$mult];
            $item=$s->item;$units=(int)$line->units;$store=$s->store;
            FinData::require($units>0 && $line->item===$item && abs($s->qty)===$units,"راجع بند الصنف في #$id.");
            $direction=(in_array($type,['purchase','stock','receive'],true)?1:-1)*($reverse?-1:1);
            FinData::require($s->qty===$direction*$units,"راجع اتجاه حركة المخزون #$id.");
            $key="$item/$store";
            $a=$this->inventory[$key]??['qty'=>0,'value'=>0,'reserve'=>0,'item'=>$item,'store'=>$store];
            $variance=0;
            if($reverse){
                $part=-$this->raw[$origin]['values'][$i];
                $historical+=$part;
                if($type==='purchase' && $a['qty']>=$units && ($a['value']+$part<0 || $a['qty']===$units)){
                    // Keep the supplier credit at invoice cost and separate the inventory shortfall.
                    $carrying=-self::ratio($a['value'],$units,$a['qty']);
                    $variance=$carrying-$part;
                    $part=$carrying;
                    $this->pnl('cost',$variance,$date);
                    if($date>=$this->from && $variance){
                        $this->returnVariance+=$variance;
                        $this->advisories[count($this->checks)]=true;
                        $this->checks[]="راجع فرق تكلفة مرتجع الشراء #$id المحمّل على تكلفة المباع · ".Reports::money(-$variance);
                    }
                }
            }elseif($type==='purchase'){
                $cumulative+=$line->price*$units;
                $converted=$this->local($cumulative,$doc->currency,$date);
                $part=$converted-$assigned;$assigned=$converted;
            }elseif($type==='receive'){
                $part=(int)$doc->total;
            }elseif($type==='stock'){
                $unit=$this->facts['stock'][$line->id]['unit']??0;
                FinData::require($unit>0,"حدّد تكلفة إدخال المخزون #$id للبند {$line->id} في إعدادات التقارير.");
                $part=self::ratio($unit,$units,1);
            }else{
                FinData::require($a['qty']>=$units,"مخزون سالب قبل #$id للصنف $item بالمخزن $store. يتعذر حساب المتوسط.");
                $part=-self::ratio($a['value'],$units,$a['qty']);
            }
            $released=0;
            if($reverse)$released=-$this->raw[$origin]['released'][$i];
            elseif($s->qty<0)$released=self::ratio($a['reserve'],$units,$a['qty']);
            $this->raw[$id]['released'][$i]=$released;
            if($type==='send')FinData::require($released===0&&-$part===$doc->total,"راجع صافي تكلفة البضاعة المرسلة #$id. التكلفة بالمتوسط ".Reports::money(-$part));
            $a['reserve']-=$released;
            $this->raw[$id]['values'][$i]=$part;
            $a['qty']+=$s->qty;$a['value']+=$part;
            $this->inventory[$key]=$a;
            $affected=[$key];$added+=$part;
            if($mult===2){
                $out=$stock[$i*2+1];$other="$item/$out->store";
                FinData::require($other!==$key && $out->item===$item && $out->qty===-$s->qty,"تحويل غير متطابق #$id.");
                $this->inventory[$other]??=['qty'=>0,'value'=>0,'reserve'=>0,'item'=>$item,'store'=>$out->store];
                $this->inventory[$other]['qty']+=$out->qty;
                $this->inventory[$other]['reserve']+=$released;
                $this->inventory[$other]['value']-=$part;$affected[]=$other;
            }
            foreach($affected as $k){
                $inv=$this->inventory[$k];
                FinData::require($inv['qty']>=0 && $inv['value']>=0,"كمية أو قيمة سالبة بعد #$id للصنف $item. راجع المخزون والمرتجعات.");
                FinData::require($inv['reserve']>=0,"راجع تقييم التحويل المعكوس #$id.");
                $excess=$inv['reserve']-($inv['qty']?$inv['value']:0);
                if($excess>0){
                    $this->reserveChange(-$excess,$date);$this->inventory[$k]['reserve']-=$excess;
                }
                if(!$inv['qty'] && $inv['value']){
                    $this->pnl('cost',-$inv['value'],$date);
                    $this->inventory[$k]['value']=0;
                }
            }
            if(in_array($type,['sale','rep'],true)){
                if($date<$this->from)$this->openingReserve-=$released;
                else $this->soldReserve+=$released;
                $this->pnl('cost',$part+$released,$date);
            }
            if($type==='stock')$this->capital($part,$date);
            if($date>=$this->from && !$this->group)$this->moves[]=[$date,$id,$doc->type,$item,$store,$s->qty,$part,in_array($type,['sale','rep'],true)?-$part-$released:-$variance,$mult===2?$out->store:null];
        }
        if($reverse && $type==='purchase')$added=$historical;
        if($type==='purchase' && $added!==$purchase){
            FinData::require($reverse && $doc->currency!==$this->currency,"قيمة فاتورة الشراء #$id لا تطابق المخزون.");
            $this->pnl('fx',$added-$purchase,$date);
        }
    }
    private function depreciate():void{
        foreach($this->facts['asset']??[] as $code=>$a){
            if($a['date']>$this->to)continue;
            if($a['doc']){
                FinData::require(isset($this->costs[$a['doc']]),"المستند المرتبط بالأصل $code غير متاح.");
                $cost=$this->costs[$a['doc']];
            }else{
                $this->historyAvailable=true;
                $cost=$a['cost'];if($a['date']>=$this->from)$this->assetAdditions+=$cost;
                $this->capital($cost,$a['date']);$this->b['fixed']+=$cost;
            }
            FinData::require($cost>0 && $a['residual']<=$cost,"راجع قيمة الأصل والخردة $code.");
            $base=$cost-$a['residual'];$cum=0;$period=0;$months=0;
            $first=Day::parse($a['date'])->startOfMonth();
            for($j=1;$j<=$a['months'];$j++){
                $day=$first->addMonths($j-1)->endOfMonth()->toDateString();
                if($day>$this->to)break;
                $next=self::ratio($base,$j,$a['months']);$charge=$next-$cum;$cum=$next;
                $this->pnl('depr',-$charge,$day);
                if($day>=$this->from)$period+=$charge;
                $months=$j;
            }
            $this->b['accum']-=$cum;
            $this->assets[$code]=['cost'=>$cost,'cum'=>$cum,'monthsUsed'=>$months,'period'=>$period,'book'=>$cost-$cum]+$a;
        }
    }
    public static function checkTotals(array $b,array $flow):void{
        $assets=array_sum(array_intersect_key($b,self::ASSETS));
        $fund=array_sum(array_intersect_key($b,self::FUND));
        FinData::require($assets===$fund,'تعذرت مطابقة المركز المالي. أُوقف عرض النتائج.');
        FinData::require(array_sum($flow)===2*$flow['end'] && $flow['end']===$b['cash'],'تعذرت مطابقة الخزائن مع قائمة التدفقات.');
    }
    public function translated():array{
        $b=$this->b;$p=$this->usdP;$f=$this->usdFlow;
        foreach($b as $key=>$val)if(!in_array($key,['translation','capital','prior','result','draw','oci'],true))$b[$key]=$this->usd($val,$this->to);
        foreach($this->usdReserves as $key=>$v)$b[$key]=$v;
        $b['capital']=$this->usdEquity;$b['prior']=$this->translatedProfit;$b['result']=array_sum($p);
        $b['translation']=array_sum(array_intersect_key($b,self::ASSETS))-array_sum(array_intersect_key($b,self::FUND));
        $f['end']=$b['cash'];$f['effect']=2*$f['end']-array_sum($f);
        self::checkTotals($b,$f);
        return compact('b','p','f');
    }
}
