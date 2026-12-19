<?php

/**
 * Örnek oturum kullanıcıları (rol => kullanıcı).
 * Veritabanı oturumu açıldığında current_user() doğrudan $_SESSION / auth_user() döndürür.
 */
return [
    'user' => ['name' => 'Mehmet Yanbasan', 'role' => 'user', 'role_label' => 'Kullanıcı', 'unit' => 'Mühendislik Fakültesi'],
    'staff' => ['name' => 'Ömer Dikbasan', 'role' => 'staff', 'role_label' => 'Personel', 'unit' => 'Mühendislik Fakültesi'],
    'sks' => ['name' => 'Fetret Zaman', 'role' => 'sks', 'role_label' => 'SKS Personeli', 'unit' => 'SKS Daire Başkanlığı'],
    'admin' => ['name' => 'Ahmet Şerif Kart', 'role' => 'admin', 'role_label' => 'Sistem yöneticisi', 'unit' => 'Rektörlük'],
];
