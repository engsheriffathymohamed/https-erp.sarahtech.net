<?php
namespace App;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

final class BackupVault
{
    public const TYPES=['interval'=>'كل ٦ ساعات','daily'=>'يومية','weekly'=>'أسبوعية','monthly'=>'شهرية','annual'=>'سنوية','manual'=>'يدوية','safety'=>'قبل الاستعادة','factory'=>'قبل ضبط المصنع'];
    public const TIMES=[2,8,14,20];

    public static function ensure(bool $test):void
    {
        if(!$test)throw new RuntimeException('Backup verification failed');
    }

    public static function plan(DateTimeImmutable $now):array
    {
        $now=$now->setTimezone(new DateTimeZone('Africa/Cairo'));
        $slots=[$now->modify('yesterday')->setTime(20,0)];
        foreach(self::TIMES as $hour)$slots[]=$now->setTime($hour,0);
        $slots[]=$now->modify('tomorrow')->setTime(2,0);
        foreach($slots as $next){
            if($next>$now)break;
            $slot=$next;
        }
        $day=$slot->setTime(2,0);
        $type=match(true){
            $slot!=$day=>'interval',
            $day->format('m-d')==='01-01'=>'annual',
            $day->format('d')==='01'=>'monthly',
            $day->format('N')==='5'=>'weekly',
            default=>'daily'
        };
        return ['slot'=>$slot->getTimestamp(),'type'=>$type,'next'=>$next->getTimestamp()];
    }

    public static function expires(string $type,int $time):?int
    {
        $dt=(new DateTimeImmutable('@'.$time))->setTimezone(new DateTimeZone('Africa/Cairo'));
        return match($type){
            'interval'=>$time+48*3600,
            'daily'=>$dt->modify('+30 days')->getTimestamp(),
            'weekly'=>$dt->modify('+3 months')->getTimestamp(),
            'monthly'=>$dt->modify('+1 year')->getTimestamp(),
            default=>null
        };
    }

    public static function dir():string
    {
        $dir=storage_path('erp-vault');
        self::ensure(!is_link($dir) && (is_dir($dir)||mkdir($dir,0700)) && realpath($dir)===str_replace('/',DIRECTORY_SEPARATOR,$dir));
        return $dir;
    }

    public static function password():string
    {
        return hash_hmac('sha256','sarahtech:archive-password:v1',ERP_PRIVATE_KEY);
    }

    private static function save(string $path,array $data):void
    {
        $temp=$path.'.'.bin2hex(random_bytes(10));
        $body=json_encode($data,JSON_THROW_ON_ERROR);
        self::ensure(!is_link($path) && file_put_contents($temp,$body,LOCK_EX)===strlen($body) && rename($temp,$path));
    }

    public static function status():array
    {
        $path=storage_path('erp-vault/schedule.json');
        if(is_link(dirname($path))||is_link($path)||!is_file($path))return [];
        return json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
    }

    public static function warning():?string
    {
        try{
            $s=self::status();
            if(!$s)return 'لم تصل إشارة من مجدول النسخ بعد.';
            if(($s['error']??false))return 'تعذّر إكمال النسخ المجدول أو التحقق منه. راجع مساحة الاستضافة ومهمة النسخ.';
            if(($s['checked']??0)<time()-1200)return 'توقفت إشارة المجدول منذ أكثر من ٢٠ دقيقة.';
            if(($s['slot']??0)<self::plan(new DateTimeImmutable)['slot'] && ($s['next']??0)<time()-600)return 'تأخرت النسخة المجدولة. راجع مهمة النسخ.';
            if(($s['root']??'')!==basename(Branches::root()))return 'بانتظار أول نسخة مجدولة للمجموعة الحالية.';
            self::item($s['id'],false);
            if(!empty($s['review']))return 'تحتاج بعض ملفات النسخ السابقة إلى مراجعة.';
        }catch(Throwable){return 'تعذّرت قراءة حالة النسخ الاحتياطي.';}
        return null;
    }

