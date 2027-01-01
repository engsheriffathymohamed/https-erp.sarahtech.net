<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
if (count($argv)!==2 || !in_array($argv[1],['check','backup','upgrade'],true)) {
    fwrite(STDERR,"Usage: php maintain.php [check|backup|upgrade]\n");
    exit(2);
}
define('LARAVEL_START',microtime(true));
require __DIR__.'/bootstrap/isolation.php';
require __DIR__.'/vendor/autoload.php';
$app=require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try { echo App\Hosted::maintain($argv[1]).PHP_EOL; }
catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
