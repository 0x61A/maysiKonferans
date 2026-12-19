<?php

/**
 * Güvenlik, oturum, CSRF, parola ve HTTP yanıt yardımcıları.
 */

declare(strict_types=1);

/** Uygulama komut satırında (CLI) mı çalışıyor? */
function is_cli(): bool
{
    return PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg';
}

/** İstek HTTPS üzerinden mi geliyor? */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }

    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** Güvenli çerez ayarlarıyla PHP oturumunu başlatır (CLI'da atlanır). */
function start_secure_session(): void
{
    if (is_cli() || session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $sessionName = (string) config('session_name', 'MAYSI_SID');
    if (preg_match('/^[A-Za-z0-9_]+$/', $sessionName)) {
        session_name($sessionName);
    }

    $cookiePath = base_url();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath !== '' ? $cookiePath . '/' : '/',
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/** Temel HTTP güvenlik başlıklarını gönderir. */
function send_security_headers(): void
{
    if (is_cli() || headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/** HTTP istek yöntemini büyük harfle döndürür. */
function request_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

/** İsteğin POST olup olmadığını kontrol eder. */
function is_post(): bool
{
    return request_method() === 'POST';
}

/** Oturuma bağlı CSRF token üretir veya mevcut olanı döndürür. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/** HTML formlarına eklenecek gizli CSRF alanını üretir. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Gönderilen CSRF token'ını oturumdaki değerle sabit zamanlı karşılaştırır. */
function csrf_verify(?string $token = null): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? null;
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    $provided = $token ?? ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!is_string($provided) || $provided === '') {
        return false;
    }

    return hash_equals($sessionToken, $provided);
}

/** CSRF doğrulamasını zorunlu kılar; başarısızsa yönlendirir veya 403 döner. */
function require_csrf(?string $redirectTo = null): void
{
    if (csrf_verify()) {
        return;
    }

    if ($redirectTo !== null) {
        flash('danger', 'Oturum güvenlik doğrulaması başarısız oldu. Lütfen formu yeniden gönderin.');
        redirect($redirectTo);
    }

    http_response_code(403);
    exit('Güvenlik doğrulaması (CSRF) başarısız.');
}

/** Uygulama içi güvenli yönlendirme yapar (açık yönlendirmeyi engeller). */
function redirect(string $path, int $status = 302): never
{
    if (preg_match('#^(https?:)?//#i', $path) || str_contains($path, "\r") || str_contains($path, "\n")) {
        $target = url('index.php');
    } else {
        $target = url($path);
    }

    http_response_code($status);
    header('Location: ' . $target);
    exit;
}

/** JSON yanıtı döndürüp işlemi sonlandırır. */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Parolayı PHP'nin güncel güçlü algoritmasıyla (bcrypt/argon2) özetler. */
function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

/** Düz metin parolayı saklanan özetle doğrular. */
function verify_password(string $plain, string $hash): bool
{
    return $hash !== '' && password_verify($plain, $hash);
}

/** Parola özetinin yeniden üretilmesi gerekip gerekmediğini bildirir. */
function needs_password_rehash(string $hash): bool
{
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
}

/** Yönetici hesap açılışı için okunabilir ve kriptografik geçici parola üretir. */
function generate_temp_password(int $length = 12): string
{
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $symbols = '!@#$%*?';
    $all = $upper . $lower . $digits . $symbols;

    $length = max(8, $length);
    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $symbols[random_int(0, strlen($symbols) - 1)],
    ];

    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }

    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }

    return implode('', $chars);
}

/** İstemci IP adresini döndürür. */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

/** İstemci User-Agent bilgisini kısaltılmış olarak döndürür. */
function client_user_agent(): string
{
    return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

/** User-Agent metninden okunabilir "Tarayıcı / İşletim Sistemi" özeti çıkarır. */
function device_summary(?string $ua = null): string
{
    $ua ??= client_user_agent();
    if ($ua === '') {
        return 'Bilinmeyen cihaz';
    }

    $browser = match (true) {
        str_contains($ua, 'Edg/') => 'Edge',
        str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
        str_contains($ua, 'Chrome/') => 'Chrome',
        str_contains($ua, 'Firefox/') => 'Firefox',
        str_contains($ua, 'Safari/') => 'Safari',
        default => 'Tarayıcı',
    };

    $os = match (true) {
        str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
        str_contains($ua, 'Android') => 'Android',
        str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
        str_contains($ua, 'Linux') => 'Linux',
        default => 'Diğer',
    };

    return $browser . ' / ' . $os;
}
