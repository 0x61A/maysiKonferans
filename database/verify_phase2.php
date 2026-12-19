<?php

/**
 * Faz 2 Kimlik Doğrulama, Oturum ve Yetkilendirme doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify_phase2.php
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/init.php';

if (!is_cli()) {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

if (!db_is_ready()) {
    fwrite(STDERR, "Hata: Tablolar bulunamadı. Önce migrate.php ve seed.php çalıştırın.\n");
    exit(1);
}

$passed = 0;
$failed = 0;

$check = static function (string $label, bool $condition, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
};

echo 'MAYSİ Faz 2 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

// 1. Tüm 4 aktif rol ile giriş ve ana sayfa yönlendirmesi
$expectedHomes = [
    'mehmet.yanbasan' => ['user', 'Mehmet2026!', 'dashboard.php'],
    'omer.dikbasan'   => ['staff', 'Omer2026!', 'staff-dashboard.php'],
    'fetret.zaman'    => ['sks', 'Fetret2026!', 'sks-dashboard.php'],
    'ahmet.kart'      => ['admin', 'AhmetKart2026!', 'admin-users.php'],
];

$allRolesOk = true;
foreach ($expectedHomes as $username => [$expectedRole, $password, $expectedHome]) {
    $_SESSION = [];
    auth_reset_cache();
    $res = auth_login($username, $password);
    if (
        !$res['ok']
        || ($res['user']['role'] ?? null) !== $expectedRole
        || auth_home_url((string) $res['user']['role']) !== $expectedHome
        || !auth_check()
    ) {
        $allRolesOk = false;
        break;
    }
    auth_logout();
}
$check('4 aktif rol için giriş ve ana sayfa eşleşmesi', $allRolesOk);

// 2. E-posta ile giriş desteği (@bartin.edu.tr)
$_SESSION = [];
auth_reset_cache();
$emailRes = auth_login('MEHMET.YANBASAN@bartin.edu.tr', 'Mehmet2026!');
$check('E-posta ile büyük/küçük harf duyarsız giriş', $emailRes['ok'] && ($emailRes['user']['username'] ?? '') === 'mehmet.yanbasan');
auth_logout();

// 3. Hatalı parola reddi
$_SESSION = [];
auth_reset_cache();
$badRes = auth_login('mehmet.yanbasan', 'YanlisParola!');
$check('Hatalı parola reddediliyor', !$badRes['ok'] && !auth_check());

// 4. Pasif hesap reddi (Haktan Temur)
$_SESSION = [];
auth_reset_cache();
$passiveRes = auth_login('haktan.temur', 'Haktan2026!');
$check('Pasif hesap girişi engelleniyor', !$passiveRes['ok'] && str_contains((string) $passiveRes['error'], 'pasif'));

// 5. user_sessions kaydı ve diğer oturumları kapatma
$_SESSION = [];
auth_reset_cache();
$firstLogin = auth_login('mehmet.yanbasan', 'Mehmet2026!');
$firstSid = (int) ($_SESSION['session_record_id'] ?? 0);
$userId = (int) ($firstLogin['user']['id'] ?? 0);

$_SESSION = [];
auth_reset_cache();
$secondLogin = auth_login('mehmet.yanbasan', 'Mehmet2026!');
$secondSid = (int) ($_SESSION['session_record_id'] ?? 0);

$beforeActive = auth_active_session_count($userId);
$revokedCount = auth_revoke_other_sessions($userId, $secondSid);
$afterActive = auth_active_session_count($userId);
$firstRevokedAt = db_fetch_value('SELECT revoked_at FROM user_sessions WHERE id = ?', [$firstSid]);
$secondRevokedAt = db_fetch_value('SELECT revoked_at FROM user_sessions WHERE id = ?', [$secondSid]);

$check(
    'Oturum kaydı ve diğer oturumları kapatma',
    $firstSid > 0 && $secondSid > $firstSid && $beforeActive >= 2 && $revokedCount >= 1 && $afterActive === 1 && $firstRevokedAt !== null && $secondRevokedAt === null
);
auth_logout();

// 6. "Beni hatırla" token üretimi, doğrulama, döndürme ve sahte çerez reddi
$_SESSION = [];
$_COOKIE = [];
auth_reset_cache();
$remLogin = auth_login('omer.dikbasan', 'Omer2026!', true);
$remSid = (int) ($_SESSION['session_record_id'] ?? 0);
$remRow = db_fetch_one('SELECT remember_selector, remember_token_hash FROM user_sessions WHERE id = ?', [$remSid]);
$selector = (string) ($remRow['remember_selector'] ?? '');
$oldHash = (string) ($remRow['remember_token_hash'] ?? '');

$knownValidator = bin2hex(random_bytes(32));
db_update('user_sessions', ['remember_token_hash' => hash('sha256', $knownValidator)], 'id = ?', [$remSid]);

$_SESSION = [];
auth_reset_cache();
$_COOKIE[AUTH_REMEMBER_COOKIE] = $selector . ':' . $knownValidator;
$restoredUser = auth_user();
$rotatedHash = (string) db_fetch_value('SELECT remember_token_hash FROM user_sessions WHERE id = ?', [$remSid]);

$_SESSION = [];
auth_reset_cache();
$_COOKIE[AUTH_REMEMBER_COOKIE] = $selector . ':' . str_repeat('0', 64);
$tamperedUser = auth_user();

$check(
    'Beni hatırla çerezi doğrulama, rotasyon ve sahte çerez reddi',
    $selector !== '' && $oldHash !== '' && $restoredUser !== null && $restoredUser['username'] === 'omer.dikbasan' && $rotatedHash !== hash('sha256', $knownValidator) && $tamperedUser === null
);
$_COOKIE = [];
$_SESSION = [];
auth_reset_cache();

// 7. Parola değiştirme ve force_password_change sıfırlama
$_SESSION = [];
auth_reset_cache();
$pwUserLogin = auth_login('mehmet.yanbasan', 'Mehmet2026!');
$pwUserId = (int) $pwUserLogin['user']['id'];
$pwSid = (int) $_SESSION['session_record_id'];
db_update('users', ['force_password_change' => 1], 'id = ?', [$pwUserId]);
auth_change_password($pwUserId, 'YeniParola2026!', $pwSid);
$forceFlag = (int) db_fetch_value('SELECT force_password_change FROM users WHERE id = ?', [$pwUserId]);
auth_logout();

$_SESSION = [];
auth_reset_cache();
$oldPwTry = auth_login('mehmet.yanbasan', 'Mehmet2026!');
$newPwTry = auth_login('mehmet.yanbasan', 'YeniParola2026!');
$check(
    'Parola değiştirme ve force_password_change sıfırlama',
    $forceFlag === 0 && !$oldPwTry['ok'] && $newPwTry['ok']
);
// Sonraki testler ve canlı demo için parolayı geri al
db_update('users', ['password_hash' => hash_password('Mehmet2026!')], 'id = ?', [$pwUserId]);
auth_logout();

// 8. Denetim kayıtları (audit_logs)
$authAuditCount = (int) db_fetch_value(
    "SELECT COUNT(*) FROM audit_logs WHERE action IN ('auth.login', 'auth.logout', 'auth.password_changed', 'auth.sessions_revoked')"
);
$check('Auth işlemleri audit_logs tablosuna kaydediliyor', $authAuditCount >= 4);

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
