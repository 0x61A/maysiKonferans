<?php

/**
 * Rol bazlı sol menü tanımları.
 *
 * Her öğede: key (sayfanın $page['nav'] değeri), label, icon (assets/media/icons içindeki ad), url.
 * Backend eklendiğinde bu liste kullanıcının yetkilerine göre filtrelenebilir.
 */

$primary = [
    'user' => [
        ['key' => 'dashboard', 'label' => 'Ana menü', 'icon' => 'layout-dashboard', 'url' => 'dashboard.php'],
        ['key' => 'halls', 'label' => 'Konferans salonları', 'icon' => 'calendar-days', 'url' => 'halls.php'],
        ['key' => 'requests', 'label' => 'Taleplerim', 'icon' => 'clipboard-list', 'url' => 'requests.php'],
    ],
    'staff' => [
        ['key' => 'dashboard', 'label' => 'Ana menü', 'icon' => 'layout-dashboard', 'url' => 'staff-dashboard.php'],
        ['key' => 'halls', 'label' => 'Konferans salonları', 'icon' => 'calendar-days', 'url' => 'halls.php'],
        ['key' => 'requests', 'label' => 'Taleplerim', 'icon' => 'clipboard-list', 'url' => 'requests.php'],
        ['key' => 'files', 'label' => 'Dosya paylaşımı', 'icon' => 'folder-closed', 'url' => 'files.php'],
    ],
    'sks' => [
        ['key' => 'dashboard', 'label' => 'SKS kontrol paneli', 'icon' => 'layout-dashboard', 'url' => 'sks-dashboard.php'],
        ['key' => 'halls', 'label' => 'Konferans salonları', 'icon' => 'calendar-days', 'url' => 'halls.php'],
        ['key' => 'requests', 'label' => 'Taleplerim', 'icon' => 'clipboard-list', 'url' => 'requests.php'],
        ['key' => 'review', 'label' => 'Talep inceleme', 'icon' => 'list-checks', 'url' => 'sks-review.php'],
        ['key' => 'files', 'label' => 'Dosya paylaşımı', 'icon' => 'folder-closed', 'url' => 'files.php'],
    ],
    'admin' => [
        ['key' => 'dashboard', 'label' => 'Yönetim özeti', 'icon' => 'layout-dashboard', 'url' => 'admin-users.php'],
        ['key' => 'users', 'label' => 'Kullanıcı yönetimi', 'icon' => 'users', 'url' => 'admin-users.php?sekme=users'],
        ['key' => 'units', 'label' => 'Kurumsal birimler', 'icon' => 'building-2', 'url' => 'admin-users.php?sekme=units'],
        ['key' => 'permissions', 'label' => 'Yetkilendirme', 'icon' => 'shield-check', 'url' => 'admin-users.php?sekme=permissions'],
        ['key' => 'audit', 'label' => 'Denetim kaydı', 'icon' => 'history', 'url' => 'admin-users.php?sekme=audit'],
        ['key' => 'requests', 'label' => 'Taleplerim', 'icon' => 'clipboard-list', 'url' => 'requests.php'],
    ],
];

$secondary = [
    ['key' => 'account', 'label' => 'Hesap ve ayarlar', 'icon' => 'settings-2', 'url' => 'account.php'],
    ['key' => 'help', 'label' => 'Yardım merkezi', 'icon' => 'circle-help', 'url' => '#'],
];

return ['primary' => $primary, 'secondary' => $secondary];
