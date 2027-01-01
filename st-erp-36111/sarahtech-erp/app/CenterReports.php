<?php
namespace App;
use Illuminate\Support\Facades\DB;
use Brick\Math\BigDecimal as Decimal;
use Brick\Math\RoundingMode as Round;

trait CenterReports
{
    public function statement($r){
        $f=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','center'=>'nullable|digits_between:1,9','gl'=>'nullable|digits_between:1,10','org'=>'nullable|string|regex:/^1[0-9]{0,9}$/D','all'=>'nullable|in:1','current'=>'nullable|in:1','record'=>'nullable|integer|min:1']);
        if(!empty($f['record'])){
            abort_unless($this->user->owner,403);
            $snapshot=$this->db->table('cc_reports')->find($f['record']);
            abort_unless($snapshot&&hash('sha256',$snapshot->body)===$snapshot->digest,404);
            return self::decode($snapshot->body);
        }
        $to=$f['to']??date('Y-m-d');$from=$f['from']??(substr($to,0,4).'-01-01');
        self::check($from<=$to,'راجع فترة المقارنة.');
        $org=$f['org']??null;
        $all=!empty($f['all'])||$org!==null;
        $center=$all?null:($f['center']??null);
        $orgTitle='';
        if($org){
            abort_unless($this->user->owner,403);
            $tree=new Organization;
            self::check(isset($tree->nodes[$org]),'راجع رمز المجموعة الإدارية.');
            $orgTitle=$tree->nodes[$org]->path;
        }
        abort_if(($all&&!$this->user->owner)||($center&&!isset($this->allowed[$center])),403);
        $branches=$all?DB::table('branches')->orderBy('slug')->get():[$this->branch];
        $details=$trial=$matrix=$ratesUsed=$blocks=$sums=$units=$names=$unresolved=[];
        $expenseTotal=$debit=$credit=0;
        foreach($branches as $b){
            if($org&&$org!=='1'&&empty($tree->members[$org][$b->slug]))continue;
            $db=$all?Branches::open($b->slug):$this->db;
            $cards=$all?self::cardsFor($db):$this->allowed;
            if(!$cards||!self::exists($db)){
                $blocks[]=$b->name.' · لم يكتمل التجهيز';continue;
            }
            if($org){
                $subset=array_intersect_key($cards,array_flip($tree->members[$org][$b->slug]??[]));
                if($org==='1'&&count($cards)!==count($subset))$blocks[]=$b->name.' · بطاقات خارج الهيكل لم تدخل الإجمالي · '.(count($cards)-count($subset));
                $cards=$subset;
                if(!$cards)continue;
            }
            $queue=$db->table('cc_queue')->whereNotNull('doc')->where('status','posted')->get()->keyBy('doc');
            $entries=$db->query()->fromSub(FxLines::native($db),'e')->join('documents as d','d.id','=','e.doc')->leftJoin('entities as n','n.id','=','e.entity')->where('d.date','<=',$to)
            ->orderBy('d.date')->orderBy('e.id')->get(['e.*','d.date','e.iso as currency','n.kind','n.name']);
            foreach($entries as $e){
                $ticket=$queue[$e->doc]??null;
                if(!$ticket){$unresolved[$b->slug.'/'.$e->doc]=1;continue;}
                $id=$ticket->center;
                if(!isset($cards[$id])||(!$all&&$center&&$center!=$id))continue;
                $card=$cards[$id];$unit=$e->currency;$key=$b->slug.'/'.$id;
                $name=$b->name.' · '.$card['name'];$names[$key]=$name;
                $index=$b->slug.'/'.$e->doc;
                $fx=$ratesUsed[$index]??=empty($f['current'])?self::decode($ticket->rates):self::rates($db,$id,$card,$e->date);
                $code=$this->chart->code($e->account,$e->kind);
                $caption=$code.' · '.$this->chart->nodes[$code]['name'];
                $local=$card['local'];
                if(!isset($fx[$unit],$fx[$local])){$blocks[$index]="معامل مفقود · $name #$e->doc";continue;}
                $usd=self::convert($e->amount,$fx,$unit);
                $prior=$e->date<$from;
                $trial[$code]??=[$caption,0,0,0,0];
                $trial[$code][$prior?1:($usd>0?2:3)]+=$prior?$usd:abs($usd);
                $trial[$code][4]+=$usd;
                if($prior)continue;
                if($usd>0)$debit+=$usd;else $credit-=$usd;
                $other=[];
                foreach($card['units'] as $u)if($u!=='USD'&&$u!==$local){
                    $units[$u]=$u;
                    if(isset($fx[$u]))$other[$u]=self::convert($e->amount,$fx,$unit,$u);
                    else $blocks[$index.$u]="معامل $u غير متاح · $name #$e->doc";
                }
                $lc=self::convert($e->amount,$fx,$unit,$local);
                if(empty($f['gl'])||str_starts_with($code,$f['gl']))$details[]=[$name,$e->date,$e->doc,$caption,$e->name,$e->amount,$unit,$fx[$unit]['rate'],$lc,$local,$other,$usd];
                if(substr($code,0,1)==='5'&&!str_starts_with($code,'51')){
                    $matrix[$caption][$key]=($matrix[$caption][$key]??0)+$usd;
                    $sums[$key]=($sums[$key]??0)+$usd;
                    $expenseTotal+=$usd;
                }
            }
        }
        if($org&&empty($tree->members[$org]))$blocks[]='لم تُربط أي ورشة بهذه المجموعة.';
        if($unresolved)$blocks[]='مستندات تاريخية دون ربط ومعامل موثّق · '.count($unresolved).' · لم تدخل الإجماليات';
        if($debit!==$credit)$blocks[]='فرق في ميزان المراجعة';
        ksort($trial);ksort($matrix);
        return compact('orgTitle','from','to','all','center','f','names','details','trial','matrix','sums','ratesUsed','units','blocks','expenseTotal','debit','credit','unresolved');
    }
    public function signReport($r){
        abort_unless($this->user->owner&&!$r->filled('record'),403);
        $v=$r->validate(['digest'=>'required|string|size:64','reason'=>'required|string|max:200']);
        $result=$this->statement($r);
        self::check(!$result['blocks']&&$result['debit']===$result['credit']&&$result['ratesUsed']&&hash_equals($v['digest'],hash('sha256',self::json($result))),'راجع اكتمال المعاملات وأعد استخراج التقرير.');
        $body=self::json($result+['reason'=>$v['reason']]);
        $id=$this->db->table('cc_reports')->insertGetId(['actor'=>$this->user->login,'body'=>$body,'digest'=>hash('sha256',$body)]);
        return redirect("$this->base/valuation_usd?record=$id")->with('ok','حُفظ إصدار مستقل بالمعاملات المستخدمة.');
    }
    public function transfers(){
        $rows=[];
        foreach(DB::table('branches')->where('active',1)->get() as $b){
            $db=Branches::open($b->slug);
            if(!self::exists($db))continue;
            foreach($db->table('cc_queue')->where('kind','send')->where('status','posted')->get() as $send){
                [$to,$id]=explode('/',$send->peer);
                if(!(($to===$this->slug&&isset($this->allowed[$id]))||($b->slug===$this->slug&&isset($this->allowed[$send->center]))))continue;
                $dest=Branches::open($to);
                $source=$b->slug.'/'.$send->center;
                $received=self::exists($dest)?$dest->table('cc_queue')->where('origin',$source.'/'.$send->ref)->where('center',$id)->first():null;
                $a=self::decode($send->body);
                $bdy=$received?self::decode($received->body):[];
                $amount=fn($row,$body)=>self::convert(Ledger::cents($body['amount']),self::decode($row->rates),$body['currency']);
                $sent=$amount($send,$a);
                $actual=$received?$amount($received,$bdy):null;
                $state=!$received?'بانتظار تأكيد الاستلام':($received->status==='pending'?'استلام مؤكد بانتظار المراجعة':($sent===$actual&&($a['qty']??0)==($bdy['qty']??0)?'مطابق':'فرق يحتاج مراجعة'));
                $rows[]=compact('source','send','a','received','sent','actual','state','id','to','bdy');
            }
        }
        return $rows;
    }

