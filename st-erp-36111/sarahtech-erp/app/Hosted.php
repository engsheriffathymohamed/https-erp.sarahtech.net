<?php
namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use RuntimeException;

final class Hosted
{
    private static function guard(bool $ok): void
    {
        if (!$ok) throw new RuntimeException('ERP isolation check failed. Inspect storage before proceeding.');
    }

    private static function marker(): string
    {
        return hash_hmac('sha256','sarahtech-hosted-v1',ERP_PRIVATE_KEY);
    }

    // The legacy installation marker remains valid until the owner confirms a switch.
    public static function storageRoot(): string
    {
        $flag=storage_path('erp-installed');
        self::guard(!is_link($flag));
        if(!file_exists($flag))return storage_path('erp-live');
        self::guard(is_file($flag) && filesize($flag)<=160);
        $raw=file_get_contents($flag);
        if(hash_equals(self::marker(),$raw))return storage_path('erp-live');
        self::guard(preg_match('/^(erp-set-[a-f0-9]{32}):[a-f0-9]{64}$/D',$raw,$match)===1);
        self::guard(hash_equals(self::setMarker($match[1]),$raw));
        return storage_path($match[1]);
    }

    private static function setMarker(string $set): string
    {
        return $set.':'.hash_hmac('sha256','sarahtech-active:'.$set,ERP_PRIVATE_KEY);
    }

    public static function ready(): bool
    {
        clearstatcache();
        $root=Branches::root();
        $flag=storage_path('erp-installed');
        self::guard(!is_link($root) && !is_link($flag));
        if (!file_exists($root) && !file_exists($flag)) return false;
        self::guard(is_dir($root) && realpath($root)===str_replace('/',DIRECTORY_SEPARATOR,$root)
            && is_file($flag) && self::storageRoot()===$root);
        return true;
    }

    private static function tag(string $slug): string
    {
        return hash_hmac('sha256','file:'.$slug,ERP_PRIVATE_KEY);
    }

