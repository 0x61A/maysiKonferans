<?php

/**
 * Ortak yardımcı fonksiyonlar.
 */

declare(strict_types=1);

/** Ayar değerini döndürür. */
function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['config'][$key] ?? $default;
}

/** HTML çıktısı için güvenli kaçış. Kullanıcıdan gelen her veri bununla basılmalı. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Uygulamanın kök URL'si (ör. "/maysiKonferans"). */
function base_url(): string
{
    static $base = null;

    if ($base === null) {
        $base = rtrim((string) config('base_url'), '/');

        if ($base === '' && isset($_SERVER['DOCUMENT_ROOT'])) {
            $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT']));
            $root = str_replace('\\', '/', ROOT_PATH);
            $base = $docRoot !== '' && str_starts_with($root, $docRoot) ? substr($root, strlen($docRoot)) : '';
        }
    }

    return $base;
}

/** Uygulama içi bağlantı üretir. "#" ve tam URL'ler olduğu gibi döner. */
function url(string $path = ''): string
{
    if ($path === '#' || preg_match('#^(https?:)?//#', $path)) {
        return $path;
    }

    return base_url() . '/' . ltrim($path, '/');
}

/** assets/ altındaki bir dosyanın URL'si. */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Lucide ikonunu satır içi SVG olarak basar (renk currentColor'dan gelir).
 * Örnek: icon('bell'), icon('plus', 'ms-icon-sm')
 */
function icon(string $name, string $class = ''): string
{
    static $cache = [];

    if (!isset($cache[$name])) {
        $file = ROOT_PATH . '/assets/media/icons/' . basename($name) . '.svg';
        $cache[$name] = is_file($file) ? trim((string) file_get_contents($file)) : '';
    }

    $classes = trim('ms-icon ' . $class);

    return str_replace('<svg ', '<svg class="' . e($classes) . '" aria-hidden="true" ', $cache[$name]);
}

/**
 * components/ klasöründen bir parçayı verilen değişkenlerle basar.
 * Örnek: component('stat-card', ['label' => 'Onaylanan', 'value' => 2])
 */
function component(string $__component, array $__props = []): void
{
    extract($__props);
    require ROOT_PATH . '/components/' . basename($__component) . '.php';
}

/** data/ klasöründeki örnek veriyi döndürür. Backend gelince yerini sorgular alır. */
function data(string $name): array
{
    return require ROOT_PATH . '/data/' . basename($name) . '.php';
}

/** Durum anahtarını [etiket, renk] çiftine çevirir. */
function status(string $key): array
{
    static $statuses = null;
    $statuses ??= require ROOT_PATH . '/config/statuses.php';

    return $statuses[$key] ?? [$key, 'muted'];
}

/** Ad soyaddan baş harfleri üretir (Ayşe Yılmaz → AY). */
function initials(string $name): string
{
    $letters = array_map(
        static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
        preg_split('/\s+/u', trim($name)) ?: []
    );

    return implode('', array_slice($letters, 0, 2));
}

/** Oturumdaki kullanıcıyı, yoksa sayfanın rolüne ait örnek kullanıcıyı döndürür. */
function current_user(string $role = 'user'): array
{
    if (function_exists('auth_user')) {
        $authUser = auth_user();
        if ($authUser !== null) {
            return $authUser;
        }
    }

    if (!empty($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    $users = data('demo-users');

    return $users[$role] ?? $users['user'];
}

/** SQL tarih-saatini Türkçe biçimde döndürür (15 Eylül 2026 veya 2 Kasım 2026 • 09.12). */
function format_tr_date(?string $sqlDateTime, bool $withTime = false): string
{
    if ($sqlDateTime === null || trim($sqlDateTime) === '') {
        return '—';
    }

    try {
        $date = new DateTimeImmutable($sqlDateTime);
    } catch (Throwable) {
        return '—';
    }

    $months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $formatted = sprintf('%d %s %d', $date->format('j'), $months[(int) $date->format('n') - 1], $date->format('Y'));

    if ($withTime) {
        $formatted .= ' • ' . $date->format('H.i');
    }

    return $formatted;
}

/** Bugünün tarihini Türkçe biçimde döndürür (2 Kasım 2026, Pazartesi). */
function today_label(?DateTimeInterface $date = null): string
{
    $date ??= new DateTimeImmutable();
    $months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $days = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    return sprintf('%d %s %d, %s', $date->format('j'), $months[(int) $date->format('n') - 1], $date->format('Y'), $days[(int) $date->format('w')]);
}

/* -------------------------------------------------------------------------
 * Layout yönetimi
 *
 * Sayfa dosyasında:
 *   layout_start('app', $page);
 *   ... sayfa içeriği ...
 *   layout_end();
 * ---------------------------------------------------------------------- */

function layout_start(string $layout, array $page = []): void
{
    $GLOBALS['__layout'] = ['name' => $layout, 'page' => $page];
    ob_start();
}

function layout_end(): void
{
    $content = (string) ob_get_clean();
    $page = $GLOBALS['__layout']['page'];
    $layout = basename($GLOBALS['__layout']['name']);

    require ROOT_PATH . '/layouts/' . $layout . '.php';
}
