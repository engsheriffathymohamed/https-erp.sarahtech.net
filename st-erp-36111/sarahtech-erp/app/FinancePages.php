<?php
namespace App;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinancePages
{
    public const PAGES=['income_statement'=>'الأرباح والخسائر','position'=>'الميزانية العمومية','cashflows'=>'التدفقات النقدية','valuation'=>'تقييم المخزون وتكلفة المبيعات','assets'=>'الأصول والإهلاك','exchange'=>'فروق العملات','annual'=>'حزمة القوائم المقارنة','closing'=>'التسويات والإيضاحات','finsetup'=>'مدخلات التقارير','consolidated'=>'القوائم المجمعة'];
    public static function page(Request $r,array $ctx,array $titles,string $page){
        extract($ctx);
        $group=$page==='consolidated';
        if($group)abort_unless($user->owner,403);
        if($page==='finsetup')abort_unless($manage,403);
        $title=$titles[$page];
        try{
            $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
            $to=$v['to']??date('Y-m-d');$from=$v['from']??'';
            FinData::require($from<=$to,'تاريخ البداية يلي تاريخ النهاية.');
        }catch(ValidationException $e){
            return $r->boolean('export')?response('Invalid dates',422):redirect("$base/$page")->withErrors($e->errors());
        }
        $annual=$page==='annual';
        $available=true;$priorAvailable=true;$review=[];$prevChecks=[];$priorReview=[];$schedule=[];$oldSchedule=[];
        if($annual && !$from)$from=substr($to,0,4).'-01-01';
        $priorFrom=$priorTo=null;$previous=$notes=$oldNotes=$trialRows=[];
        if($annual){
            $priorFrom=\Carbon\CarbonImmutable::parse($from)->subYearNoOverflow()->toDateString();
            $priorTo=\Carbon\CarbonImmutable::parse($to)->subYearNoOverflow()->toDateString();
            if($priorTo>=$from)$priorTo=\Carbon\CarbonImmutable::parse($from)->subDay()->toDateString();
        }
        $period=compact('from','to');
        $usdAt=$group?null:Financials::displayUsd($db,$branch,$to);
        $ctx['usdAt']=$usdAt;
        $unit=$group?'USD':$branch->currency;
        $book=$group?'master':$slug;
        $conn=$group?DB::connection():$db;
        $rev=FinData::revision($conn,$book);
        $facts=FinData::data($conn);
        $audit=$manage && FinData::exists($conn)?$conn->table('fin_inputs')->orderByDesc('id')->limit(50)->get():[];
        $entities=$group?[]:$db->table('entities')->pluck('name','id')->all();
        $issues=[];$reports=[];$members=[];$manual=[];$rawLines=[];$days=[];$summary=[];
        $groupOpen=[];$nciProfit=0;$nciOther=0;$partial=false;$simple=true;
        $acc=[];$calc=null;
        $choices=$group?DB::table('branches')->orderBy('slug')->get()->keyBy('slug'):[$slug=>$branch];
        $scope=[];$scopeWarnings=[];$restrict=$group && $r->query('controlled')!=='0';
        if($group){
            $period['controlled']=(int)$restrict;
            $contributing=[];
            $ranges=ControlPeriods::ranges($facts['scope']??[],$to);
            foreach($facts['scope']??[] as $a){
                $key=$a['entity'];
                if($a['date']<=$to && ($scope[$key]['date']??'')<$a['date'])$scope[$key]=$a;
            }
            $parents=0;
            $eve=$from!==''?\Carbon\CarbonImmutable::parse($from)->subDay()->toDateString():'';
            if(!$restrict)$scopeWarnings[]='عرض إداري لكل المنشآت. قد يشمل منشآت غير خاضعة للسيطرة. لا يُستخدم كقوائم موحدة.';
            foreach($facts['scope']??[] as $a){
                if($a['date']>=$from && $a['date']<=$to && $a['status']==='controlled' && $a['share']!==10000)
                    $scopeWarnings[]=$a['entity'].' · راجع حصة غير المسيطرين من تاريخ '.$a['date'].' وأثر تغير الملكية خلال الفترة.';
            }
            foreach($choices as $key=>$br){
                $a=$scope[$key]??null;
                if(!$a){
                    $scopeWarnings[]=$br->name.' · لم يحدّد وضعها.';
                    if($restrict)$issues[$key]=$br->name.' · أكمل تصنيف المنشأة أولًا.';
                    continue;
                }
                if($a['status']==='parent')++$parents;
                foreach($ranges[$key]??[] as $span)if($span[1]>=$eve)$contributing[$key]=$br;
                if($a['status']==='controlled' && $a['share']!==10000)$scopeWarnings[]=$br->name.' · يلزم احتساب حقوق غير المسيطرين.';
                if($a['status']==='associate')$scopeWarnings[]=$br->name.' · راجع طريقة حقوق الملكية خارج الجمع السطري.';

            }
            if($restrict && $parents!==1)$issues['parent']='حدّد شركة أم واحدة في تاريخ التقرير.';
            if($restrict)foreach($facts['elim']??[] as $ref=>$e){
                if($e['date']<=$to && !ControlPeriods::eligible($ranges,$e,$to))$scopeWarnings[]="استبعاد $ref خارج النطاق المختار ولم يُطبّق.";
            }
        }
        if($page==='closing'){
            $chart=(new Chart)->nodes;
            $allowed=$user->owner?ClosingBook::accounts():[];
            $inventoryChoices=$db->table('entities')->whereIn('kind',['item','store','customer','rep'])->orderBy('name')->get()->groupBy('kind');
            return view('app',$ctx+compact('page','titles','title','group','period','from','to','unit','book','facts','rev','audit','entities','issues','summary','chart','allowed','inventoryChoices'));
        }
        if($page==='finsetup'){
            $rawLines=$db->table('lines as l')->join('documents as d','d.id','=','l.doc')->where('d.type','stock')->orderByDesc('d.date')
                ->select('d.date','l.doc','l.id','l.item','l.units')->get();
            $days=$db->table('documents')->where('currency','USD')->whereNotIn('type',['stock','transfer'])->distinct()->orderBy('date')->pluck('date')->all();
            $days=array_values(array_diff($days,array_keys($facts['rate']??[])));
        }else{
            foreach(($restrict?$contributing:$choices) as $key=>$br){
                try{
                    $source=$group?Branches::open($key):$db;
                    if($restrict){
                        $out=ControlPeriods::amounts($source,$br,$ranges[$key],$from,$to,$scopeWarnings);
                    }else{
                    if($annual){
                        [$calc,$prev]=$source->transaction(fn()=>[Financials::build($source,$br,$from,$to),Financials::build($source,$br,$priorFrom,$priorTo)]);
                        $previous=Statements::make($prev->b,$prev->p,$prev->flow,$prev);
                        $notes=Statements::notes($calc->facts,$to);
                        $oldNotes=Statements::notes($calc->facts,$priorTo);
                        $trialRows=Statements::adjustedTrial($calc);
                        Statements::adjustedTrial($prev);
                        $priorAvailable=$prev->historyAvailable;
                        $prevChecks=$prev->checks;
                        $priorReview=Statements::review($prev,$priorFrom,$priorTo);
                        $oldSchedule=Statements::movements($prev);
                        if(\Carbon\CarbonImmutable::parse($from)->diffInDays($to)!==\Carbon\CarbonImmutable::parse($priorFrom)->diffInDays($priorTo))
                            $prevChecks[]='تختلف مدة الفترتين. راجع قابلية المقارنة وسبب الاختلاف.';
                    }else $calc=Financials::build($source,$br,$from,$to,$group);
                    if($group)foreach($calc->checks as $warning)$scopeWarnings[]=$br->name.' · '.$warning;
                    $out=$group?$calc->translated():['b'=>$calc->b,'p'=>$calc->p,'f'=>$calc->flow];
                    }
                    if($group){
                        $op=array_fill_keys(array_keys(Financials::FUND),0);
                        $inOpening=$eve!=='' && (!$restrict||ControlPeriods::includes($ranges[$key]??[],$eve));
                        if($inOpening){
                            $op=Financials::build($source,$br,'',$eve,true)->translated()['b'];
                            foreach(Financials::FUND as $n=>$_)$groupOpen[$n]=($groupOpen[$n]??0)+$op[$n];
                        }
                        if($restrict){
                            $current=$scope[$key];
                            if(count($ranges[$key])!==1 || !ControlPeriods::includes($ranges[$key],$to) || ($from!==''&&!$inOpening)){
                                $simple=false;
                                $scopeWarnings[]=$br->name.' · تغير نطاق التجميع. افصل احتياطيات الدخول والخروج عن الدخل الشامل وراجع إعادة التصنيف قبل الاعتماد.';
                            }
                            if($current['status']==='controlled' && $current['share']!==10000){
                                $partial=true;
                                if(!is_int($current['share'])||$from===''||$current['date']>$from)$simple=false;
                                else{
                                    $minor=10000-$current['share'];
                                    $nciProfit+=Financials::ratio($out['b']['result'],$minor,10000);
                                    $nciOther+=Financials::ratio($out['b']['oci']+$out['b']['translation']-$op['oci']-$op['translation'],$minor,10000);
                                }
                            }
                        }
                    }
                    $members[$key]=[$br->name,$out['b']['result'],$out['b']['cash'],$out['b']['translation']];
                    foreach($out as $k=>$lines)foreach($lines as $n=>$value)$acc[$k][$n]=($acc[$k][$n]??0)+$value;
                }catch(ValidationException $e){
                    $issues[$key]=$br->name.' · '.array_values($e->errors())[0][0];
                }catch(\Brick\Math\Exception\MathException|\ArithmeticError|\TypeError $e){
                    report($e);$issues[$key]=$br->name.' · تعذر الحساب بأمان. راجع المبالغ والأسعار.';
                }
            }
            if(!$issues && $acc){
                ['b'=>$b,'p'=>$p,'f'=>$f]=$acc;
                if($group){
                    foreach($facts['elim']??[] as $ref=>$entry){
                        if($entry['date']>$to||($restrict&&!ControlPeriods::eligible($ranges,$entry,$to)))continue;
                        $exited=false;
                        if($restrict)foreach(['src','dst'] as $side){
                            foreach($ranges[$entry[$side]] as [$start,$end])if($start<=$entry['date'] && $entry['date']<=$end && $end<$to)$exited=true;
                        }
                        if($exited && $entry['date']<$from)continue;
                        if($exited)$scopeWarnings[]="راجع استبعاد $ref بعد الخروج. عُرض أثر الفترة دون إبقاء رصيد الجهة الخارجة.";
                        $manual[$ref]=$entry;
                        if($entry['date']<$from){
                            foreach(['debit'=>1,'credit'=>-1] as $leg=>$direction){
                                $a=$entry[$leg];
                                $k=$a==='capital'?'capital':(isset(Financials::PNL[$a])?'prior':null);
                                if($k)$groupOpen[$k]=($groupOpen[$k]??0)-$direction*$entry['amount'];
                            }
                        }
                        foreach(['debit'=>1,'credit'=>-1] as $side=>$sign){
                            $account=$entry[$side];$amt=$sign*$entry['amount'];
                            if(isset(FinData::TRANSFERS[$account])){
                                if($entry['date']>=$from)$f[$account]+=$amt;
                            }elseif(isset(Financials::PNL[$account])){
                                $b[$entry['date']<$from?'prior':'result']-=$amt;
                                if($entry['date']>=$from)$p[$account]-=$amt;
                            }elseif($exited)$b['boundary']-=$amt;
                            else $b[$account]+=isset(Financials::ASSETS[$account])?$amt:-$amt;
                        }
                    }
                    FinData::require(array_sum($p)===$b['result'],'راجع تسويات نتيجة المجموعة.');
                    Financials::checkTotals($b,$f);
                }
                $summary=Statements::make($b,$p,$f,$group?null:$calc,$groupOpen);
                if($group && $partial){
                    if($simple && !$manual){
                        $total=$summary['comprehensive']['إجمالي الدخل الشامل'];
                        $summary['comprehensive']+=['نتيجة الفترة للمالكين · تقديري'=>$b['result']-$nciProfit,'نتيجة الفترة لغير المسيطرين · تقديري'=>$nciProfit,'الدخل الشامل للمالكين · تقديري'=>$total-$nciProfit-$nciOther,'الدخل الشامل لغير المسيطرين · تقديري'=>$nciProfit+$nciOther];
                        $scopeWarnings[]='التوزيع التقديري يفترض حقوقًا نسبية مباشرة ومتساوية. راجع عقود الملكية وفروق الاستحواذ والحقوق الخاصة قبل الاعتماد.';
                    }else $scopeWarnings[]='تعذّر توزيع النتيجة تلقائيًا. حدّد بداية الفترة وراجع تغيّر السيطرة ونسب الملكية ونصيب كل طرف من الاستبعادات.';
                }
                if(!$group){
                    $available=$calc->historyAvailable;
                    $review=Statements::review($calc,$from,$to);
                    if($annual||in_array($page,['valuation','assets'],true)){
                        $schedule=Statements::movements($calc);
                        if(!$annual)$schedule=array_slice($schedule,$page==='valuation'?0:2,1,true);
                    }
                }
                if(!$group && !$annual){
                    $summary['valuation']=['تكلفة المخزون قبل الانخفاض'=>$b['inv'],'انخفاض الرصيد'=>$b['reserve'],'قيمة المخزون في نهاية الفترة'=>$b['inv']+$b['reserve'],'تكلفة المبيعات خلال الفترة'=>-$p['cost']];
                    $summary['assets']=['تكلفة الأصول'=>$b['fixed'],'مجمع الإهلاك'=>-$b['accum'],'صافي القيمة الدفترية'=>$b['fixed']+$b['accum'],'إهلاك الفترة'=>-$p['depr']];
                    $summary['exchange']=['صافي ربح أو خسارة الصرف للفترة'=>$p['fx']];
                    $summary=[$page=>$summary[$page]];
                }
            }
        }
        $dollar=$group||$unit==='USD'?$summary:[];$dollarError=null;
        $pastDollar=$unit==='USD'?$previous:[];
        if($annual&&$priorAvailable&&$previous&&$unit!=='USD'){
            try{$pastDollar=$db->transaction(fn()=>Financials::administrative($db,$branch,$priorFrom,$priorTo));}
            catch(ValidationException|\Brick\Math\Exception\MathException|\ArithmeticError $e){
                $dollarError='تعذّر تحويل فترة المقارنة. راجع الأسعار والبيانات.';
            }
        }
        $ctx['pastDollar']=$pastDollar;
        if(!$group&&$summary&&$branch->currency!=='USD'){
            try{$dollar=$db->transaction(fn()=>Financials::administrative($db,$branch,$from,$to));}
            catch(ValidationException $ex){$dollarError=array_values($ex->errors())[0][0];}
            catch(\Brick\Math\Exception\MathException|\ArithmeticError $ex){$dollarError='راجع معاملات الترجمة.';}
        }
        if($r->boolean('export') && $summary){
            return response()->streamDownload(function()use($dollarError,$pastDollar,$usdAt,$dollar,$summary,$titles,$group,$branch,$unit,$period,$members,$manual,$calc,$annual,$priorFrom,$priorTo,$previous,$notes,$oldNotes,$trialRows,$scopeWarnings,$restrict,$scope,$available,$priorAvailable,$review,$priorReview,$prevChecks,$schedule,$oldSchedule){
                $fh=fopen('php://output','w');fwrite($fh,"\xEF\xBB\xBF");
                $write=static function(array $values)use($fh){
                    $values=array_pad($values,8,'');
                    foreach($values as &$s)if(is_string($s)&& !is_numeric($s)&&preg_match('/^[\s\p{Cf}]*[=+@-]/u',$s))$s="'".$s;
                    fputcsv($fh,$values,',','"','');
                };
                $write(['الجهة','العملة','من','حتى','التقرير','البيان','المبلغ أو الإيضاح','USD']);
                $head=[$group?($restrict?'فترات السيطرة الفعلية · أولي':'جميع المنشآت · أولي'):$branch->name,$unit,$period['from']?:'بداية التسجيل',$period['to']];
                if(!empty($dollarError))$write([...$head,'سعر غير متاح','الدولار',$dollarError]);
                $write([...$head,'حالة التقرير','مسودة للمراجعة','لا تمثل إقرار امتثال للمعايير الدولية']);
                foreach($summary as $id=>$items)foreach($items as $label=>$amt)$write([...$head,$titles[$id]??Statements::HEAD[$id],$label,($available||!$annual)?Reports::money($amt):'غير متاح',($available||!$annual)&&isset($dollar[$id][$label])?Reports::money($dollar[$id][$label]):'—']);
                foreach($review as $standard=>$message)$write([...$head,'مراجعة التطبيق',$standard,$message]);
                foreach($schedule as $heading=>$rows)foreach($rows as $label=>$amt)$write([...$head,$heading,$label,$available?Reports::money($amt):'غير متاح',$available?$usdAt($amt):'—']);
                if($annual){
                    $past=[$branch->name,$unit,$priorFrom,$priorTo];
                    foreach($previous as $id=>$items)foreach($items as $label=>$amt)$write([...$past,Statements::HEAD[$id],$label,$priorAvailable?Reports::money($amt):'غير متاح',$priorAvailable&&isset($pastDollar[$id][$label])?Reports::money($pastDollar[$id][$label]):'—']);
                    foreach($prevChecks as $message)$write([...$past,'للمراجعة','الفترة السابقة',$message]);
                    foreach($priorReview as $standard=>$message)$write([...$past,'مراجعة التطبيق',$standard,$message]);
                    foreach($oldSchedule as $heading=>$rows)foreach($rows as $label=>$amt)$write([...$past,$heading,$label,$priorAvailable?Reports::money($amt):'غير متاح',$priorAvailable?$usdAt($amt,$priorTo):'—']);
                    foreach(ClosingBook::TOPICS as $key=>$label){
                        $write([...$head,'إيضاحات',$label,$notes[$key]??'لم يكتمل']);
                        $write([...$past,'إيضاحات',$label,$oldNotes[$key]??'لم يكتمل']);
                    }
                    foreach($calc->lossRows as $id=>$row)$write([...$head,'تقدير خسائر الائتمان','طرف #'.$id.' · '.($row[3]??'غير مقدّر'),isset($row[2])?Reports::money($row[2]):'—',$usdAt($row[2]??null)]);
                    foreach($trialRows as $label=>$amount)$write([...$head,'ميزان العرض المعدل · المدين موجب',$label,Reports::money($amount),$usdAt($amount)]);
                    foreach($calc->facts['adjust']??[] as $ref=>$entry)if($entry['date']>=$period['from'] && $entry['date']<=$period['to']){
                        foreach($entry['lines'] as $gl=>$net)$write([...$head,'قيود التسوية · المدين موجب',$ref.' · '.$entry['date'].' · '.$gl.' · '.$entry['memo'],Reports::money($net),$usdAt($net,$entry['date'])]);
                    }
                }
                if(!$group)foreach($calc->checks as $msg)$write([...$head,'للمراجعة',$msg,'']);
                if(!$group)foreach($calc->adjustments as $name=>$amount)$write([...$head,'تسويات التقارير',$name,Reports::money($amount),$usdAt($amount)]);
                if($group){
                    foreach($scopeWarnings as $msg)$write([...$head,'مراجعة النطاق',$msg,'']);
                    foreach($scope as $k=>$a)$write([...$head,'نطاق الملكية',$k.' · '.ClosingBook::STATUS[$a['status']].' · '.$a['date'],$a['share']===null?'—':Reports::money($a['share']).'%']);
                    foreach($members as $row)$write([...$head,'نتائج قبل الاستبعاد',$row[0],Reports::money($row[1]),Reports::money($row[1])]);
                    foreach($manual as $ref=>$e)$write([...$head,'استبعادات',$ref.' '.$e['debit'].' / '.$e['credit'].' '.$e['memo'],Reports::money($e['amount']),Reports::money($e['amount'])]);
                }
                fclose($fh);
            },($group?'group':$slug)."-$page-$to.csv",['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        if($r->boolean('export'))return response('التصدير غير متاح قبل اكتمال البيانات.',422,['Content-Type'=>'text/plain;charset=UTF-8']);
        return view('app',$ctx+compact('page','titles','title','dollar','dollarError','group','period','from','to','unit','book','facts','rev','audit','entities','issues','members','manual','rawLines','days','summary','calc','choices','annual','previous','notes','oldNotes','trialRows','priorFrom','priorTo','scope','scopeWarnings','restrict','review','priorReview','prevChecks','available','priorAvailable','schedule','oldSchedule'));
    }
}
