<?php

/**
 * Uygulama ayarları.
 *
 * Backend eklendiğinde veritabanı, oturum vb. ayarlar da buraya
 * (veya .env üzerinden okunarak) eklenebilir.
 */
return [
    'name' => 'MAYSİ',
    'tagline' => 'Akademik Yönetim',
    'full_name' => 'Merkezi Akademik Yönetim Sistemi',
    'env' => (string) env('APP_ENV', 'local'),
    'debug' => env_bool('APP_DEBUG', true),
    'locale' => 'tr_TR',
    'timezone' => 'Europe/Istanbul',

    // Sunucu kök dizinine göre uygulamanın yolu. Boş bırakılırsa otomatik bulunur.
    // Örnek: '/maysiKonferans'
    'base_url' => (string) env('APP_BASE_URL', ''),

    // Dosya yükleme ve oturum ayarları
    'upload_max_bytes' => env_int('UPLOAD_MAX_BYTES', 10485760),
    'session_name' => (string) env('SESSION_NAME', 'MAYSI_SID'),
    'remember_days' => env_int('REMEMBER_DAYS', 14),
];
