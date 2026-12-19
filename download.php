<?php

/**
 * Başvuru ekleri, etkinlik raporu ekleri ve kurumsal belgeler için yetkili dosya indirme uç noktası.
 * Kullanım: download.php?tur=request|report|document&id=1 [&inline=1]
 */

declare(strict_types=1);

require __DIR__ . '/includes/init.php';

$user = require_auth();

$type = (string) ($_GET['tur'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
$inline = !empty($_GET['inline']);

if ($id <= 0 || !in_array($type, ['request', 'report', 'document'], true)) {
    http_response_code(400);
    exit('Geçersiz dosya isteği.');
}

if ($type === 'document') {
    if (!in_array($user['role'], ['staff', 'sks', 'admin'], true)) {
        http_response_code(403);
        exit('Kurumsal belgelere erişim yetkiniz bulunmamaktadır.');
    }

    $doc = document_find_by_id($id);
    if ($doc === null) {
        http_response_code(404);
        exit('Belge bulunamadı.');
    }

    if (!document_can_access($doc, $user)) {
        http_response_code(403);
        exit('Bu belgeye erişim yetkiniz bulunmamaktadır.');
    }

    if (upload_resolve_path((string) $doc['stored_path']) === null) {
        flash('warning', 'Bu örnek belgenin fiziksel dosyası henüz yüklenmemiş. Yeni sürüm yükleyerek ekleyebilirsiniz.');
        redirect('files.php?belge=' . $id);
    }

    upload_send_download(
        (string) $doc['stored_path'],
        (string) $doc['original_name'],
        (string) $doc['mime_type'],
        $inline
    );
}

if ($type === 'request') {
    $att = db_fetch_one('SELECT * FROM request_attachments WHERE id = ? LIMIT 1', [$id]);
    if ($att === null) {
        http_response_code(404);
        exit('Ek dosya bulunamadı.');
    }
    $request = request_find_by_id((int) $att['request_id']);
} else {
    $att = db_fetch_one(
        'SELECT ra.*, rep.request_id
         FROM report_attachments ra
         INNER JOIN event_reports rep ON rep.id = ra.report_id
         WHERE ra.id = ?
         LIMIT 1',
        [$id]
    );
    if ($att === null) {
        http_response_code(404);
        exit('Rapor eki bulunamadı.');
    }
    $request = request_find_by_id((int) $att['request_id']);
}

if ($request === null) {
    http_response_code(404);
    exit('İlgili talep bulunamadı.');
}

if (!request_can_view($request, $user)) {
    http_response_code(403);
    exit('Bu dosyaya erişim yetkiniz bulunmamaktadır.');
}

upload_send_download(
    (string) $att['stored_path'],
    (string) $att['original_name'],
    (string) $att['mime_type'],
    $inline
);
