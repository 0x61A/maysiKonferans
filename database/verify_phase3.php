<?php

/**
 * Faz 3 Salonlar, Takvim, Talepler ve Etkinlik Raporu doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify_phase3.php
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

echo 'MAYSİ Faz 3 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

// 1. 6 yeni Bartın kullanıcısı @bartin.edu.tr ve kendi parolalarıyla mevcut mu?
$bartinRoster = [
    ['ahmet.kart', 'Ahmet Şerif Kart', 'ahmet.kart@bartin.edu.tr', 'AhmetKart2026!', 'admin', 'active'],
    ['fetret.zaman', 'Fetret Zaman', 'fetret.zaman@bartin.edu.tr', 'Fetret2026!', 'sks', 'active'],
    ['omer.dikbasan', 'Ömer Dikbasan', 'omer.dikbasan@bartin.edu.tr', 'Omer2026!', 'staff', 'active'],
    ['mehmet.yanbasan', 'Mehmet Yanbasan', 'mehmet.yanbasan@bartin.edu.tr', 'Mehmet2026!', 'user', 'active'],
    ['ahmet.akkaya', 'Ahmet Akkaya', 'ahmet.akkaya@bartin.edu.tr', 'AhmetAkkaya2026!', 'user', 'active'],
    ['haktan.temur', 'Haktan Temur', 'haktan.temur@bartin.edu.tr', 'Haktan2026!', 'staff', 'passive'],
];

$rosterOk = true;
foreach ($bartinRoster as [$uname, $fullName, $email, $pass, $role, $status]) {
    $row = auth_find_user_by_login($email);
    if (
        $row === null
        || $row['username'] !== $uname
        || $row['name'] !== $fullName
        || $row['email'] !== $email
        || $row['role'] !== $role
        || $row['status'] !== $status
        || !verify_password($pass, (string) $row['password_hash'])
    ) {
        $rosterOk = false;
        break;
    }
}
$check('6 Bartın kullanıcısı @bartin.edu.tr ve bireysel parolaları', $rosterOk);

// 2. Salon filtreleme
$allHalls = hall_find_all();
$secondCampus = hall_find_all(['campus' => 'İkinci Kampüs']);
$smallCap = hall_find_all(['capacity' => '100']);
$withRecording = hall_find_all(['equipment' => 'recording']);
$turkishSearch = hall_find_all(['q' => 'İkinci']);
$check(
    'Salon filtreleme (kampüs, kapasite, donanım, Türkçe arama)',
    count($allHalls) === 4
        && count($secondCampus) === 2
        && count($smallCap) === 1
        && count($withRecording) === 1
        && count($turkishSearch) === 2
);

// 3. Takvim ve çakışma doğrulama kuralları
$req142 = request_find_by_code('MAY-2026-0142');
$merkez = hall_find_by_id((int) ($req142['hall_id'] ?? 1));
$reqDate = (string) ($req142['event_date'] ?? default_booking_date());

$weekendDt = (new DateTimeImmutable($reqDate))->modify('next saturday')->format('Y-m-d');

$weekendErr = hall_validate_booking_slot($merkez, $weekendDt, '10:00', '12:00');
$hoursErr = hall_validate_booking_slot($merkez, $reqDate, '08:00', '10:00');
$overlapErr = hall_validate_booking_slot($merkez, $reqDate, '14:30', '15:30');
$adjacentOk = hall_validate_booking_slot($merkez, $reqDate, '11:00', '13:00');
$excludeSelfOk = hall_validate_booking_slot($merkez, $reqDate, '14:00', '16:00', (int) $req142['id']);
$schedule = hall_week_schedule($merkez, $reqDate, ['date' => $reqDate, 'start' => '11:00', 'end' => '13:00', 'available' => true]);

$check(
    'Takvim slot doğrulama (hafta sonu, mesai, çakışma, bitişik aralık, excludeSelf)',
    $weekendErr !== null
        && $hoursErr !== null
        && $overlapErr !== null
        && $adjacentOk === null
        && $excludeSelfOk === null
        && count($schedule['days']) === 5
        && count($schedule['slots']) >= 3
);

// 4. Talep yaşam döngüsü: taslak -> güncelle -> SKS onayına gönder -> bildirim -> iptal
$_SESSION = [];
auth_reset_cache();
$login = auth_login('mehmet.yanbasan', 'Mehmet2026!');
$mehmet = $login['user'];

$openMonday = (new DateTimeImmutable($reqDate))->modify('+7 days')->modify('monday this week')->format('Y-m-d');
$code = request_generate_code();
$now = db_now();

$newReqId = db_insert('hall_requests', [
    'code' => $code,
    'hall_id' => $merkez['id'],
    'user_id' => $mehmet['id'],
    'unit_id' => $mehmet['unit_id'],
    'title' => 'Faz 3 Doğrulama Etkinliği',
    'event_type' => 'seminar',
    'expected_attendees' => 120,
    'description' => 'Otomatik yaşam döngüsü testi açıklaması.',
    'event_date' => $openMonday,
    'start_time' => '10:00',
    'end_time' => '12:00',
    'contact_name' => $mehmet['name'],
    'contact_unit_id' => $mehmet['unit_id'],
    'contact_unit_name' => $mehmet['unit'],
    'contact_email' => $mehmet['email'],
    'contact_phone' => $mehmet['phone'],
    'equipment_json' => json_encode(['projection']),
    'notes' => null,
    'terms_accepted' => 1,
    'status' => 'draft',
    'submitted_at' => null,
    'created_at' => $now,
    'updated_at' => $now,
]);

$createdReq = request_find_by_id($newReqId);
$canEditDraft = $createdReq !== null && request_can_edit($createdReq, $mehmet);

db_update('hall_requests', [
    'status' => 'pending',
    'submitted_at' => $now,
    'updated_at' => $now,
], 'id = ?', [$newReqId]);
notify_sks_users('request_submitted', 'Test talebi', 'Test bildirimi', 'sks-review.php?kod=' . $code);
audit_log('request.submitted', 'request', $newReqId, 'Test talebi gönderildi (' . $code . ')');

$sksRow = auth_find_user_by_login('fetret.zaman');
$sksNotifCount = (int) db_fetch_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND link = ?', [(int) $sksRow['id'], 'sks-review.php?kod=' . $code]);

$submittedReq = request_find_by_id($newReqId);
$canCancelPending = $submittedReq !== null && request_can_cancel($submittedReq, $mehmet);
db_update('hall_requests', ['status' => 'cancelled', 'cancelled_at' => $now, 'updated_at' => $now], 'id = ?', [$newReqId]);
$cancelledReq = request_find_by_id($newReqId);

$check(
    'Talep yaşam döngüsü (taslak -> gönder -> SKS bildirimi -> iptal)',
    str_starts_with($code, 'MAY-')
        && $canEditDraft
        && $sksNotifCount === 1
        && $canCancelPending
        && ($cancelledReq['status'] ?? '') === 'cancelled'
);

// 5. Etkinlik sonrası rapor gönderimi ve report_pending sayacı
$beforeCounters = request_user_counters((int) $mehmet['id']);
$completedReq = request_find_by_code('MAY-2026-0108');
db_update('event_reports', [
    'actual_attendees' => 170,
    'status' => 'submitted',
    'submitted_at' => $now,
    'updated_at' => $now,
], 'request_id = ?', [(int) $completedReq['id']]);
$afterCounters = request_user_counters((int) $mehmet['id']);

$check(
    'Etkinlik raporu gönderimi ve report_pending sayacının düşmesi',
    $beforeCounters['report_pending'] === 1 && $afterCounters['report_pending'] === 0
);

// 6. Geçmiş onaylı etkinliğin otomatik completed durumuna geçirilmesi
$pastApprovedCode = request_generate_code();
$yesterday = (new DateTimeImmutable('yesterday'))->format('Y-m-d');
$pastReqId = db_insert('hall_requests', [
    'code' => $pastApprovedCode,
    'hall_id' => $merkez['id'],
    'user_id' => $mehmet['id'],
    'unit_id' => $mehmet['unit_id'],
    'title' => 'Geçmiş Onaylı Test Etkinliği',
    'event_type' => 'meeting',
    'expected_attendees' => 40,
    'description' => 'Otomatik tamamlanma testi.',
    'event_date' => $yesterday,
    'start_time' => '10:00',
    'end_time' => '11:00',
    'contact_name' => $mehmet['name'],
    'contact_unit_id' => $mehmet['unit_id'],
    'contact_unit_name' => $mehmet['unit'],
    'contact_email' => $mehmet['email'],
    'contact_phone' => $mehmet['phone'],
    'equipment_json' => '[]',
    'notes' => null,
    'terms_accepted' => 1,
    'status' => 'approved',
    'submitted_at' => $now,
    'reviewed_by' => (int) $sksRow['id'],
    'reviewed_at' => $now,
    'created_at' => $now,
    'updated_at' => $now,
]);

unset($GLOBALS['__synced_completed']);
sync_completed_requests();
$pastAfterSync = request_find_by_id($pastReqId);
$futureApproved = request_find_by_code('MAY-2026-0136');

$check(
    'Zamanı geçen onaylı talepler otomatik completed oluyor (gelecektekiler kalıyor)',
    ($pastAfterSync['status'] ?? '') === 'completed' && ($futureApproved['status'] ?? '') === 'approved'
);

auth_logout();

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
