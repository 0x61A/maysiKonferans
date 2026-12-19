<?php

/**
 * Sistem yöneticisi (Admin): kullanıcı hesapları, kurumsal birimler, rol matrisi ve denetim kayıtları.
 */

declare(strict_types=1);

/** Türkçe karakterleri ASCII'ye çevirerek URL-güvenli slug üretir. */
function admin_slugify(string $text): string
{
    $map = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'İ' => 'i', 'I' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];
    $ascii = strtr(trim($text), $map);
    $ascii = strtolower($ascii);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';

    return trim($slug, '-') ?: 'birim';
}

/** Yönetici paneli üst istatistiklerini döndürür. */
function admin_stats(): array
{
    return [
        'total_users' => (int) db_fetch_value('SELECT COUNT(*) FROM users', [], 0),
        'active_users' => (int) db_fetch_value("SELECT COUNT(*) FROM users WHERE status = 'active'", [], 0),
        'passive_users' => (int) db_fetch_value("SELECT COUNT(*) FROM users WHERE status = 'passive'", [], 0),
        'total_units' => (int) db_fetch_value('SELECT COUNT(*) FROM units', [], 0),
        'active_units' => (int) db_fetch_value('SELECT COUNT(*) FROM units WHERE is_active = 1', [], 0),
    ];
}

/** Rol bazlı kullanıcı sayılarını döndürür. */
function admin_role_counts(): array
{
    $counts = ['user' => 0, 'staff' => 0, 'sks' => 0, 'admin' => 0];
    $rows = db_fetch_all('SELECT role, COUNT(*) AS cnt FROM users GROUP BY role');

    foreach ($rows as $row) {
        $role = (string) $row['role'];
        if (isset($counts[$role])) {
            $counts[$role] = (int) $row['cnt'];
        }
    }

    return $counts;
}

