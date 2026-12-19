<?php

/**
 * Faz 4 SKS Kontrol Paneli ve Onay/Ret Akışı doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify_phase4.php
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

echo 'MAYSİ Faz 4 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

// 1. SKS onay kuyruğu FIFO sırası
$queue = sks_pending_queue();
$queueCodes = array_column($queue, 'code');
$check(
    'SKS onay kuyruğu en eskiden yeniye (FIFO) sıralı',
    $queueCodes === ['MAY-2026-0139', 'MAY-2026-0140', 'MAY-2026-0142']
);

// 2. SKS panel istatistikleri ve haftalık doluluk hesabı
$dash = sks_dashboard_stats();
$weekly = $dash['weekly_usage'];
$check(
    'SKS panel istatistikleri ve haftalık doluluk hesabı',
    $dash['pending_count'] === 3
        && $dash['report_pending_count'] === 1
        && $weekly['hall_count'] === 4
        && abs($weekly['total_hours'] - 180.0) < 0.01
        && $weekly['reserved_hours'] > 0.0
        && count($weekly['days']) === 5
);

// 3. Uygunluk değerlendirmesi (uygun + kapasite/donanım uyarısı)
$req142 = request_find_by_code('MAY-2026-0142');
$suitOk = sks_evaluate_suitability($req142);

$mockWarn = $req142;
$mockWarn['expected_attendees'] = 999;
$mockWarn['equipment'] = ['projection', 'recording'];
$suitWarn = sks_evaluate_suitability($mockWarn);

$check(
    'Salon uygunluğu kontrolü (uygun başvuru ve kapasite/donanım uyarısı)',
    $suitOk['can_approve'] === true
        && $suitOk['badge_variant'] === 'info'
        && $suitWarn['capacity_ok'] === false
        && $suitWarn['equipment_ok'] === false
        && $suitWarn['badge_variant'] === 'warning'
);

// 4. Aynı gün salon programı ve boşluk hesabı
$sameDay = sks_same_day_schedule($req142);
$check(
    'Aynı gün salon programı ve 3 saat boşluk hesabı',
    count($sameDay['items']) === 2
        && $sameDay['has_overlap'] === false
        && str_contains($sameDay['gap_note'], '3 saat')
);

// 5. SKS girişi ve karar akışı (boş ret reddi -> geçerli ret -> onay -> çakışma engeli -> tekrar karar engeli)
$_SESSION = [];
auth_reset_cache();
$sksLogin = auth_login('fetret.zaman', 'Fetret2026!');
$fetret = $sksLogin['user'];

$req140 = request_find_by_code('MAY-2026-0140');
$emptyReject = sks_decide_request((int) $req140['id'], 'reject', '   ', $fetret);
$validReject = sks_decide_request((int) $req140['id'], 'reject', 'Aynı gün salon bakımı planlanmıştır.', $fetret);
$afterReject = request_find_by_code('MAY-2026-0140');
$rejectNotif = (int) db_fetch_value(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'request_rejected' AND link = ?",
    [(int) $req140['user_id'], 'request-detail.php?kod=MAY-2026-0140']
);

$check(
    'Gerekçesiz ret engeli ve gerekçeli ret bildirimi',
    $emptyReject['ok'] === false
        && $validReject['ok'] === true
        && ($afterReject['status'] ?? '') === 'rejected'
        && $rejectNotif >= 1
);

$validApprove = sks_decide_request((int) $req142['id'], 'approve', 'Salon ve donanım uygun görüldü.', $fetret);
$afterApprove = request_find_by_code('MAY-2026-0142');
$approveNotif = (int) db_fetch_value(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'request_approved' AND link = ?",
    [(int) $req142['user_id'], 'request-detail.php?kod=MAY-2026-0142']
);
$reDecide = sks_decide_request((int) $req142['id'], 'reject', 'Sonradan iptal denemesi', $fetret);

// Aynı salon/tarih/saat için çakışan yeni bir bekleyen talep ekleyip atomik onay kilidini test et
$now = db_now();
$overlapCode = request_generate_code();
$overlapId = db_insert('hall_requests', [
    'code' => $overlapCode,
    'hall_id' => (int) $req142['hall_id'],
    'user_id' => (int) $req142['user_id'],
    'unit_id' => (int) $req142['unit_id'],
    'title' => 'Çakışan Test Talebi',
    'event_type' => 'seminar',
    'expected_attendees' => 50,
    'description' => 'Çakışma testi.',
    'event_date' => (string) $req142['event_date'],
    'start_time' => '14:30',
    'end_time' => '15:30',
    'contact_name' => (string) $req142['contact_name'],
    'contact_unit_id' => (int) $req142['unit_id'],
    'contact_unit_name' => (string) $req142['contact_unit_name'],
    'contact_email' => (string) $req142['contact_email'],
    'contact_phone' => (string) $req142['contact_phone'],
    'equipment_json' => '[]',
    'notes' => null,
    'terms_accepted' => 1,
    'status' => 'pending',
    'submitted_at' => $now,
    'created_at' => $now,
    'updated_at' => $now,
]);

$overlapApprove = sks_decide_request($overlapId, 'approve', 'Onay denemesi', $fetret);
$overlapAfter = request_find_by_id($overlapId);

$check(
    'Onaylama, bildirim, tekrar karar engeli ve atomik çakışma kilidi',
    $validApprove['ok'] === true
        && ($afterApprove['status'] ?? '') === 'approved'
        && $approveNotif >= 1
        && $reDecide['ok'] === false
        && $overlapApprove['ok'] === false
        && ($overlapAfter['status'] ?? '') === 'pending'
);

auth_logout();

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
