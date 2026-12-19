<?php
/**
 * Sol menü. Menü öğeleri config/navigation.php dosyasından role göre gelir.
 *
 * @var array $page
 * @var array $user
 */
$navigation = require ROOT_PATH . '/config/navigation.php';
$items = $navigation['primary'][$user['role']] ?? $navigation['primary']['user'];
$active = $page['nav'] ?? '';
$homeUrl = function_exists('auth_home_url') ? auth_home_url($user['role']) : ($items[0]['url'] ?? 'dashboard.php');
?>
<div id="kt_app_sidebar" class="app-sidebar ms-sidebar flex-column"
     data-kt-drawer="true" data-kt-drawer-name="app-sidebar"
     data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true"
     data-kt-drawer-width="232px" data-kt-drawer-direction="start"
     data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    <div class="ms-sidebar-top">
        <?php component('brand', ['href' => $homeUrl]); ?>

        <div class="ms-sidebar-section">
            <div class="ms-sidebar-heading">Çalışma alanı</div>
            <div class="ms-role-chip">
                <?= icon($user['role'] === 'admin' ? 'shield-check' : 'building-2') ?>
                <span><?= e($user['role_label']) ?></span>
            </div>
        </div>

        <nav class="ms-nav" aria-label="Ana menü">
            <?php foreach ($items as $item): ?>
                <a href="<?= e(url($item['url'])) ?>" class="ms-nav-link<?= $item['key'] === $active ? ' active' : '' ?>"
                    <?= $item['key'] === $active ? 'aria-current="page"' : '' ?>>
                    <?= icon($item['icon']) ?>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="ms-sidebar-bottom">
        <nav class="ms-nav ms-nav-secondary" aria-label="Hesap menüsü">
            <?php foreach ($navigation['secondary'] as $item): ?>
                <a href="<?= e(url($item['url'])) ?>" class="ms-nav-link<?= $item['key'] === $active ? ' active' : '' ?>">
                    <?= icon($item['icon']) ?>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php require ROOT_PATH . '/partials/theme-switcher.php'; ?>

        <div class="ms-sidebar-divider"></div>
        <div class="ms-sidebar-note"><?= e(config('name')) ?> • Kurumsal çalışma alanı</div>
    </div>
</div>
