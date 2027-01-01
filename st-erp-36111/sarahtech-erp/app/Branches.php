<?php
namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

class Branches
{
    public static function root(): string { return config('erp.root'); }

    public static function provision(string $slug,string $name,string $currency): void
    {
        Hosted::addBranch($slug,$name,$currency);
    }

    public static function open(string $slug): Connection
    {
        if ($slug==='master') throw new \InvalidArgumentException;
        Hosted::verify($slug);
        $key="branch_$slug";
        $settings=config('database.connections.sqlite');
        $settings['database']=self::root()."/$slug.sqlite";
        config(["database.connections.$key"=>$settings]);
        return DB::connection($key);
    }
    public static function lastBackup(): ?string
    {
        $manifests=glob(self::root().'/backups/*/manifest.json');
        if (!$manifests) return null;
        $timestamp=max(array_map('filemtime',$manifests));
        return date('Y-m-d H:i:s',$timestamp);
    }

    // Runs once on the first owner login of a day. Existing backups are never pruned here.
    public static function dailyBackup(): void
    {
        if (is_link(self::root()."/daily.lock") || is_link(self::root()."/daily.txt")) throw new \RuntimeException("Invalid backup marker");
        $lock=fopen(self::root().'/daily.lock','c');
        if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('Backup lock');
        try {
            $flag=self::root().'/daily.txt';
            if(is_file($flag) && trim(file_get_contents($flag))===date('Y-m-d')) return;
            self::backup();
            file_put_contents($flag,date('Y-m-d'));
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }

    public static function backup(): string
    {
        Hosted::verify("master");
        if (is_link(self::root()."/backups")) throw new \RuntimeException("Invalid backup path");
        $dir=self::root().'/backups/'.gmdate('Ymd_His').'_'.bin2hex(random_bytes(3));
        if (!mkdir($dir,0700,true)) throw new \RuntimeException('backup path');
        $hashes=[];
        foreach(['master',...DB::table('branches')->pluck('slug')->all()] as $slug){
            $conn=$slug==='master'?DB::connection():self::open($slug);
            $path="$dir/$slug.sqlite";
            $conn->statement('VACUUM INTO ?',[$path]);
            $check=new \PDO('sqlite:'.$path);
            if ($check->query('PRAGMA integrity_check')->fetchColumn()!=='ok' ||
                $check->query('PRAGMA foreign_key_check')->fetch()) throw new \RuntimeException("Backup failed $slug");
            $hashes[$slug]=hash_file('sha256',$path);
        }
        $data=json_encode($hashes,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(file_put_contents("$dir/manifest.json",$data)!==strlen($data)) throw new \RuntimeException('Manifest write failed');
        return $dir;
    }
}