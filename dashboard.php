<?php

/** Kullanıcı ana menüsü. */
require __DIR__ . '/includes/init.php';

$user = require_role(['user']);
sync_completed_requests();

$firstName = explode(' ', $user['name'])[0];
$counters = request_user_counters((int) $user['id']);

$stats = [
    ['label' => 'Onay bekleyen', 'value' => $counters['pending'], 'note' => 'SKS değerlendirmesinde', 'icon' => 'clock-3'],
    ['label' => 'Onaylanan', 'value' => $counters['approved'], 'note' => 'Yaklaşan etkinlikleriniz', 'icon' => 'circle-check'],
    ['label' => 'Tamamlanan', 'value' => $counters['completed'], 'note' => 'Bu dönem gerçekleşen', 'icon' => 'calendar-check'],
    ['label' => 'Rapor bekleyen', 'value' => $counters['report_pending'], 'note' => 'Etkinlik sonrası raporu tamamlayın', 'icon' => 'file-pen-line'],
];

$recentRequests = request_list_for_user((int) $user['id'], [], 1, 4)['items'];
$pendingReport = request_pending_report_item((int) $user['id']);
$events = upcoming_campus_events(4);

layout_start('app', ['title' => 'Ana menü', 'role' => 'user', 'nav' => 'dashboard']);
?>

<?php component('page-header', [
    'title' => 'İyi günler, ' . $firstName,
    'subtitle' => 'Etkinliklerinizi planlayın, taleplerinizin durumunu tek yerden takip edin.',
]); ?>

<div class="ms-stack">
    <section class="ms-hero">
        <div class="ms-hero-body">
            <div class="ms-hero-eyebrow">KAMPÜSTE BİR ARAYA GELİN</div>
            <h2 class="ms-hero-title">Bir sonraki etkinliğiniz burada başlasın.</h2>
            <p class="ms-hero-text">İki kampüsteki salonları keşfedin, uygun zamanı seçin ve SKS onayına gönderin.</p>
        </div>
        <div class="ms-hero-actions">
            <a href="<?= e(url('halls.php')) ?>" class="btn ms-btn ms-btn-primary"><?= icon('plus') ?> Salon talebi oluştur</a>
            <a href="<?= e(url('requests.php')) ?>" class="ms-hero-link">Taleplerime git <?= icon('arrow-right', 'ms-icon-sm') ?></a>
        </div>
    </section>

    <div class="row g-4">
        <?php foreach ($stats as $stat): ?>
            <div class="col-sm-6 col-xl-3"><?php component('stat-card', $stat); ?></div>
        <?php endforeach; ?>
    </div>

    <div class="row g-6">
        <div class="col-xl-8">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Son taleplerim',
                        'subtitle' => 'Son güncellenen başvurularınız',
                        'action' => '<a href="' . e(url('requests.php')) . '" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tümünü gör</a>',
                    ]); ?>

                    <?php if ($recentRequests === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Henüz bir salon talebiniz bulunmuyor. İlk talebinizi oluşturmak için salonları inceleyebilirsiniz.</p>
                    <?php else: ?>
                        <div class="ms-table-responsive">
                            <table class="ms-table">
                                <thead>
                                <tr><th>Etkinlik / Başvuru</th><th>Tarih</th><th>Durum</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($recentRequests as $request):
                                    $detailHref = url('request-detail.php?kod=' . urlencode((string) $request['code']));
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e($detailHref) ?>" class="ms-cell-title text-reset"><?= e($request['title']) ?></a>
                                            <span class="ms-cell-meta"><?= e($request['code']) ?> • <?= e($request['hall_name']) ?></span>
                                        </td>
                                        <td><?= e(format_tr_short_date((string) $request['event_date'])) ?> • <?= e(str_replace(':', '.', (string) $request['start_time'])) ?></td>
                                        <td><?php component('status-badge', ['status' => $request['status']]); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($pendingReport !== null): ?>
                        <div class="mt-6">
                            <?php component('alert', [
                                'variant' => 'warning',
                                'icon' => 'file-pen-line',
                                'text' => $pendingReport['title'] . ' için etkinlik sonrası raporunuz bekleniyor.',
                                'action' => '<a href="' . e(url('request-detail.php?kod=' . urlencode((string) $pendingReport['code']))) . '">Raporu aç →</a>',
                            ]); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Yaklaşan etkinlikler</h2>
                    <div class="ms-eyebrow mb-5">Kampüs takvimi</div>
                    <?php if ($events === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Yaklaşan onaylı kampüs etkinliği bulunmuyor.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-4">
                            <?php foreach ($events as $event): ?>
                                <div class="ms-event">
                                    <div class="ms-date-tile">
                                        <span class="ms-date-tile-day"><?= e($event['day']) ?></span>
                                        <span class="ms-date-tile-month"><?= e($event['month']) ?></span>
                                    </div>
                                    <div>
                                        <div class="ms-event-title"><?= e($event['title']) ?></div>
                                        <div class="ms-event-place"><?= e($event['place']) ?></div>
                                        <div class="ms-event-time"><?= e($event['time']) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
