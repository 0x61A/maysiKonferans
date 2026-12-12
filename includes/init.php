<?php

/**
 * Her sayfanın en başında çağrılan başlangıç dosyası.
 * Ayarları yükler, oturumu başlatır ve yardımcı fonksiyonları tanımlar.
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

require ROOT_PATH . '/includes/helpers.php';

$GLOBALS['config'] = require ROOT_PATH . '/config/app.php';

date_default_timezone_set(config('timezone'));
setlocale(LC_TIME, config('locale') . '.UTF-8', config('locale'));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
