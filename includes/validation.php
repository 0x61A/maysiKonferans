<?php

/**
 * Sunucu tarafı form doğrulama yardımcıları (Türkçe hata iletileriyle).
 */

declare(strict_types=1);

/**
 * Verilen diziyi kurallara göre doğrular.
 *
 * Desteklenen kurallar:
 *   required | nullable | email | int | min:N | max:N | min_len:N | max_len:N | in:a,b,c | date | time | username
 *
 * @param array<string, mixed>         $input
 * @param array<string, string|array>  $rules
 * @param array<string, string>        $labels
 * @return array{ok: bool, data: array<string, mixed>, errors: array<string, string>}
 */
function validate(array $input, array $rules, array $labels = []): array
{
    $clean = [];
    $errors = [];

    foreach ($rules as $field => $ruleSpec) {
        $ruleList = is_array($ruleSpec) ? $ruleSpec : explode('|', $ruleSpec);
        $label = $labels[$field] ?? $field;
        $raw = $input[$field] ?? null;
        $value = is_string($raw) ? trim($raw) : $raw;
        $isEmpty = $value === null || $value === '' || $value === [];
        $nullable = in_array('nullable', $ruleList, true);

        if ($isEmpty) {
            if (in_array('required', $ruleList, true)) {
                $errors[$field] = $label . ' alanı zorunludur.';
                continue;
            }
            if ($nullable || !in_array('required', $ruleList, true)) {
                $clean[$field] = is_array($raw) ? [] : null;
                continue;
            }
        }

        $casted = $value;

        foreach ($ruleList as $rule) {
            if ($rule === '' || $rule === 'required' || $rule === 'nullable') {
                continue;
            }

            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

            switch ($name) {
                case 'email':
                    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        $errors[$field] = $label . ' geçerli bir e-posta adresi olmalıdır.';
                    }
                    break;

                case 'int':
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$field] = $label . ' geçerli bir tam sayı olmalıdır.';
                    } else {
                        $casted = (int) $value;
                    }
                    break;

                case 'min':
                    $min = (int) $param;
                    if (!is_numeric($value) || (float) $value < $min) {
                        $errors[$field] = sprintf('%s en az %d olmalıdır.', $label, $min);
                    }
                    break;

                case 'max':
                    $max = (int) $param;
                    if (!is_numeric($value) || (float) $value > $max) {
                        $errors[$field] = sprintf('%s en fazla %d olmalıdır.', $label, $max);
                    }
                    break;

                case 'min_len':
                    $minLen = (int) $param;
                    if (mb_strlen((string) $value) < $minLen) {
                        $errors[$field] = sprintf('%s en az %d karakter olmalıdır.', $label, $minLen);
                    }
                    break;

                case 'max_len':
                    $maxLen = (int) $param;
                    if (mb_strlen((string) $value) > $maxLen) {
                        $errors[$field] = sprintf('%s en fazla %d karakter olabilir.', $label, $maxLen);
                    }
                    break;

                case 'in':
                    $options = $param !== null ? explode(',', $param) : [];
                    if (!in_array((string) $value, $options, true)) {
                        $errors[$field] = $label . ' için geçersiz bir seçim yapıldı.';
                    }
                    break;

                case 'date':
                    $dt = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
                    if ($dt === false || $dt->format('Y-m-d') !== $value) {
                        $errors[$field] = $label . ' geçerli bir tarih olmalıdır (YYYY-AA-GG).';
                    }
                    break;

                case 'time':
                    $dt = is_string($value) ? DateTimeImmutable::createFromFormat('!H:i', $value) : false;
                    if ($dt === false || $dt->format('H:i') !== $value) {
                        $errors[$field] = $label . ' geçerli bir saat olmalıdır (SS:DD).';
                    }
                    break;

                case 'username':
                    if (!is_string($value) || !preg_match('/^[a-z0-9._-]{3,50}$/', $value)) {
                        $errors[$field] = $label . ' 3-50 karakter arası küçük harf, rakam, nokta, alt çizgi veya tire içerebilir.';
                    }
                    break;
            }

            if (isset($errors[$field])) {
                break;
            }
        }

        if (!isset($errors[$field])) {
            $clean[$field] = $casted;
        }
    }

    return [
        'ok' => $errors === [],
        'data' => $clean,
        'errors' => $errors,
    ];
}

/**
 * Salon rezervasyon saat aralığını mesai saatlerine göre doğrular.
 * Geçerliyse null, değilse Türkçe hata mesajı döndürür.
 */
function validate_time_slot(string $start, string $end, string $open = '09:00', string $close = '18:00'): ?string
{
    $parse = static function (string $hhmm): ?int {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hhmm, $m)) {
            return null;
        }
        return ((int) $m[1]) * 60 + (int) $m[2];
    };

    $s = $parse($start);
    $e = $parse($end);
    $o = $parse($open);
    $c = $parse($close);

    if ($s === null || $e === null) {
        return 'Başlangıç ve bitiş saatleri SS:DD biçiminde olmalıdır.';
    }

    if ($e <= $s) {
        return 'Bitiş saati başlangıç saatinden sonra olmalıdır.';
    }

    if ($o !== null && $s < $o) {
        return sprintf('Salon kullanım başlangıç saati %s öncesinde olamaz.', $open);
    }

    if ($c !== null && $e > $c) {
        return sprintf('Salon kullanım bitiş saati %s sonrasında olamaz.', $close);
    }

    if (($e - $s) < 30) {
        return 'Etkinlik süresi en az 30 dakika olmalıdır.';
    }

    return null;
}
