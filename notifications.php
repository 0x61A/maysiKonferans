<?php

/** Uygulama içi bildirim merkezi. */
require __DIR__ . '/includes/init.php';

$user = require_auth();

$safeReturnTo = static function (mixed $raw): string {
    $path = is_string($raw) ? ltrim(trim($raw), '/') : '';
    if (
        $path === ''
        || preg_match('#^(https?:)?//#i', $path)
        || str_contains($path, "\r")
        || str_contains($path, "\n")
    ) {
        return 'notifications.php';
    }

    return $path;
};

if (is_post()) {
    $returnTo = $safeReturnTo($_POST['return_to'] ?? 'notifications.php');
    require_csrf($returnTo);

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        $marked = notifications_mark_all_read((int) $user['id']);
        flash(
            'info',
            $marked > 0
                ? 'Tüm bildirimler okundu olarak işaretlendi.'
                : 'Okunmamış bildirim bulunmuyor.'
        );
        redirect($returnTo);
    }

    if ($action === 'mark_read') {
        $notifId = (int) ($_POST['notification_id'] ?? 0);
        notification_mark_read($notifId, (int) $user['id']);
        redirect($returnTo);
    }

    flash('danger', 'Geçersiz bildirim işlemi.');
    redirect($returnTo);
}

if (isset($_GET['oku'])) {
    $notif = notification_mark_read((int) $_GET['oku'], (int) $user['id']);
    if ($notif !== null && !empty($notif['link'])) {
        redirect((string) $notif['link']);
    }
    redirect('notifications.php');
}

$items = notifications_for_user((int) $user['id'], 50);
$unreadCount = notifications_unread_count((int) $user['id']);

layout_start('app', ['title' => 'Bildirimler', 'role' => $user['role'], 'nav' => '']);
?>

<?php ob_start(); ?>
<?php if ($unreadCount > 0): ?>
    <form method="post" action="<?= e(url('notifications.php')) ?>" class="m-0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_all_read">
        <input type="hidden" name="return_to" value="notifications.php">
        <button type="submit" class="btn ms-btn ms-btn-outline"><?= icon('check') ?> Tümünü okundu işaretle</button>
    </form>
<?php endif; ?>
<a href="<?= e(url(auth_home_url($user['role']))) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Ana menüye dön</a>
<?php $headerActions = ob_get_clean(); ?>

<?php component('page-header', [
    'title' => 'Bildirimler',
    'subtitle' => $unreadCount > 0 ? $unreadCount . ' okunmamış bildiriminiz var.' : 'Tüm bildirimleriniz okunmuş durumda.',
    'actions' => $headerActions,
]); ?>

<div class="card ms-card">
    <div class="card-body">
        <?php if ($items === []): ?>
            <div class="py-10 text-center">
                <span class="ms-icon-box mx-auto mb-4"><?= icon('bell') ?></span>
                <h2 class="ms-card-title mb-2">Henüz bildiriminiz bulunmuyor</h2>
                <p class="ms-fs-12 ms-text-muted mb-0">Talep güncellemeleri, onay kararları ve rapor hatırlatmaları burada görünecektir.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column">
                <?php $lastIdx = count($items) - 1; ?>
                <?php foreach ($items as $idx => $item):
                    $isUnread = empty($item['is_read']);
                    $openHref = 'notifications.php?oku=' . (int) $item['id'];
                    ?>
                    <div class="d-flex align-items-start gap-4 py-4<?= $idx < $lastIdx ? ' border-bottom' : '' ?>">
                        <span class="ms-icon-box ms-icon-box-sm <?= $isUnread ? '' : 'ms-icon-box-muted' ?>">
                            <?= icon('bell') ?>
                        </span>
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <a href="<?= e(url($openHref)) ?>" class="ms-fs-13 fw-semibold text-reset"><?= e($item['title']) ?></a>
                                <?php if ($isUnread): ?>
                                    <?php component('status-badge', ['label' => 'Yeni', 'variant' => 'info']); ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($item['body'])): ?>
                                <p class="ms-fs-12 ms-text-muted mb-2"><?= e($item['body']) ?></p>
                            <?php endif; ?>
                            <div class="ms-fs-10 ms-text-muted"><?= e(format_tr_date((string) $item['created_at'], true)) ?></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($item['link'])): ?>
                                <a href="<?= e(url($openHref)) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline">Aç →</a>
                            <?php elseif ($isUnread): ?>
                                <form method="post" action="<?= e(url('notifications.php')) ?>" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="notification_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="return_to" value="notifications.php">
                                    <button type="submit" class="btn ms-btn ms-btn-sm ms-btn-outline">Okundu</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php layout_end(); ?>
