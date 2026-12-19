<?php

/**
 * Kimlik doğrulama, oturum yönetimi, "Beni hatırla" ve rol bazlı yetkilendirme (RBAC).
 */

declare(strict_types=1);

const AUTH_REMEMBER_COOKIE = 'MAYSI_REMEMBER';

/** Rol anahtarını Türkçe etikete çevirir. */
function role_label(string $role): string
{
    return match ($role) {
        'user' => 'Kullanıcı',
        'staff' => 'Personel',
        'sks' => 'SKS Personeli',
        'admin' => 'Sistem yöneticisi',
        default => $role,
    };
}

/** Rolün varsayılan başlangıç sayfasını döndürür. */
function auth_home_url(string $role): string
{
    return match ($role) {
        'staff' => 'staff-dashboard.php',
        'sks' => 'sks-dashboard.php',
        'admin' => 'admin-users.php',
        default => 'dashboard.php',
    };
}

/** Hesap ayarları ekranında rol yetki kapsamı açıklamasını döndürür. */
function auth_role_description(string $role): string
{
    return match ($role) {
        'staff' => 'Bu hesap salon talebi oluşturabilir, kendi taleplerini takip edebilir ve yetkili kurumsal belgelere erişebilir.',
        'sks' => 'Bu hesap salon taleplerini inceleyip onay/ret kararı verebilir, takvimleri ve kurumsal SKS belgelerini yönetebilir.',
        'admin' => 'Bu hesap kullanıcı hesaplarını, kurumsal birimleri, rolleri ve sistem denetim kayıtlarını yönetebilir.',
        default => 'Bu hesap salon talebi oluşturabilir ve kendi taleplerini takip edebilir. Yönetim ve SKS onay yetkisi içermez.',
    };
}

/** Veritabanı satırından güvenli (parolasız) kullanıcı dizisi üretir. */
function auth_format_user(array $row): array
{
    $role = (string) ($row['role'] ?? 'user');

    return [
        'id' => (int) $row['id'],
        'unit_id' => (int) $row['unit_id'],
        'name' => (string) $row['name'],
        'username' => (string) $row['username'],
        'email' => (string) $row['email'],
        'phone' => isset($row['phone']) ? (string) $row['phone'] : null,
        'role' => $role,
        'role_label' => role_label($role),
        'unit' => (string) ($row['unit_name'] ?? ''),
        'unit_short' => (string) ($row['unit_short_name'] ?? ''),
        'status' => (string) ($row['status'] ?? 'active'),
        'force_password_change' => !empty($row['force_password_change']),
        'password_changed_at' => $row['password_changed_at'] ?? null,
        'theme' => (string) ($row['theme'] ?? 'light'),
        'locale' => (string) ($row['locale'] ?? 'tr'),
        'timezone' => (string) ($row['timezone'] ?? 'Europe/Istanbul'),
        'notify_request_status' => !empty($row['notify_request_status']),
        'notify_event_reminder' => !empty($row['notify_event_reminder']),
        'notify_report_reminder' => !empty($row['notify_report_reminder']),
        'last_login_at' => $row['last_login_at'] ?? null,
        'last_login_ip' => $row['last_login_ip'] ?? null,
        'last_login_agent' => $row['last_login_agent'] ?? null,
    ];
}

/** Kullanıcıyı ID ile birimiyle birlikte getirir. */
function auth_find_user_by_id(int $userId): ?array
{
    return db_fetch_one(
        'SELECT u.*, un.name AS unit_name, un.short_name AS unit_short_name
         FROM users u
         INNER JOIN units un ON un.id = u.unit_id
         WHERE u.id = ?
         LIMIT 1',
        [$userId]
    );
}

/** Kullanıcıyı kullanıcı adı veya e-posta ile arar. */
function auth_find_user_by_login(string $identifier): ?array
{
    $needle = mb_strtolower(trim($identifier), 'UTF-8');
    if ($needle === '') {
        return null;
    }

    return db_fetch_one(
        'SELECT u.*, un.name AS unit_name, un.short_name AS unit_short_name
         FROM users u
         INNER JOIN units un ON un.id = u.unit_id
         WHERE LOWER(u.username) = ? OR LOWER(u.email) = ?
         LIMIT 1',
        [$needle, $needle]
    );
}

/** Çerezler için uygulama yolunu döndürür. */
function auth_cookie_path(): string
{
    $base = base_url();

    return $base !== '' ? $base . '/' : '/';
}

