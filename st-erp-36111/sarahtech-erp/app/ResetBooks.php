<?php
namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

final class ResetBooks
{
    // An empty user table by itself must never allow registration.
    public static function pending():bool
    {
        return Hosted::ready()
            && DB::table('sqlite_master')->where(['type'=>'table','name'=>'factory_setup'])->exists()
            && DB::table('factory_setup')->where('pending',1)->exists()
            && !DB::table('staff')->exists();
    }

    public static function trusted(Request $r):bool
    {
        $grant=$r->session()->get('factory_grant');
        return is_array($grant) && ($grant['until']??0)>=time()
            && ($grant['set']??null)===basename(Branches::root())
            && self::pending();
    }

    public static function createOwner(string $login,string $hash):void
    {
        // Conditional write first so a second setup request cannot win the same slot.
        DB::transaction(function()use($login,$hash){
            abort_unless(DB::table('factory_setup')->where('pending',1)->update(['pending'=>0])===1,409);
            abort_if(DB::table('staff')->exists(),409);
            DB::table('staff')->insert(['login'=>$login,'password'=>$hash,'owner'=>1]);
        });
    }

    public static function handle(Request $r,string $action,object $owner,string $slug,string $base)
    {
        abort_unless($action==='factory-reset' && $r->isMethod('post'),404);
        abort_unless($owner->owner && $owner->active && (int)session('staff')===(int)$owner->id,403);
        $back="$base/owner#factory-reset";
        $key='erp-owner-verify:'.$owner->id;
        if(RateLimiter::tooManyAttempts($key,5)){
            return redirect($back)->withErrors(['reset'=>'محاولات كثيرة. أعد المحاولة بعد دقيقة.']);
        }
        RateLimiter::hit($key,60);
        // Read the password only from the request body. Never flash it back.
        $pass=$r->post('current_password');
        if(!is_string($pass)||$pass===''||strlen($pass)>72||!Hash::check($pass,$owner->password)){
            return redirect($back)->withErrors(['reset'=>'كلمة مرور المالك غير صحيحة. لم يتغيّر شيء.']);
        }
        RateLimiter::clear($key);
        $lock=$GLOBALS['maintenanceLock']??null;
        if(!is_resource($lock)||!flock($lock,LOCK_EX|LOCK_NB)){
            return redirect($back)->withErrors(['reset'=>'تجري عملية أخرى. لم يتغيّر شيء. حاول لاحقًا.']);
        }
        try{
            clearstatcache();
            BackupVault::ensure(Hosted::ready() && DB::connection()->getDatabaseName()===Branches::root().'/master.sqlite'
                && DB::table('staff')->where(['id'=>$owner->id,'active'=>1,'owner'=>1,'password'=>$owner->password])->exists());
            $meta=BackupVault::create('factory');
            $ref=$meta['id'];
            BackupVault::ensure(BackupVault::item($ref)['count']===count(BackupVault::names()));
            $dir=storage_path('erp-set-'.bin2hex(random_bytes(16)));
            BackupVault::ensure(mkdir($dir,0700));
            $branches=config('erp.branches');
            BackupVault::ensure(count($branches)===19&&!isset($branches['master']));
            $master=Hosted::stageDatabase($dir,'master');
            $master->beginTransaction();
            $master->exec('CREATE TABLE factory_setup (id INTEGER PRIMARY KEY CHECK(id=1), pending INTEGER NOT NULL CHECK(pending IN (0,1)))');
            $master->exec('INSERT INTO factory_setup VALUES(1,1)');
            $add=$master->prepare('INSERT INTO branches(slug,name,currency) VALUES (?,?,?)');
            foreach($branches as $key=>[$name,$currency]){
                Hosted::stageDatabase($dir,$key);
                $add->execute([$key,$name,$currency]);
            }
            $master->commit();
            unset($add,$master);
            $audit=json_encode(['at'=>gmdate('c'),'source'=>basename(Branches::root()),'backup'=>$ref,'actor'=>$owner->id],JSON_THROW_ON_ERROR);
            BackupVault::ensure(file_put_contents("$dir/reset.json",$audit,LOCK_EX)===strlen($audit));
            // Only the final signed selector switch changes the active databases.
            Hosted::publishFactory($dir,array_keys($branches));
        }catch(Throwable $e){
            report($e);
            return redirect($back)->withErrors(['reset'=>'توقفت العملية قبل تبديل الدفاتر. راجع سلامة النسخ الاحتياطية والمساحة المتاحة.']);
        }
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        $r->session()->put('factory_grant',['set'=>basename($dir),'until'=>time()+900]);
        return redirect('/')->with('ok','اكتملت استعادة ضبط المصنع. لا يوجد مالك حاليًا. يمكنك إنشاء حساب جديد من هذه الجلسة خلال ١٥ دقيقة. مرجع النسخة المشفّرة '.$ref);
    }
}
