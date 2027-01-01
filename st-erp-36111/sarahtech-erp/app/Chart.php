<?php
namespace App;

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Chart
{
    // One template for all branches. Codes identify immutable positions in the hierarchy.
    private const TEMPLATE = <<<'TREE'
1 الأصول
11 الأصول المتداولة
1101 النقدية والبنوك
110101 الخزائن
110102 الحسابات البنكية
110103 نقدية بالطريق
1102 الذمم المدينة
110201 العملاء
110202 المناديب
110203 أوراق القبض
110204 مخصص الديون المشكوك فيها
1103 المخزون
110301 بضاعة بالمخازن
110302 بضاعة بالطريق
110303 بضاعة لدى الغير
1104 أرصدة مدينة أخرى
110401 سلف الموظفين
110402 مصروفات مدفوعة مقدمًا
110403 دفعات مقدمة للموردين
110404 تأمينات لدى الغير
110405 ضرائب قابلة للاسترداد
12 الأصول غير المتداولة
1201 الأصول الثابتة
120101 أراضٍ
120102 مبانٍ
120103 سيارات
120104 أثاث وتجهيزات
120105 أجهزة ومعدات
1202 مجمع الإهلاك
120201 مجمع إهلاك المباني
120202 مجمع إهلاك السيارات
120203 مجمع إهلاك الأثاث
120204 مجمع إهلاك الأجهزة والمعدات
1203 الأصول غير الملموسة
120301 برامج وتراخيص
2 الالتزامات
21 الالتزامات المتداولة
2101 الذمم الدائنة
210101 الموردون
210102 أوراق الدفع
210103 دفعات مقدمة من العملاء
2102 المستحقات
210201 مصروفات مستحقة
210202 رواتب مستحقة
210203 ضرائب مستحقة
210204 قروض قصيرة الأجل
22 الالتزامات غير المتداولة
2201 قروض طويلة الأجل
2202 التزامات عقود الإيجار طويلة الأجل
3 حقوق الملكية
31 رأس المال
3101 رأس المال المدفوع
3102 مسحوبات المالك
32 الاحتياطيات والأرباح
3201 الاحتياطي العام
3202 الأرباح المحتجزة
39 تسويات التأسيس
3901 مقابل الأرصدة الافتتاحية
4 الإيرادات
41 المبيعات
4101 مبيعات البضائع
4102 مبيعات الجملة
4103 مبيعات التجزئة
42 إيرادات أخرى
4201 إيرادات متنوعة
4202 عمولات مكتسبة
4203 إيرادات خدمات
4204 إيرادات تأجير
43 الخصومات الممنوحة
4301 خصم مسموح به
5 المصروفات والتكاليف
51 المشتريات
5101 مشتريات البضائع
5102 مشتريات محلية
5103 مشتريات مستوردة
52 مصروفات التشغيل
5201 مصروفات متنوعة
5202 الرواتب والأجور
5203 الإيجارات
5204 الكهرباء والمياه
5205 الاتصالات والإنترنت
5206 صيانة وإصلاح
5207 النقل والشحن
5208 الوقود
5209 التأمين
53 مصروفات البيع والتوزيع
5301 الإعلان والتسويق
5302 عمولات البيع
5303 التوصيل والتوزيع
54 المصروفات الإدارية
5401 الأدوات المكتبية
5402 الرسوم والتراخيص
5403 الأتعاب المهنية
5404 السفر والانتقالات
55 المصروفات التمويلية
5501 عمولات ومصاريف بنكية
5502 فوائد التمويل
56 تكاليف وتسويات
5601 تكلفة البضاعة المباعة
5602 مصروف الإهلاك
5603 خسائر فروق العملة
TREE;
    public const ROLES=['sales'=>'بيع','income'=>'إيراد','discount'=>'خصم','purchases'=>'شراء','expense'=>'مصروف'];
    private const DEFAULTS=['sales'=>'4101','purchases'=>'5101','cash'=>'110101','customer'=>'110201','rep'=>'110202','supplier'=>'210101','income'=>'4201','expense'=>'5201','discount'=>'4301','opening'=>'3901'];
    private const TYPES=['sale'=>'sales','rep'=>'sales','purchase'=>'purchases','income'=>'income','expense'=>'expense','discount'=>'discount'];
    private const LINKS=['41'=>'sales','42'=>'income','43'=>'discount','51'=>'purchases','52'=>'expense','53'=>'expense','54'=>'expense','55'=>'expense'];
    public array $nodes=[];
    public array $children=[];
    public string $revision;

    public array $history=[];

    public static function fund(string $code):?string
    {
        if(str_starts_with($code,'110101'))return 'cash';
        if(str_starts_with($code,'110102'))return 'bank';
        return null;
    }

    public function width(string $parent):int
    {
        $first=$this->children[$parent][0]??null;
        return $first?strlen($first)-strlen($parent):((strlen($parent)===1||strlen($parent)>=8)?1:2);
    }

    public function convertible(string $code):bool
    {
        $n=$this->nodes[$code]??null;
        if(!$n||!$n['active']||isset($this->children[$code])||$n['archive'])return false;
        if($n['group'])return !$n['system']||in_array($code,['110101','110102'],true);
        return strlen($code)<=8&&(!$n['system']||in_array($code,['110101','110102'],true));
    }

    // No in-place updates to entries. Old keys are resolved to a reserved leaf on reads.
    private function conversionPlan(string $code):?string
    {
        self::ensure($this->convertible($code),'لا يمكن تحويل حساب محمي أو مجموعة لها أبناء.');
        if($this->nodes[$code]['group'])return null;
        $used=false;
        foreach(DB::table('branches')->pluck('slug') as $slug){
            $db=Branches::open($slug);
            if(CenterSystem::exists($db)){
                foreach($db->table('cc_queue')->where('status','pending')->get(['preview','body']) as $q){
                    $body=CenterSystem::decode($q->body);
                    $keys=array_column(CenterSystem::decode($q->preview)['rows']??[],0);
                    self::ensure(!in_array($code,array_map('strval',$keys),true)&&($body['gl']??null)!==$code&&($body['counter']??null)!==$code,"راجع القيود المعلقة للحساب في $slug أولًا.");
                }
            }
            foreach($db->table('entries as e')->leftJoin('entities as n','n.id','=','e.entity')->distinct()->get(['e.account','n.kind']) as $line){
                if($this->code($line->account,$line->kind)===$code)$used=true;
            }
        }
        self::ensure(in_array($code,['110101','110102'],true)||!TreasuryRoutes::linked($code),'غيّر توجيه العهدة قبل تحويل الحساب.');
        return $used?$code.($this->width($code)===1?'9':'99'):null;
    }

    private static function exists(): bool {
        return DB::table('sqlite_master')->where(['type'=>'table','name'=>'erp_chart'])->exists();
    }

    // Existing local customizations take precedence. Never place new templates below a customized node.
    private const EXTRA=<<<'ACCOUNTS'
110104 ودائع قصيرة الأجل
110105 شيكات تحت التحصيل
110106 محافظ دفع إلكتروني
110107 تحويلات قيد التسوية
110205 مطالبات لدى شركات التأمين
110206 ذمم مدينة أخرى
110304 مواد خام
110305 مواد تعبئة وتغليف
110306 قطع غيار ومهمات
110307 إنتاج تحت التشغيل
110308 إنتاج تام
110309 مخصص انخفاض قيمة المخزون
110406 عهد الموظفين
110407 إيرادات مستحقة
110408 تأمينات جمركية
110409 ضريبة مدخلات قابلة للاسترداد
1105 أرصدة مدينة مع شركات المجموعة
110501 مستحق من الشركة الأم
110502 مستحق من شركات شقيقة
110503 دفعات مقدمة لشركات المجموعة
1106 استثمارات قصيرة الأجل
110601 أوراق مالية للتداول
110602 ودائع استثمارية متداولة
120106 آلات ومعدات الورش
120107 أجهزة حاسب وشبكات
120108 تحسينات على عقارات مستأجرة
120109 مشروعات تحت التنفيذ
120110 أصول حق الاستخدام
120205 مجمع إهلاك آلات ومعدات الورش
120206 مجمع إهلاك الحاسب والشبكات
120207 مجمع إهلاك التحسينات
120208 مجمع إهلاك أصول حق الاستخدام
120302 حقوق امتياز
120303 علامات تجارية
1204 مجمع إطفاء الأصول غير الملموسة
120401 مجمع إطفاء البرامج والتراخيص
120402 مجمع إطفاء حقوق الامتياز
120403 مجمع إطفاء العلامات التجارية
1205 استثمارات طويلة الأجل
120501 استثمارات في شركات تابعة
120502 استثمارات في شركات شقيقة
120503 ودائع طويلة الأجل
1206 أصول أخرى طويلة الأجل
120601 تأمينات مستردة طويلة الأجل
120602 ذمم مدينة طويلة الأجل
120603 أصول ضريبية مؤجلة
210104 مصروفات مستحقة للمقاولين
210105 شيكات صادرة مؤجلة
210106 دائنون متنوعون
210210 تأمينات اجتماعية مستحقة
210205 عمولات مستحقة
210206 فوائد مستحقة
210207 إجازات مستحقة
210208 ضريبة مخرجات مستحقة
210209 ضرائب مستقطعة من الغير
2103 تسهيلات وتمويل قصير الأجل
210301 سحب على المكشوف
210302 تسهيلات ائتمانية تجارية
210303 أقساط مستحقة من قروض طويلة الأجل
210304 أقساط إيجار تمويلي متداولة
2104 أرصدة دائنة مع شركات المجموعة
210401 مستحق للشركة الأم
210402 مستحق لشركات شقيقة
210403 دفعات مستلمة من شركات المجموعة
2105 التزامات متداولة أخرى
210501 إيرادات مقدمة
210502 مبالغ محتجزة للغير
210503 تأمينات مستلمة
210504 توزيعات أرباح مستحقة
2203 مخصص مكافآت نهاية الخدمة
2204 التزامات ضريبية مؤجلة
2205 مخصصات ضمان المنتجات
2206 مخصصات مطالبات وقضايا
2207 قروض من شركات المجموعة
3103 زيادات رأس المال
3104 علاوة إصدار
3203 احتياطي نظامي
3204 احتياطي توسعات
3205 فائض إعادة تقييم
3206 خسائر متراكمة
3207 فروق ترجمة القوائم المالية
33 حسابات جارية ونتائج الأعمال
3301 جاري الشركاء الدائن
3302 جاري الشركاء المدين
3303 نتيجة العام
3304 توزيعات الأرباح
4104 مبيعات قطع الغيار
4105 مبيعات منتجات الورشة
4106 مبيعات التصدير
4107 مبيعات الخدمات
4108 مبيعات لشركات المجموعة
4205 أرباح فروق العملة
4206 أرباح بيع أصول ثابتة
4207 إيرادات استثمارات
4208 فوائد دائنة
4209 إيرادات أعمال الصيانة
4210 تعويضات تأمين
4211 إيرادات خدمات لشركات المجموعة
4302 خصم تجاري ممنوح
4303 خصم تسوية ممنوح
44 تخفيضات الإيرادات
4401 مردودات مبيعات
4402 مسموحات مبيعات
5104 مشتريات مواد خام
5105 مشتريات قطع غيار
5106 مشتريات مواد تعبئة وتغليف
5107 مشتريات من شركات المجموعة
5211 أجور فنيي الورشة
5212 مستهلكات وأدوات الورشة
5213 صيانة المعدات والآلات
5214 صيانة السيارات
5215 ملابس ومعدات الوقاية
5216 نظافة وحراسة
5217 أعمال مقاولين من الباطن
5218 فحص ومراقبة الجودة
5219 تدريب فني
5220 التخلص من المخلفات
5221 خدمات تشغيل من شركات المجموعة
5304 معارض وعينات
5305 سفر مندوبي المبيعات
5306 مصروفات الضمان
5307 عمولات منصات البيع
5405 رواتب الإدارة
5406 تأمينات اجتماعية
5407 تأمين طبي
5408 خدمات قانونية
5409 مراجعة ومحاسبة
5410 اشتراكات البرامج والأنظمة
5411 رسوم حكومية
5412 بريد وطباعة
5413 توظيف وتدريب
5414 ضيافة
5415 خدمات الإدارة المشتركة
5503 رسوم تحويل الأموال
5504 عمولات الاعتمادات المستندية
5505 تكاليف تمويل الإيجار
5506 عمولات التحصيل الإلكتروني
5604 إطفاء أصول غير ملموسة
5605 خسائر تلف المخزون
5606 عجز الجرد
5607 انخفاض قيمة المخزون
5608 ديون معدومة
5609 مصروف الديون المشكوك فيها
5610 خسائر بيع أصول ثابتة
5611 انخفاض قيمة الأصول
5612 تكلفة الخدمات المقدمة
57 تكاليف اقتناء البضاعة
5701 نقل المشتريات
5702 تأمين شحنات واردة
5703 رسوم جمركية
5704 تخليص ومناولة
58 تخفيضات المشتريات
5801 مردودات مشتريات
5802 مسموحات مشتريات
5803 خصم مكتسب
59 ضرائب على الأرباح
5901 ضريبة دخل جارية
5902 ضريبة دخل مؤجلة
ACCOUNTS;
    private const REVERSED=['110204','1202','3102','43'];
    private const EXTRA_REVERSED=['110309','1204','3206','3302','3304','44','58'];
    private const DIRECT=['cash'=>'الخزائن','customer'=>'العملاء','supplier'=>'الموردون','rep'=>'المناديب','opening'=>'الأرصدة الافتتاحية'];
    public array $activity=[];
    public array $conflicts=[];
    private static function keyName(string $label):string {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',$label)));
    }
    private static function sideTable():bool {
        return DB::table('sqlite_master')->where(['type'=>'table','name'=>'erp_chart_sides'])->exists();
    }

    public function __construct() {
        $rows=[];$stored=[];$names=[];$extra=[];
        foreach(explode("\n",str_replace("\r",'',self::TEMPLATE)) as $line){
            [$code,$name]=explode(' ',$line,2);
            $parent=strlen($code)===1?'':substr($code,0,strlen($code)===2?1:-2);
            $rows[$code]=compact('code','name','parent')+['active'=>true,'system'=>true,'group'=>false];
        }
        foreach($rows as $r)if($r['parent']!=='')$rows[$r['parent']]['group']=true;
        if(self::exists()){
            foreach(DB::table('erp_chart')->get() as $r){
                $stored[$r->code]=$r;
                if(isset($rows[$r->code])){
                    $rows[$r->code]['name']=$r->name;
                    $rows[$r->code]['active']=(bool)$r->active;
                }
                $names[$r->parent][self::keyName($r->name)]=true;
            }
        }
        $sides=self::sideTable()?DB::table('erp_chart_sides')->get()->keyBy('code')->all():[];
        // New templates are virtual. A stored row alone cannot identify a template override
        // versus an older custom account, so record template identity at the first explicit edit.
        foreach(explode("\n",str_replace("\r",'',self::EXTRA)) as $line){
            [$code,$name]=explode(' ',$line,2);
            $parent=substr($code,0,strlen($code)===2?1:-2);
            $r=$stored[$code]??null;
            if(isset($rows[$code]) || !isset($rows[$parent]) || ($r && empty($sides[$code]->is_template)) || (!$r && isset($names[$parent][self::keyName($name)]))){
                $this->conflicts[$code]=$name;
                continue;
            }
            $extra[$code]=true;
            $rows[$code]=['code'=>$code,'name'=>$r?$r->name:$name,'parent'=>$parent,
                'active'=>$r?(bool)$r->active:true,'system'=>true,'group'=>false];
            $rows[$parent]['group']=true;
        }
        foreach($stored as $r){
            if(!isset($rows[$r->code])){
                $rows[$r->code]=['code'=>$r->code,'name'=>$r->name,'parent'=>$r->parent,
                    'active'=>(bool)$r->active,'system'=>false,'group'=>(bool)$r->is_group];
            }
        }
        if(DB::table('sqlite_master')->where(['type'=>'table','name'=>'erp_reclass'])->exists()){
            $this->history=DB::table('erp_reclass')->pluck('leaf','origin')->all();
        }
        // New, empty V4 installations start with a cash group. Explicit recorded overrides always win.
        $rows['110101']['group']=true;
        foreach(['110101','110102'] as $root)if(isset($stored[$root]))$rows[$root]['group']=(bool)$stored[$root]->is_group;
        ksort($rows,SORT_STRING);
        foreach($rows as $r){
            $code=$r['code'];$parent=$r['parent'];
            if($parent!=='' && empty($this->nodes[$parent]['group']))throw new \RuntimeException('Invalid account hierarchy');
            $normal=$parent===''?(in_array($code,['1','5'],true)?'مدين':'دائن'):$this->nodes[$parent]['side'];
            if(in_array($code,self::REVERSED,true) || (isset($extra[$code]) && in_array($code,self::EXTRA_REVERSED,true)))
                $normal=$normal==='مدين'?'دائن':'مدين';
            $r['side']=$sides[$code]->normal??$normal;
            $r['role']=$r['group']?null:(self::LINKS[substr($code,0,2)]??null);
            $role=array_search($code,self::DEFAULTS,true);
            $r['archive']=in_array($code,$this->history,true);
            if($r['archive'])$r['role']=null;
            $r['locked']=$code==='110102'||$r['archive']||$role!==false || ($r['system'] && $r['group']);
            $r['usage']=$r['group']?'تجميعي':($r['role']?self::ROLES[$r['role']]:(
                $role!==false?'تلقائي · '.self::DIRECT[$role]:'دون ربط تلقائي'));
            if($r['archive'])$r['usage']='حركات سابقة وعكسها فقط';
            elseif(!$r['group']&&self::fund($code))$r['usage']='توجيه العهدة والعملة';
            $r['level']=$parent===''?1:$this->nodes[$parent]['level']+1;
            $r['path']=($parent===''?'':$this->nodes[$parent]['path'].' / ').$r['name'];
            $r['extra']=isset($extra[$code]);
            $this->nodes[$code]=$r;
            $this->children[$parent][]=$code;
        }
        $this->revision=hash('sha256',json_encode($this->nodes,JSON_THROW_ON_ERROR));
    }

    private static function ensure(bool $ok,string $message): void {
        if(!$ok) throw ValidationException::withMessages(['account'=>$message]);
    }

    public function options(string $type): array {
        $role=self::TYPES[$type]??null;
        if(!$role)return [];
        $options=[];
        foreach($this->nodes as $n) if($n['role']===$role && $n['active']) $options[$n['code']]=$n['name'];
        return $options;
    }
    public static function defaultCode(string $type): ?string {
        return self::DEFAULTS[self::TYPES[$type]??'']??null;
    }
    public static function posting(string $type,mixed $code): ?string {
        $role=self::TYPES[$type]??null;
        if($code===null || $code==='')return $role;
        self::ensure(is_string($code) && $role!==null && isset((new self)->options($type)[$code]),'اختر حسابًا تفصيليًا نشطًا يناسب هذه الحركة.');
        return $code===self::DEFAULTS[$role]?$role:"$role:$code";
    }
    public function code(string $key,?string $kind=null): string {
        if($key==='party')$key=$kind??'';
        if(isset(self::DEFAULTS[$key])){
            $base=self::DEFAULTS[$key];
            return $this->history[$base]??$base;
        }
        [$role,$code]=array_pad(explode(':',$key,2),2,'');
        if(isset($this->history[$code]))return $this->history[$code];
        if(isset($this->nodes[$code]) && !$this->nodes[$code]['group'] && ($this->nodes[$code]['role']===$role||$role==='cc'||($role==='cash'&&self::fund($code))))return $code;
        throw new \RuntimeException('Unmapped ledger account');
    }
    public function label(string $key,?string $kind=null): string {
        $code=$this->code($key,$kind);
        return $code.' · '.$this->nodes[$code]['name'];
    }

    public function balances(Connection $db,string $currency,string $until): array {
        $values=[]; $this->activity=[];
        $totals=$db->table('entries as e')->join('documents as d','d.id','=','e.doc')
            ->leftJoin('entities as n','n.id','=','e.entity')->where('d.currency',$currency)->where('d.date','<=',$until)
            ->selectRaw('e.account, n.kind, SUM(e.amount) AS net, COUNT(*) AS lines, MAX(d.date) AS last_day, SUM(CASE WHEN e.amount>0 THEN e.amount ELSE 0 END) AS dr, SUM(CASE WHEN e.amount<0 THEN -e.amount ELSE 0 END) AS cr')->groupBy('e.account','n.kind')->get();
        foreach($totals as $row){
            $code=$this->code($row->account,$row->kind);
            while($code!==''){
                $values[$code]=($values[$code]??0)+(int)$row->net;
                $a=$this->activity[$code]??['dr'=>0,'cr'=>0,'lines'=>0,'last'=>''];
                $this->activity[$code]=['dr'=>$a['dr']+(int)$row->dr,'cr'=>$a['cr']+(int)$row->cr,
                    'lines'=>$a['lines']+(int)$row->lines,'last'=>max($a['last'],$row->last_day)];
                $code=$this->nodes[$code]['parent'];
            }
        }
        return $values;
    }

    public static function save(Request $request,object $user,string $base) {
        abort_unless($user->owner,403);
        $v=$request->validate(['mode'=>'required|in:add,edit','code'=>'required|string|regex:/^[1-5][0-9]{0,9}$/D',
            'parent'=>'nullable|string|regex:/^[1-5][0-9]{0,7}$/D','name'=>'required|string|max:90',
            'normal'=>'nullable|in:مدين,دائن','kind'=>'required|in:group,leaf','revision'=>'required|string|size:64','active'=>'required|in:0,1'],
            ['code.regex'=>'أدخل رقم الحساب بالأرقام الإنجليزية.','name.required'=>'أدخل اسم الحساب.','name.max'=>'اسم الحساب أطول من ٩٠ حرفًا.']);
        $chart=new self;
        $chart->validateChange($v);
        $before=$chart->nodes[$v['code']]??null;
        $switch=$before && $before['group']!==($v['kind']==='group');
        $archive=null;
        if($switch){
            self::ensure($request->boolean('confirm_type'),'أكّد تحويل النوع بعد مراجعة أثره على جميع الفروع.');
            $archive=$chart->conversionPlan($v['code']);
            Organization::snapshot();
        }elseif(!self::exists() || !self::sideTable()){
            // Only first customization creates a table. Refuse the operation on backup failure.
            $dir=Branches::backup();
            $copies=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
            self::ensure(isset($copies['master']) && hash_file('sha256',$dir.'/master.sqlite')===$copies['master'],'تعذر التحقق من نسخة الحسابات.');
        }
        DB::transaction(function()use($v,$user,$switch,$archive){
            $chart=new self;
            $chart->validateChange($v);
            $code=$v['code'];
            $old=$chart->nodes[$code]??null;
            DB::statement('CREATE TABLE IF NOT EXISTS erp_chart (code TEXT PRIMARY KEY, parent TEXT NOT NULL, name TEXT NOT NULL, is_group INTEGER NOT NULL CHECK(is_group IN (0,1)), active INTEGER NOT NULL CHECK(active IN (0,1)))');
            // Template nodes exist in memory before their first override in the central database.
            $row=['code'=>$code,'parent'=>$old['parent']??$v['parent']??'',
                'is_group'=>(int)($v['kind']==='group'),'name'=>$v['name'],'active'=>(int)$v['active']];
            DB::table('erp_chart')->upsert([$row],['code'],['name','active','is_group']);
            $saved=DB::table('erp_chart')->where('code',$code)->first();
            self::ensure($saved && $saved->name===$row['name'] && (int)$saved->active===$row['active']
                && $saved->parent===$row['parent'] && (int)$saved->is_group===$row['is_group'],
                'تعذّر التحقق من حفظ الحساب. لم يعتمد التعديل.');
            DB::statement('CREATE TABLE IF NOT EXISTS erp_chart_sides (code TEXT PRIMARY KEY REFERENCES erp_chart(code), normal TEXT NOT NULL, is_template INTEGER NOT NULL CHECK(is_template IN (0,1)))');
            $normal=$old['side']??$v['normal']??$chart->nodes[$row['parent']]['side'];
            DB::table('erp_chart_sides')->upsert([['code'=>$code,'normal'=>$normal,'is_template'=>(int)($old['extra']??false)]],['code'],['normal','is_template']);
            if($archive){
                DB::statement('CREATE TABLE IF NOT EXISTS erp_reclass(origin TEXT PRIMARY KEY REFERENCES erp_chart(code),leaf TEXT NOT NULL UNIQUE REFERENCES erp_chart(code))');
                DB::table('erp_chart')->insert(['code'=>$archive,'parent'=>$code,'name'=>'حركات سابقة · '.$code,'is_group'=>0,'active'=>1]);
                DB::table('erp_chart_sides')->insert(['code'=>$archive,'normal'=>$normal,'is_template'=>0]);
                DB::table('erp_reclass')->insert(['origin'=>$code,'leaf'=>$archive]);
            }
            $check=new self;
            $after=$check->nodes[$code]??null;
            self::ensure($after && $after['side']===$normal && $after['name']===$row['name'] && $after['active']===(bool)$row['active']
                && $after['parent']===$row['parent'] && $after['group']===(bool)$row['is_group'],'تعذّر تثبيت الحساب في موقعه.');
            $changes=[];
            if($switch)$changes[]=($row['is_group']?'تحويل إلى مجموعة':'تحويل إلى تفصيلي').($archive?' · حفظ التاريخ تحت '.$archive:'');
            if(!$old)$changes[]='إضافة '.($row['is_group']?'مجموعة':'حساب').' · '.$row['name'].' · '.$normal.' · تحت '.$row['parent'];
            else {
                if($old['name']!==$row['name'])$changes[]='تغيير الاسم من «'.$old['name'].'» إلى «'.$row['name'].'»';
                if($old['active']!==(bool)$row['active'])$changes[]=($row['active']?'تنشيط':'إيقاف').' · '.$row['name'];
            }
            self::ensure((bool)$changes,'لا توجد تغييرات لحفظها.');
            DB::table('admin_log')->insert(['actor'=>$user->login,'event'=>'شجرة الحسابات','details'=>$code.' · '.implode(' · ',$changes)]);
        });
        return redirect($base.'/chart?'.http_build_query(['focus'=>$v['code']]+$request->only('currency','to')).'#coa-'.$v['code'])->with('ok','حُفظ التعديل في الدليل الموحد لجميع الفروع.');
    }

    private function validateChange(array $v): void {
        self::ensure(hash_equals($this->revision,$v['revision']),'تغير الدليل. حدّث الصفحة قبل المتابعة.');
        $code=$v['code']; $parent=$v['parent']??'';
        $old=$this->nodes[$code]??null;
        if($v['mode']==='add'){
            self::ensure(!$old,'رقم الحساب مستخدم بالفعل.');
            self::ensure(!empty($this->nodes[$parent]['group']) && $this->nodes[$parent]['active'],'اختر مجموعة نشطة.');
            $len=$this->width($parent);
            self::ensure(strlen($code)===strlen($parent)+$len && str_starts_with($code,$parent) && (int)substr($code,strlen($parent))>0,'راجع طول الرمز وتسلسل المجموعة وفق الرقم المقترح.');
            self::ensure($v['kind']!=='group'||strlen($code)<=8,'بلغت الحد الأقصى لعمق المجموعات.');
            self::ensure($v['active']==='1','يجب إنشاء الحساب نشطًا.');
        }else{
            self::ensure($old && $old['parent']===$parent,'لا يمكن تغيير موقع الحساب.');
            if($old['group']!==($v['kind']==='group'))self::ensure($this->convertible($code)&&$v['active']==='1','التحويل غير متاح لهذا الحساب.');
            if($old['archive'])self::ensure($old['name']===$v['name'],'حساب الحركات السابقة للقراءة فقط.');
            if(!$v['active']&&self::fund($code))self::ensure(!TreasuryRoutes::linked($code),'راجع ربط الخزائن والبنوك قبل الإيقاف.');
            self::ensure(!isset($v['normal']) || $v['normal']===$old['side'],'لا يمكن تغيير طبيعة حساب قائم.');
            if(!$v['active'])self::ensure(!$old['locked'] && empty($this->children[$code]),'لا يمكن إيقاف حساب مرتبط بالنظام أو مجموعة لها أبناء.');
        }
        self::ensure(!preg_match('/[\p{Cc}\p{Cf}]/u',$v['name']) && !preg_match('/^[=+@-]/u',$v['name']),'أدخل اسم حساب صالحًا.');
        foreach($this->children[$parent]??[] as $other){
            if($other!==$code) self::ensure(self::keyName($v['name'])!==self::keyName($this->nodes[$other]['name']),'يوجد حساب بهذا الاسم في نفس المجموعة.');
        }
    }
}
