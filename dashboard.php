<?php

/** Kullanıcı ana menüsü. */
require __DIR__ . '/includes/init.php';

$user = current_user('user');
$firstName = explode(' ', $user['name'])[0];

$stats = [
    ['label' => 'Onay bekleyen', 'value' => 1, 'note' => 'SKS değerlendirmesinde', 'icon' => 'clock-3'],
    ['label' => 'Onaylanan', 'value' => 2, 'note' => 'Yaklaşan etkinlikleriniz', 'icon' => 'circle-check'],
    ['label' => 'Tamamlanan', 'value' => 4, 'note' => 'Bu dönem gerçekleşen', 'icon' => 'calendar-check'],
    ['label' => 'Rapor bekleyen', 'value' => 1, 'note' => 'Etkinlik sonrası raporu tamamlayın', 'icon' => 'file-pen-line'],
];
$recentRequests = array_filter(data('requests'), static fn (array $r): bool => in_array($r['code'], ['MAY-2026-0142', 'MAY-2026-0135', 'MAY-2026-0108'], true));
$events = data('events');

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

                    <div class="ms-table-responsive">
                        <table class="ms-table">
                            <thead>
                            <tr><th>Etkinlik / Başvuru</th><th>Tarih</th><th>Durum</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recentRequests as $request): ?>
                                <tr>
                                    <td>
                                        <span class="ms-cell-title"><?= e($request['title']) ?></span>
                                        <span class="ms-cell-meta"><?= e($request['code']) ?> • <?= e($request['hall']) ?></span>
                                    </td>
                                    <td><?= e($request['short_date']) ?> • <?= e(explode(' – ', $request['time'])[0]) ?></td>
                                    <td><?php component('status-badge', ['status' => $request['status']]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        <?php component('alert', [
                            'variant' => 'warning',
                            'icon' => 'file-pen-line',
                            'text' => 'Akademik Uyum Semineri için etkinlik sonrası raporunuz bekleniyor.',
                            'action' => '<a href="' . e(url('request-detail.php')) . '">Raporu aç →</a>',
                        ]); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Yaklaşan etkinlikler</h2>
                    <div class="ms-eyebrow mb-5">Kampüs takvimi</div>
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
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
