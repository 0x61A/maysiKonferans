<?php

/**
 * Kurumsal belge paylaşımı, birim klasörleri, sürümleme, yıldızlama ve erişim kontrolü.
 */

declare(strict_types=1);

/** Sıralı kurumsal belge kodu üretir (BEL-YYYY-NNNN). */
function document_generate_code(?string $year = null): string
{
    $year ??= date('Y');
    $prefix = 'BEL-' . $year . '-';

    $lastCode = db_fetch_value(
        'SELECT code FROM documents WHERE code LIKE ? ORDER BY code DESC LIMIT 1',
        [$prefix . '%']
    );

    $nextSeq = 1;
    if (is_string($lastCode) && preg_match('/^BEL-\d{4}-(\d+)$/', $lastCode, $m)) {
        $nextSeq = ((int) $m[1]) + 1;
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/** Kullanıcının erişebildiği belgeler için SQL WHERE parçası ve parametrelerini döndürür. */
function document_access_sql(array $user): array
{
    if (($user['role'] ?? '') === 'admin') {
        return ['1=1', []];
    }

    $uid = (int) ($user['id'] ?? 0);
    $unitId = (int) ($user['unit_id'] ?? 0);

    $sql = "(d.access_scope = 'all' OR d.unit_id = ? OR d.uploaded_by = ? OR EXISTS (SELECT 1 FROM document_shares ds WHERE ds.document_id = d.id AND (ds.shared_with_user_id = ? OR ds.shared_with_unit_id = ?)))";

    return [$sql, [$unitId, $uid, $uid, $unitId]];
}

/** Kullanıcının belirli bir belgeyi görüntüleme/indirme yetkisi var mı? */
function document_can_access(array $doc, array $user): bool
{
    if (($user['role'] ?? '') === 'admin') {
        return true;
    }

    if (($doc['access_scope'] ?? '') === 'all') {
        return true;
    }

    $uid = (int) ($user['id'] ?? 0);
    $unitId = (int) ($user['unit_id'] ?? 0);

    if ((int) ($doc['unit_id'] ?? 0) === $unitId || (int) ($doc['uploaded_by'] ?? 0) === $uid) {
        return true;
    }

    $shared = db_fetch_value(
        'SELECT 1 FROM document_shares WHERE document_id = ? AND (shared_with_user_id = ? OR shared_with_unit_id = ?) LIMIT 1',
        [(int) $doc['id'], $uid, $unitId]
    );

    return $shared !== null;
}

/** Kullanıcının belge üzerinde sürüm yükleme/silme yetkisi var mı? */
function document_can_manage(array $doc, array $user): bool
{
    $uid = (int) ($user['id'] ?? 0);
    $role = (string) ($user['role'] ?? '');

    if ((int) ($doc['uploaded_by'] ?? 0) === $uid || $role === 'admin') {
        return true;
    }

    return $role === 'sks' && (int) ($doc['unit_id'] ?? 0) === (int) ($user['unit_id'] ?? 0);
}

/** Belgenin paylaşım kayıtlarını döndürür. */
function document_shares_for(int $docId): array
{
    return db_fetch_all(
        'SELECT ds.*,
                su.name AS target_user_name, su.email AS target_user_email,
                sun.name AS target_unit_name, sun.short_name AS target_unit_short,
                sb.name AS shared_by_name
         FROM document_shares ds
         LEFT JOIN users su ON su.id = ds.shared_with_user_id
         LEFT JOIN units sun ON sun.id = ds.shared_with_unit_id
         INNER JOIN users sb ON sb.id = ds.shared_by
         WHERE ds.document_id = ?
         ORDER BY ds.id DESC',
        [$docId]
    );
}

/** ID ile belgeyi ilişkili birim, klasör ve yükleyen bilgileriyle getirir. */
function document_find_by_id(int $docId, ?array $viewer = null): ?array
{
    if ($docId <= 0) {
        return null;
    }

    $row = db_fetch_one(
        'SELECT d.*,
                un.name AS unit_name, un.short_name AS unit_short_name,
                up.name AS uploader_name, up.email AS uploader_email,
                f.name AS folder_name
         FROM documents d
         INNER JOIN units un ON un.id = d.unit_id
         INNER JOIN users up ON up.id = d.uploaded_by
         LEFT JOIN folders f ON f.id = d.folder_id
         WHERE d.id = ?
         LIMIT 1',
        [$docId]
    );

    if ($row === null) {
        return null;
    }

    $row['file_exists'] = upload_resolve_path((string) $row['stored_path']) !== null;
    $row['is_starred'] = false;

    if ($viewer !== null && !empty($viewer['id'])) {
        $starred = db_fetch_value(
            'SELECT 1 FROM document_stars WHERE user_id = ? AND document_id = ? LIMIT 1',
            [(int) $viewer['id'], $docId]
        );
        $row['is_starred'] = $starred !== null;
    }

    return $row;
}

/** Kullanıcının erişebildiği klasörleri belge sayılarıyla birlikte döndürür. */
function document_accessible_folders(array $user): array
{
    $unitId = (int) ($user['unit_id'] ?? 0);
    $isAdmin = ($user['role'] ?? '') === 'admin';

    $folders = $isAdmin
        ? db_fetch_all(
            'SELECT f.*, un.name AS unit_name, un.short_name AS unit_short_name
             FROM folders f
             INNER JOIN units un ON un.id = f.unit_id
             ORDER BY f.id ASC'
        )
        : db_fetch_all(
            "SELECT f.*, un.name AS unit_name, un.short_name AS unit_short_name
             FROM folders f
             INNER JOIN units un ON un.id = f.unit_id
             WHERE f.scope IN ('all', 'shared') OR f.unit_id = ?
             ORDER BY f.id ASC",
            [$unitId]
        );

    [$accessSql, $accessParams] = document_access_sql($user);
    $countRows = db_fetch_all(
        "SELECT d.folder_id, COUNT(*) AS cnt
         FROM documents d
         WHERE d.folder_id IS NOT NULL AND {$accessSql}
         GROUP BY d.folder_id",
        $accessParams
    );

    $countsByFolder = [];
    foreach ($countRows as $cr) {
        $countsByFolder[(int) $cr['folder_id']] = (int) $cr['cnt'];
    }

    $scopeLabels = [
        'unit' => 'Birim içi',
        'shared' => 'Paylaşılan',
        'all' => 'Tüm personel',
    ];

    foreach ($folders as &$folder) {
        $fid = (int) $folder['id'];
        $folder['doc_count'] = $countsByFolder[$fid] ?? 0;
        $folder['scope_label'] = $scopeLabels[(string) $folder['scope']] ?? (string) $folder['scope'];
    }
    unset($folder);

    return $folders;
}

/** Dosya paylaşımı ve personel paneli için erişilebilir belge/klasör sayaçlarını döndürür. */
function document_tab_counts(array $user): array
{
    $uid = (int) ($user['id'] ?? 0);
    $unitId = (int) ($user['unit_id'] ?? 0);
    [$accessSql, $accessParams] = document_access_sql($user);

    $allCount = (int) db_fetch_value(
        "SELECT COUNT(*) FROM documents d WHERE {$accessSql}",
        $accessParams,
        0
    );

    $unitCount = (int) db_fetch_value(
        "SELECT COUNT(*) FROM documents d WHERE {$accessSql} AND d.unit_id = ?",
        array_merge($accessParams, [$unitId]),
        0
    );

    $sharedCount = (int) db_fetch_value(
        "SELECT COUNT(DISTINCT d.id)
         FROM documents d
         INNER JOIN document_shares ds ON ds.document_id = d.id
         WHERE {$accessSql}
           AND (ds.shared_with_user_id = ? OR ds.shared_with_unit_id = ?)",
        array_merge($accessParams, [$uid, $unitId]),
        0
    );

    $starredCount = (int) db_fetch_value(
        "SELECT COUNT(*)
         FROM documents d
         INNER JOIN document_stars dst ON dst.document_id = d.id AND dst.user_id = ?
         WHERE {$accessSql}",
        array_merge([$uid], $accessParams),
        0
    );

    $weekAgo = (new DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s');
    $recentShared7d = (int) db_fetch_value(
        'SELECT COUNT(DISTINCT ds.document_id)
         FROM document_shares ds
         WHERE (ds.shared_with_user_id = ? OR ds.shared_with_unit_id = ?)
           AND ds.created_at >= ?',
        [$uid, $unitId, $weekAgo],
        0
    );

    $unitFolders = (int) db_fetch_value(
        'SELECT COUNT(*) FROM folders WHERE unit_id = ?',
        [$unitId],
        0
    );

    return [
        'all' => $allCount,
        'unit' => $unitCount,
        'shared' => $sharedCount,
        'starred' => $starredCount,
        'recent_shared_7d' => $recentShared7d,
        'unit_folders' => $unitFolders,
    ];
}

/** Erişilebilir belgeleri sekme, birim, klasör, tür, arama ve sayfalamayla listeler. */
function document_list(array $user, array $filters = [], int $page = 1, int $perPage = 6): array
{
    $uid = (int) ($user['id'] ?? 0);
    $unitId = (int) ($user['unit_id'] ?? 0);
    [$accessSql, $accessParams] = document_access_sql($user);

    $where = [$accessSql];
    $params = $accessParams;

    $tab = (string) ($filters['tab'] ?? 'all');
    if ($tab === 'unit') {
        $where[] = 'd.unit_id = ?';
        $params[] = $unitId;
    } elseif ($tab === 'shared') {
        $where[] = 'EXISTS (SELECT 1 FROM document_shares ds2 WHERE ds2.document_id = d.id AND (ds2.shared_with_user_id = ? OR ds2.shared_with_unit_id = ?))';
        $params[] = $uid;
        $params[] = $unitId;
    } elseif ($tab === 'starred') {
        $where[] = 'EXISTS (SELECT 1 FROM document_stars dst WHERE dst.document_id = d.id AND dst.user_id = ?)';
        $params[] = $uid;
    }

    $unitFilter = (int) ($filters['unit_id'] ?? 0);
    if ($unitFilter > 0) {
        $where[] = 'd.unit_id = ?';
        $params[] = $unitFilter;
    }

    $folderFilter = (int) ($filters['folder_id'] ?? 0);
    if ($folderFilter > 0) {
        $where[] = 'd.folder_id = ?';
        $params[] = $folderFilter;
    }

    $typeFilter = strtoupper(trim((string) ($filters['type'] ?? '')));
    if ($typeFilter !== '' && in_array($typeFilter, ['PDF', 'DOCX', 'XLSX', 'PPTX'], true)) {
        $where[] = 'UPPER(d.file_ext) = ?';
        $params[] = $typeFilter;
    }

    $sql = 'SELECT d.*,
                   un.name AS unit_name, un.short_name AS unit_short_name,
                   up.name AS uploader_name,
                   f.name AS folder_name,
                   CASE WHEN dst_v.user_id IS NULL THEN 0 ELSE 1 END AS is_starred
            FROM documents d
            INNER JOIN units un ON un.id = d.unit_id
            INNER JOIN users up ON up.id = d.uploaded_by
            LEFT JOIN folders f ON f.id = d.folder_id
            LEFT JOIN document_stars dst_v ON dst_v.document_id = d.id AND dst_v.user_id = ?
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY d.updated_at DESC, d.id DESC';

    $rows = db_fetch_all($sql, array_merge([$uid], $params));

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $rows = array_values(array_filter(
            $rows,
            static function (array $r) use ($q): bool {
                $haystack = $r['title'] . ' ' . $r['original_name'] . ' ' . $r['code'] . ' ' . ($r['tags'] ?? '') . ' ' . $r['unit_name'];
                return mb_stripos($haystack, $q, 0, 'UTF-8') !== false;
            }
        ));
    }

    foreach ($rows as &$r) {
        $r['is_starred'] = !empty($r['is_starred']);
        $r['file_exists'] = upload_resolve_path((string) $r['stored_path']) !== null;
    }
    unset($r);

    $total = count($rows);
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $items = array_slice($rows, $offset, $perPage);

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'from' => $total > 0 ? $offset + 1 : 0,
        'to' => $total > 0 ? min($total, $offset + count($items)) : 0,
    ];
}

/** Paylaşım formunda seçilebilecek aktif birim ve personel/SKS kullanıcılarını döndürür. */
function document_share_targets(array $user): array
{
    $units = units_find_active();
    $users = db_fetch_all(
        "SELECT u.id, u.name, u.email, u.role, un.short_name AS unit_short_name
         FROM users u
         INNER JOIN units un ON un.id = u.unit_id
         WHERE u.status = 'active'
           AND u.role IN ('staff', 'sks', 'admin')
           AND u.id <> ?
         ORDER BY u.name ASC",
        [(int) ($user['id'] ?? 0)]
    );

    return ['units' => $units, 'users' => $users];
}

/**
 * Yeni kurumsal belge yükler ve veritabanına kaydeder.
 *
 * @return array{ok: bool, document_id: ?int, code: ?string, error: ?string}
 */
function document_upload(array $fileField, array $input, array $user): array
{
    $v = validate([
        'title' => trim((string) ($input['title'] ?? '')),
        'access_scope' => trim((string) ($input['access_scope'] ?? 'unit')),
        'folder_id' => trim((string) ($input['folder_id'] ?? '')),
        'version' => trim((string) ($input['version'] ?? '')),
        'tags' => trim((string) ($input['tags'] ?? '')),
    ], [
        'title' => 'nullable|max_len:255',
        'access_scope' => 'required|in:all,unit',
        'folder_id' => 'nullable|int|min:1',
        'version' => 'nullable|max_len:20',
        'tags' => 'nullable|max_len:255',
    ], [
        'title' => 'Belge başlığı',
        'access_scope' => 'Erişim kapsamı',
        'folder_id' => 'Klasör',
        'version' => 'Sürüm',
        'tags' => 'Etiketler',
    ]);

    if (!$v['ok']) {
        return ['ok' => false, 'document_id' => null, 'code' => null, 'error' => (string) reset($v['errors'])];
    }

    $folderId = $v['data']['folder_id'] !== null ? (int) $v['data']['folder_id'] : null;
    if ($folderId !== null) {
        $folder = db_fetch_one('SELECT * FROM folders WHERE id = ? LIMIT 1', [$folderId]);
        if ($folder === null) {
            return ['ok' => false, 'document_id' => null, 'code' => null, 'error' => 'Seçilen klasör bulunamadı.'];
        }
    }

    try {
        $stored = upload_store($fileField, 'documents', 'document');
    } catch (RuntimeException $e) {
        return ['ok' => false, 'document_id' => null, 'code' => null, 'error' => $e->getMessage()];
    }

    $title = (string) ($v['data']['title'] ?? '');
    if ($title === '') {
        $title = pathinfo($stored['original_name'], PATHINFO_FILENAME) ?: $stored['original_name'];
    }
    $version = (string) ($v['data']['version'] ?? '');
    if ($version === '') {
        $version = '1.0';
    }

    $code = document_generate_code();
    $now = db_now();

    $docId = db_insert('documents', [
        'code' => $code,
        'folder_id' => $folderId,
        'unit_id' => (int) $user['unit_id'],
        'uploaded_by' => (int) $user['id'],
        'title' => $title,
        'original_name' => $stored['original_name'],
        'stored_path' => $stored['stored_path'],
        'file_ext' => $stored['file_ext'],
        'mime_type' => $stored['mime_type'],
        'file_size' => $stored['file_size'],
        'page_count' => null,
        'version' => $version,
        'access_scope' => (string) $v['data']['access_scope'],
        'tags' => $v['data']['tags'] ?: null,
        'ai_summary_json' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    audit_log(
        'document.uploaded',
        'document',
        $docId,
        sprintf('Yeni belge yüklendi: %s (%s)', $title, $code),
        ['access_scope' => $v['data']['access_scope'], 'version' => $version],
        $user
    );

    return ['ok' => true, 'document_id' => $docId, 'code' => $code, 'error' => null];
}

/**
 * Mevcut belge için yeni sürüm dosyası yükler ve sürüm numarasını günceller.
 *
 * @return array{ok: bool, version: ?string, error: ?string}
 */
function document_upload_new_version(int $docId, array $fileField, string $newVersion, array $user): array
{
    $doc = document_find_by_id($docId);
    if ($doc === null) {
        return ['ok' => false, 'version' => null, 'error' => 'Belge bulunamadı.'];
    }

    if (!document_can_manage($doc, $user)) {
        return ['ok' => false, 'version' => null, 'error' => 'Bu belgenin sürümünü güncelleme yetkiniz yok.'];
    }

    $newVersion = trim($newVersion);
    if ($newVersion === '') {
        if (preg_match('/^(\d+)\.(\d+)$/', (string) $doc['version'], $m)) {
            $newVersion = $m[1] . '.' . ((int) $m[2] + 1);
        } else {
            $newVersion = '1.1';
        }
    } elseif (mb_strlen($newVersion) > 20) {
        return ['ok' => false, 'version' => null, 'error' => 'Sürüm bilgisi en fazla 20 karakter olabilir.'];
    }

    try {
        $stored = upload_store($fileField, 'documents', 'document');
    } catch (RuntimeException $e) {
        return ['ok' => false, 'version' => null, 'error' => $e->getMessage()];
    }

    $oldPath = (string) $doc['stored_path'];
    db_update('documents', [
        'original_name' => $stored['original_name'],
        'stored_path' => $stored['stored_path'],
        'file_ext' => $stored['file_ext'],
        'mime_type' => $stored['mime_type'],
        'file_size' => $stored['file_size'],
        'version' => $newVersion,
        'ai_summary_json' => null,
        'updated_at' => db_now(),
    ], 'id = ?', [$docId]);

    if ($oldPath !== '' && $oldPath !== $stored['stored_path']) {
        upload_delete($oldPath);
    }

    audit_log(
        'document.version_updated',
        'document',
        $docId,
        sprintf('Belge yeni sürümü yüklendi: %s (v%s)', $doc['title'], $newVersion),
        ['version' => $newVersion],
        $user
    );

    return ['ok' => true, 'version' => $newVersion, 'error' => null];
}

/**
 * Belgeyi hedef kullanıcı veya birimle paylaşır ve alıcıya bildirim gönderir.
 *
 * @return array{ok: bool, error: ?string}
 */
function document_share(int $docId, ?int $targetUnitId, ?int $targetUserId, array $user): array
{
    $doc = document_find_by_id($docId);
    if ($doc === null || !document_can_access($doc, $user)) {
        return ['ok' => false, 'error' => 'Belge bulunamadı veya erişim yetkiniz yok.'];
    }

    $targetUnitId = ($targetUnitId !== null && $targetUnitId > 0) ? $targetUnitId : null;
    $targetUserId = ($targetUserId !== null && $targetUserId > 0) ? $targetUserId : null;

    if ($targetUnitId === null && $targetUserId === null) {
        return ['ok' => false, 'error' => 'Paylaşım için hedef kişi veya birim seçmelisiniz.'];
    }

    $now = db_now();
    $added = 0;

    if ($targetUserId !== null) {
        $targetUser = auth_find_user_by_id($targetUserId);
        if ($targetUser === null || $targetUser['status'] !== 'active') {
            return ['ok' => false, 'error' => 'Seçilen hedef kullanıcı aktif değil.'];
        }
        if ($targetUserId === (int) $user['id']) {
            return ['ok' => false, 'error' => 'Belgeyi kendinizle paylaşamazsınız.'];
        }

        $dup = db_fetch_value(
            'SELECT id FROM document_shares WHERE document_id = ? AND shared_with_user_id = ? LIMIT 1',
            [$docId, $targetUserId]
        );
        if ($dup === null) {
            db_insert('document_shares', [
                'document_id' => $docId,
                'shared_with_user_id' => $targetUserId,
                'shared_with_unit_id' => null,
                'shared_by' => (int) $user['id'],
                'created_at' => $now,
            ]);
            $added++;

            notify_user(
                $targetUserId,
                'document_shared',
                'Sizinle bir belge paylaşıldı',
                sprintf('%s, "%s" belgesini sizinle paylaştı.', $user['name'], $doc['title']),
                'files.php?belge=' . $docId
            );
            audit_log(
                'document.shared',
                'document',
                $docId,
                sprintf('Belge kullanıcıyla paylaşıldı: %s -> %s', $doc['title'], $targetUser['name']),
                ['target_user_id' => $targetUserId],
                $user
            );
        }
    }

    if ($targetUnitId !== null) {
        $unitRow = db_fetch_one('SELECT * FROM units WHERE id = ? AND is_active = 1 LIMIT 1', [$targetUnitId]);
        if ($unitRow === null) {
            return ['ok' => false, 'error' => 'Seçilen hedef birim aktif değil.'];
        }

        $dup = db_fetch_value(
            'SELECT id FROM document_shares WHERE document_id = ? AND shared_with_unit_id = ? LIMIT 1',
            [$docId, $targetUnitId]
        );
        if ($dup === null) {
            db_insert('document_shares', [
                'document_id' => $docId,
                'shared_with_user_id' => null,
                'shared_with_unit_id' => $targetUnitId,
                'shared_by' => (int) $user['id'],
                'created_at' => $now,
            ]);
            $added++;

            $unitStaff = db_fetch_all(
                "SELECT id FROM users WHERE unit_id = ? AND status = 'active' AND role IN ('staff', 'sks') AND id <> ?",
                [$targetUnitId, (int) $user['id']]
            );
            foreach ($unitStaff as $uRow) {
                notify_user(
                    (int) $uRow['id'],
                    'document_shared',
                    'Biriminizle bir belge paylaşıldı',
                    sprintf('%s, "%s" belgesini %s birimiyle paylaştı.', $user['name'], $doc['title'], $unitRow['short_name']),
                    'files.php?belge=' . $docId
                );
            }
            audit_log(
                'document.shared',
                'document',
                $docId,
                sprintf('Belge birimle paylaşıldı: %s -> %s', $doc['title'], $unitRow['name']),
                ['target_unit_id' => $targetUnitId],
                $user
            );
        }
    }

    if ($added === 0) {
        return ['ok' => false, 'error' => 'Bu belge seçilen hedefle zaten paylaşılmış durumda.'];
    }

    return ['ok' => true, 'error' => null];
}

/** Belge yıldız durumunu açıp kapatır. */
function document_toggle_star(int $docId, array $user): array
{
    $doc = document_find_by_id($docId);
    if ($doc === null || !document_can_access($doc, $user)) {
        return ['ok' => false, 'starred' => false, 'error' => 'Belgeye erişim yetkiniz yok.'];
    }

    $uid = (int) $user['id'];
    $exists = db_fetch_value(
        'SELECT 1 FROM document_stars WHERE user_id = ? AND document_id = ? LIMIT 1',
        [$uid, $docId]
    );

    if ($exists !== null) {
        db_execute('DELETE FROM document_stars WHERE user_id = ? AND document_id = ?', [$uid, $docId]);
        return ['ok' => true, 'starred' => false, 'error' => null];
    }

    db_insert('document_stars', [
        'user_id' => $uid,
        'document_id' => $docId,
        'created_at' => db_now(),
    ]);

    return ['ok' => true, 'starred' => true, 'error' => null];
}

/** Yetkili kullanıcının belgeyi ve fiziksel dosyasını silmesini sağlar. */
function document_delete(int $docId, array $user): array
{
    $doc = document_find_by_id($docId);
    if ($doc === null) {
        return ['ok' => false, 'error' => 'Belge bulunamadı.'];
    }

    if (!document_can_manage($doc, $user)) {
        return ['ok' => false, 'error' => 'Bu belgeyi silme yetkiniz bulunmamaktadır.'];
    }

    if (!empty($doc['stored_path'])) {
        upload_delete((string) $doc['stored_path']);
    }

    db_execute('DELETE FROM documents WHERE id = ?', [$docId]);
    audit_log(
        'document.deleted',
        'document',
        $docId,
        sprintf('Belge silindi: %s (%s)', $doc['title'], $doc['code']),
        [],
        $user
    );

    return ['ok' => true, 'error' => null];
}

/** Kullanıcının birimi altında yeni klasör oluşturur. */
function document_create_folder(string $name, string $scope, array $user): array
{
    $v = validate([
        'name' => trim($name),
        'scope' => trim($scope),
    ], [
        'name' => 'required|min_len:2|max_len:150',
        'scope' => 'required|in:unit,shared,all',
    ], [
        'name' => 'Klasör adı',
        'scope' => 'Klasör kapsamı',
    ]);

    if (!$v['ok']) {
        return ['ok' => false, 'folder_id' => null, 'error' => (string) reset($v['errors'])];
    }

    $unitId = (int) $user['unit_id'];
    $existing = db_fetch_all('SELECT name FROM folders WHERE unit_id = ?', [$unitId]);
    foreach ($existing as $row) {
        if (mb_strtolower((string) $row['name'], 'UTF-8') === mb_strtolower((string) $v['data']['name'], 'UTF-8')) {
            return ['ok' => false, 'folder_id' => null, 'error' => 'Biriminizde bu isimde bir klasör zaten mevcut.'];
        }
    }

    $now = db_now();
    $folderId = db_insert('folders', [
        'unit_id' => $unitId,
        'parent_id' => null,
        'name' => (string) $v['data']['name'],
        'scope' => (string) $v['data']['scope'],
        'created_by' => (int) $user['id'],
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    audit_log(
        'folder.created',
        'document',
        $folderId,
        sprintf('Yeni belge klasörü oluşturuldu: %s', (string) $v['data']['name']),
        ['scope' => $v['data']['scope']],
        $user
    );

    return ['ok' => true, 'folder_id' => $folderId, 'error' => null];
}
