<?php

/**
 * Flash mesajlar ve Post/Redirect/Get (PRG) form durum yardımcıları.
 */

declare(strict_types=1);

/** Bir sonraki sayfada gösterilecek tek kullanımlık bildirim ekler. */
function flash(string $type, string $message): void
{
    $allowed = ['info', 'success', 'warning', 'danger'];
    $normalized = in_array($type, $allowed, true) ? $type : 'info';

    $_SESSION['_flash'] ??= [];
    $_SESSION['_flash'][] = [
        'type' => $normalized,
        'message' => $message,
    ];
}

/** Bekleyen flash mesaj var mı? */
function flash_has(): bool
{
    return !empty($_SESSION['_flash']);
}

/** Bekleyen tüm flash mesajları döndürür ve oturumdan temizler. */
function flash_pull(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return is_array($messages) ? $messages : [];
}

/** Hatalı form gönderiminde hassas alanları çıkararak eski form değerlerini saklar. */
function set_old_input(array $input): void
{
    $blocked = ['password', 'current_password', 'new_password', 'new_password_confirm', 'password_confirm', '_csrf'];
    $safe = [];

    foreach ($input as $key => $value) {
        if (in_array((string) $key, $blocked, true)) {
            continue;
        }
        $safe[$key] = $value;
    }

    $_SESSION['_old_input'] = $safe;
}

/** Önceki gönderimden kalan form alan değerini döndürür. */
function old(string $key, mixed $default = ''): mixed
{
    $old = $_SESSION['_old_input'] ?? [];

    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

/** Doğrulama hata listesini oturuma yazar (alan => mesaj). */
function set_form_errors(array $errors): void
{
    $_SESSION['_form_errors'] = $errors;
}

/** Oturumdaki tüm form hatalarını döndürür. */
function form_errors(): array
{
    return is_array($_SESSION['_form_errors'] ?? null) ? $_SESSION['_form_errors'] : [];
}

/** Belirli bir alanın ilk doğrulama hatasını döndürür. */
function form_error(string $field): ?string
{
    $errors = form_errors();

    return isset($errors[$field]) ? (string) $errors[$field] : null;
}

/** Sayfa oluşturulduktan sonra eski form değerlerini ve hataları temizler. */
function clear_form_state(): void
{
    unset($_SESSION['_old_input'], $_SESSION['_form_errors']);
}
