<?php

/**
 * Hafif .env okuyucu.
 * Harici paket gerektirmeden proje kökündeki .env dosyasını yükler.
 */

declare(strict_types=1);

/** Belirtilen .env dosyasını okur; mevcut sistem ortam değişkenlerinin üzerine yazmaz. */
function env_load(string $path): void
{
    $GLOBALS['__env'] ??= [];

    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $index => $line) {
        if ($index === 0) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        }

        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }

        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $eqPos));
        if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            continue;
        }

        $rawValue = trim(substr($line, $eqPos + 1));
        $value = env_parse_value($rawValue);

        if (getenv($key) === false && !array_key_exists($key, $_SERVER)) {
            $GLOBALS['__env'][$key] = $value;
            $_ENV[$key] = $value;
        }
    }
}

/** .env değerindeki tırnak ve satır içi yorumları çözer. */
function env_parse_value(string $raw): string
{
    if ($raw === '') {
        return '';
    }

    $first = $raw[0];
    if ($first === '"' || $first === "'") {
        $len = strlen($raw);
        if ($len >= 2 && $raw[$len - 1] === $first) {
            $inner = substr($raw, 1, -1);
            if ($first === '"') {
                return str_replace(['\\n', '\\r', '\\t', '\\"', '\\\\'], ["\n", "\r", "\t", '"', '\\'], $inner);
            }

            return $inner;
        }
    }

    $hashPos = strpos($raw, ' #');
    if ($hashPos !== false) {
        $raw = substr($raw, 0, $hashPos);
    }

    return trim($raw);
}

/** Ortam değişkenini okur (öncelik: sistem ortamı -> .env -> varsayılan). */
function env(string $key, mixed $default = null): mixed
{
    $sys = getenv($key);
    if ($sys !== false) {
        return $sys;
    }

    if (array_key_exists($key, $_SERVER)) {
        return $_SERVER[$key];
    }

    if (isset($GLOBALS['__env']) && array_key_exists($key, $GLOBALS['__env'])) {
        return $GLOBALS['__env'][$key];
    }

    return $default;
}

/** Ortam değişkenini boolean olarak döndürür. */
function env_bool(string $key, bool $default = false): bool
{
    $val = env($key);
    if ($val === null || $val === '') {
        return $default;
    }

    if (is_bool($val)) {
        return $val;
    }

    return match (strtolower(trim((string) $val))) {
        '1', 'true', 'yes', 'on' => true,
        '0', 'false', 'no', 'off' => false,
        default => $default,
    };
}

/** Ortam değişkenini tam sayı olarak döndürür. */
function env_int(string $key, int $default = 0): int
{
    $val = env($key);
    if ($val === null || $val === '' || !is_numeric($val)) {
        return $default;
    }

    return (int) $val;
}
