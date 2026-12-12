<?php
/**
 * Üst bar: konum (breadcrumb), tarih, bildirimler ve kullanıcı menüsü.
 *
 * @var array $page  breadcrumb: ['Çalışma alanı', 'Ana menü']
 * @var array $user
 */
$breadcrumb = $page['breadcrumb'] ?? ['Çalışma alanı', $page['title'] ?? ''];
$lastIndex = count($breadcrumb) - 1;
?>
<div id="kt_app_header" class="app-header ms-header">
    <div class="app-container container-fluid d-flex align-items-center justify-content-between" id="kt_app_header_container">

        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-icon btn-sm d-lg-none ms-n2" id="kt_app_sidebar_mobile_toggle" aria-label="Menüyü aç">
                <?= icon('menu') ?>
            </button>

            <ol class="ms-breadcrumb" aria-label="Konum">
                <?php foreach ($breadcrumb as $i => $crumb): ?>
                    <li<?= $i === $lastIndex ? ' aria-current="page"' : '' ?>><?= e($crumb) ?></li>
                    <?php if ($i !== $lastIndex): ?>
                        <li class="ms-breadcrumb-sep" aria-hidden="true"><?= icon('chevron-right', 'ms-icon-xs') ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </div>

        <div class="ms-header-session">
            <span class="ms-header-date d-none d-md-inline"><?= e(today_label()) ?></span>

            <button type="button" class="ms-header-icon" aria-label="Bildirimler">
                <?= icon('bell') ?>
            </button>

            <span class="ms-header-divider d-none d-sm-block"></span>

            <div class="dropdown">
                <button type="button" class="ms-user-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="ms-avatar"><?= e(initials($user['name'])) ?></span>
                    <span class="ms-user-meta d-none d-sm-flex">
                        <span class="ms-user-name"><?= e($user['name']) ?></span>
                        <span class="ms-user-role"><?= e($user['role_label']) ?></span>
                    </span>
                    <?= icon('chevron-down', 'ms-icon-sm ms-text-muted') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= e(url('account.php')) ?>"><?= icon('settings-2', 'ms-icon-sm') ?> Hesap ve ayarlar</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>"><?= icon('log-out', 'ms-icon-sm') ?> Oturumu kapat</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>
