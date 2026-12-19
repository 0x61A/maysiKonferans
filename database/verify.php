<?php

/**
 * Faz 1 çekirdek altyapı doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify.php
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/init.php';

if (!is_cli()) {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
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

echo 'MAYSİ Faz 1 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

// 1. Veritabanı hazır mı?
$check('Veritabanı bağlantısı ve users tablosu', db_is_ready());

// 2. Tüm beklenen tablolar mevcut mu?
$expectedTables = [
    'schema_migrations', 'units', 'users', 'user_sessions', 'halls',
    'hall_requests', 'request_attachments', 'event_reports', 'report_attachments',
    'folders', 'documents', 'document_shares', 'document_stars', 'notifications', 'audit_logs',
];
$missing = [];
foreach ($expectedTables as $t) {
    try {
        db_fetch_value('SELECT COUNT(*) FROM ' . db_ident($t));
    } catch (Throwable) {
        $missing[] = $t;
    }
}
$check('15 tablonun tamamı mevcut', $missing === [], 'Eksik: ' . implode(', ', $missing));

// 3. Seed verileri yüklü mü?
$check('Demo birimler ve kullanıcılar', (int) db_fetch_value('SELECT COUNT(*) FROM users') >= 4);
$check('Demo konferans salonları', (int) db_fetch_value('SELECT COUNT(*) FROM halls') >= 4);
$check('Demo salon talepleri', (int) db_fetch_value('SELECT COUNT(*) FROM hall_requests') >= 6);

// 4. Transaction rollback testi
$beforeUnits = (int) db_fetch_value('SELECT COUNT(*) FROM units');
try {
    db_transaction(static function (): void {
        db_insert('units', [
            'slug' => '__verify_rollback_test__',
            'name' => 'Geçici Birim',
            'short_name' => 'Geçici',
            'is_active' => 1,
            'created_at' => db_now(),
            'updated_at' => db_now(),
        ]);
        throw new RuntimeException('intentional-rollback');
    });
} catch (RuntimeException) {
    // beklenen rollback
}
$afterUnits = (int) db_fetch_value('SELECT COUNT(*) FROM units');
$check('db_transaction geri alma (rollback)', $beforeUnits === $afterUnits);

// 5. Parola ve CSRF yardımcıları
$hash = hash_password('Maysi2026!');
$check('Parola hash ve doğrulama', verify_password('Maysi2026!', $hash) && !verify_password('yanlis', $hash));
$temp = generate_temp_password(12);
$check('Geçici parola üretimi (12 karakter)', strlen($temp) === 12);
$_SESSION = [];
$token = csrf_token();
$check('CSRF token doğrulaması', csrf_verify($token) && !csrf_verify('gecersiz'));

// 6. Doğrulama kuralları
$valOk = validate(
    ['email' => 'ayse@kurum.example', 'attendees' => '180', 'date' => '2026-11-12', 'time' => '14:00'],
    ['email' => 'required|email', 'attendees' => 'required|int|min:1|max:500', 'date' => 'required|date', 'time' => 'required|time']
);
$valBad = validate(['email' => 'hatali', 'attendees' => '0'], ['email' => 'required|email', 'attendees' => 'required|int|min:1']);
$check('Form doğrulama (geçerli + hatalı)', $valOk['ok'] && !$valBad['ok'] && count($valBad['errors']) === 2);
$check('Saat aralığı doğrulaması', validate_time_slot('14:00', '16:00') === null && validate_time_slot('16:00', '14:00') !== null);

// 7. Path traversal koruması
$check('Depolama path traversal engeli', upload_resolve_path('../../.env') === null && upload_resolve_path('../database.sqlite') === null);

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
