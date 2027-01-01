<?php
namespace App;

use Carbon\CarbonImmutable as Day;
use Illuminate\Database\Connection;

final class ControlPeriods
{
    // End dates are inclusive. A change takes effect at the start of its recorded day.
    public static function ranges(array $records,string $to):array{
        $events=[];$ranges=[];
        foreach($records as $e)if($e['date']<=$to)$events[$e['entity']][$e['date']]=$e['status'];
        foreach($events as $slug=>$list){
            ksort($list);$start=null;
            foreach($list as $date=>$status){
                $active=in_array($status,['parent','unit','controlled'],true);
                if($active && !$start)$start=$date;
                if(!$active && $start){
                    $ranges[$slug][]=[$start,Day::parse($date)->subDay()->toDateString()];
                    $start=null;
                }
            }
            if($start)$ranges[$slug][]=[$start,$to];
        }
        return $ranges;
    }
    public static function includes(array $ranges,string $date):bool{
        foreach($ranges as [$a,$b])if($a<=$date && $date<=$b)return true;
        return false;
    }
    public static function eligible(array $ranges,array $entry,string $to):bool{
        foreach(['src','dst'] as $side){
            if(!self::includes($ranges[$entry[$side]]??[],$entry['date']))return false;
        }
        return $entry['date']<=$to;
    }
    public static function amounts(Connection $db,object $branch,array $ranges,string $from,string $to,array &$warnings):array{
        return $db->transaction(function()use($db,$branch,$ranges,$from,$to,&$warnings){
            $b=array_fill_keys(array_keys(Financials::ASSETS+Financials::FUND),0);
            $p=array_fill_keys(array_keys(Financials::PNL),0);
            $f=array_fill_keys(array_keys(Financials::FLOW),0);
            $periods=[];
            $eve=$from!==''?Day::parse($from)->subDay()->toDateString():null;
            foreach($ranges as [$entered,$end]){
                // Control ceases on the first day. Carry yesterday's cash into opening
                // and remove it at exit without importing yesterday's income.
                if($end===$eve){
                    $cash=Financials::build($db,$branch,'',$end,true)->translated()['f']['end'];
                    $f['start']+=$cash;$f['scope']-=$cash;
                    $periods[]='خروج في بداية الفترة · '.$from;
                    continue;
                }
                if($end<$from)continue;
                $start=max($from,$entered);
                $calc=Financials::build($db,$branch,$start,$end,true);
                $part=$calc->translated();
                $periods[]=$start.' — '.$end;
                foreach($calc->checks as $message)$warnings[]=$branch->name.' · '.$message;
                foreach($part['p'] as $k=>$val)$p[$k]+=$val;
                foreach($part['f'] as $k=>$val){
                    if($k==='start' && $entered>=$from)$f['scope']+=$val;
                    elseif($k==='end' && $end<$to)$f['scope']-=$val;
                    else $f[$k]+=$val;
                }
                if($end===$to){
                    $b=$part['b'];
                    // Separate results already earned on entry from group retained earnings.
                    $outside=$part['b']['prior'];
                    if($entered<$start){
                        $prior=Financials::build($db,$branch,$entered,$end,true)->translated();
                        $outside=$prior['b']['prior'];
                    }
                    $b['prior']-=$outside;
                    $b['boundary']+=$outside;
                }
            }
            $b['boundary']+=$b['result']-array_sum($p);
            $b['result']=array_sum($p);
            if($b['boundary'] || count($periods)>1 || $end<$to)$warnings[]=$branch->name.' · راجع تسوية الدخول أو الخروج وقيمة الاستثمار والشهرة قبل الاعتماد.';
            $warnings[]=$branch->name.' · فترات إدراج النتائج والتدفقات · '.implode('، ',$periods);
            Financials::checkTotals($b,$f);
            return compact('b','p','f');
        });
    }
}