/** "Beni hatırla" çerezini güvenli parametrelerle yazar. */
function auth_set_remember_cookie(string $selector, string $validator, int $expiresTs): void
{
    if (is_cli() || headers_sent()) {
        return;
    }

    setcookie(AUTH_REMEMBER_COOKIE, $selector . ':' . $validator, [
        'expires' => $expiresTs,
        'path' => auth_cookie_path(),
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** "Beni hatırla" çerezini tarayıcıdan ve süperglobalden temizler. */
function auth_clear_remember_cookie(): void
{
    unset($_COOKIE[AUTH_REMEMBER_COOKIE]);

    if (is_cli() || headers_sent()) {
        return;
    }

    setcookie(AUTH_REMEMBER_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => auth_cookie_path(),
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** İstek içi kullanıcı önbelleğini sıfırlar. */
function auth_reset_cache(): void
{
    unset($GLOBALS['__auth_user']);
}

/** Yalnızca yerel PHP oturum anahtarlarını ve istek önbelleğini temizler. */
function auth_clear_local_session(): void
{
    auth_reset_cache();
    unset($_SESSION['user_id'], $_SESSION['session_record_id'], $_SESSION['user']);
}

/** Geçerli "Beni hatırla" çerezi varsa oturumu yeniden kurar ve token'ı döndürür (rotate). */
function auth_attempt_remember_cookie(): ?array
{
    $raw = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
    if (!is_string($raw) || !str_contains($raw, ':')) {
        return null;
    }

    [$selector, $validator] = explode(':', $raw, 2);
    if (!preg_match('/^[a-f0-9]{16,32}$/', $selector) || !preg_match('/^[a-f0-9]{32,128}$/', $validator)) {
        auth_clear_remember_cookie();
        return null;
    }

    $sessionRow = db_fetch_one(
        'SELECT * FROM user_sessions
         WHERE remember_selector = ? AND revoked_at IS NULL AND expires_at > ?
         LIMIT 1',
        [$selector, db_now()]
    );

    if ($sessionRow === null || empty($sessionRow['remember_token_hash'])) {
        auth_clear_remember_cookie();
        return null;
    }

    $validatorHash = hash('sha256', $validator);
    if (!hash_equals((string) $sessionRow['remember_token_hash'], $validatorHash)) {
        db_update('user_sessions', ['revoked_at' => db_now()], 'id = ?', [(int) $sessionRow['id']]);
        auth_clear_remember_cookie();
        return null;
    }

    $userRow = auth_find_user_by_id((int) $sessionRow['user_id']);
    if ($userRow === null || ($userRow['status'] ?? '') !== 'active') {
        auth_clear_remember_cookie();
        return null;
    }

    if (!is_cli() && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $newValidator = bin2hex(random_bytes(32));
    $now = db_now();

    db_update('user_sessions', [
        'session_id' => session_id() ?: null,
        'remember_token_hash' => hash('sha256', $newValidator),
        'last_active_at' => $now,
        'ip_address' => is_cli() ? 'cli' : client_ip(),
        'user_agent' => is_cli() ? 'cli' : client_user_agent(),
    ], 'id = ?', [(int) $sessionRow['id']]);

    $expiresTs = strtotime((string) $sessionRow['expires_at']) ?: (time() + 86400 * (int) config('remember_days', 14));
    auth_set_remember_cookie($selector, $newValidator, $expiresTs);

    $user = auth_format_user($userRow);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['session_record_id'] = (int) $sessionRow['id'];
    $_SESSION['user'] = $user;
    $GLOBALS['__auth_user'] = $user;

    return $user;
}

/** Oturumdaki doğrulanmış kullanıcıyı döndürür (yoksa null). */
function auth_user(): ?array
{
    if (array_key_exists('__auth_user', $GLOBALS)) {
        return $GLOBALS['__auth_user'];
    }

    if (!db_is_ready()) {
        $GLOBALS['__auth_user'] = null;
        return null;
    }

    if (!empty($_SESSION['user_id'])) {
        $userRow = auth_find_user_by_id((int) $_SESSION['user_id']);
        if ($userRow === null || ($userRow['status'] ?? '') !== 'active') {
            auth_clear_local_session();
            auth_clear_remember_cookie();
            $GLOBALS['__auth_user'] = null;
            return null;
        }

        if (!empty($_SESSION['session_record_id'])) {
            $sessionRow = db_fetch_one(
                'SELECT id, last_active_at, revoked_at, expires_at
                 FROM user_sessions
                 WHERE id = ? AND user_id = ?
                 LIMIT 1',
                [(int) $_SESSION['session_record_id'], (int) $userRow['id']]
            );

            $expired = $sessionRow !== null
                && !empty($sessionRow['expires_at'])
                && (string) $sessionRow['expires_at'] <= db_now();

            if ($sessionRow === null || $sessionRow['revoked_at'] !== null || $expired) {
                auth_clear_local_session();
                auth_clear_remember_cookie();
                $GLOBALS['__auth_user'] = null;
                return null;
            }

            $lastTs = strtotime((string) $sessionRow['last_active_at']) ?: 0;
            if ((time() - $lastTs) >= 60) {
                db_update(
                    'user_sessions',
                    ['last_active_at' => db_now()],
                    'id = ?',
                    [(int) $sessionRow['id']]
                );
            }
        }

        $user = auth_format_user($userRow);
        $_SESSION['user'] = $user;
        $GLOBALS['__auth_user'] = $user;

        return $user;
    }

    $remembered = auth_attempt_remember_cookie();
    $GLOBALS['__auth_user'] = $remembered;

    return $remembered;
}

/** Geçerli bir oturum açık mı? */
function auth_check(): bool
{
    return auth_user() !== null;
}

/**
 * Kullanıcı adı/e-posta ve parola ile oturum açar.
 *
 * @return array{ok: bool, error: ?string, user: ?array}
 */
function auth_login(string $identifier, string $password, bool $remember = false): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return [
            'ok' => false,
            'error' => 'Kullanıcı adı/e-posta ve parola alanları zorunludur.',
            'user' => null,
        ];
    }

    $userRow = auth_find_user_by_login($identifier);
    if ($userRow === null || !verify_password($password, (string) $userRow['password_hash'])) {
        return [
            'ok' => false,
            'error' => 'Kullanıcı adı, e-posta veya parola hatalı.',
            'user' => null,
        ];
    }

    if (($userRow['status'] ?? '') !== 'active') {
        return [
            'ok' => false,
            'error' => 'Hesabınız pasif durumdadır. Kurum yöneticinizle iletişime geçin.',
            'user' => null,
        ];
    }

    $userId = (int) $userRow['id'];
    $now = db_now();

    if (needs_password_rehash((string) $userRow['password_hash'])) {
        db_update('users', [
            'password_hash' => hash_password($password),
            'updated_at' => $now,
        ], 'id = ?', [$userId]);
    }

    if (!is_cli() && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $selector = null;
    $validator = null;
    $validatorHash = null;
    $expiresAt = null;
    $expiresTs = null;

    if ($remember) {
        $days = max(1, (int) config('remember_days', 14));
        $expiresTs = time() + ($days * 86400);
        $expiresAt = (new DateTimeImmutable('@' . $expiresTs))
            ->setTimezone(new DateTimeZone((string) config('timezone', 'Europe/Istanbul')))
            ->format('Y-m-d H:i:s');
        $selector = bin2hex(random_bytes(8));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);
    }

    $ip = is_cli() ? 'cli' : client_ip();
    $ua = is_cli() ? 'cli' : client_user_agent();

    $sessionRecordId = db_insert('user_sessions', [
        'user_id' => $userId,
        'session_id' => session_status() === PHP_SESSION_ACTIVE ? session_id() : null,
        'remember_selector' => $selector,
        'remember_token_hash' => $validatorHash,
        'ip_address' => $ip,
        'user_agent' => $ua,
        'last_active_at' => $now,
        'expires_at' => $expiresAt,
        'revoked_at' => null,
        'created_at' => $now,
    ]);

    if ($remember && $selector !== null && $validator !== null && $expiresTs !== null) {
        auth_set_remember_cookie($selector, $validator, $expiresTs);
    } else {
        auth_clear_remember_cookie();
    }

    db_update('users', [
        'last_login_at' => $now,
        'last_login_ip' => $ip,
        'last_login_agent' => $ua,
        'updated_at' => $now,
    ], 'id = ?', [$userId]);

    $freshRow = auth_find_user_by_id($userId) ?? $userRow;
    $user = auth_format_user($freshRow);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['session_record_id'] = $sessionRecordId;
    $_SESSION['user'] = $user;
    $GLOBALS['__auth_user'] = $user;

    audit_log('auth.login', 'auth', $userId, 'Oturum açıldı', ['remember' => $remember], $user);

    return [
        'ok' => true,
        'error' => null,
        'user' => $user,
    ];
}

/** Geçerli oturumu ve varsa "Beni hatırla" kaydını güvenli biçimde sonlandırır. */
function auth_logout(): void
{
    $user = auth_user();
    $sessionRecordId = isset($_SESSION['session_record_id']) ? (int) $_SESSION['session_record_id'] : null;

    if ($sessionRecordId !== null && $sessionRecordId > 0) {
        db_update('user_sessions', [
            'revoked_at' => db_now(),
        ], 'id = ? AND revoked_at IS NULL', [$sessionRecordId]);
    }

    if ($user !== null) {
        audit_log('auth.logout', 'auth', (int) $user['id'], 'Oturum kapatıldı', [], $user);
    }

    auth_clear_remember_cookie();
    auth_reset_cache();
    $_SESSION = [];

    if (!is_cli() && session_status() === PHP_SESSION_ACTIVE) {
        if (!headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
        start_secure_session();
    }
}

/** Kullanıcının diğer (veya tüm) oturumlarını kapatır; kapatılan kayıt sayısını döndürür. */
function auth_revoke_other_sessions(int $userId, ?int $keepSessionRecordId = null): int
{
    $now = db_now();

    if ($keepSessionRecordId !== null && $keepSessionRecordId > 0) {
        $count = db_execute(
            'UPDATE user_sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL AND id <> ?',
            [$now, $userId, $keepSessionRecordId]
        );
    } else {
        $count = db_execute(
            'UPDATE user_sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL',
            [$now, $userId]
        );
    }

    audit_log('auth.sessions_revoked', 'user', $userId, 'Diğer oturumlar kapatıldı', ['count' => $count]);

    return $count;
}

/** Kullanıcının aktif oturum sayısını döndürür. */
function auth_active_session_count(int $userId): int
{
    return (int) db_fetch_value(
        'SELECT COUNT(*) FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?)',
        [$userId, db_now()],
        0
    );
}

/** Kullanıcının parolasını günceller ve mevcut oturum dışındaki oturumları kapatır. */
function auth_change_password(int $userId, string $newPlainPassword, ?int $keepSessionRecordId = null): void
{
    $now = db_now();

    db_update('users', [
        'password_hash' => hash_password($newPlainPassword),
        'force_password_change' => 0,
        'password_changed_at' => $now,
        'updated_at' => $now,
    ], 'id = ?', [$userId]);

    auth_revoke_other_sessions($userId, $keepSessionRecordId);
    audit_log('auth.password_changed', 'user', $userId, 'Hesap parolası değiştirildi');
    auth_reset_cache();
}

/** Giriş yapılmadan önce istenen güvenli uygulama içi yolu saklar. */
function auth_store_intended_url(): void
{
    if (request_method() !== 'GET' || empty($_SERVER['REQUEST_URI'])) {
        return;
    }

    $uri = (string) $_SERVER['REQUEST_URI'];
    $base = base_url();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }

    $relative = ltrim($uri, '/');
    if (
        $relative === ''
        || str_starts_with($uri, '//')
        || str_contains($relative, "\r")
        || str_contains($relative, "\n")
        || str_starts_with($relative, 'index.php')
        || str_starts_with($relative, 'logout.php')
    ) {
        return;
    }

    $_SESSION['_intended_url'] = $relative;
}

/** Saklanan hedef URL'yi alır ve oturumdan temizler. */
function auth_pull_intended_url(string $fallback): string
{
    $intended = $_SESSION['_intended_url'] ?? null;
    unset($_SESSION['_intended_url']);

    if (!is_string($intended) || $intended === '' || preg_match('#^(https?:)?//#i', $intended)) {
        return $fallback;
    }

    return $intended;
}

/** Oturum açılmasını zorunlu kılar; giriş yapılmamışsa login sayfasına yönlendirir. */
function require_auth(bool $allowPasswordChangePage = false): array
{
    $user = auth_user();
    if ($user === null) {
        auth_store_intended_url();
        flash('info', 'Devam etmek için oturum açın.');
        redirect('index.php');
    }

    if (!$allowPasswordChangePage && !empty($user['force_password_change'])) {
        flash('warning', 'Devam etmeden önce geçici parolanızı değiştirmeniz gerekiyor.');
        redirect('account.php?tab=security');
    }

    return $user;
}

/** Oturum ve belirtilen rollerden birini zorunlu kılar. */
function require_role(array $allowedRoles): array
{
    $user = require_auth();
    if (!in_array($user['role'], $allowedRoles, true)) {
        flash('danger', 'Bu sayfaya erişim yetkiniz bulunmamaktadır.');
        redirect(auth_home_url($user['role']));
    }

    return $user;
}
