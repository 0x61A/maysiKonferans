<?php

/**
 * Her sayfanın en başında çağrılan başlangıç dosyası.
 * Ortam değişkenlerini, ayarları, temel backend yardımcılarını ve güvenli oturumu yükler.
 */

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

require_once ROOT_PATH . '/includes/env.php';
env_load(ROOT_PATH . '/.env');

require_once ROOT_PATH . '/includes/helpers.php';
require_once ROOT_PATH . '/includes/db.php';
require_once ROOT_PATH . '/includes/security.php';
require_once ROOT_PATH . '/includes/flash.php';
require_once ROOT_PATH . '/includes/validation.php';
require_once ROOT_PATH . '/includes/storage.php';
require_once ROOT_PATH . '/includes/audit.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/halls.php';
require_once ROOT_PATH . '/includes/sks.php';
require_once ROOT_PATH . '/includes/admin.php';
require_once ROOT_PATH . '/includes/documents.php';

$GLOBALS['config'] = require ROOT_PATH . '/config/app.php';
$GLOBALS['db_config'] = require ROOT_PATH . '/config/database.php';

date_default_timezone_set((string) config('timezone', 'Europe/Istanbul'));
setlocale(LC_TIME, config('locale') . '.UTF-8', (string) config('locale'));

send_security_headers();
start_secure_session();
