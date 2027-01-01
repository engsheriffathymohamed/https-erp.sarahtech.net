<?php
namespace App;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait CenterJournal
{
    public function options($t){
        $codes=match($t){
            'receipt','payment','opening'=>['110201','110202','210101'],
            'stock','transfer'=>['110301'],
            'deposit','cash_transfer'=>['110101','110102'],
            'return','void'=>['original'],
            'manual'=>array_diff(array_keys(ClosingBook::accounts()),['110401','5202']),
            'send'=>['110502','110501','110103','110302'],
            'receive'=>['210401','210402','110103','110302'],
            default=>[]
        };
        $out=$this->chart->options($t);
        if(in_array($t,['receipt','payment'])){
            $out+=$this->chart->options($t==='payment'?'expense':'income');
            $codes=array_merge($codes,['110401','110406','110102','120101','120102','120103','120104','120105']);
        }
        if(in_array($t,['deposit','cash_transfer','receipt','payment'],true)){
            foreach($this->chart->nodes as $n){
                $fund=Chart::fund($n['code']);
                if(!$fund||$n['group']||!$n['active']||$n['archive'])continue;
                if($fund==='bank'||in_array($t,['deposit','cash_transfer'],true))$out[$n['code']]=$n['name'];
            }
        }
        foreach($codes as $k){
            if($k==='original')$out[$k]='حسب المستند الأصلي';
            elseif(!empty($this->chart->nodes[$k]['active'])&&!$this->chart->nodes[$k]['group'])$out[$k]=$this->chart->nodes[$k]['name'];
        }
        return $out;
    }
    public static function kindFor($gl):?string{
        if(Chart::fund((string)$gl)==='bank')return 'bank';
        return match((string)$gl){
            '110201'=>'customer','110202'=>'rep','210101'=>'supplier','110401','110406','5202'=>'employee','110102'=>'bank',
            '120101','120102','120103','120104','120105'=>'asset',default=>null
        };
    }
    private function account($id,$code){
        self::check(in_array((string)$code,$this->cards[$id]['accounts'],true)&&!empty($this->chart->nodes[$code]['active'])&&!$this->chart->nodes[$code]['archive']&&!$this->chart->nodes[$code]['group'],"الحساب $code غير متاح للمركز.");
    }
    private function belongs($id,$entity,$kind=null){
        self::check(is_numeric($entity)&&($this->links[$entity]??null)===$id,'اختر بيانات مرتبطة بالمركز نفسه.');
        $e=$this->db->table('entities')->find($entity);
        self::check($e&&(!$kind||in_array($e->kind,(array)$kind)),'نوع السجل لا يطابق الحساب.');
        return $e;
    }
    public function destinations(){
        $out=[];
        foreach(DB::table('branches')->where('active',1)->get() as $b){
            $db=Branches::open($b->slug);
            if(!self::exists($db)||!$db->table('cc_state')->value('enabled'))continue;
            foreach(self::cardsFor($db) as $id=>$c)if($c['active'])$out[$b->slug.'/'.$id]=$b->name.' · '.$c['name'];
        }
        return $out;
    }
    private function peer($d){
        $dest=$d['peer']??'';
        self::check(isset($this->destinations()[$dest])&&$dest!==$this->slug.'/'.$d['center'],'اختر المركز المقابل.');
        [$s,$c]=explode('/',$dest);
        $internal=$s===$this->slug;
        $goods=$d['medium']==='goods';
        self::check($internal?($d['gl']===($goods?'110302':'110103')):!in_array($d['gl'],['110103','110302']),'استخدم حساب الطريق للتحويل الداخلي، وجاري الطرف بين المنشآت.');
        if($d['type']==='receive'){
            $src=Branches::open($s)->table('cc_queue')->where(['center'=>$c,'ref'=>$d['ref'],'kind'=>'send','status'=>'posted','peer'=>$this->slug.'/'.$d['center']])->first();
            self::check($src&&$src->day<=$d['date'],'لا يوجد إرسال مرحّل مطابق للمرجع والمركز والتاريخ.');
            $p=self::decode($src->body);
            self::check($p['medium']===$d['medium'],'طبيعة الاستلام لا تطابق الإرسال.');
            if($goods)self::check($p['sku']===$d['sku'],'مرجع الصنف غير مطابق.');
        }
    }
    private function prepareDocument(array $d):array{
        $id=$d['center'];$t=$d['type'];$gl=$d['gl'];$day=$d['date'];
        $card=$this->allowed[$id]??null;
        self::check($card&&$card['active']&&$day>=$card['start']&&(!$this->branch->closed||$day>$this->branch->closed),'راجع حالة المركز وتاريخ البدء والفترة المفتوحة.');
        self::check(isset($this->options($t)[$gl]),'راجع نوع المستند والحساب.');
        if($gl!=='original')$this->account($id,$gl);
        if($t==='manual')self::check(!in_array($gl,['110401','5202'])&&!in_array($d['counter']??'', ['110401','5202']),'استخدم إذن النقدية عند وجود موظف أو راتب.');
        $reverse=in_array($t,['void','return']);
        $db=$this->db;
        if(!empty($d['original'])){
            $source=$db->table('documents')->find($d['original']);
            $src=$db->table('cc_queue')->where('doc',$d['original'])->first();
            self::check($source&&($src?$src->center===$id:($this->legacyCenter($source)===$id)),'المستند الأصلي غير مرتبط بالمركز. راجع التبعية.');
            if($reverse){
                self::check(!in_array($source->type,['send','receive']),'سجّل تحويلًا معاكسًا بمرجع جديد لتصحيح التحويل.');
                $d['currency']=$source->currency;
            }
        }
        $org=new Organization;
        self::check(isset($org->linked[$this->slug][$id]),'اربط بطاقة المركز بالهيكل الإداري من شاشة بطاقات المراكز قبل الترحيل.');
        $wallets=FxLines::wallets($this);
        $selected=null;
        if(!$reverse)foreach(['cash','other','party'] as $field){
            if(empty($d[$field]))continue;
            $e=$this->belongs($id,$d[$field]);
            if(!in_array($e->kind,['cash','bank'],true))continue;
            $wallet=$wallets[$e->id]??null;
            self::check($wallet,'عرّف عملة واحدة للعهدة وحساب الترحيل في بطاقات المراكز. افصل العهدة التاريخية متعددة العملات.');
            if($field==='other'&&$t==='cash_transfer')continue;
            self::check(!$selected||$selected===$wallet[0],'استخدم تحويل خزنة عند اختلاف العملتين.');
            $selected=$wallet[0];
        }
        if($selected){
            self::check(empty($d['currency'])||$d['currency']===$selected,'العملة لا تطابق الخزينة.');
            $d['currency']=$selected;
        }
        $unit=$d['currency']??'';
        self::check(in_array($unit,$card['units'],true),'العملة غير مفعلة.');
        $rates=self::rates($db,$id,$card,$day);
        if($reverse&&isset($src))$rates=self::decode($src->rates);
        foreach(array_unique([$unit,$card['local']]) as $u)self::check(isset($rates[$u]),"أدخل معامل $u للفترة قبل الحفظ.");
        if(($this->duties[$id]??'')==='store'&&in_array($t,['send','receive']))self::check(($d['medium']??'')==='goods','هذه الصلاحية للمخزن فقط.');
        if(($this->duties[$id]??'')==='cash')self::check(($d['medium']??'')!=='goods','هذه الصلاحية للخزينة فقط.');
        foreach(['cash','other','store','dest','party'] as $k)if(!empty($d[$k]))$this->belongs($id,$d[$k]);
        foreach($d['lines']??[] as $row)$this->belongs($id,$row['item']??0,'item');
        $x=['center'=>$id,'day'=>$day,'unit'=>$unit,'rates'=>$rates];
        $kind=self::kindFor($gl);
        if($this->chart->options($t))$d['gl_code']=$gl;
        if($t==='discount')$this->belongs($id,$d['party']??0,['customer','rep']);
        if($t==='manual'){
            self::check(!empty($d['counter']),'اختر الحساب الدائن.');
            $this->account($id,$d['counter']);
            self::check(isset($this->options('manual')[$d['counter']])&&$d['counter']!==$gl,'راجع الحساب الدائن.');
            $x['pair']=[['cc:'.$gl,null],['cc:'.$d['counter'],null]];
            if(!empty($d['counter_unit'])||!empty($d['extra'])||!empty($d['counter_amount'])){
                self::check(!empty($d['counter_unit'])&&!empty($d['counter_amount']),'أدخل العملة والمبلغ للدائن.');
                $parts=[
                    ['gl'=>$gl,'unit'=>$unit,'amount'=>$d['amount']??null,'side'=>'debit'],
                    ['gl'=>$d['counter'],'unit'=>$d['counter_unit']??null,'amount'=>$d['counter_amount']??null,'side'=>'credit'],
                    ...($d['extra']??[])
                ];
                $manual=$this->options('manual');
                foreach($parts as $part){
                    $this->account($id,$part['gl']);
                    self::check(isset($manual[$part['gl']])&&in_array($part['unit'],$card['units'],true),'اختر حسابًا وعملة متاحة لكل سطر.');
                    $v=Ledger::cents($part['amount'])*($part['side']==='credit'?-1:1);
                    $x['mixed'][]=FxLines::line('cc:'.$part['gl'],null,$v,$part['unit'],$rates);
                }
                if(count(array_unique(array_column($parts,'unit')))===1){
                    self::check(array_sum(array_column($x['mixed'],'native'))===0,'القيد غير متوازن بالعملة الأصلية.');
                    $x['oneUnit']=true;
                    foreach($x['mixed'] as $idx=>$part)$x['mixed'][$idx]['amount']=$part['native'];
                }
            }
        }elseif(in_array($t,['send','receive'])){
            self::check(!empty($d['medium']),'اختر طبيعة التحويل.');
            $this->peer($d);
            $k=match($d['medium']){'goods'=>'store','custody'=>'employee',default=>['cash','bank']};
            $e=$this->belongs($id,$d['cash']??0,$k);
            $key=match($e->kind){'bank'=>'cash:110102','cash'=>'cash','employee'=>'cc:110406','store'=>'cc:110301'};
            if($d['medium']==='goods'){
                $item=$this->belongs($id,$d['item']??0,'item');
                self::check(!empty($d['sku'])&&!empty($d['qty'])&&$unit===$card['local'],'أدخل مرجع الصنف والكمية والتكلفة الإجمالية بالعملة المحلية.');
                $x['goods']=[$item->id,$e->id,(int)$d['qty']];
            }
            $pair=[['cc:'.$gl,null],[$key,$e->id]];
            $x['pair']=$t==='send'?$pair:array_reverse($pair);
        }elseif(in_array($t,['deposit','cash_transfer'])){
            $e=$this->belongs($id,$d['cash']??0,Chart::fund($gl)==='bank'?'bank':'cash');
            $a=[$e->kind==='bank'?'cash:110102':'cash',$e->id];
            if($t==='deposit')$x['pair']=[$a,['opening',null]];
            else{
                $b=$this->belongs($id,$d['other']??0,['bank','cash']);
                self::check($b->id!==$e->id,'اختر حسابين مختلفين.');
                $x['pair']=[[$b->kind==='bank'?'cash:110102':'cash',$b->id],$a];
                $target=$wallets[$b->id][0];
                if($target!==$unit)$x['mixed']=FxLines::exchange($this,$d,$x,$target);
                else self::check(empty($d['received'])&&empty($d['fee']),'لعملة واحدة أدخل مبلغًا واحدًا وسجّل العمولة بإذن منفصل.');
            }
        }elseif(in_array($t,['payment','receipt','opening'])){
            if(in_array($kind,['customer','rep','supplier']))$this->belongs($id,$d['party']??0,$kind);
            else{
                self::check(empty($d['original']),'لا تربط هذا الحساب بفاتورة.');
                $cash=$this->belongs($id,$d['cash']??0,['cash','bank']);
                $entity=$kind?$this->belongs($id,$d['party']??0,$kind)->id:null;
                self::check($entity!==$cash->id,'اختر طرفين مختلفين.');
                $key=$kind==='bank'?'cash:110102':($kind&&$gl!=='5202'?'cc:'.$gl:Chart::posting($t==='payment'?'expense':'income',$gl));
                $pair=[[$cash->kind==='cash'?'cash':'cash:110102',$cash->id],[$key,$entity]];
                $x['pair']=$t==='payment'?array_reverse($pair):$pair;
            }
        }elseif($t==='expense'&&$gl==='5202'){
            $this->belongs($id,$d['party']??0,'employee');
            $x['employee']=(int)$d['party'];
        }
        if($gl==='5202')self::check(!empty($d['paymonth']),'اختر فترة الراتب.');
        if($kind==='asset')self::check(!empty($d['nature']),'حدد طبيعة حركة الأصل.');
        if(!$reverse&&!in_array($t,['stock','transfer'])){
            $d['split']=[$id=>'100'];$d['split_branch']=$this->slug;
        }
        if(isset($x['mixed'])&&empty($x['oneUnit'])){
            self::check(array_sum(array_column($x['mixed'],'amount'))===0,'مجموع المدين والدائن بالدولار غير متساوٍ.');
            $d['currency']=$x['unit']='USD';
        }
        return [$d,$x];
    }
    private function legacyCenter($doc){
        $db=$this->db;
        $ids=[$doc->party,...$db->table('entries')->where('doc',$doc->id)->pluck('entity'),...$db->table('stock')->where('doc',$doc->id)->pluck('store'),...$db->table('stock')->where('doc',$doc->id)->pluck('item')];
        $map=array_keys(LocalBooks::split($db,$doc->id));
        foreach(array_filter($ids) as $eid)$map[]=$this->links[$eid]??'';
        $map=array_unique(array_map('strval',$map));
        return count($map)===1?reset($map):null;
    }
    private function simulate(array $d,string $actor,bool $commit=false,?string $first=null){
        [$data,$x]=$this->prepareDocument($d);
        $db=$this->db;
        self::check(!$db->table('documents')->where('token',$d['token'])->exists(),'سبق الترحيل.');
        $level=$db->transactionLevel();
        $db->beginTransaction();
        try{
            $x['created']=$first;
            $doc=(new Ledger($db,$this->branch,$actor,$x))->post($data);
            $rows=[];$values=[];$persist=[];
            $originalFx=!empty($data['original'])&&in_array($d['type'],['void','return'])?array_values(FxLines::forDoc($db,$data['original'])):[];
            foreach($db->table('entries as e')->leftJoin('entities as n','n.id','=','e.entity')->where('e.doc',$doc)->orderBy('e.id')->get(['e.*','n.kind','n.name']) as $line){
                $code=$this->chart->code($line->account,$line->kind);
                $reversal=in_array($d['type'],['void','return'],true);
                if(!$reversal)$this->account($d['center'],$code);
                else self::check(!$this->chart->nodes[$code]['group'],'راجع الحساب الأصلي قبل العكس.');
                if($line->entity)$this->belongs($d['center'],$line->entity);
                $i=count($rows);
                $unit=$x['mixed'][$i]['unit']??$originalFx[$i]->unit??$x['unit'];
                $native=$x['mixed'][$i]['native']??(isset($originalFx[$i])?-$originalFx[$i]->native:$line->amount);
                $usd=self::convert($native,$x['rates'],$unit);
                self::check($x['unit']!=='USD'||$usd===$line->amount,'قيمة السطر بالدولار غير مطابقة.');
                $values[]=['unit'=>$unit,'native'=>$native,'rate'=>$x['rates'][$unit]['rate'],'usd'=>$usd];
                $persist[]=['entry_id'=>$line->id]+$values[$i];
                $rows[]=[(string)$code,$this->chart->nodes[$code]['name'],$line->name,$line->amount];
            }
            $stock=[];
            foreach($db->table('stock')->where('doc',$doc)->get() as $s){
                $stock[]=[$this->belongs($d['center'],$s->item,'item')->name,$this->belongs($d['center'],$s->store,'store')->name,$s->qty];
            }
            if($stock)$this->account($d['center'],'110301');
            self::check(($rows||$stock)&&array_sum(array_column($rows,3))===0,'القيد غير متوازن.');
            if(isset($x['goods']))Financials::validateStock($db,$this->branch);
            $preview=['rows'=>$rows,'stock'=>$stock,'currency'=>$x['unit'],'total'=>$db->table('documents')->where('id',$doc)->value('total')];
            self::check(array_sum(array_column($values,'usd'))===0,'القيد غير متوازن بالدولار.');
            $preview['values']=$values;
            if($commit){
                FxLines::record($db,$persist);
                $db->commit();
            }
            return [$preview,$x['rates'],$doc];
        }finally{if($db->transactionLevel()>$level)$db->rollBack($level);}
    }

