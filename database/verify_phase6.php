<?php

/**
 * Faz 6 Personel Dosya Paylaşımı doğrulama betiği (CLI).
 *
 * Kullanım:
 *   php database/verify_phase6.php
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

echo 'MAYSİ Faz 6 Doğrulama (' . db_driver() . ")\n";
echo str_repeat('-', 44) . "\n";

$omerRow = auth_find_user_by_login('omer.dikbasan');
$fetretRow = auth_find_user_by_login('fetret.zaman');
$omer = auth_format_user($omerRow);
$fetret = auth_format_user($fetretRow);

// 1. Erişim kapsamı: Ömer 4 belgeyi, Fetret yalnızca 3 ('all') belgeyi görür
$omerList = document_list($omer, [], 1, 20);
$fetretListBefore = document_list($fetret, [], 1, 20);

$unitDocId = (int) db_fetch_value("SELECT id FROM documents WHERE code = 'BEL-2026-0047'");
$unitDoc = document_find_by_id($unitDocId);

$check(
    'Birim kapsamı (access_scope=unit) yetkisiz birimden gizleniyor',
    $omerList['total'] === 4
        && $fetretListBefore['total'] === 3
        && document_can_access($unitDoc, $omer) === true
        && document_can_access($unitDoc, $fetret) === false
);

// 2. Belge paylaşımı sonrası erişim, sekme sayacı ve bildirim
$shareRes = document_share($unitDocId, null, (int) $fetret['id'], $omer);
$dupShare = document_share($unitDocId, null, (int) $fetret['id'], $omer);
$fetretCountsAfter = document_tab_counts($fetret);
$shareNotif = (int) db_fetch_value(
    "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'document_shared'",
    [(int) $fetret['id']]
);

$check(
    'Belge paylaşımı erişimi açıyor, tekrarını engelliyor ve bildirim gönderiyor',
    $shareRes['ok'] === true
        && $dupShare['ok'] === false
        && document_can_access($unitDoc, $fetret) === true
        && $fetretCountsAfter['shared'] === 1
        && $shareNotif >= 1
);

// 3. Yıldızlama aç/kapa ve yıldızlı sekmesi
$starOn = document_toggle_star($unitDocId, $omer);
$starredList = document_list($omer, ['tab' => 'starred'], 1, 10);
$starOff = document_toggle_star($unitDocId, $omer);
$starredAfter = document_list($omer, ['tab' => 'starred'], 1, 10);

$check(
    'Belge yıldızlama ve yıldızlı sekmesi filtreleme',
    $starOn['ok'] === true
        && $starOn['starred'] === true
        && $starredList['total'] === 1
        && $starOff['starred'] === false
        && $starredAfter['total'] === 0
);

// 4. Klasör oluşturma ve klasör bazlı filtreleme
$folderRes = document_create_folder('Proje Belgeleri', 'unit', $omer);
$folderId = (int) ($folderRes['folder_id'] ?? 0);
$dupFolder = document_create_folder('proje belgeleri', 'unit', $omer);
db_update('documents', ['folder_id' => $folderId], 'id = ?', [$unitDocId]);
$folderFiltered = document_list($omer, ['folder_id' => $folderId], 1, 10);

$check(
    'Klasör oluşturma, mükerrer isim engeli ve klasör filtreleme',
    $folderRes['ok'] === true
        && $folderId > 0
        && $dupFolder['ok'] === false
        && $folderFiltered['total'] === 1
);

// 5. Sıralı belge kodu üretimi
$nextCode = document_generate_code();
$check('Sıralı belge kodu üretimi (BEL-YYYY-NNNN)', $nextCode === 'BEL-2026-0049');

// 6. Silme yetkisi kontrolü ve silme işlemi
$unauthDel = document_delete($unitDocId, $fetret);
$authDel = document_delete($unitDocId, $omer);
$afterDel = document_find_by_id($unitDocId);

$check(
    'Belge silme yetki kontrolü ve silme işlemi',
    $unauthDel['ok'] === false
        && $authDel['ok'] === true
        && $afterDel === null
);

echo str_repeat('-', 44) . "\n";
echo "Sonuç: {$passed} geçti, {$failed} başarısız.\n";
exit($failed === 0 ? 0 : 1);