    private static function signature(array $meta):string
    {
        return hash_hmac('sha256','vault:meta:'.json_encode($meta,JSON_THROW_ON_ERROR),ERP_PRIVATE_KEY);
    }

    public static function item(string $id,bool $verify=true):array
    {
        self::ensure(preg_match('/^[0-9]{8}_[0-9]{6}_[a-f0-9]{16}$/D',$id)===1);
        $path=self::dir().'/'.$id;
        foreach(['.json','.zip'] as $ext)self::ensure(is_file($path.$ext)&&!is_link($path.$ext)&&stat($path.$ext)['nlink']===1);
        $meta=json_decode(file_get_contents($path.'.json'),true,16,JSON_THROW_ON_ERROR);
        $mac=$meta['mac'];unset($meta['mac']);
        self::ensure(hash_equals(self::signature($meta),$mac)&&$meta['id']===$id&&filesize($path.'.zip')===$meta['size']);
        if($verify)self::ensure(hash_equals($meta['sha'],hash_file('sha256',$path.'.zip')));
        return $meta;
    }

    public static function items(bool &$review):array
    {
        $files=glob(self::dir().'/*_*.json');
        self::ensure(is_array($files));
        $rows=[];
        foreach(array_reverse($files) as $file){
            try{$rows[]=self::item(basename($file,'.json'),false);}
            catch(Throwable){$review=true;}
        }
        return $rows;
    }

