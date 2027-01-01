<?php
namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

final class PeriodReview
{
    public static function inspect(Connection $db,object $branch,string $day):array{
        $blocks=[];$notices=[];$totals=[];
        $from=$branch->closed?CarbonImmutable::parse($branch->closed)->addDay()->toDateString():'';
        FinData::require($from<=$day && $day<=date('Y-m-d'),'اختر فترة مفتوحة حتى اليوم.');
        $rev=FinData::revision($db,$branch->slug);
        $doc=(int)$db->table('documents')->max('id');
        try{
            $calc=Financials::build($db,$branch,$from,$day,true);
            $calc->translated();
            Statements::adjustedTrial($calc);
            $totals=['نتيجة الفترة'=>$calc->b['result'],'النقدية'=>$calc->b['cash'],'صافي المخزون'=>$calc->b['inv']+$calc->b['reserve']];
            // Only estimates at the current cutoff can be made in this open period.
            foreach($calc->checks as $i=>$warning){
                if(isset($calc->advisories[$i]))$notices[]=$warning;
                else $blocks[]=$warning;
            }
            $missing=array_diff_key(ClosingBook::TOPICS,Statements::notes($calc->facts,$day));
            if($missing)$notices[]='إيضاحات لم تُسجّل في تاريخ القطع · '.implode('، ',$missing);
            $s=new Settlements($db,$day);$unmatched=[];
            foreach($s->bills as $id=>$b)if($s->due($id)>0 && !empty($s->pending[Settlements::key($b)]))$unmatched[]='#'.$id;
            if($unmatched)$blocks[]='راجع السندات غير المخصصة مع الفواتير المفتوحة · '.implode('، ',array_slice($unmatched,0,25));
        }catch(ValidationException $e){$blocks[]=array_values($e->errors())[0][0];}
        $stamp=hash('sha256',json_encode([$branch->slug,$from,$day,$rev,$doc,$blocks,$notices,$totals],JSON_THROW_ON_ERROR));
        return compact('from','day','blocks','notices','totals','stamp');
    }
}
