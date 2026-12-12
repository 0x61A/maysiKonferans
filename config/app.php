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
    'locale' => 'tr_TR',
    'timezone' => 'Europe/Istanbul',

    // Sunucu kök dizinine göre uygulamanın yolu. Boş bırakılırsa otomatik bulunur.
    // Örnek: '/maysiKonferans'
    'base_url' => '',

    // Metronic tema dosyalarının bulunduğu klasör (assets/ altında).
    'theme_path' => 'metronic',
];