    public static function tick():void
    {
        self::ensure(PHP_SAPI==='cli' && Hosted::ready());
        $dir=self::dir();
        $path=$dir.'/schedule.json';
        $state=[];
        try{
            $state=self::status();
            $plan=self::plan(new DateTimeImmutable);
            $root=basename(Branches::root());
            $review=false;
            $due=($state['slot']??0)<$plan['slot']||($state['root']??null)!==$root;
            if(!$due){
                try{self::item($state['id'],true);}
                catch(Throwable){$due=true;$review=true;}
            }
            if($due){
                $new=self::create($plan['type']);
                $state=$plan+['id'=>$new['id'],'created'=>$new['created'],'count'=>$new['count'],'size'=>$new['size'],'root'=>$root];
                // Only expire authenticated scheduled files, after a new verified snapshot of the same set.
                foreach(self::items($review) as $old){
                    $expiry=self::expires($old['type'],$old['created']);
                    if(!$expiry||$expiry>time()||$old['root']!==$root||$old['id']===$new['id'])continue;
                    try{
                        self::item($old['id']);
                        $stem=$dir.'/'.$old['id'];
                        self::ensure(unlink($stem.'.zip')&&unlink($stem.'.json'));
                    }catch(Throwable){$review=true;}
                }
                $state['review']=$review;
            }
            $state['error']=false;
            $state['checked']=time();
            self::save($path,$state);
        }catch(Throwable $e){
            $state['error']=true;
            $state['checked']=time();
            $state['engine']=class_exists(ZipArchive::class)&&ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256);
            self::save($path,$state);
            throw $e;
        }
    }

    public static function names():array
    {
        Hosted::verify('master');
        $slugs=DB::table('branches')->orderBy('slug')->pluck('slug')->all();
        self::ensure(!array_diff(array_keys(config('erp.branches')),$slugs) && !in_array('master',$slugs,true));
        $names=['master',...$slugs];
        self::ensure(count(glob(Branches::root().'/*.sqlite'))===count($names));
        foreach($slugs as $slug)Hosted::verify($slug);
        return $names;
    }

    private static function checkFile(string $path,string $slug):void
    {
        $db=new PDO('sqlite:'.$path,null,null,[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
        self::ensure($db->query('SELECT tag FROM erp_identity')->fetchColumn()===hash_hmac('sha256','file:'.$slug,ERP_PRIVATE_KEY)
            && (int)$db->query('PRAGMA user_version')->fetchColumn()===1
            && $db->query('PRAGMA integrity_check')->fetchColumn()==='ok'
            && !$db->query('PRAGMA foreign_key_check')->fetch());
    }

    public static function create(string $type):array
    {
        self::ensure(is_resource($GLOBALS['maintenanceLock']??null) && flock($GLOBALS['maintenanceLock'],LOCK_EX|LOCK_NB));
        self::ensure(isset(self::TYPES[$type]) && class_exists(ZipArchive::class)
            && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
            && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256,false));
        $names=self::names();
        $dir=self::dir();
        $created=time();
        $root=basename(Branches::root());
        $id=gmdate('Ymd_His',$created).'_'.bin2hex(random_bytes(8));
        $tmp="$dir/.pending-$id";
        self::ensure(mkdir($tmp,0700));
        $file="$tmp/backup.zip";
        $hashes=[];
        try{
            $zip=new ZipArchive;
            self::ensure($zip->open($file,ZipArchive::CREATE|ZipArchive::EXCL)===true);
            $key=self::password();
            foreach($names as $slug){
                $name=$slug.'.sqlite';
                $dest="$tmp/$name";
                $conn=$slug==='master'?DB::connection():Branches::open($slug);
                self::ensure($conn->statement('VACUUM INTO ?',[$dest]));
                self::checkFile($dest,$slug);
                $hashes[$slug]=hash_file('sha256',$dest);
                self::ensure($zip->addFile($dest,$name)&&$zip->setEncryptionName($name,ZipArchive::EM_AES_256,$key));
            }
            $manifest=json_encode(compact('id','root','created','type','hashes'),JSON_THROW_ON_ERROR);
            self::ensure($zip->addFromString('manifest.json',$manifest)&&$zip->setEncryptionName('manifest.json',ZipArchive::EM_AES_256,$key)&&$zip->close());
            unset($zip);
            self::read($file,$id,$names,null,[], $manifest);
            $sha=hash_file('sha256',$file);
            $size=filesize($file);
            $count=count($names);
            $meta=compact('id','created','type','count','root','size','sha');
            self::ensure($size>0 && is_string($sha) && !file_exists("$dir/$id.zip") && rename($file,"$dir/$id.zip"));
            self::save("$dir/$id.json",$meta+['mac'=>self::signature($meta)]);
            return $meta;
        }finally{
            unset($zip);
            foreach([...array_map(fn($s)=>"$tmp/$s.sqlite",$names),$file] as $part)if(is_file($part))@unlink($part);
            @rmdir($tmp);
        }
    }

    // Read only the expected entries. No user-supplied paths, archives or extractTo.
    public static function read(string $file,string $id,array $names,?string $stage,array $selected,?string $expected=null):void
    {
        $zip=new ZipArchive;
        self::ensure($zip->open($file,ZipArchive::RDONLY)===true);
        try{
            self::ensure($zip->numFiles===count($names)+1 && $zip->setPassword(self::password()));
            self::ensure($zip->statName('manifest.json')['encryption_method']===ZipArchive::EM_AES_256);
            $raw=$zip->getFromName('manifest.json');
            self::ensure(is_string($raw)&&($expected===null||hash_equals($expected,$raw)));
            $manifest=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
            self::ensure($manifest['id']===$id && array_keys($manifest['hashes'])===$names);
            foreach($names as $slug){
                $name=$slug.'.sqlite';
                self::ensure($zip->statName($name)['encryption_method']===ZipArchive::EM_AES_256);
                $stream=$zip->getStream($name);
                self::ensure(is_resource($stream));
                try{
                    if($stage!==null && in_array($slug,$selected,true)){
                        $target=$stage.'/'.$name;
                        $out=fopen($target,'xb');
                        try{self::ensure(stream_copy_to_stream($stream,$out)>0&&fflush($out));}finally{fclose($out);}
                        $hash=hash_file('sha256',$target);
                        self::ensure(hash_equals($manifest['hashes'][$slug],$hash));
                        self::checkFile($target,$slug);
                    }else{
                        $ctx=hash_init('sha256');
                        hash_update_stream($ctx,$stream);
                        self::ensure(hash_equals($manifest['hashes'][$slug],hash_final($ctx)));
                    }
                }finally{fclose($stream);}
            }
        }finally{$zip->close();}
    }
}
