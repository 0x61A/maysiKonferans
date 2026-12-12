<?php

/**
 * Örnek oturum kullanıcıları (rol => kullanıcı).
 * Backend eklendiğinde oturum açan kullanıcı $_SESSION['user'] içine yazılır ve bu dosya kullanılmaz.
 */
return [
    'user' => ['name' => 'Ayşe Yılmaz', 'role' => 'user', 'role_label' => 'Kullanıcı', 'unit' => 'Mühendislik Fakültesi'],
    'staff' => ['name' => 'Deniz Aydın', 'role' => 'staff', 'role_label' => 'Personel', 'unit' => 'Mühendislik Fakültesi'],
    'sks' => ['name' => 'Selin Demir', 'role' => 'sks', 'role_label' => 'SKS Personeli', 'unit' => 'SKS Daire Başkanlığı'],
    'admin' => ['name' => 'Ece Arslan', 'role' => 'admin', 'role_label' => 'Sistem yöneticisi', 'unit' => 'Rektörlük'],
];
