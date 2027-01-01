<?php
namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PDO;
use Throwable;

final class BackupCenter
{
    public static function page(string $slug):array
    {
        $review=false;$archives=[];$schedule=[];
        try{
            $schedule=BackupVault::status();
            $archives=BackupVault::items($review);
        }catch(Throwable $e){report($e);$review=true;}
        $preview=session('vault_preview');
        if(($preview['until']??0)<time()||($preview['slug']??'')!==$slug)$preview=null;
        $choices=DB::table('branches')->orderBy('name')->pluck('name','slug')->all();
        $next=BackupVault::plan(new \DateTimeImmutable)['next'];
        return compact('review','archives','schedule','preview','choices','next');
    }

    private static function stamp(array $names):string
    {
        $hashes=[basename(Branches::root())];
        foreach($names as $name){
            foreach(['','-wal'] as $suffix){
                $path=Branches::root().'/'.$name.'.sqlite'.$suffix;
                BackupVault::ensure(!is_link($path));
                if(is_file($path)){
                    $hashes[$name.$suffix]=hash_file('sha256',$path);
                    BackupVault::ensure(is_string($hashes[$name.$suffix]));
                }
            }
        }
        return hash('sha256',json_encode($hashes,JSON_THROW_ON_ERROR));
    }

    private static function audit(object $user,string $op,string $id):void
    {
        DB::table('admin_log')->insert(['actor'=>$user->login,'event'=>'vault-'.$op,'details'=>$id]);
    }

    public static function action(Request $r,object $user,string $slug,string $base)
    {
        abort_unless($user->owner && $user->active && (int)session('staff')===(int)$user->id,403);
        $url="$base/backups";
        $op=$r->input('op');
        abort_unless(in_array($op,['create','key','download','preview','confirm','cancel'],true),404);
        $plan=$r->session()->pull('vault_preview');
        if($op==='cancel')return redirect($url)->with('ok','ألغيت المعاينة.');
        if($op==='confirm' && (!$plan||$plan['slug']!==$slug||$plan['until']<time()||$plan['owner']!==$user->id||
            $r->input('ticket')!==$plan['ticket']||$r->input('phrase')!==$plan['phrase']||!$r->boolean('accept'))){
            return redirect($url)->withErrors(['vault'=>'انتهت المعاينة أو لم يكتمل التأكيد. ابدأ من جديد.']);
        }
        if($op!=='preview'){
            $limit='erp-owner-verify:'.$user->id;
            if(RateLimiter::tooManyAttempts($limit,5))return redirect($url)->withErrors(['vault'=>'محاولات كثيرة. حاول بعد دقيقة.']);
            RateLimiter::hit($limit,60);
            $pass=$r->input('current_password');
            if(!is_string($pass)||$pass===''||strlen($pass)>72||!Hash::check($pass,$user->password))
                return redirect($url)->withErrors(['vault'=>'كلمة مرور المالك غير صحيحة.']);
            RateLimiter::clear($limit);
        }
        if(in_array($op,['create','confirm'],true)){
            $lock=$GLOBALS['maintenanceLock']??null;
            if(!is_resource($lock)||!flock($lock,LOCK_EX|LOCK_NB))
                return redirect($url)->withErrors(['vault'=>'النظام مشغول الآن. حاول مجددًا بعد انتهاء العمليات الجارية.']);
        }
        try{
            BackupVault::ensure(Hosted::ready() && DB::table('staff')->where(['id'=>$user->id,'owner'=>1,'active'=>1,'password'=>$user->password])->exists());
            if($op==='create'){
                $meta=BackupVault::create('manual');
                self::audit($user,'create',$meta['id']);
                return redirect($url)->with('ok','حُفظت نسخة مشفّرة بعد فحص '.$meta['count'].' قاعدة وإعادة قراءتها من الأرشيف.');
            }
            $headers=['Cache-Control'=>'private, no-store, max-age=0','X-Content-Type-Options'=>'nosniff'];
            if($op==='key'){
                BackupVault::ensure(count(glob(BackupVault::dir().'/*_*.json'))>0);
                self::audit($user,'key','ZIP');
                return response(BackupVault::password(),200,$headers+['Content-Type'=>'application/octet-stream',
                    'Content-Disposition'=>'attachment; filename="SarahTech-ZIP-key.txt"']);
            }
            $id=$op==='confirm'?$plan['id']:$r->input('archive');
            BackupVault::ensure(is_string($id));
            $meta=BackupVault::item($id);
            $path=BackupVault::dir().'/'.$id.'.zip';
            if($op==='download'){
                self::audit($user,'download',$id);
                return response()->download($path,'SarahTech-'.$id.'.zip',$headers+['Content-Type'=>'application/zip'],'attachment')
                    ->setPrivate()->setMaxAge(0);
            }
            $names=BackupVault::names();
            if($op==='preview'){
                $scope=$r->input('scope');
                BackupVault::ensure($scope==='*'||($scope!=='master'&&in_array($scope,$names,true)));
                BackupVault::read($path,$id,$names,null,[]);
                $stamp=self::stamp($names);
                $label=$scope==='*'?'كل المنشآت والقاعدة المركزية':DB::table('branches')->where('slug',$scope)->value('name');
                session(['vault_preview'=>compact('id','scope','slug','stamp','label')+['owner'=>$user->id,'sha'=>$meta['sha'],
                    'created'=>$meta['created'],'until'=>time()+300,'ticket'=>bin2hex(random_bytes(24)),'phrase'=>'استعادة '.random_int(100000,999999)]]);
                return redirect($url.'#confirm-restore');
            }
            if($meta['sha']!==$plan['sha']||!hash_equals($plan['stamp'],self::stamp($names)))
                return redirect($url)->withErrors(['vault'=>'تغيرت البيانات بعد المعاينة. لم تبدأ الاستعادة.']);
            self::restore($plan,$names,$user);
        }catch(Throwable $e){
            report($e);
            return redirect($url)->withErrors(['vault'=>in_array($op,['preview','confirm'],true)?
                'توقفت الاستعادة قبل التفعيل. تحقق من سلامة الملف وتوافق المنشآت والمستخدمين والصلاحيات والإقفال ودليل الحسابات ومساحة التخزين.':
                'تعذر إكمال الطلب. راجع سلامة الأرشيف ومساحة الاستضافة ودعم ZIP المشفّر.']);
        }
        $r->session()->invalidate();$r->session()->regenerateToken();
        return redirect('/')->with('ok','اكتملت الاستعادة بعد حفظ نسخة أمان. سجّل الدخول مجددًا.');
    }

