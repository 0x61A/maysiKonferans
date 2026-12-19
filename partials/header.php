<?php
/**
 * Üst bar: konum (breadcrumb), tarih, bildirimler ve kullanıcı menüsü.
 *
 * @var array $page  breadcrumb: ['Çalışma alanı', 'Ana menü']
 * @var array $user
 */
$breadcrumb = $page['breadcrumb'] ?? ['Çalışma alanı', $page['title'] ?? ''];
$lastIndex = count($breadcrumb) - 1;

$userId = (int) ($user['id'] ?? 0);
$unreadCount = ($userId > 0 && function_exists('notifications_unread_count')) ? notifications_unread_count($userId) : 0;
$recentNotifs = ($userId > 0 && function_exists('notifications_for_user')) ? notifications_for_user($userId, 6) : [];

$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? 'notifications.php');
$base = base_url();
if ($base !== '' && str_starts_with($rawUri, $base)) {
    $rawUri = substr($rawUri, strlen($base));
}
$currentReturnTo = ltrim($rawUri, '/') ?: 'notifications.php';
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

            <div class="dropdown">
                <button type="button" class="ms-header-icon position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Bildirimler">
                    <?= icon('bell') ?>
                    <?php if ($unreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 9px; padding: 2px 5px;"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0" style="width: 320px; max-width: 90vw;">
                    <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom">
                        <span class="ms-fs-12 fw-semibold">Bildirimler<?= $unreadCount > 0 ? ' (' . $unreadCount . ')' : '' ?></span>
                        <?php if ($unreadCount > 0): ?>
                            <form method="post" action="<?= e(url('notifications.php')) ?>" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mark_all_read">
                                <input type="hidden" name="return_to" value="<?= e($currentReturnTo) ?>">
                                <button type="submit" class="btn btn-link p-0 border-0 ms-link ms-fs-11">Tümünü okundu işaretle</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div style="max-height: 280px; overflow-y: auto;">
                        <?php if ($recentNotifs === []): ?>
                            <div class="px-4 py-6 text-center ms-fs-12 ms-text-muted">Yeni bildiriminiz bulunmuyor.</div>
                        <?php else: ?>
                            <?php foreach ($recentNotifs as $notif):
                                $isUnread = empty($notif['is_read']);
                                ?>
                                <a href="<?= e(url('notifications.php?oku=' . (int) $notif['id'])) ?>" class="d-block px-4 py-3 border-bottom text-reset<?= $isUnread ? ' bg-light-subtle' : '' ?>">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="ms-fs-12 fw-semibold"><?= e($notif['title']) ?></span>
                                        <?php if ($isUnread): ?>
                                            <span class="ms-badge ms-badge-info" style="font-size: 9px; padding: 1px 6px;">Yeni</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($notif['body'])): ?>
                                        <div class="ms-fs-11 ms-text-muted text-truncate"><?= e($notif['body']) ?></div>
                                    <?php endif; ?>
                                    <div class="ms-fs-10 ms-text-muted mt-1"><?= e(format_tr_date((string) $notif['created_at'], true)) ?></div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="px-4 py-2 text-center">
                        <a href="<?= e(url('notifications.php')) ?>" class="ms-link ms-fs-11">Tüm bildirimleri gör</a>
                    </div>
                </div>
            </div>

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
                    <li>
                        <form method="post" action="<?= e(url('logout.php')) ?>" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item"><?= icon('log-out', 'ms-icon-sm') ?> Oturumu kapat</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