    private ?array $docRates=null;
    public function inDollars($doc,$amount,$unit){
        if($unit==='USD'||!$amount)return (int)$amount;
        if(!self::exists($this->db))return null;
        $this->docRates??=$this->db->table('cc_queue')->whereNotNull('doc')->pluck('rates','doc')->all();
        if(!isset($this->docRates[$doc]))return null;
        $rates=self::decode($this->docRates[$doc]);
        return isset($rates[$unit])?self::convert((int)$amount,$rates,$unit):null;
    }
    public function netUSD($params){
        $unit=$params['currency'];$to=$params['to'];$cc=$params['center']??'';
        $balances=[];
        $rows=LocalBooks::entries($this->db,$cc)->join('documents as d','d.id','=','e.doc')->leftJoin('entities as n','n.id','=','e.entity')
           ->where('d.currency',$unit)->where('d.date','<=',$to)->get(['e.doc','e.account','e.amount','n.kind']);
        foreach($rows as $line){
            $code=$this->chart->code($line->account,$line->kind);
            $usd=$this->inDollars($line->doc,$line->amount,$unit);
            while($code!==''){
                if(!array_key_exists($code,$balances))$balances[$code]=0;
                $balances[$code]=($usd===null||$balances[$code]===null)?null:$balances[$code]+$usd;
                $code=$this->chart->nodes[$code]['parent'];
            }
        }
        return $balances;
    }
    public function enrich(&$extra,$page,$f){
        if(!in_array($page,['cash','journal','documents','dues','accounts']))return;
        $totals=[];$names=[];
        if($page==='accounts'){
            $movements=$this->db->query()->fromSub(FxLines::native($this->db),'e')->join('documents as d','d.id','=','e.doc')->join('entities as n','n.id','=','e.entity')
             ->where(fn($q)=>$q->whereIn('e.account',['party','cash','cc:110401','cc:110406'])->orWhere('e.account','like','cash:%'))->where('d.date','<=',$f['to']??'9999-12-31')
             ->get(['e.amount','e.doc','n.name','n.kind','e.iso as currency']);
            foreach($movements as $line){
                $key=self::json([$line->name,config('erp.kinds')[$line->kind],$line->currency]);
                $v=$this->inDollars($line->doc,$line->amount,$line->currency);
                if(!array_key_exists($key,$totals))$totals[$key]=0;
                $totals[$key]=($v===null||$totals[$key]===null)?null:$totals[$key]+$v;
            }
        }else $names=$this->db->table('cc_queue')->whereNotNull('doc')->get(['doc','created','center'])->keyBy('doc');
        if($page!=='accounts')array_push($extra['headers'],'المركز','تاريخ تسجيل الحركة UTC');
        $extra['headers'][]='التقييم USD';
        foreach($extra['rows'] as &$row){
            if($page==='accounts')$usd=$totals[self::json(array_slice($row,0,3))]??null;
            else{
                [$amount,$unit]=match($page){
                    'documents'=>[$row[4],$row[6]],'dues'=>[$row[4],$row[5]],default=>[$row[5]!=='0.00'?$row[5]:$row[6],$row[7]]};
                $usd=$this->inDollars($row[0],Ledger::cents($amount),$unit);
                $row[]=$this->allowed[$names[$row[0]]->center??'']['name']??'—';
                $row[]=$names[$row[0]]->created??'—';
            }
            $row[]=$usd===null?'—':Reports::money($usd);
        }
    }
}
