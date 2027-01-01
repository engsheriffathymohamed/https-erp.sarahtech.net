<?php
namespace App\Http\Controllers;

use App\Branches; use App\Hosted;
use App\Ledger;
use Illuminate\Support\Facades\RateLimiter;
use App\Reports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ERP extends Controller
{
    private function user(){
        if (!Hosted::ready()) return null;
        if(session('staff') && session('book_set','erp-live')!==basename(Branches::root())){
            session()->invalidate();
            session()->regenerateToken();
            return null;
        }
        $user=DB::table('staff')->where('active',1)->find(session('staff')??0);
        if($user && !$user->owner){
            $version=DB::table('admin_log')->where('event','staff-session-'.$user->id)->max('id');
            if((int)session('staff_version',0)!==(int)$version){session()->invalidate();session()->regenerateToken();return null;}
        }
        if ($user && $user->owner && !hash_equals($this->ownerStamp($user), (string)session('owner_stamp',''))) {
            session()->invalidate();
            session()->regenerateToken();
            return null;
        }
        return $user;
    }

    private function ownerStamp(object $owner): string {
        return hash_hmac('sha256',$owner->id.':'.$owner->password,config('app.key'));
    }

    private function changeOwner(Request $request, object $user, string $base) {
        abort_unless($user->owner,403);
        $redirect="$base/owner";
        $v=$request->validate([
            'current_password'=>'required|string|max:72',
            'login'=>'required|string|max:60',
            'password'=>'nullable|string|min:10|max:72|confirmed',
            'password_confirmation'=>'nullable|string|required_with:password|max:72',
            'operation'=>'required|in:update,revoke',
        ],[
            'current_password.required'=>'أدخل كلمة المرور الحالية.',
            'current_password.max'=>'تحقق من كلمة المرور الحالية.',
            'login.required'=>'أدخل اسم المستخدم.',
            'login.max'=>'أقصى طول لاسم المستخدم ٦٠ حرفًا.',
            'password.min'=>'استخدم ١٠ أحرف على الأقل لكلمة المرور الجديدة.',
            'password.max'=>'كلمة المرور الجديدة طويلة جدًا.',
            'password.confirmed'=>'كلمتا المرور الجديدتان غير متطابقتين.',
            'password_confirmation.required_with'=>'أعد كتابة كلمة المرور الجديدة.',
        ]);
        $key='erp-owner-verify:'.$user->id;
        if (RateLimiter::tooManyAttempts($key,5)) {
            return redirect($redirect)->withErrors(['form'=>'محاولات كثيرة. حاول مجددًا بعد '.RateLimiter::availableIn($key).' ثانية.']);
        }
        RateLimiter::hit($key,60);
        if (!Hash::check($v['current_password'],$user->password)) {
            return redirect($redirect)->withErrors(['form'=>'كلمة المرور الحالية غير صحيحة.'])->withInput(['login'=>$v['login']]);
        }
        RateLimiter::clear($key);
        $revoke=$v['operation']==='revoke';
        $new=$v['password']??null;
        $rename=$user->login!==$v['login'];
        if ($revoke && ($rename || $new!==null || $request->filled('password_confirmation'))) {
            $this->fail('لديك تعديلات في النموذج. احفظها أولًا أو أعد تحميل الصفحة لإنهاء الجلسات فقط.');
        }
        if ($new===null && $request->filled('password_confirmation')) $this->fail('أدخل كلمة المرور الجديدة أولًا.');
        if (!$revoke && !$rename && $new===null) $this->fail('غيّر اسم المستخدم أو أدخل كلمة مرور جديدة قبل الحفظ.');
        if ($new!==null) {
            if (strlen($new)>72 || str_contains($new,"\0")) $this->fail('كلمة المرور الجديدة طويلة جدًا أو تحوي رمزًا غير صالح. استخدم ٧٢ بايت على الأكثر.');
            if (Hash::check($new,$user->password)) $this->fail('اختر كلمة مرور مختلفة عن الحالية.');
        }
        // Fresh salt revokes other sessions even when the password itself stays the same.
        $hash=Hash::make($new??$v['current_password']);
        $summary=$revoke?'إنهاء الجلسات الأخرى':implode(' و',array_filter([
            $rename?'تعديل اسم المستخدم':null,$new!==null?'تغيير كلمة المرور':null,
        ]));
        DB::transaction(function() use ($user,$v,$hash,$summary) {
            if (DB::table('staff')->where('login',$v['login'])->where('id','<>',$user->id)->exists()) {
                $this->fail('اسم المستخدم مستخدم بالفعل. اختر اسمًا آخر.');
            }
            $count=DB::table('staff')->where(['id'=>$user->id,'owner'=>1,'active'=>1,'password'=>$user->password])
                ->update(['login'=>$v['login'],'password'=>$hash]);
            abort_unless($count===1,409);
            DB::table('admin_log')->insert(['actor'=>$user->login,'event'=>'حساب المالك','details'=>$summary]);
        });
        $user->password=$hash;
        $request->session()->regenerate(true);
        $request->session()->put('owner_stamp',$this->ownerStamp($user));
        return redirect($redirect)->with('ok',$revoke?'تم تسجيل خروج المالك من الأجهزة الأخرى.':'حُفظت بياناتك لجميع الفروع، وانتهت جلسات المالك الأخرى.');
    }

    private function available($user){
        $branches=DB::table('branches')->where('active',1);
        if (!$user->owner) $branches->whereIn('slug',DB::table('grants')->select('branch')->where('staff_id',$user->id));
        return $branches->get()->keyBy('slug');
    }

    public function home(){
        $user=$this->user();
        if (!$user) return view('login',['setup'=>!Hosted::ready()||\App\ResetBooks::pending(),'trustedSetup'=>\App\ResetBooks::trusted(request())]);
        $name=match(request()->query('guide')){
            'cost-centers-v1'=>'SarahTech-Cost-Centers-AR.pdf',
            'cost-centers-v2'=>'SarahTech-Cost-Centers-v2-AR.pdf',
            'cost-centers-v3'=>'SarahTech-Cost-Centers-v3-AR.pdf',
            'operations-v1'=>'SarahTech-Operations-AR.pdf',
            default=>null,
        };
        if ($name!==null) {
            $file=resource_path('views/'.$name);
            abort_unless(is_file($file) && !is_link($file),404);
            $headers=['Content-Type'=>'application/pdf','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store, max-age=0'];
            $response=request()->query('download')==='1'
                ? response()->download($file,$name,$headers)
                : response()->file($file,$headers)->setContentDisposition('inline',$name);
            return $response->setPrivate()->setMaxAge(0);
        }
        $branches=$this->available($user);
        if ($branches->isEmpty()) return view('guide',['standalone'=>true,'title'=>'دليل الاستخدام','visiblePages'=>[]]);
        $slug=$branches->has(session('branch'))?session('branch'):$branches->keys()->first();
        session()->keep('backup_warning');
        return redirect("/b/$slug/dashboard");
    }

    private function fail($msg): never {
        throw ValidationException::withMessages(['form'=>$msg]);
    }

    public function login(Request $request){
        $data=$request->validate(['login'=>'required|string|max:60','password'=>'required|string|max:72']);
        if ($request->boolean('setup')) {
            $reset=\App\ResetBooks::pending();
            abort_if(Hosted::ready()&&!$reset,403);
            $request->validate(['password'=>'required|string|min:10|max:72|confirmed']);
            $activation=$request->input('activation');
            if (!\App\ResetBooks::trusted($request) && (!is_string($activation) || strlen($activation)!==40 ||
                !password_verify($activation,config('activation')))) $this->fail('انتهت مهلة الإعداد أو رمز التفعيل غير صحيح. أدخل رمز التفعيل الخاص.');
            if(strlen($data['password'])>72||str_contains($data['password'],"\0"))$this->fail('راجع طول كلمة المرور.');
            if($reset)\App\ResetBooks::createOwner($data['login'],Hash::make($data['password']));
            else Hosted::install($data['login'],Hash::make($data['password']));
        }
        abort_unless(Hosted::ready(),403);
        $user=DB::table('staff')->where('login',$data['login'])->where('active',1)->first();
        if (!$user || !Hash::check($data['password'],$user->password)) $this->fail('بيانات الدخول غير صحيحة أو الحساب غير نشط.');
        $request->session()->regenerate();
        session()->forget(['reset_preview','factory_grant']);
        session(['book_set'=>basename(Branches::root()),'staff'=>$user->id,'staff_version'=>(int)DB::table('admin_log')->where('event','staff-session-'.$user->id)->max('id')]);
        if ($user->owner) session(['owner_stamp'=>$this->ownerStamp($user)]);
        DB::table('admin_log')->insert(['actor'=>$user->login,'event'=>'تسجيل دخول']);
        session()->forget('daily_snapshot');
        if ($user->owner) {
            try { Branches::dailyBackup();session(['daily_snapshot'=>date('Y-m-d')]); }
            catch (\Throwable $error) {
                report($error);
                session()->flash('backup_warning','تعذّر النسخ اليومي. راجع سجل النظام وأنشئ نسخة يدوية من إدارة النظام.');
            }
        }
        return redirect('/');
    }

    public function logout(Request $request){
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    private function context(string $slug){
        $user=$this->user();
        abort_unless($user,403);
        $branches=$this->available($user);
        $branch=$branches->get($slug);
        abort_unless($branch,403);
        if(session('daily_snapshot')!==date('Y-m-d')){
            try{Branches::dailyBackup();session(['daily_snapshot'=>date('Y-m-d')]);}
            catch(\Throwable $problem){
                report($problem);
                session()->flash('backup_warning','تعذّر إنشاء النسخة اليومية، أبلغ مالك النظام للمراجعة.');
            }
        }
        $role=$user->owner?'manager':DB::table('grants')->where(['staff_id'=>$user->id,'branch'=>$slug])->value('role');
        $manage=$role==='manager';
        $write=$manage || in_array($role,['operator','accountant'],true);
        $financial=$manage||in_array($role,['viewer','accountant'],true);
        $db=Branches::open($slug);
        $base=url("/b/$slug");
        return compact('user','branch','branches','role','write','manage','financial','slug','db','base');
    }

    public function show(Request $r,string $slug,string $page){
        if (!$this->user()) return redirect('/');
        $ctx=$this->context($slug);
        extract($ctx);
        session(['branch'=>$slug]);
        $titles=['guide'=>'دليل الاستخدام','dashboard'=>'نظرة عامة','catalog'=>'البيانات الأساسية','new'=>'تسجيل حركة','documents'=>'المستندات',
            'inventory'=>'أرصدة المخازن','accounts'=>'أرصدة الأطراف','cash'=>'حركة الخزائن','journal'=>'دفتر اليومية',
            'dues'=>'الأقساط المستحقة','settings'=>'إعدادات الفرع','admin'=>'إدارة النظام','history'=>'سجل العمليات',
            'detail'=>'تفاصيل المستند','overview'=>'مقارنة الفروع','backups'=>'النسخ الاحتياطي','owner'=>'حساب المالك','chart'=>'شجرة الحسابات','ledger'=>'دفتر الأستاذ العام','trial'=>'ميزان المراجعة'];
        $flow=new \App\CenterSystem($ctx);
        $flow->boot();
        $ctx['flow']=$flow;
        $range=$ctx['range']=\App\WorkScope::select($r,$ctx);
        $titles+=\App\CenterSystem::PAGES+\App\FinancePages::PAGES+['centers'=>'مراكز التكلفة'];
        abort_unless(isset($titles[$page]),404);
        $title=$titles[$page];
        if($range->center!==null&&in_array($page,['catalog','new','detail','journal','performance','matching','dues','currency_rates'])){
            $flow->allowed=array_intersect_key($flow->allowed,[$range->center=>true]);
            $flow->duties=array_intersect_key($flow->duties,$flow->allowed);
            $flow->filterCenter=true;
        }
        $readAcross=$range->group||$range->center!==null;
        $summarize=$readAcross&&in_array($page,\App\WorkScope::BOOKS,true);
        if($page==='journal'&&!$financial)$summarize=false;
        if($summarize){
            if(in_array($page,['trial','ledger','valuation_usd']))abort_unless($financial,403);
            if($page==='overview')abort_unless($user->owner,403);
            if($flow->limited)$ctx['manage']=false;
            try{$combined=new \App\ScopeBook($range,$page,$r);}
            catch(ValidationException $e){
                if($r->boolean('export'))abort(422);
                return redirect("$base/$page")->withErrors($e->errors());
            }
            if($r->boolean('export'))return $combined->export();
            return view('app',$ctx+compact('page','title','titles','combined'));
        }
        if(($page==='new'&&!$flow->active)||
           ($page==='detail'&&(!$r->filled('id')||($range->center!==null&&!$db->table('cc_queue')->where('doc',(int)$r->query('id'))->where('center',$range->center)->exists())))||
           (in_array($page,['matching','performance','valuation_usd'])&&!$flow->active)||
           ($page==='currency_rates'&&!\App\CenterSystem::exists($db))){
            $notice=match($page){
               'detail'=>'اختر مستندًا من نطاق المنشأة أو المركز الحالي.',
               'currency_rates'=>'ابدأ بتجهيز البطاقات حتى تتاح أسعار الصرف.',
               default=>'تحتاج هذه الشاشة إلى مركز تشغيلي نشط ومراجعة مفعّلة.'
            };
            return view('app',$ctx+compact('page','title','titles','notice'));
        }
        $titles+=\App\CenterSystem::PAGES;
        if($flow->active){
            $flow->scopeReads($page);
            if($flow->limited)$ctx['manage']=$manage=false;
            if($page==='journal'&&!$financial){
                $ctx['financial']=$financial=true;
                $ctx['queueOnly']=true;
            }
        }
        $titles+=\App\FinancePages::PAGES+['centers'=>'مراكز التكلفة'];
        if(isset(\App\CenterSystem::PAGES[$page])){
            abort_unless($page==='workshops'||($page==='currency_rates'&&\App\CenterSystem::exists($db))||$flow->active,403);
            if($page==='workshops')abort_unless($user->owner||$role==='manager',403);
            if($page==='valuation_usd')abort_unless($financial,403);
            $title=$titles[$page];
            $extra=[];
            if($page==='valuation_usd'){
                try{$extra['reportData']=$flow->statement($r);}
                catch(ValidationException $e){return redirect("$base/dashboard")->withErrors($e->errors());}
            }
            return view('app',$ctx+compact('page','title','titles')+$extra);
        }
        if($page==='new'&&!$flow->active)return redirect("$base/dashboard")->withErrors(['setup'=>'الإدخال متوقف لحين تجهيز المراكز.']);
        if($flow->active&&$page==='new'){
            abort_unless($write,403);
            $title=$titles[$page];$editingTicket=null;
            $type=$r->query('type','sale');
            if($r->filled('edit')&&!$range->group){
                $editingTicket=$db->table('cc_queue')->where('status','pending')->find((int)$r->query('edit'));
                abort_unless($editingTicket&&($flow->can($editingTicket->center,'review')||($flow->can($editingTicket->center,'enter',$editingTicket->kind)&&$editingTicket->author===$user->id)),403);
                $type=$editingTicket->kind;
            }
            $types=config('erp.types');
            abort_unless(is_string($type)&&isset($types[$type]),404);
            $entities=$db->table('entities')->orderBy('name')->get()->keyBy('id');
            return view('app',$ctx+compact('page','title','titles','editingTicket','types','type','entities'));
        }
        if(!empty($ctx['queueOnly'])){
            $title=$titles[$page];
            return view('app',$ctx+compact('page','title','titles'));
        }
        if(isset(\App\FinancePages::PAGES[$page])||in_array($page,['centers','chart','trial','ledger','journal'],true))abort_unless($financial,403);
        if(isset(\App\FinancePages::PAGES[$page]))return \App\FinancePages::page($r,$ctx,$titles,$page);
        if ($page==='centers') {
            $title=$titles[$page];
            try{
                $f=$r->validate(['currency'=>'nullable|string|size:3','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','edit'=>'nullable|string|digits_between:1,9']);
                $currency=$f['currency']??$branch->currency;
                $from=$f['from']??'';$to=$f['to']??date('Y-m-d');
                \App\LocalBooks::check($from<=$to && in_array($currency,$flow->currencies,true),'راجع العملة ونطاق التاريخ.');
            }catch(ValidationException $invalid){return redirect("$base/centers")->withErrors($invalid->errors());}
            $metric=\App\LocalBooks::summary($db,$currency,$from,$to,$flow);
            $edit=$f['edit']??null;
            if($edit){abort_unless($manage,403);abort_unless(isset($metric['centers'][$edit]),404);}
            return view('app',$ctx+compact('page','title','titles','currency','from','to','edit')+$metric);
        }
        
        abort_unless(isset($titles[$page]),404);
        if ($page==='new') abort_unless($write,403);
        if (in_array($page,['admin','overview','owner','backups'])) abort_unless($user->owner,403);
        if (in_array($page,['settings','history'])) abort_unless($manage,403);
        $title=$titles[$page];
        if ($page==='backups')return view('app',$ctx+compact('page','title','titles')+\App\BackupCenter::page($slug));
        if ($page==='guide')return view('app',$ctx+compact('page','title','titles'));
        if ($page==='trial') {
            try {
                $trial=new \App\TrialBalance($db,$branch,$r);
            } catch (ValidationException $invalid) {
                if($r->boolean('export'))return response(implode("\n",array_merge(...array_values($invalid->errors()))),422,['Content-Type'=>'text/plain; charset=UTF-8']);
                return redirect($base.'/trial')->withErrors($invalid->errors());
            }
            if($r->boolean('export'))return $trial->export($slug,$flow);
            return view('app',$ctx+compact('page','title','titles','trial'));
        }

        if ($page==='ledger') {
            try {
                $book=new \App\GeneralLedger($db,$branch,$r);
            } catch (ValidationException $invalid) {
                return redirect($base.'/ledger')->withErrors($invalid->errors());
            }
            if($r->boolean('export'))return $book->export($slug);
            $full=$r->boolean('full');
            $index=$full?1:min($book->pages(),max(1,(int)$r->query('p',1)));
            return view('app',$ctx+compact('page','title','titles','book','full','index'));
        }
        if ($page==='chart') {
            $f=$r->validate(['currency'=>'nullable|string|size:3','to'=>'nullable|date_format:Y-m-d',
                'edit'=>'nullable|string|digits_between:1,10','parent'=>'nullable|string|digits_between:1,8','focus'=>'nullable|string|digits_between:1,10']);
            $currency=$f['currency']??$branch->currency;
            abort_unless(in_array($currency,$flow->currencies,true),422);
            $until=$f['to']??date('Y-m-d');
            $chart=new \App\Chart;
            $balances=$chart->balances($db,$currency,$until);
            $usdBalances=$flow->netUSD(['currency'=>$currency,'to'=>$until]);
            $editing=$f['edit']??null; $adding=$f['parent']??null;
            if ($editing || $adding) {
                abort_unless($user->owner,403);
                abort_if($editing && $adding,422);
                abort_unless($editing?isset($chart->nodes[$editing]):!empty($chart->nodes[$adding]['group']),404);
            }
            $focus=$f['focus']??null;
            $params=['currency'=>$currency,'to'=>$until];
              $changes=$user->owner?DB::table('admin_log')->where('event','شجرة الحسابات')->orderByDesc('id')->limit(30)->get():[];
              if($r->boolean('export')){
                  return response()->streamDownload(function()use($chart,$currency,$until,$balances,$branch,$usdBalances){
                      $fp=fopen('php://output','w');fwrite($fp,"\xEF\xBB\xBF");
                      $safe=static fn($v)=>preg_match('/^[\s\p{Cf}]*[=+@-]/u',(string)$v)?"'".$v:$v;
                      $write=static fn($line)=>fputcsv($fp,array_map($safe,$line),',','"','');
                      $write(['الرقم','الحساب','الأب','النوع','الطبيعة','الحالة','العملة','حتى','مدين','دائن','الفرع','المستوى','المسار','الربط','حركة مدين','حركة دائن','عدد السطور','آخر حركة','الصافي USD']);
                      foreach($chart->nodes as $n){
                          $key=$n['code']; $net=$balances[$key]??0; $a=$chart->activity[$key]??[];
                          $write([$key,$n['name'],$n['parent'],$n['group']?'مجموعة':'تفصيلي',$n['side'],$n['active']?'نشط':'موقوف',$currency,$until,
                              $n['group']?'':Reports::money(max(0,$net)), $n['group']?'':Reports::money(max(0,-$net)),
                              $branch->name,$n['level'],$n['path'],$n['usage'],
                              $n['group']?'':Reports::money($a['dr']??0),$n['group']?'':Reports::money($a['cr']??0),
                              $n['group']?'':($a['lines']??0),$a['last']??'', $n['group']?'':(array_key_exists($key,$usdBalances)&&$usdBalances[$key]===null?'—':Reports::money($usdBalances[$key]??0))]);
                      }
                      fclose($fp);
                  },"$slug-chart-$currency-$until.csv",['Content-Type'=>'text/csv; charset=UTF-8']);
              }
              return view('app',$ctx+compact('page','title','titles','chart','currency','until','balances','usdBalances','editing','adding','focus','params','changes'));
        }
        if ($page==='owner') {
            $changes=DB::table('admin_log')->where('event','حساب المالك')->orderByDesc('id')->limit(5)->get();
            return view('app',$ctx+compact('page','title','titles','changes'));
        }
        $entities=$page==='catalog'?null:$db->table('entities')->orderBy('name')->get()->keyBy('id');
        $types=config('erp.types'); $kinds=config('erp.kinds');
        $type=$r->query('type','sale');
        $kind=$r->query('kind','customer');
        abort_unless(is_string($kind) && isset($kinds[$kind]) && is_string($type) && isset($types[$type]),404);
        if($page==='catalog'){
            $cat=\App\Catalog::listing($db,$r,$kind,$write);
            return view('app',$ctx+compact('page','title','titles','kinds','kind','cat'));
        }
        $report=new Reports($db);
        $extra=[];
        if ($page==='settings' && $r->filled('review')){
            try{
                $v=$r->validate(['review'=>'required|date_format:Y-m-d|before_or_equal:today']);
                $extra['review']=\App\PeriodReview::inspect($db,$branch,$v['review']);
            }catch(ValidationException $e){return redirect("$base/settings")->withErrors($e->errors());}
        }
        if ($page==='detail') $extra=$report->detail((int)$r->query('id'));
        if ($page==='dashboard') $extra=$report->dashboard();
        if ($page==='overview'){
            foreach($branches as $b) $extra['summary'][$b->slug]=(new Reports(Branches::open($b->slug)))->summary();
        }
        if ($page==='admin'){
            $extra['lastBackup']=Branches::lastBackup();
            $extra['staff']=DB::table('staff')->select('id','login','active')->where('owner',0)->get();
            $extra['roles']=DB::table('grants')->where('branch',$slug)->pluck('role','staff_id');
            $extra['log']=DB::table('admin_log')->orderByDesc('id')->limit(12)->get();
        }
        if (in_array($page,['documents','inventory','accounts','cash','journal','dues','history'])){
            $f=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','currency'=>'nullable|string|size:3','entity'=>'nullable|integer','q'=>'nullable|string|max:100','gl'=>'nullable|string|digits_between:1,10']);
            if (!empty($f['to']) && !empty($f['from']) && $f['from']>$f['to']) return redirect("$base/$page")->withErrors(['from'=>'تاريخ البداية بعد النهاية.']);
            $extra=$report->table($page,$f);
            if($flow->active)$flow->enrich($extra,$page,$f);
            if($page==='inventory'&&$financial&&$flow->whole()){
                $end=$f['to']??date('Y-m-d');
                $valued=[];
                try{
                    $inventory=\App\Financials::build($db,$branch,'',$end);
                    $usdAt=\App\Financials::displayUsd($db,$branch,$end);
                    $names=$db->table('entities')->pluck('name','id');
                    foreach($inventory->inventory as $line){
                        $valued[$names[$line['store']]][$names[$line['item']]]=$usdAt($line['value']-$line['reserve']);
                    }
                }catch(ValidationException|\Brick\Math\Exception\MathException|\ArithmeticError $e){$valued=[];}
                $extra['headers'][]='صافي المخزون USD · بتاريخ القطع';
                foreach($extra['rows'] as &$stockRow)$stockRow[]=$valued[$stockRow[0]][$stockRow[1]]??'—';
                unset($stockRow);
            }
            if($r->boolean('export')){
                return response()->streamDownload(function() use($extra){
                    $fp=fopen('php://output','w');echo "\xEF\xBB\xBF";
                    fputcsv($fp,$extra['headers']);
                    foreach($extra['rows'] as $row){
                        fputcsv($fp,array_map(fn($v)=>!is_numeric($v)&&preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v,$row));
                    }
                    fclose($fp);
                },"$slug-$page.csv",['Content-Type'=>'text/csv; charset=UTF-8']);
            }
        }
        return view('app',$ctx+compact('page','title','titles','entities','types','kinds','type','kind')+$extra);
    }

    public function save(Request $r,string $slug,string $action){
        if(in_array($action,['post','settings','finance','closing','allocate','entity','cc-config','cc-review','cc-report','center','grant','access','chart','organization','fund-route'],true)){
            abort_unless($this->user(),403);
            return \App\Organization::lock(in_array($action,['organization','chart','fund-route'],true),fn()=>
                \App\ClosingBook::locked($slug,fn()=>$this->writeAction($r,$slug,$action)));
        }
        return $this->writeAction($r,$slug,$action);
    }
    private function writeAction(Request $r,string $slug,string $action){
        $ctx=$this->context($slug);
        extract($ctx);
        abort_unless($write,403);
        $flow=new \App\CenterSystem($ctx);
        \App\WorkScope::checkWrite($r,$flow,$action);
        if($action==='organization')return \App\Organization::save($r,$flow);
        if($action==='fund-route')return \App\TreasuryRoutes::save($r,$flow);
        if($response=$flow->handle($r,$action))return $response;
        if ($action==='vault')return \App\BackupCenter::action($r,$user,$slug,$base);
        if ($action==='allocate'){
            abort_unless($manage||$role==='accountant',403);
            return \App\Settlements::save($r,$db,$branch,$user,$base);
        }
        if ($action==='scope')return \App\ClosingBook::scope($r,$user,$base);
        if ($action==='closing')return \App\ClosingBook::input($r,$db,$branch,$user,$base);
        if ($action==='finance' || $action==='center'){
            abort_unless($manage,403);
            return $action==='finance'?\App\FinData::save($r,$db,$branch,$user,$base):\App\LocalBooks::changeCenter($r,$db,$slug,$user,$base);
        }
        if ($action==='chart') return \App\Chart::save($r,$user,$base);
        if($action==='factory-reset'){
            abort_unless($user->owner,403);
            return \App\ResetBooks::handle($r,$action,$user,$slug,$base);
        }
        if ($action==='owner') return $this->changeOwner($r,$user,$base);
        $actor=$user->login;
        $target="$base/dashboard";
        $message='تم الحفظ بنجاح.';
        if ($action==='post')abort(403);
        if ($action==='entity') return \App\Catalog::create($db,$r,$actor,$slug,$base);
        abort_unless($manage,403);
        if ($action==='settings'){
            $v=$r->validate(['closed'=>'nullable|date_format:Y-m-d|before_or_equal:today']);
            if ($branch->closed && ($v['closed']??'')<$branch->closed) $this->fail('لا يمكن إعادة فتح فترة مقفلة من هذه الشاشة.');
            $v['allow_negative']=(int)$r->boolean('allow_negative');
            $vLog=[];
            if(!empty($v['closed']) && $v['closed']!==$branch->closed){
                $end=$v['closed'];
                $v['allow_negative']=(int)$branch->allow_negative;
                abort_unless($user->owner,403);
                $review=\App\PeriodReview::inspect($db,$branch,$end);
                if($review['blocks'])$this->fail(implode(' · ',$review['blocks']));
                $check=$r->validate(['stamp'=>'required|string|size:64','confirm'=>'accepted','reason'=>'nullable|string|max:400']);
                if(!hash_equals($review['stamp'],$check['stamp']))$this->fail('تغيرت البيانات بعد الفحص. أعد الفحص قبل الإقفال.');
                if($review['notices'] && empty($check['reason']))$this->fail('وثق سبب قبول التنبيهات قبل الإقفال.');
                $snapshot=Branches::backup();
                $manifest=json_decode(file_get_contents($snapshot.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
                \App\FinData::require(isset($manifest[$slug]) && hash_file('sha256',"$snapshot/$slug.sqlite")===$manifest[$slug],'تعذر التحقق من نسخة ما قبل الإقفال.');
                $vLog=['review'=>$review,'reason'=>$check['reason']??null,'snapshot'=>basename($snapshot),'digest'=>$manifest[$slug]];
            }
            DB::transaction(function()use($v,$actor,$slug,$vLog){
                DB::table('branches')->where('slug',$slug)->update($v);
                DB::table('admin_log')->insert(compact('actor')+['event'=>'settings','details'=>$slug.' '.json_encode($v+$vLog,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            });
            return redirect("$base/settings")->with('ok',$message);

        } else {
            abort_unless($user->owner,403);
            $target="$base/admin";
            if ($action==='access'){
                $v=$r->validate(['staff_id'=>'required|integer','active'=>'required|in:0,1','confirm'=>'accepted']);
                DB::transaction(function()use($v,$actor){
                    $staff=DB::table('staff')->where('owner',0)->find($v['staff_id']);
                    abort_unless($staff,404);
                    if((int)$staff->active===(int)$v['active'])$this->fail('حالة الحساب تغيّرت. حدّث الشاشة.');
                    DB::table('staff')->where(['id'=>$staff->id,'owner'=>0])->update(['active'=>(int)$v['active']]);
                    DB::table('admin_log')->insert(compact('actor')+['event'=>'staff-session-'.$staff->id,'details'=>$staff->login.' · '.($v['active']?'تفعيل':'تعطيل')]);
                });
                return redirect("$base/admin")->with('ok','تم تحديث حالة الحساب لجميع المنشآت.');
            }elseif ($action==='grant'){
                $v=$r->validate(['staff_id'=>'required|integer','role'=>'required|in:viewer,operator,accountant,manager,none']);
                abort_unless(DB::table('staff')->where('owner',0)->find($v['staff_id']),404);
                $key=['staff_id'=>$v['staff_id'],'branch'=>$slug];
                if($v['role']==='none') DB::table('grants')->where($key)->delete();
                else DB::table('grants')->updateOrInsert($key,['role'=>$v['role']]);
                $details=json_encode($v);
            }elseif($action==='staff'){
                $v=$r->validate(['login'=>'required|string|max:60|unique:staff,login','password'=>'required|string|min:10|max:72','role'=>'required|in:viewer,operator,accountant,manager']);
                DB::transaction(function() use($v,$slug){
                    $id=DB::table('staff')->insertGetId(['login'=>$v['login'],'password'=>Hash::make($v['password'])]);
                    DB::table('grants')->insert(['staff_id'=>$id,'branch'=>$slug,'role'=>$v['role']]);
                });
                $details=$v['login'];
            }elseif ($action==='branch'){
                $v=$r->validate(['slug'=>'required|regex:/^[a-z][a-z0-9_]{1,39}$/D|unique:branches,slug','name'=>'required|string|max:75|unique:branches,name','currency'=>'required|regex:/^[A-Z]{3}$/D']);
                Branches::provision(...$v);
                $details=$v['slug'];
                $target=url('/b/'.$v['slug'].'/dashboard');
            }elseif ($action==='backup'){
                $details=Branches::backup();
                $message='تم التحقق من النسخ وحفظها في '.$details;
            }else abort(404);
        }
        DB::table('admin_log')->insert(compact('actor')+['event'=>$action,'details'=>$slug.' '.$details]);
        return redirect($target)->with('ok',$message);
    }
}
