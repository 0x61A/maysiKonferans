<?php

/**
 * Faz 5 Yönetici Paneli ve Uygulama İçi Bildirimler doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify_phase5.php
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

echo 'MAYSİ Faz 5 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

// 1. Yönetici istatistikleri
$stats = admin_stats();
$check(
    'Yönetici paneli başlangıç sayıları (6 kullanıcı, 5 aktif, 1 pasif, 5 birim)',
    $stats['total_users'] === 6
        && $stats['active_users'] === 5
        && $stats['passive_users'] === 1
        && $stats['total_units'] === 5
);

// 2. Admin girişi ve yeni kullanıcı oluşturma
$_SESSION = [];
auth_reset_cache();
$adminLogin = auth_login('ahmet.kart', 'AhmetKart2026!');
$admin = $adminLogin['user'];

$muhUnitId = (int) db_fetch_value("SELECT id FROM units WHERE slug = 'muhendislik'");
$createRes = admin_create_user([
    'name' => 'Zeynep Koç',
    'email' => 'zeynep.koc@bartin.edu.tr',
    'username' => 'zeynep.koc',
    'phone' => 'Dahili 1510',
    'unit_id' => $muhUnitId,
    'role' => 'staff',
    'active' => true,
    'force_password' => true,
], $admin);

$dupRes = admin_create_user([
    'name' => 'Kopya Kullanıcı',
    'email' => 'zeynep.koc@bartin.edu.tr',
    'username' => 'zeynep.koc',
    'unit_id' => $muhUnitId,
    'role' => 'user',
    'active' => true,
], $admin);

$createdId = (int) ($createRes['user_id'] ?? 0);
$tempPw = (string) ($createRes['temp_password'] ?? '');

$_SESSION = [];
auth_reset_cache();
$zeynepLogin = auth_login('zeynep.koc', $tempPw);
$zeynepSid = (int) ($_SESSION['session_record_id'] ?? 0);
auth_logout();

$check(
    'Manuel kullanıcı oluşturma, geçici parola ile giriş ve mükerrer kayıt engeli',
    $createRes['ok'] === true
        && strlen($tempPw) === 12
        && $dupRes['ok'] === false
        && $zeynepLogin['ok'] === true
        && !empty($zeynepLogin['user']['force_password_change'])
);

// 3. Kullanıcı güncelleme ve kendi kendini pasife alma / rol düşürme koruması
$selfDemote = admin_update_user((int) $admin['id'], [
    'name' => $admin['name'],
    'email' => $admin['email'],
    'unit_id' => $admin['unit_id'],
    'role' => 'user',
    'status' => 'passive',
], $admin);

$updateRes = admin_update_user($createdId, [
    'name' => 'Zeynep Koç Yılmaz',
    'email' => 'zeynep.koc@bartin.edu.tr',
    'phone' => 'Dahili 1520',
    'unit_id' => $muhUnitId,
    'role' => 'sks',
    'status' => 'active',
], $admin);
$updatedZeynep = auth_find_user_by_id($createdId);

$check(
    'Kullanıcı güncelleme ve admin kendi kendine pasif/rol düşürme koruması',
    $selfDemote['ok'] === false
        && isset($selfDemote['errors']['status'], $selfDemote['errors']['role'])
        && $updateRes['ok'] === true
        && ($updatedZeynep['role'] ?? '') === 'sks'
);

// 4. Kullanıcıyı pasife alma -> aktif oturum iptali -> tekrar aktifleştirme
$_SESSION = [];
auth_reset_cache();
auth_login('zeynep.koc', $tempPw);
$activeSid = (int) ($_SESSION['session_record_id'] ?? 0);
$_SESSION = [];
auth_reset_cache();

$selfToggle = admin_toggle_user_status((int) $admin['id'], $admin);
$deactRes = admin_toggle_user_status($createdId, $admin);
$revokedAt = db_fetch_value('SELECT revoked_at FROM user_sessions WHERE id = ?', [$activeSid]);
$reactRes = admin_toggle_user_status($createdId, $admin);

$check(
    'Kullanıcı pasife alındığında aktif oturumların kapatılması',
    $selfToggle['ok'] === false
        && $deactRes['ok'] === true
        && $deactRes['status'] === 'passive'
        && $revokedAt !== null
        && $reactRes['ok'] === true
        && $reactRes['status'] === 'active'
);

// 5. Kurumsal birim oluşturma, güncelleme ve aktif kullanıcılı birim pasife alma engeli
$unitCreate = admin_create_unit(['name' => 'Eğitim Fakültesi', 'short_name' => 'Eğitim Fak.'], $admin);
$newUnitId = (int) ($unitCreate['unit_id'] ?? 0);
$unitUpdate = admin_update_unit($newUnitId, ['name' => 'Eğitim Bilimleri Fakültesi', 'short_name' => 'Eğitim Bil.'], $admin);
$muhToggleBlock = admin_toggle_unit_status($muhUnitId, $admin);
$newUnitToggleOk = admin_toggle_unit_status($newUnitId, $admin);

$check(
    'Birim ekleme/güncelleme ve aktif kullanıcılı birimi pasife alma engeli',
    $unitCreate['ok'] === true
        && $unitUpdate['ok'] === true
        && $muhToggleBlock['ok'] === false
        && $newUnitToggleOk['ok'] === true
        && $newUnitToggleOk['is_active'] === 0
);

// 6. Uygulama içi bildirimler: okunmamış sayısı, tekli okuma ve tümünü okundu işaretleme
$mehmet = auth_find_user_by_login('mehmet.yanbasan');
$mehmetId = (int) $mehmet['id'];
$unreadBefore = notifications_unread_count($mehmetId);
notify_user($mehmetId, 'test_notif', 'Test bildirimi', 'Test detayı', 'requests.php');
$unreadMid = notifications_unread_count($mehmetId);
$list = notifications_for_user($mehmetId, 10);
$firstUnreadId = 0;
foreach ($list as $item) {
    if (empty($item['is_read'])) {
        $firstUnreadId = (int) $item['id'];
        break;
    }
}
notification_mark_read($firstUnreadId, $mehmetId);
$unreadAfterSingle = notifications_unread_count($mehmetId);
notifications_mark_all_read($mehmetId);
$unreadAfterAll = notifications_unread_count($mehmetId);

$check(
    'Bildirim okunmamış sayacı, tekli okuma ve tümünü okundu işaretleme',
    $unreadMid === $unreadBefore + 1
        && $unreadAfterSingle === $unreadMid - 1
        && $unreadAfterAll === 0
);

// 7. Denetim kayıtları filtreleme
$auditUserLogs = admin_list_audit_logs(['entity_type' => 'user', 'q' => 'Zeynep'], 1, 10);
$auditUnitLogs = admin_list_audit_logs(['entity_type' => 'unit'], 1, 10);
$check(
    'Denetim kayıtları arama ve tür filtreleme',
    $auditUserLogs['total'] >= 2 && $auditUnitLogs['total'] >= 3
);

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
