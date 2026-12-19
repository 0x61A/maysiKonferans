<?php

/**
 * Güvenli oturum kapatma uç noktası (yalnızca CSRF doğrulamalı POST).
 */

declare(strict_types=1);

require __DIR__ . '/includes/init.php';

if (is_post()) {
    require_csrf('index.php');
    auth_logout();
    flash('info', 'Oturumunuz güvenli biçimde kapatıldı.');
    redirect('index.php');
}

$user = auth_user();
redirect($user !== null ? auth_home_url($user['role']) : 'index.php');
