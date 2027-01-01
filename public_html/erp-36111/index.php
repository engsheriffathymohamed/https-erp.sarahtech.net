<?php
define('LARAVEL_START', microtime(true));
ini_set('display_errors','0');
if (basename(__DIR__)!=='erp-36111' || basename(dirname(__DIR__))!=='public_html'
    || realpath($_SERVER['DOCUMENT_ROOT']??'')!==__DIR__) {
    http_response_code(403);
    exit('This site requires an independent document root.');
}
$private=dirname(__DIR__,2).'/st-erp-36111/sarahtech-erp';
if (realpath($private)!==str_replace('/',DIRECTORY_SEPARATOR,$private)
    || !is_file($private.'/bootstrap/isolation.php')) {
    http_response_code(503);
    exit('Private ERP directory unavailable.');
}
define('ERP_WEBROOT',__DIR__);
require $private.'/bootstrap/isolation.php';
require $private.'/vendor/autoload.php';
$app = require $private.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Illuminate\Http\Request::capture());
