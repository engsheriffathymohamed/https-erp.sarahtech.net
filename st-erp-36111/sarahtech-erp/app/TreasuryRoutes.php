<?php
namespace App;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TreasuryRoutes
{
    public static function exists():bool
    {
        return DB::table('sqlite_master')->where(['type'=>'table','name'=>'erp_funds'])->exists();
    }
    public static function linked(string $gl):bool
    {
        return self::exists()&&DB::table('erp_funds')->where('gl',$gl)->exists();
    }
    public static function list(string $slug):array
    {
        return self::exists()?DB::table('erp_funds')->where('branch',$slug)->orderBy('center')->orderBy('entity')->orderBy('unit')->get()->all():[];
    }
    public static function compatible(string $slug,string $id,array $v):void
    {
        foreach(self::list($slug) as $r)if($id===$r->center&&!(strlen($r->gl)===6&&(new Chart)->nodes[$r->gl]['group']))
            FinData::require(in_array($r->gl,$v['accounts'],true)&&in_array($r->unit,$v['units'],true),'أعد توجيه العهدة أو ألغ ربطها قبل إزالة العملة أو الحساب.');
    }
    public static function save(Request $request,CenterSystem $flow)
    {
        abort_unless($flow->user->owner&&CenterSystem::exists($flow->db),403);
        $v=$request->validate(['center'=>'required|string|digits_between:1,9','entity'=>'required|integer|min:1',
            'unit'=>'required|string|regex:/^[A-Z]{3}$/D','gl'=>['required','string','regex:/^(?:remove|[1-5][0-9]{0,9})$/D'],'stamp'=>'required|string|size:64']);
        $slug=$flow->slug;
        $card=$flow->cards[$v['center']]??null;
        $e=$flow->db->table('entities')->find($v['entity']);
        FinData::require($card&&$e&&in_array($e->kind,['cash','bank'],true)&&($flow->links[$e->id]??null)===$v['center'],'اختر عهدة تتبع المركز.');
        $key=['branch'=>$slug,'center'=>$v['center'],'entity'=>$e->id,'unit'=>$v['unit']];
        $gl=$v['gl'];
        $chart=new Chart;
        if($gl!=='remove'){
            $past=FxLines::history($flow->db)[$e->id]??[];
            foreach(self::list($slug) as $route)if($route->entity==$e->id)$past[$route->unit]=true;
            FinData::require(!array_diff(array_keys($past),[$v['unit']]),'العهدة مرتبطة بعملة أخرى. أنشئ عهدة مستقلة لكل عملة مع إبقاء التاريخ.');

            $node=$chart->nodes[$gl]??null;
            FinData::require($card['active']&&in_array($v['unit'],$card['units'],true)&&in_array($gl,$card['accounts'],true)
                &&strlen($gl)>=6&&$node&&$node['active']&&!$node['group']&&!$node['archive']&&Chart::fund($gl)===$e->kind,'راجع العملة والحسابات التفصيلية المسموحة في بطاقة المركز ونوع العهدة.');
        }
        FinData::require(hash_equals(hash('sha256',CenterSystem::json([self::list($slug),$chart->revision])),$v['stamp']),'تغيّر التوجيه. حدّث الصفحة.');
        if(!self::exists())Organization::snapshot();
        DB::transaction(function()use($flow,$key,$gl){
            DB::statement('CREATE TABLE IF NOT EXISTS erp_funds(branch TEXT NOT NULL REFERENCES branches(slug),center TEXT NOT NULL,entity INTEGER NOT NULL,unit TEXT NOT NULL,gl TEXT NOT NULL,PRIMARY KEY(branch,center,entity,unit))');
            $old=DB::table('erp_funds')->where($key)->value('gl');
            FinData::require($gl!=='remove'?$gl!==$old:(bool)$old,'لم يتغير التوجيه.');
            if($gl==='remove')DB::table('erp_funds')->where($key)->delete();
            else DB::table('erp_funds')->updateOrInsert($key,['gl'=>$gl]);
            DB::table('admin_log')->insert(['actor'=>$flow->user->login,'event'=>'توجيه الخزائن والبنوك','details'=>CenterSystem::json([$key,$old,$gl])]);
        });
        return redirect($flow->base.'/workshops?routing='.$key['center'].'#fund-routes')->with('ok','حُفظ التوجيه للحركات الجديدة. راجع معاينة القيود المعلّقة.');
    }

    public static function posting(Chart $chart,string $slug,string $center,int $entity,string $unit,string $account):string
    {
        $root=$account==='cash'?'110101':'110102';
        if(!$chart->nodes[$root]['group'])return $account;
        $key=['branch'=>$slug,'center'=>$center,'entity'=>$entity,'unit'=>$unit];
        $gl=self::exists()?DB::table('erp_funds')->where($key)->value('gl'):null;
        $n=$chart->nodes[$gl]??null;
        FinData::require($n&&!$n['group']&&$n['active']&&!$n['archive']&&str_starts_with($gl,$root),"لم يكتمل توجيه العهدة رقم $entity بعملة $unit. راجع بطاقات المراكز.");
        return 'cash:'.$gl;
    }
}
