<?php
// Run before any Laravel service or package discovery.
$base = dirname(__DIR__);
umask(0077);
ini_set('display_errors','0');
$deny = static function (int $status=503): never {
    if (PHP_SAPI==="cli") { fwrite(STDERR,"Storage check or maintenance lock failed.\n"); exit(1); }
    http_response_code($status);
    exit("ERP unavailable. Check HTTPS, private storage and installation state.");
};
if (PHP_SAPI !== 'cli') {
    if (!in_array(strtolower($_SERVER['HTTPS']??''),['on','1'],true)
        || realpath($_SERVER['DOCUMENT_ROOT']??'') !== ERP_WEBROOT) $deny(403);
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}
if (!extension_loaded('pdo_sqlite') || !extension_loaded('mbstring') || is_file($base.'/.env')) $deny();
foreach (['storage','bootstrap/cache','storage/framework/views','storage/framework/sessions','storage/framework/cache/data','storage/logs'] as $dir) {
    $path=$base.'/'.$dir;
    if (!is_dir($path) && !@mkdir($path,0700,true) && !is_dir($path)) $deny();
    if (realpath($path)!==str_replace('/',DIRECTORY_SEPARATOR,$path) || !is_writable($path)) $deny();
}
foreach (['APP_CONFIG_CACHE','APP_ROUTES_CACHE','APP_SERVICES_CACHE','APP_PACKAGES_CACHE','APP_EVENTS_CACHE',
          'LARAVEL_STORAGE_PATH','VIEW_COMPILED_PATH','APP_BASE_PATH'] as $var) {
    if (getenv($var)!==false || isset($_SERVER[$var]) || isset($_ENV[$var])) $deny();
}
if (is_file($base.'/bootstrap/cache/config.php')) $deny();
$storage = $base.'/storage';
$lockPath=$storage.'/erp-maintenance.lock';
if (is_link($lockPath) || !($maintenanceLock=fopen($lockPath,'c')) ||
    !flock($maintenanceLock,(PHP_SAPI==='cli'?LOCK_EX:LOCK_SH)|LOCK_NB)) $deny();
$keyFile=$storage.'/erp-key';
if (is_link($keyFile)) $deny();
if (!is_file($keyFile)) {
    if (file_exists($storage.'/erp-installed') || file_exists($storage.'/erp-live')) $deny();
    $file=@fopen($keyFile,'xb');
    if (!$file || fwrite($file,random_bytes(32))!==32) $deny();
    fclose($file);
}
$key=file_get_contents($keyFile);
if (strlen($key)!==32) $deny();
define('ERP_PRIVATE_KEY','base64:'.base64_encode($key));
unset($key);
