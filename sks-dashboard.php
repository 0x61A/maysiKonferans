<?php

/** SKS kontrol paneli. */
require __DIR__ . '/includes/init.php';

$user = require_role(['sks']);
sync_completed_requests();

$dash = sks_dashboard_stats();
$queue = sks_pending_queue(5);
$todaySchedule = sks_today_schedule();
$weekly = $dash['weekly_usage'];

$stats = [
    [
        'label' => 'Bekleyen onay',
        'value' => $dash['pending_count'],
        'note' => $dash['pending_last_24h'] > 0
            ? $dash['pending_last_24h'] . ' talep son 24 saatte geldi'
            : 'İnceleme kuyruğu güncel',
        'icon' => 'clipboard-clock',
    ],
    [
        'label' => 'Bugünkü etkinlik',
        'value' => $dash['today_events_count'],
        'note' => $dash['today_events_count'] > 0
            ? $dash['today_halls_count'] . ' salonda planlanmış etkinlik'
            : 'Bugün planlı etkinlik yok',
        'icon' => 'calendar-days',
    ],
    [
        'label' => 'Haftalık doluluk',
        'value' => '%' . $weekly['overall_percent'],
        'note' => $weekly['week_label'] . ' • Tüm salonlar',
        'icon' => 'chart-column',
    ],
    [
        'label' => 'Rapor bekleyen',
        'value' => $dash['report_pending_count'],
        'note' => 'Tamamlanan etkinliklere ait',
        'icon' => 'file-pen-line',
    ],
];

$firstReviewUrl = $queue !== [] ? 'sks-review.php?kod=' . urlencode((string) $queue[0]['code']) : 'sks-review.php';
$formatHours = static fn (float $h): string => fmod($h, 1.0) === 0.0
    ? (string) (int) $h
    : number_format($h, 1, ',', '.');

layout_start('app', ['title' => 'SKS kontrol paneli', 'role' => 'sks', 'nav' => 'dashboard']);
?>

<?php component('page-header', [
    'title' => 'SKS kontrol paneli',
    'subtitle' => 'Salon kullanımını izleyin, gelen başvuruları değerlendirin ve süreçleri yönetin.',
    'actions' => '<a href="' . e(url('hall-calendar.php')) . '" class="btn ms-btn ms-btn-outline">' . icon('calendar-days') . ' Salon takvimleri</a>',
]); ?>