    public static function verify(string $slug): void
    {
        self::guard(self::ready() && preg_match('/^[a-z][a-z0-9_]{1,39}$/D',$slug)===1);
        $dir=Branches::root();
        $path="$dir/$slug.sqlite";
        self::guard(!is_link($path) && is_file($path) && stat($path)['nlink']===1
            && realpath($path)===str_replace('/',DIRECTORY_SEPARATOR,$path));
        $pdo=new PDO('sqlite:'.$path,null,null,[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
        self::guard($pdo->query('SELECT tag FROM erp_identity')->fetchColumn()===self::tag($slug));
    }

    private static function newFile(string $file,string $contents=''): void
    {
        self::guard(!is_link($file) && !file_exists($file));
        $handle=fopen($file,'xb');
        self::guard($handle!==false);
        try {
            if ($contents!=='') self::guard(fwrite($handle,$contents)===strlen($contents));
            self::guard(fflush($handle));
        } finally { fclose($handle); }
    }

    private static function create(string $dir,string $slug): PDO
    {
        self::guard(preg_match('/^[a-z][a-z0-9_]{1,39}$/D',$slug)===1);
        $file="$dir/$slug.sqlite";
        foreach (['-wal','-shm','-journal'] as $ext) self::guard(!file_exists($file.$ext) && !is_link($file.$ext));
        self::newFile($file);
        $db=new PDO('sqlite:'.$file,null,null,[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READWRITE]);
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec('CREATE TABLE erp_identity (tag TEXT NOT NULL)');
        $db->prepare('INSERT INTO erp_identity VALUES (?)')->execute([self::tag($slug)]);
        $schema=file_get_contents(database_path($slug==='master'?'central.sql':'branch.sql'));
        self::guard(is_string($schema) && strlen($schema)>0);
        $db->exec($schema);
        $db->exec('PRAGMA user_version=1');
        self::guard($db->query('PRAGMA integrity_check')->fetchColumn()==='ok');
        return $db;
    }

    public static function stageDatabase(string $dir,string $slug): PDO
    {
        self::guard(preg_match('/^erp-set-[a-f0-9]{32}$/D',basename($dir))===1
            && $dir===storage_path(basename($dir)) && !is_link($dir)
            && realpath($dir)===str_replace('/',DIRECTORY_SEPARATOR,$dir) && $dir!==Branches::root());
        return self::create($dir,$slug);
    }

    public static function publishSet(string $dir,array $slugs): void
    {
        self::activate($dir,$slugs,false);
    }

    public static function publishRestored(string $dir,array $slugs): void
    {
        self::activate($dir,$slugs,true);
    }

    public static function publishFactory(string $dir,array $slugs):void
    {
        self::guard($slugs===array_keys(config('erp.branches')) && count($slugs)===19);
        self::activate($dir,$slugs,false,true);
    }

    private static function activate(string $dir,array $slugs,bool $restored,bool $factory=false): void
    {
        $set=basename($dir);
        self::guard(self::ready() && $dir===storage_path($set) && $dir!==Branches::root()
            && preg_match('/^erp-set-[a-f0-9]{32}$/D',$set)===1 && !is_link($dir));
        foreach(['master',...$slugs] as $slug){
            $file="$dir/$slug.sqlite";
            self::guard(is_file($file) && !is_link($file) && stat($file)['nlink']===1);
            $pdo=new PDO('sqlite:'.$file,null,null,[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
            self::guard($pdo->query('SELECT tag FROM erp_identity')->fetchColumn()===self::tag($slug)
                && $pdo->query('PRAGMA integrity_check')->fetchColumn()==='ok'
                && !$pdo->query('PRAGMA foreign_key_check')->fetch()
                && (int)$pdo->query('PRAGMA user_version')->fetchColumn()===1);
            self::guard($slug==='master'?
                (($factory ? ((int)$pdo->query('SELECT count(*) FROM staff')->fetchColumn()===0
                    && (int)$pdo->query('SELECT count(*) FROM grants')->fetchColumn()===0
                    && (int)$pdo->query('SELECT pending FROM factory_setup WHERE id=1')->fetchColumn()===1)
                    : (int)$pdo->query('SELECT count(*) FROM staff WHERE owner=1 AND active=1')->fetchColumn()===1) &&
                 (int)$pdo->query('SELECT count(*) FROM branches')->fetchColumn()===count($slugs)):
                ($restored || (int)$pdo->query('SELECT count(*) FROM documents')->fetchColumn()===0));
            unset($pdo);
        }
        $flag=storage_path('erp-installed');
        $temp=storage_path('erp-next-'.bin2hex(random_bytes(16)));
        self::newFile($temp,self::setMarker($set));
        self::guard(hash_equals(self::setMarker($set),file_get_contents($temp)) && self::ready());
        // Commit point. Keep all previous databases and backups intact.
        self::guard(rename($temp,$flag));
    }

    public static function install(string $login,string $hash): void
    {
        $path=storage_path('erp-install.lock');
        self::guard(!is_link($path));
        $lock=fopen($path,'c');
        self::guard($lock!==false && flock($lock,LOCK_EX));
        try {
            abort_if(self::ready(),409);
            $branches=config('erp.branches');
            self::guard(count($branches)===19 && !isset($branches['master']));
            $stage=storage_path('erp-stage-'.bin2hex(random_bytes(12)));
            self::guard(mkdir($stage,0700));
            $master=self::create($stage,'master');
            $master->beginTransaction();
            foreach ($branches as $slug=>[$name,$currency]) {
                self::create($stage,$slug);
                $master->prepare('INSERT INTO branches(slug,name,currency) VALUES (?,?,?)')
                    ->execute([$slug,$name,$currency]);
            }
            $master->prepare('INSERT INTO staff(login,password,owner) VALUES (?,?,1)')->execute([$login,$hash]);
            $master->commit();
            self::guard($master->query('PRAGMA integrity_check')->fetchColumn()==='ok');
            unset($master);
            self::guard(!self::ready());
            // A crash between marking and publishing must never reopen registration.
            self::newFile(storage_path('erp-installed'),self::marker());
            $dest=Branches::root();
            self::guard(!file_exists($dest) && !is_link($dest) && rename($stage,$dest));
            self::verify('master');
        } finally { fclose($lock); }
    }

    public static function addBranch(string $slug,string $name,string $currency): void
    {
        self::verify('master');
        DB::transaction(function() use ($slug,$name,$currency) {
            $file=Branches::root()."/$slug.sqlite";
            if (!preg_match('/^[a-z][a-z0-9_]{1,39}$/D',$slug) || $slug==='master'
                || is_link($file) || file_exists($file)
                || DB::table('branches')->where('slug',$slug)->orWhere('name',$name)->exists()) {
                throw ValidationException::withMessages(['slug'=>'الاسم أو الرمز محجوز أو يوجد ملف سابق لهذا الفرع. لم يتم استبداله.']);
            }
            DB::table('branches')->insert(compact('slug','name','currency'));
            self::create(Branches::root(),$slug);
        });
    }

    // Only a known, sequential upgrade can run. No schema repair on login or on upload.
    public static function maintain(string $operation): string
    {
        self::verify('master');
        $branches=DB::table('branches')->pluck('slug')->all();
        self::guard(!array_diff(array_keys(config('erp.branches')),$branches));
        $dbs=['master'=>DB::connection()];
        foreach ($branches as $slug) $dbs[$slug]=Branches::open($slug);
        $versions=[];
        foreach ($dbs as $slug=>$db) {
            $versions[$slug]=(int)$db->getPdo()->query('PRAGMA user_version')->fetchColumn();
            self::guard($versions[$slug]===1);
        }
        if ($operation==='check') return count($dbs).' verified databases; schema 1.';
        $dir=Branches::backup();
        foreach ($dbs as $slug=>$db) {
            $hashes=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
            self::guard(hash_file('sha256',"$dir/$slug.sqlite")===$hashes[$slug]);
        }
        if ($operation==='upgrade') {
            // Future versioned steps belong here, only after the verified full snapshot.
            return "Backup verified: $dir\nSchema 1 is current. No changes.";
        }
        return "Backup verified: $dir";
    }
}
