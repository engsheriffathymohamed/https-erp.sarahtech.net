<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class TrialBalance
{
    public const PAIRS=['رصيد أول المدة','حركة الفترة','رصيد آخر المدة'];
    public array $rows=[];
    public array $totals=[0,0,0,0,0,0];
    public array $differences=[];
    public array $period;
    public array $params;
    public int $leafCount=0;
    public int $activityCount=0;
    public bool $balanced;
    public string $caption;
    public array $centers;
    public string $centerTitle;
    public string $branchName;

    public function __construct(Connection $db,object $branch,Request $request)
    {
        $v=$request->validate([
            'level'=>'nullable|string|in:detail,roots,depth2,depth3,depth4,depth5,depth6,depth7,depth8','scope'=>'nullable|string|in:used,all',
            'gl'=>'prohibited','entity'=>'prohibited','center'=>'nullable|string|max:12',
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'currency'=>'nullable|string|size:3',
        ],[
            'level.in'=>'اختر عرضًا تفصيليًا أو إجماليًا.','scope.in'=>'اختر نطاقًا متاحًا.',
            'from.date_format'=>'راجع تاريخ البداية.','to.date_format'=>'راجع تاريخ النهاية.',
            'currency.size'=>'راجع رمز العملة.','prohibited'=>'يعرض الميزان حسابات الفرع بالكامل. افتح دفتر الأستاذ لتصفية حساب منفرد.',
        ]);
        $level=$v['level']??'detail';
        $scope=$v['scope']??'used';
        $book=new GeneralLedger($db,$branch,$request);
        $this->centers=$book->centers;$this->centerTitle=$book->centerTitle;
        $this->period=array_intersect_key($book->filters,array_flip(['from','to','currency','center']));
        $this->params=$this->period+compact('level','scope');
        $this->branchName=$branch->name.($book->filters['center']!==''?' · '.$book->centerTitle:'');
        $depth=$level==='roots'?1:($level==='detail'?10:(int)substr($level,5));
        $this->caption=$level==='roots'?'المجموعات الرئيسية':($level==='detail'?'الحسابات التفصيلية':'حتى المستوى '.$depth);
        $nodes=$book->nodes();

        // One contribution per leaf, never net amounts between different accounts.
        foreach($nodes as $node){
            if($node['group'])continue;
            $code=$node['code'];
            $a=$book->accounts[$code]??null;
            if(!$a && $scope!=='all')continue;
            $this->leafCount++;
            if($a)$this->activityCount++;
            $open=$a['opening']??0;
            $end=$a['closing']??0;
            $values=[max(0,$open),max(0,-$open),$a['dr']??0,$a['cr']??0,max(0,$end),max(0,-$end)];
            $target=$code;
            while($nodes[$target]['level']>$depth)$target=$nodes[$target]['parent'];
            $this->rows[$target]??=['node'=>$nodes[$target],'values'=>[0,0,0,0,0,0],'leaves'=>0];
            $this->rows[$target]['leaves']++;
            foreach($values as $i=>$amount){
                $this->totals[$i]+=$amount;
                $this->rows[$target]['values'][$i]+=$amount;
            }
        }
        foreach([0,2,4] as $i)$this->differences[]=$this->totals[$i]-$this->totals[$i+1];
        $this->balanced=$this->differences===[0,0,0];
    }

    public function export(string $slug,?CenterSystem $flow=null)
    {
        $p=$this->params;
        $filename=$slug.'-trial-'.$p['currency'].'-'.($p['from']?:'start').'-'.$p['to'].'-'.$p['level'].'-'.$p['scope'].'.csv';
        $net=$flow?->active?$flow->netUSD($this->period):null;
        return response()->streamDownload(function()use($net){
            $f=fopen('php://output','w');
            fwrite($f,"\xEF\xBB\xBF");
            $write=static function(array $line)use($f){
                foreach($line as &$text)if(is_string($text) && preg_match('/^[\s\p{Cf}]*[=+@-]/u',$text))$text="'".$text;
                fputcsv($f,$line,',','"','');
            };
            $labels=['الفرع','العملة','من','حتى','العرض','رقم الحساب','اسم الحساب','الحالة'];
            foreach(self::PAIRS as $pair){$labels[]=$pair.' مدين';$labels[]=$pair.' دائن';}
            if($net!==null)$labels[]='صافي الختامي USD';
            $write($labels);
            $p=$this->params;
            $head=[$this->branchName,$p['currency'],$p['from']?:'بداية التسجيل',$p['to'],$this->caption];
            foreach($this->rows as $row){
                $n=$row['node'];
                $usd=$net===null?[]:[array_key_exists($n['code'],$net)&&$net[$n['code']]===null?'':Reports::money($net[$n['code']]??0)];
                $write([...$head,$n['code'],$n['name'],$n['active']?'نشط':'موقوف',...array_map([Reports::class,'money'],$row['values']),...$usd]);
            }
            $write([...$head,'','الإجمالي','',...array_map([Reports::class,'money'],$this->totals),...($net===null?[]:[in_array(null,$net,true)?'غير مكتمل':Reports::money(array_sum(array_intersect_key($net,array_flip([1,2,3,4,5]))))])]);
            fclose($f);
        },$filename,['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
