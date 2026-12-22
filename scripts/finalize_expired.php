<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/app/config/config.php';
spl_autoload_register(function(string $c): void {
    $parts=explode('\\',$c); $map=['Core'=>'core','Models'=>'models','Services'=>'services'];
    if (count($parts)!==3 || $parts[0]!=='App' || !isset($map[$parts[1]])) return;
    $file=BASE_PATH.'/app/'.$map[$parts[1]].'/'.$parts[2].'.php';
    if (is_file($file)) require $file;
});
App\Services\TrackerService::finalizeExpired();
echo "Expired mock attempts finalized.\n";