    private function logTicket($id,$event,$data){
        $this->db->table('cc_events')->insert(['ticket'=>$id,'event'=>$event,'actor'=>$this->user->login,'details'=>self::json($data)]);
        $this->event($event,['ticket'=>$id]);
    }
    public function submit(Request $r){
        $d=$r->validate([
            'type'=>'required|string|in:'.implode(',',array_keys(config('erp.types'))),'center'=>'required|string|digits_between:1,9','gl'=>'required|string|max:10',
            'date'=>'required|date_format:Y-m-d|before_or_equal:today','currency'=>'nullable|string|size:3','token'=>'required|uuid','memo'=>'nullable|string|max:500',
            'ref'=>'required|string|max:75|regex:/^[\p{L}\p{N}][\p{L}\p{N} ._\/-]*$/u','arrived'=>'nullable|date_format:Y-m-d\TH:i','months'=>'nullable|integer|min:0|max:60',
            'original'=>'nullable|integer|min:1','lines'=>'nullable|array|max:100','lines.*'=>'array:item,units,price','lines.*.units'=>'required|integer','lines.*.item'=>'required|integer',
            'lines.*.price'=>'nullable|string|max:16','side'=>'nullable|in:credit,debit','amount'=>'nullable|string|max:16','paid'=>'nullable|string|max:16',
            'received'=>'nullable|string|max:16','fee'=>'nullable|string|max:16','counter_unit'=>'nullable|string|size:3','counter_amount'=>'nullable|string|max:16',
            'extra'=>'nullable|array|max:22','extra.*'=>'array:gl,unit,side,amount','extra.*.gl'=>'required|string|max:10',
            'extra.*.unit'=>'required|string|size:3','extra.*.side'=>'required|in:debit,credit','extra.*.amount'=>'required|string|max:16',
            'paymonth'=>'nullable|date_format:Y-m','nature'=>'nullable|string|max:150','counter'=>'nullable|string|max:10',
            'peer'=>'nullable|string|max:54','medium'=>'nullable|in:cash,custody,goods','qty'=>'nullable|integer|between:1,1000000','sku'=>'nullable|string|max:64',
            'item'=>'nullable|integer|min:1','cash'=>'nullable|integer|min:1','store'=>'nullable|integer|min:1','dest'=>'nullable|integer|min:1',
            'party'=>'nullable|integer|min:1','other'=>'nullable|integer|min:1','edit'=>'nullable|integer|min:1','version'=>'nullable|integer|min:1',
        ]);
        $t=$d['type'];$id=$d['center'];
        $db=$this->db;
        $old=null;
        if(!empty($d['edit'])){
            $old=$db->table('cc_queue')->find($d['edit']);
            self::check($old&&$old->status==='pending'&&$old->version===intval($d['version']??0)&&$old->kind===$t&&$old->center===$id&&$old->token===$d['token'],'تغيّر القيد. أعد فتحه من اليومية.');
            abort_unless($this->can($id,'review')||($old->author===$this->user->id&&$this->can($id,'enter',$t)),403);
        }else abort_unless($this->can($id,'enter',$t),403);
        if(in_array($t,['return','void']))abort_unless($this->role==='manager',403);
        if(!in_array($t,['return','void','discount','receipt','payment']))unset($d['original']);
        if(!in_array($t,['send','receive']))unset($d['peer'],$d['medium']);
        $d['ref']=mb_strtoupper(trim($d['ref']));
        $ref=($t==='receive'?'IN:':'').$d['ref'];
        if($t==='receive')self::check(!empty($d['peer']),'اختر المرسل.');
        $origin=$t==='receive'?$d['peer'].'/'.$d['ref']:null;
        self::check(!$db->table('cc_queue')->where('id','<>',$old->id??0)->where(fn($q)=>$q->where('token',$d['token'])->orWhere('ref',$ref))->exists(),'رقم المرجع أو الطلب مستخدم بالفعل.');
        [$preview,$rates]=$this->simulate($d,$old->actor??$this->user->login);
        if(empty($d['currency'])&&$t!=='cash_transfer')$d['currency']=$preview['currency'];
        $data=['body'=>self::json($d),'preview'=>self::json($preview),'rates'=>self::json($rates),'ref'=>$ref,'day'=>$d['date'],'peer'=>$d['peer']??null,'origin'=>$origin];
        $digest=hash('sha256',self::json($data));
        if($r->boolean('preview'))return response()->json(compact('preview','rates','digest'));
        self::check($r->input('digest')===$digest,'عاين القيد بالقيم الحالية قبل الحفظ.');
        return $this->enqueue($data,$old,$d);
    }
    private function enqueue($data,$old,$d){
        $db=$this->db;
        $id=$db->transaction(function()use($data,$db,$old,$d){
            if($old){
                $id=$old->id;
                $data+=['modified'=>gmdate('Y-m-d H:i:s'),'editor'=>$this->user->id,'version'=>$old->version+1];
                self::check($db->table('cc_queue')->where(['id'=>$id,'version'=>$old->version,'status'=>'pending'])->update($data)===1,'تغيّر القيد.');
            }else{
                $data+=['center'=>$d['center'],'token'=>$d['token'],'kind'=>$d['type'],'actor'=>$this->user->login,'author'=>$this->user->id];
                $id=$db->table('cc_queue')->insertGetId($data);
            }
            $this->logTicket($id,$old?'تعديل معلّق':'حفظ معلّق',$data);
            return $id;
        });
        $created=$db->table('cc_queue')->find($id)->created;
        return redirect("$this->base/journal?ticket=$id")->with('ok',"قيد J-$id معلّق · تاريخ تسجيل الحركة $created UTC · لم يُرحّل بعد.");
    }
    public function adjustment(Request $r){
        abort_unless($this->user->owner,403);
        $r->validate(['center'=>'required|string|digits_between:1,9']);
        $db=$this->db;
        $id=$r->input('center');
        $d=$r->only('center','book','rev','mode','date','code','source','memo','lines')+['type'=>'adjust','token'=>(string)Str::uuid()];
        $level=$db->transactionLevel();
        $db->beginTransaction();
        try{
            ClosingBook::input($r,$db,$this->branch,$this->user,$this->base);
            $fact=$db->table('fin_inputs')->orderByDesc('id')->first();
            $x=self::decode($fact->payload);
        }finally{$db->rollBack($level);}
        $c=$this->cards[$id]??null;
        self::check($c&&$c['active']&&$x['date']>=$c['start'],'اختر المركز وتاريخًا صالحًا.');
        $rows=[];
        foreach($x['lines'] as $gl=>$amt){
            $this->account($id,$gl);
            $rows[]=[$gl,$this->chart->nodes[$gl]['name'],null,$amt];
        }
        $rates=self::rates($db,$id,$c,$x['date']);
        self::check(isset($rates[$c['local']]),'معامل المركز غير متاح.');
        $converted=array_map(fn($line)=>self::convert($line[3],$rates,$c['local']),$rows);
        self::check(array_sum($converted)===0,'راجع تقريب أطراف التسوية بالدولار.');
        $ref='ADJ:'.$fact->ref;
        self::check(!$db->table('cc_queue')->where('ref',$ref)->exists(),'مرجع مكرر.');
        $data=['body'=>self::json($d),'preview'=>self::json(['rows'=>$rows,'stock'=>[],'currency'=>$c['local'],'total'=>array_sum(array_filter($x['lines'],fn($v)=>$v>0))]),'rates'=>self::json($rates),'ref'=>$ref,'day'=>$x['date']];
        return $this->enqueue($data,null,$d);
    }
    public function review(Request $r){
        $v=$r->validate(['ticket'=>'required|integer|min:1','version'=>'required|integer|min:1','why'=>'nullable|string|max:250']);
        $db=$this->db;
        if(!$r->boolean('cancel')&&!FxLines::exists($db)){
            $pending=$db->table('cc_queue')->find($v['ticket']);
            abort_unless($pending&&$this->can($pending->center,'review'),403);
            if($pending->status==='pending'&&!in_array($this->user->id,[$pending->author,$pending->editor],true)
                &&$pending->kind!=='adjust'&&!empty(self::decode($pending->preview)['rows'])){
                Organization::snapshot();
            }
        }
        return $db->transaction(function()use($db,$v,$r){
            $q=$db->table('cc_queue')->find($v['ticket']);
            abort_unless($q&&$this->can($q->center,'review'),403);
            self::check($q->status==='pending'&&$q->version===(int)$v['version'],'سبق الاعتماد أو تغيّر القيد. حدّث اليومية.');
            if($r->boolean('cancel')){
                self::check(!empty($v['why']),'اكتب سبب رد الحركة.');
                $db->table('cc_queue')->where('id',$q->id)->update(['status'=>'cancelled','origin'=>null,'ref'=>'CANCEL:'.$q->id]);
                $this->logTicket($q->id,'رد دون ترحيل',$v);
                return redirect("$this->base/journal")->with('ok','حُفظ الرد وسجل الحركة دون ترحيل.');
            }
            self::check(!in_array($this->user->id,[$q->author,$q->editor],true),'يلزم مراجع آخر غير المدخل وآخر معدّل.');
            $d=self::decode($q->body);
            $origin=DB::table('staff')->where('active',1)->find($q->author);
            $grant=$origin&&$origin->owner?'manager':DB::table('grants')->where(['branch'=>$this->slug,'staff_id'=>$q->author])->value('role');
            self::check($origin&&$grant&&$grant!=='viewer','راجع صلاحية مدخل القيد.');
            $src=new self(['db'=>$db,'branch'=>$this->branch,'user'=>$origin,'role'=>$grant,'slug'=>$this->slug,'base'=>$this->base]);
            self::check($src->can($q->center,'enter',$q->kind)&&(!in_array($q->kind,['return','void'])||$grant==='manager'),'لم تعد صلاحية الإدخال متاحة.');
            $src->boot();
            $doc=null;
            if($q->kind==='adjust'){
                $card=$this->allowed[$q->center];
                self::check($origin->owner&&$card['active']&&$q->day>=$card['start'],'راجع المركز.');
                $rates=self::rates($db,$q->center,$card,$q->day);
                $d['rev']=FinData::revision($db,$this->slug);
                ClosingBook::input(Request::create('/','POST',$d),$db,$this->branch,$origin,$this->base);
                $x=self::decode($db->table('fin_inputs')->orderByDesc('id')->value('payload'));
                $preview=self::decode($q->preview);
                self::check(array_sum(array_map(fn($line)=>self::convert($line[3],$rates,$card['local']),$preview['rows']))===0,'التسوية غير متوازنة بالدولار.');
                foreach($preview['rows'] as $row){
                    $this->account($q->center,$row[0]);
                    self::check(($x['lines'][$row[0]]??null)===$row[3],'تغيّرت التسوية.');
                }
            }else{
                [$preview,$rates,$doc]=$src->simulate($d,$q->actor,true,$q->created);
            }
            if(!isset(self::decode($q->preview)['values']))unset($preview['values']);
            self::check($q->preview===self::json($preview)&&$q->rates===self::json($rates),'تغيّرت الحسابات أو المعاملات. أعد المعاينة والحفظ قبل الاعتماد.');
            $approval=['status'=>'posted','reviewer'=>$this->user->id,'review_name'=>$this->user->login,'approved'=>gmdate('Y-m-d H:i:s'),'doc'=>$doc];
            self::check($db->table('cc_queue')->where(['id'=>$q->id,'version'=>$q->version,'status'=>'pending'])->update($approval)===1,'تعارض في المراجعة.');
            $this->logTicket($q->id,'تمت المراجعة',$approval);
            return redirect($doc?"$this->base/detail?id=$doc":"$this->base/closing")->with('ok',$doc?"تمت المراجعة وترحيل المستند #$doc.":'تمت المراجعة وتسجيل التسوية في سجل القوائم.');
        });
    }
}