    private static function restore(array $plan,array $names,object $user):void
    {
        $dir=BackupVault::dir();
        $id=$plan['id'];
        $all=$plan['scope']==='*';
        $stage=storage_path('erp-set-'.bin2hex(random_bytes(16)));
        BackupVault::ensure(mkdir($stage,0700));
        $published=false;
        try{
            $selected=$all?$names:['master',$plan['scope']];
            BackupVault::read("$dir/$id.zip",$id,$names,$stage,$selected);
            $master=new PDO("sqlite:$stage/master.sqlite");
            $master->exec('PRAGMA foreign_keys=ON');
            $current=DB::connection()->getPdo();
            $tables=['branches','staff','grants'];
            if(!$all){
                // For a single branch the central definitions must also be identical.
                $sql="SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name!='admin_log' ORDER BY name";
                $tables=$current->query($sql)->fetchAll(PDO::FETCH_COLUMN);
                BackupVault::ensure($tables===$master->query($sql)->fetchAll(PDO::FETCH_COLUMN));
            }
            foreach($tables as $table){
                BackupVault::ensure(preg_match('/^[a-zA-Z_][a-zA-Z_0-9]*$/D',$table)===1);
                $query='SELECT * FROM "'.$table.'"';
                $a=$current->query($query)->fetchAll(PDO::FETCH_ASSOC);
                $b=$master->query($query)->fetchAll(PDO::FETCH_ASSOC);
                sort($a);sort($b);
                BackupVault::ensure($a===$b);
            }
            // Preserve the live audit history, including access revocations.
            if($all){
                $master->beginTransaction();
                $master->exec('DELETE FROM admin_log');
                $insert=$master->prepare('INSERT INTO admin_log(id,actor,event,details,created_at) VALUES(?,?,?,?,?)');
                foreach($current->query('SELECT id,actor,event,details,created_at FROM admin_log ORDER BY id',PDO::FETCH_ASSOC) as $row)
                    $insert->execute([$row['id'],$row['actor'],$row['event'],$row['details'],$row['created_at']]);
                $master->commit();
                unset($insert);
            }
            unset($master);
            $safety=BackupVault::create('safety');
            if(!$all){
                BackupVault::ensure(unlink("$stage/master.sqlite"));
                BackupVault::read($dir.'/'.$safety['id'].'.zip',$safety['id'],$names,$stage,array_diff($names,[$plan['scope']]));
            }
            $master=new PDO("sqlite:$stage/master.sqlite");
            $master->prepare('INSERT INTO admin_log(actor,event,details) VALUES(?,?,?)')
                ->execute([$user->login,'استعادة نسخة',$id.' / '.$plan['scope'].' / '.$safety['id']]);
            unset($master);
            Hosted::publishRestored($stage,array_slice($names,1));
            $published=true;
        }finally{
            if(!$published && Hosted::storageRoot()!==$stage){
                unset($insert,$master);
                foreach($names as $name){
                    $part="$stage/$name.sqlite";
                    if(is_file($part)&&!is_link($part))@unlink($part);
                }
                @rmdir($stage);
            }
        }
    }
}