<div class="ms-stack">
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
                        'title' => 'İnceleme bekleyen talepler',
                        'subtitle' => 'Önce en eski talepler değerlendirilmelidir.',
                        'action' => '<a href="' . e(url($firstReviewUrl)) . '" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tümünü gör (' . (int) $dash['pending_count'] . ')</a>',
                    ]); ?>

                    <?php if ($queue === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Şu anda SKS değerlendirmesi bekleyen yeni başvuru bulunmuyor.</p>
                    <?php else: ?>
                        <div class="ms-table-responsive">
                            <table class="ms-table">
                                <thead><tr><th>Etkinlik / Başvuru</th><th>Tarih</th><th>Talep eden</th><th>İşlem</th></tr></thead>
                                <tbody>
                                <?php foreach ($queue as $item):
                                    $reviewHref = url('sks-review.php?kod=' . urlencode((string) $item['code']));
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e($reviewHref) ?>" class="ms-cell-title text-reset"><?= e($item['title']) ?></a>
                                            <span class="ms-cell-meta"><?= e($item['code']) ?> • <?= e($item['hall_name']) ?></span>
                                        </td>
                                        <td>
                                            <?= e(format_tr_short_date((string) $item['event_date'])) ?>
                                            <span class="ms-cell-meta ms-fs-10"><?= e(format_time_range((string) $item['start_time'], (string) $item['end_time'])) ?></span>
                                        </td>
                                        <td>
                                            <?= e($item['requester_name']) ?>
                                            <span class="ms-cell-meta ms-fs-10"><?= e($item['unit_short_name']) ?></span>
                                        </td>
                                        <td><a href="<?= e($reviewHref) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline">İncele →</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex align-items-center gap-3 mt-6 ms-fs-11 ms-text-muted">
                            <?= icon('clock-3', 'ms-icon-sm') ?> <?= (int) $dash['pending_count'] ?> başvuru SKS değerlendirmesi bekliyor.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ms-stack gap-5 h-100">
                <div class="ms-alert-info p-6" style="border-radius: 12px">
                    <span class="ms-text-accent"><?= icon('list-checks', 'ms-icon-lg') ?></span>
                    <h2 class="ms-card-title my-4" style="font-size: 18px">
                        <?= $dash['pending_count'] > 0 ? 'Onay kuyruğunuz hazır' : 'Onay kuyruğu temiz' ?>
                    </h2>
                    <p class="ms-fs-12 ms-text-muted mb-6">
                        <?= $dash['pending_count'] > 0
                            ? 'Başvuruları salon uygunluğu ve etkinlik kapsamıyla birlikte inceleyin.'
                            : 'Tüm başvurular sonuçlandırıldı. Son kararları inceleme ekranından görüntüleyebilirsiniz.' ?>
                    </p>
                    <a href="<?= e(url($firstReviewUrl)) ?>" class="btn ms-btn ms-btn-primary">
                        <?= icon('arrow-right') ?> <?= $dash['pending_count'] > 0 ? 'Hızlı incelemeye başla' : 'İnceleme ekranını aç' ?>
                    </a>
                </div>
                <div class="card ms-card flex-grow-1">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-5">Kurumsal belgeler</h2>
                        <p class="ms-fs-12 ms-text-muted mb-6">SKS yönergeleri ve birimler arası dosyalarınıza erişin.</p>
                        <a href="<?= e(url('files.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('folder-closed') ?> Dosya paylaşımını aç</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-6">
        <div class="col-xl-6">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Haftalık salon kullanımı',
                        'subtitle' => $weekly['week_label'] . ' • Rezerve edilen saat oranı',
                    ]); ?>
                    <div class="ms-bars pt-6 pb-5 border-bottom">
                        <?php foreach ($weekly['days'] as $day):
                            $barHeight = $day['percent'] > 0 ? max(6, (int) round($day['percent'] * 1.2)) : 0;
                            ?>
                            <div class="ms-bar<?= $day['is_current'] ? ' is-current' : '' ?>">
                                <span class="ms-bar-value">%<?= (int) $day['percent'] ?></span>
                                <span class="ms-bar-fill" style="height: <?= $barHeight ?>px"></span>
                                <span><?= e($day['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="ms-fs-11 ms-text-muted mt-5 mb-0">
                        <?= (int) $weekly['hall_count'] ?> salon • Toplam <?= e($formatHours($weekly['total_hours'])) ?> saat • <?= e($formatHours($weekly['reserved_hours'])) ?> saat rezerve
                    </p>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => $todaySchedule['is_today'] ? 'Bugünkü salon programı' : 'Yaklaşan salon programı',
                        'subtitle' => format_tr_ymd_date($todaySchedule['date']) . ' • ' . $todaySchedule['total'] . ' onaylı etkinlik',
                        'action' => '<span class="ms-badge ms-badge-muted">' . ($todaySchedule['is_today'] ? 'Günlük görünüm' : 'Sıradaki gün') . '</span>',
                    ]); ?>
                    <?php if ($todaySchedule['items'] === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Planlanmış onaylı salon etkinliği bulunmuyor.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-6">
                            <?php foreach (array_slice($todaySchedule['items'], 0, 4) as $item): ?>
                                <div class="d-flex align-items-center gap-6">
                                    <span class="ms-text-accent fs-4"><?= e(str_replace(':', '.', (string) $item['start_time'])) ?></span>
                                    <div class="flex-grow-1">
                                        <a href="<?= e(url('request-detail.php?kod=' . urlencode((string) $item['code']))) ?>" class="ms-fs-12 fw-semibold text-reset"><?= e($item['title']) ?></a>
                                        <div class="ms-fs-11 ms-text-muted mt-1"><?= e($item['hall_name']) ?></div>
                                    </div>
                                    <?php component('status-badge', ['status' => 'approved_short']); ?>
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
