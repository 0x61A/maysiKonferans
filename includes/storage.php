<?php

/**
 * Güvenli dosya yükleme, silme ve indirme yardımcıları.
 * Tüm kullanıcı dosyaları web erişimine kapalı storage/uploads/ altında saklanır.
 */

declare(strict_types=1);

/** storage/ kök dizininden mutlak yol üretir. */
function storage_path(string $relative = ''): string
{
    $base = ROOT_PATH . '/storage';

    return $relative === '' ? $base : $base . '/' . ltrim($relative, '/');
}

/** Yüklenen dosyaların kök dizinini döndürür. */
function uploads_root(): string
{
    return storage_path('uploads');
}

/** Profil bazlı izin verilen uzantı -> geçerli MIME türleri haritası. */
function upload_allowed_types(string $profile = 'attachment'): array
{
    $documents = [
        'pdf' => ['application/pdf'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
        ],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
        ],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
        ],
    ];

    $images = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    return match ($profile) {
        'document' => $documents,
        'image' => $images,
        default => array_merge($documents, $images),
    };
}

/** Bayt değerini Türkçe okunabilir boyuta çevirir (ör. 1,8 MB, 420 KB). */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }

    if ($bytes >= 1024) {
        return (string) max(1, (int) round($bytes / 1024)) . ' KB';
    }

    return max(0, $bytes) . ' B';
}

/**
 * Tek bir $_FILES kaydını doğrular ve storage/uploads/{category}/{Y}/{m}/ altına taşır.
 *
 * @return array{original_name: string, stored_path: string, mime_type: string, file_size: int, file_ext: string}
 */
function upload_store(array $file, string $category, string $profile = 'attachment', ?int $maxBytes = null): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_message($error));
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Geçersiz dosya yükleme isteği.');
    }

    $maxBytes ??= (int) config('upload_max_bytes', 10485760);
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        throw new RuntimeException('Boş dosya yüklenemez.');
    }
    if ($size > $maxBytes) {
        throw new RuntimeException('Dosya boyutu üst sınırı aşıyor (en fazla ' . format_bytes($maxBytes) . ').');
    }

    $originalName = basename(str_replace('\\', '/', (string) ($file['name'] ?? 'dosya')));
    $originalName = preg_replace('/[\x00-\x1F\x7F]+/u', '', $originalName) ?: 'dosya';
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowed = upload_allowed_types($profile);
    if ($ext === '' || !isset($allowed[$ext])) {
        throw new RuntimeException('Desteklenmeyen dosya türü: .' . ($ext ?: 'bilinmiyor'));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpName);

    if ($mime === '' || !in_array($mime, $allowed[$ext], true)) {
        throw new RuntimeException('Dosya içeriği uzantısıyla uyuşmuyor.');
    }

    $safeCategory = preg_replace('/[^a-z0-9_-]/', '', strtolower($category)) ?: 'general';
    $subDir = $safeCategory . '/' . date('Y') . '/' . date('m');
    $targetDir = uploads_root() . '/' . $subDir;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Dosya yükleme klasörü oluşturulamadı.');
    }

    $storedFile = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $storedFile;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        throw new RuntimeException('Dosya sunucuya kaydedilemedi.');
    }

    return [
        'original_name' => mb_substr($originalName, 0, 255),
        'stored_path' => $subDir . '/' . $storedFile,
        'mime_type' => $mime,
        'file_size' => $size,
        'file_ext' => strtoupper($ext),
    ];
}

/**
 * Çoklu dosya input'unu (<input type="file" name="attachments[]" multiple>) normalize edip kaydeder.
 *
 * @return list<array{original_name: string, stored_path: string, mime_type: string, file_size: int, file_ext: string}>
 */
function upload_store_many(array $filesField, string $category, string $profile = 'attachment', ?int $maxBytes = null): array
{
    if (!isset($filesField['name'])) {
        return [];
    }

    $normalized = [];
    if (is_array($filesField['name'])) {
        $count = count($filesField['name']);
        for ($i = 0; $i < $count; $i++) {
            $err = (int) ($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name' => $filesField['name'][$i] ?? '',
                'type' => $filesField['type'][$i] ?? '',
                'tmp_name' => $filesField['tmp_name'][$i] ?? '',
                'error' => $err,
                'size' => $filesField['size'][$i] ?? 0,
            ];
        }
    } elseif ((int) ($filesField['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $normalized[] = $filesField;
    }

    $stored = [];
    try {
        foreach ($normalized as $item) {
            $stored[] = upload_store($item, $category, $profile, $maxBytes);
        }
    } catch (Throwable $e) {
        foreach ($stored as $saved) {
            upload_delete($saved['stored_path']);
        }
        throw $e;
    }

    return $stored;
}

/**
 * Göreli stored_path'i doğrular; yol aşımı (path traversal) varsa null döndürür.
 */
function upload_resolve_path(string $storedPath): ?string
{
    if ($storedPath === '' || str_contains($storedPath, "\0") || str_contains($storedPath, '..')) {
        return null;
    }

    $rootReal = realpath(uploads_root());
    if ($rootReal === false) {
        return null;
    }

    $candidate = $rootReal . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $storedPath), DIRECTORY_SEPARATOR);
    $real = realpath($candidate);
    if ($real === false || !is_file($real)) {
        return null;
    }

    $prefix = rtrim($rootReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with($real, $prefix)) {
        return null;
    }

    return $real;
}

/** Depodaki dosyayı güvenli biçimde siler. */
function upload_delete(string $storedPath): bool
{
    $real = upload_resolve_path($storedPath);
    if ($real === null) {
        return false;
    }

    return @unlink($real);
}

/** Yetki kontrolü yapılmış dosyayı güvenli başlıklarla tarayıcıya gönderir. */
function upload_send_download(string $storedPath, string $downloadName, string $mimeType, bool $inline = false): never
{
    $real = upload_resolve_path($storedPath);
    if ($real === null) {
        http_response_code(404);
        exit('Dosya bulunamadı.');
    }

    $safeName = preg_replace('/["\r\n\\\\\/]+/', '_', basename($downloadName)) ?: 'dosya';
    $disposition = $inline && $mimeType === 'application/pdf' ? 'inline' : 'attachment';

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . (string) filesize($real));
    header(sprintf('Content-Disposition: %s; filename="%s"; filename*=UTF-8\'\'%s', $disposition, $safeName, rawurlencode($safeName)));

    readfile($real);
    exit;
}

/** PHP UPLOAD_ERR_* kodunu Türkçe mesaja çevirir. */
function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dosya boyutu izin verilen sınırı aşıyor.',
        UPLOAD_ERR_PARTIAL => 'Dosya yalnızca kısmen yüklenebildi. Lütfen tekrar deneyin.',
        UPLOAD_ERR_NO_FILE => 'Yüklenecek bir dosya seçilmedi.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Sunucu dosya yükleme yapılandırmasında hata oluştu.',
        default => 'Dosya yüklenirken beklenmeyen bir hata oluştu.',
    };
}