/** Kullanıcı hesaplarını rol, durum, birim ve arama metniyle sayfalı listeler. */
function admin_list_users(array $filters = [], int $page = 1, int $perPage = 8): array
{
    $where = ['1=1'];
    $params = [];

    $role = trim((string) ($filters['role'] ?? ''));
    if ($role !== '' && in_array($role, ['user', 'staff', 'sks', 'admin'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }

    $status = trim((string) ($filters['status'] ?? ''));
    if ($status !== '' && in_array($status, ['active', 'passive'], true)) {
        $where[] = 'u.status = ?';
        $params[] = $status;
    }

    $unitId = (int) ($filters['unit_id'] ?? 0);
    if ($unitId > 0) {
        $where[] = 'u.unit_id = ?';
        $params[] = $unitId;
    }

    $sql = 'SELECT u.*, un.name AS unit_name, un.short_name AS unit_short_name
            FROM users u
            INNER JOIN units un ON un.id = u.unit_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY u.id DESC';

    $rows = db_fetch_all($sql, $params);

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $rows = array_values(array_filter(
            $rows,
            static function (array $r) use ($q): bool {
                $haystack = $r['name'] . ' ' . $r['username'] . ' ' . $r['email'] . ' ' . $r['unit_name'];
                return mb_stripos($haystack, $q, 0, 'UTF-8') !== false;
            }
        ));
    }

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

/**
 * Yeni kurumsal kullanıcı oluşturur ve tek seferlik geçici parola üretir.
 *
 * @return array{ok: bool, user_id: ?int, username: ?string, email: ?string, name: ?string, temp_password: ?string, errors: array<string, string>}
 */
function admin_create_user(array $input, array $actor): array
{
    $normalizedInput = [
        'name' => trim((string) ($input['name'] ?? '')),
        'email' => mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8'),
        'username' => mb_strtolower(trim((string) ($input['username'] ?? '')), 'UTF-8'),
        'unit_id' => $input['unit_id'] ?? '',
        'role' => trim((string) ($input['role'] ?? '')),
        'phone' => trim((string) ($input['phone'] ?? '')),
    ];

    $v = validate($normalizedInput, [
        'name' => 'required|min_len:3|max_len:150',
        'email' => 'required|email|max_len:190',
        'username' => 'required|username',
        'unit_id' => 'required|int|min:1',
        'role' => 'required|in:user,staff,sks,admin',
        'phone' => 'nullable|max_len:60',
    ], [
        'name' => 'Ad soyad',
        'email' => 'Kurumsal e-posta',
        'username' => 'Kullanıcı adı',
        'unit_id' => 'Kurumsal birim',
        'role' => 'Rol',
        'phone' => 'Telefon / dahili',
    ]);

    $errors = $v['errors'];
    $unitId = (int) ($v['data']['unit_id'] ?? 0);

    if (!isset($errors['unit_id'])) {
        $unitExists = db_fetch_value('SELECT id FROM units WHERE id = ? AND is_active = 1 LIMIT 1', [$unitId]);
        if ($unitExists === null) {
            $errors['unit_id'] = 'Seçilen kurumsal birim aktif değil veya bulunamadı.';
        }
    }

    if (!isset($errors['username'])) {
        $dupUser = db_fetch_value('SELECT id FROM users WHERE LOWER(username) = ? LIMIT 1', [$v['data']['username']]);
        if ($dupUser !== null) {
            $errors['username'] = 'Bu kullanıcı adı zaten kayıtlıdır.';
        }
    }

    if (!isset($errors['email'])) {
        $dupEmail = db_fetch_value('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1', [$v['data']['email']]);
        if ($dupEmail !== null) {
            $errors['email'] = 'Bu kurumsal e-posta adresi zaten kayıtlıdır.';
        }
    }

    if ($errors !== []) {
        return [
            'ok' => false,
            'user_id' => null,
            'username' => null,
            'email' => null,
            'name' => null,
            'temp_password' => null,
            'errors' => $errors,
        ];
    }

    $tempPassword = generate_temp_password(12);
    $now = db_now();
    $status = !empty($input['active']) ? 'active' : 'passive';
    $forceChange = !empty($input['force_password']) ? 1 : 0;

    $newId = db_insert('users', [
        'unit_id' => $unitId,
        'name' => (string) $v['data']['name'],
        'username' => (string) $v['data']['username'],
        'email' => (string) $v['data']['email'],
        'phone' => $v['data']['phone'] ?: null,
        'password_hash' => hash_password($tempPassword),
        'role' => (string) $v['data']['role'],
        'status' => $status,
        'force_password_change' => $forceChange,
        'password_changed_at' => null,
        'theme' => 'light',
        'locale' => 'tr',
        'timezone' => 'Europe/Istanbul',
        'notify_request_status' => 1,
        'notify_event_reminder' => 1,
        'notify_report_reminder' => 1,
        'created_by' => (int) ($actor['id'] ?? 0) ?: null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    audit_log(
        'user.created',
        'user',
        $newId,
        sprintf('Yeni hesap oluşturuldu (%s • %s)', (string) $v['data']['name'], role_label((string) $v['data']['role'])),
        ['username' => (string) $v['data']['username'], 'role' => (string) $v['data']['role'], 'status' => $status],
        $actor
    );

    return [
        'ok' => true,
        'user_id' => $newId,
        'username' => (string) $v['data']['username'],
        'email' => (string) $v['data']['email'],
        'name' => (string) $v['data']['name'],
        'temp_password' => $tempPassword,
        'errors' => [],
    ];
}

/**
 * Mevcut kullanıcı hesabını günceller; kendi kendini pasife alma veya yetki düşürmeyi engeller.
 *
 * @return array{ok: bool, temp_password: ?string, errors: array<string, string>}
 */
function admin_update_user(int $targetId, array $input, array $actor): array
{
    $existing = auth_find_user_by_id($targetId);
    if ($existing === null) {
        return ['ok' => false, 'temp_password' => null, 'errors' => ['user' => 'Kullanıcı hesabı bulunamadı.']];
    }

    $normalizedInput = [
        'name' => trim((string) ($input['name'] ?? '')),
        'email' => mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8'),
        'phone' => trim((string) ($input['phone'] ?? '')),
        'unit_id' => $input['unit_id'] ?? '',
        'role' => trim((string) ($input['role'] ?? '')),
        'status' => trim((string) ($input['status'] ?? '')),
    ];

    $v = validate($normalizedInput, [
        'name' => 'required|min_len:3|max_len:150',
        'email' => 'required|email|max_len:190',
        'phone' => 'nullable|max_len:60',
        'unit_id' => 'required|int|min:1',
        'role' => 'required|in:user,staff,sks,admin',
        'status' => 'required|in:active,passive',
    ], [
        'name' => 'Ad soyad',
        'email' => 'Kurumsal e-posta',
        'phone' => 'Telefon / dahili',
        'unit_id' => 'Kurumsal birim',
        'role' => 'Rol',
        'status' => 'Durum',
    ]);

    $errors = $v['errors'];
    $unitId = (int) ($v['data']['unit_id'] ?? 0);

    if (!isset($errors['unit_id'])) {
        $unitExists = db_fetch_value('SELECT id FROM units WHERE id = ? LIMIT 1', [$unitId]);
        if ($unitExists === null) {
            $errors['unit_id'] = 'Seçilen kurumsal birim bulunamadı.';
        }
    }

    if (!isset($errors['email'])) {
        $dupEmail = db_fetch_value(
            'SELECT id FROM users WHERE LOWER(email) = ? AND id <> ? LIMIT 1',
            [$v['data']['email'], $targetId]
        );
        if ($dupEmail !== null) {
            $errors['email'] = 'Bu e-posta adresi başka bir kullanıcıda kayıtlı.';
        }
    }

    $isSelf = $targetId === (int) ($actor['id'] ?? 0);
    if ($isSelf && ($v['data']['status'] ?? '') === 'passive') {
        $errors['status'] = 'Kendi yönetici hesabınızı pasife alamazsınız.';
    }
    if ($isSelf && ($v['data']['role'] ?? '') !== 'admin') {
        $errors['role'] = 'Kendi yönetici rolünüzü kaldıramazsınız.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'temp_password' => null, 'errors' => $errors];
    }

    $now = db_now();
    $updateData = [
        'name' => (string) $v['data']['name'],
        'email' => (string) $v['data']['email'],
        'phone' => $v['data']['phone'] ?: null,
        'unit_id' => $unitId,
        'role' => (string) $v['data']['role'],
        'status' => (string) $v['data']['status'],
        'updated_at' => $now,
    ];

    $tempPassword = null;
    if (!empty($input['reset_password'])) {
        $tempPassword = generate_temp_password(12);
        $updateData['password_hash'] = hash_password($tempPassword);
        $updateData['force_password_change'] = 1;
    }

    db_update('users', $updateData, 'id = ?', [$targetId]);

    if ($updateData['status'] === 'passive' || $tempPassword !== null) {
        auth_revoke_other_sessions($targetId, null);
    }

    audit_log(
        'user.updated',
        'user',
        $targetId,
        sprintf('Kullanıcı güncellendi (%s • %s)', $updateData['name'], role_label($updateData['role'])),
        ['role' => $updateData['role'], 'status' => $updateData['status']],
        $actor
    );

    if ($tempPassword !== null) {
        audit_log(
            'user.password_reset',
            'user',
            $targetId,
            'Yönetici tarafından geçici parola sıfırlandı (' . $updateData['name'] . ')',
            [],
            $actor
        );
    }

    if (!$isSelf) {
        notify_user(
            $targetId,
            'account_updated',
            'Hesap bilgileriniz güncellendi',
            sprintf('Rolünüz (%s) veya hesap ayarlarınız sistem yöneticisi tarafından güncellendi.', role_label($updateData['role'])),
            'account.php'
        );
    }

    return ['ok' => true, 'temp_password' => $tempPassword, 'errors' => []];
}

/**
 * Kullanıcının aktif/pasif durumunu değiştirir; pasife alınırsa aktif oturumlarını kapatır.
 *
 * @return array{ok: bool, status: ?string, name: ?string, error: ?string}
 */
function admin_toggle_user_status(int $targetId, array $actor): array
{
    $existing = auth_find_user_by_id($targetId);
    if ($existing === null) {
        return ['ok' => false, 'status' => null, 'name' => null, 'error' => 'Kullanıcı hesabı bulunamadı.'];
    }

    if ($targetId === (int) ($actor['id'] ?? 0)) {
        return ['ok' => false, 'status' => null, 'name' => null, 'error' => 'Kendi hesabınızı pasife alamazsınız.'];
    }

    $newStatus = $existing['status'] === 'active' ? 'passive' : 'active';
    db_update('users', [
        'status' => $newStatus,
        'updated_at' => db_now(),
    ], 'id = ?', [$targetId]);

    if ($newStatus === 'passive') {
        auth_revoke_other_sessions($targetId, null);
    }

    $action = $newStatus === 'active' ? 'user.activated' : 'user.deactivated';
    $summary = $newStatus === 'active'
        ? 'Hesap aktifleştirildi (' . $existing['name'] . ')'
        : 'Hesap pasife alındı (' . $existing['name'] . ')';
    audit_log($action, 'user', $targetId, $summary, [], $actor);

    return ['ok' => true, 'status' => $newStatus, 'name' => (string) $existing['name'], 'error' => null];
}

/** Tüm kurumsal birimleri toplam ve aktif kullanıcı sayılarıyla döndürür. */
function admin_units_with_counts(): array
{
    return db_fetch_all(
        "SELECT un.*,
                COUNT(u.id) AS user_count,
                SUM(CASE WHEN u.status = 'active' THEN 1 ELSE 0 END) AS active_user_count
         FROM units un
         LEFT JOIN users u ON u.unit_id = un.id
         GROUP BY un.id
         ORDER BY un.name ASC"
    );
}

/** Yeni kurumsal birim ekler. */
function admin_create_unit(array $input, array $actor): array
{
    $v = validate([
        'name' => trim((string) ($input['name'] ?? '')),
        'short_name' => trim((string) ($input['short_name'] ?? '')),
    ], [
        'name' => 'required|min_len:2|max_len:150',
        'short_name' => 'required|min_len:2|max_len:80',
    ], [
        'name' => 'Birim adı',
        'short_name' => 'Kısa ad',
    ]);

    $errors = $v['errors'];
    if (!isset($errors['name'])) {
        $existingNames = db_fetch_all('SELECT name FROM units');
        foreach ($existingNames as $r) {
            if (mb_strtolower((string) $r['name'], 'UTF-8') === mb_strtolower((string) $v['data']['name'], 'UTF-8')) {
                $errors['name'] = 'Bu birim adı zaten kayıtlıdır.';
                break;
            }
        }
    }

    if ($errors !== []) {
        return ['ok' => false, 'unit_id' => null, 'errors' => $errors];
    }

    $baseSlug = admin_slugify((string) $v['data']['name']);
    $slug = $baseSlug;
    $seq = 2;
    while (db_fetch_value('SELECT id FROM units WHERE slug = ? LIMIT 1', [$slug]) !== null) {
        $slug = $baseSlug . '-' . $seq++;
    }

    $now = db_now();
    $unitId = db_insert('units', [
        'slug' => $slug,
        'name' => (string) $v['data']['name'],
        'short_name' => (string) $v['data']['short_name'],
        'is_active' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    audit_log('unit.created', 'unit', $unitId, 'Kurumsal birim eklendi (' . $v['data']['name'] . ')', ['slug' => $slug], $actor);

    return ['ok' => true, 'unit_id' => $unitId, 'errors' => []];
}

/** Mevcut kurumsal birimi günceller. */
function admin_update_unit(int $unitId, array $input, array $actor): array
{
    $existing = db_fetch_one('SELECT * FROM units WHERE id = ? LIMIT 1', [$unitId]);
    if ($existing === null) {
        return ['ok' => false, 'errors' => ['unit' => 'Birim bulunamadı.']];
    }

    $v = validate([
        'name' => trim((string) ($input['name'] ?? '')),
        'short_name' => trim((string) ($input['short_name'] ?? '')),
    ], [
        'name' => 'required|min_len:2|max_len:150',
        'short_name' => 'required|min_len:2|max_len:80',
    ], [
        'name' => 'Birim adı',
        'short_name' => 'Kısa ad',
    ]);

    $errors = $v['errors'];
    if (!isset($errors['name'])) {
        $others = db_fetch_all('SELECT name FROM units WHERE id <> ?', [$unitId]);
        foreach ($others as $r) {
            if (mb_strtolower((string) $r['name'], 'UTF-8') === mb_strtolower((string) $v['data']['name'], 'UTF-8')) {
                $errors['name'] = 'Bu birim adı başka bir birimde kayıtlıdır.';
                break;
            }
        }
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    db_update('units', [
        'name' => (string) $v['data']['name'],
        'short_name' => (string) $v['data']['short_name'],
        'updated_at' => db_now(),
    ], 'id = ?', [$unitId]);

    audit_log('unit.updated', 'unit', $unitId, 'Kurumsal birim güncellendi (' . $v['data']['name'] . ')', [], $actor);

    return ['ok' => true, 'errors' => []];
}

/** Birimi aktif/pasif yapar; aktif kullanıcısı olan birim pasife alınamaz. */
function admin_toggle_unit_status(int $unitId, array $actor): array
{
    $existing = db_fetch_one('SELECT * FROM units WHERE id = ? LIMIT 1', [$unitId]);
    if ($existing === null) {
        return ['ok' => false, 'is_active' => null, 'name' => null, 'error' => 'Birim bulunamadı.'];
    }

    $nextActive = empty($existing['is_active']) ? 1 : 0;
    if ($nextActive === 0) {
        $activeUsers = (int) db_fetch_value(
            "SELECT COUNT(*) FROM users WHERE unit_id = ? AND status = 'active'",
            [$unitId],
            0
        );
        if ($activeUsers > 0) {
            return [
                'ok' => false,
                'is_active' => null,
                'name' => (string) $existing['name'],
                'error' => 'Bu birime bağlı aktif kullanıcı hesapları bulunduğu için pasife alınamaz.',
            ];
        }
    }

    db_update('units', [
        'is_active' => $nextActive,
        'updated_at' => db_now(),
    ], 'id = ?', [$unitId]);

    audit_log(
        'unit.toggled',
        'unit',
        $unitId,
        $nextActive === 1 ? 'Birim aktifleştirildi (' . $existing['name'] . ')' : 'Birim pasife alındı (' . $existing['name'] . ')',
        ['is_active' => $nextActive],
        $actor
    );

    return ['ok' => true, 'is_active' => $nextActive, 'name' => (string) $existing['name'], 'error' => null];
}

/** Sistem denetim kayıtlarını filtreli ve sayfalı olarak döndürür. */
function admin_list_audit_logs(array $filters = [], int $page = 1, int $perPage = 15): array
{
    $where = ['1=1'];
    $params = [];

    $entityType = trim((string) ($filters['entity_type'] ?? ''));
    if ($entityType !== '' && in_array($entityType, ['user', 'unit', 'request', 'auth', 'document'], true)) {
        $where[] = 'entity_type = ?';
        $params[] = $entityType;
    }

    $sql = 'SELECT * FROM audit_logs WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC';
    $rows = db_fetch_all($sql, $params);

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $rows = array_values(array_filter(
            $rows,
            static function (array $r) use ($q): bool {
                $haystack = $r['summary'] . ' ' . $r['actor_name'] . ' ' . $r['action'];
                return mb_stripos($haystack, $q, 0, 'UTF-8') !== false;
            }
        ));
    }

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
