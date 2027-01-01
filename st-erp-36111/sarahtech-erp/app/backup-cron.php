<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$base=dirname(__DIR__);
if(!is_file($base.'/storage/erp-installed')||!is_file($base.'/storage/erp-key'))exit(1);
define('LARAVEL_START',microtime(true));
require $base.'/bootstrap/isolation.php';
require $base.'/vendor/autoload.php';
$app=require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try{
    App\BackupVault::tick();
    echo "Backup schedule checked.\n";
}catch(Throwable $e){
    report($e);
    fwrite(STDERR,"Scheduled backup failed. Check the private application log.\n");
    exit(1);
}
