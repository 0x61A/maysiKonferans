<?php

/** SKS kontrol paneli. */
require __DIR__ . '/includes/init.php';

$stats = [
    ['label' => 'Bekleyen onay', 'value' => 12, 'note' => '3 talep son 24 saatte geldi', 'icon' => 'clipboard-clock'],
    ['label' => 'Bugünkü etkinlik', 'value' => 5, 'note' => '4 salonda planlanmış etkinlik', 'icon' => 'calendar-days'],
    ['label' => 'Haftalık doluluk', 'value' => '%64', 'note' => '2–6 Kasım • Tüm salonlar', 'icon' => 'chart-column'],
    ['label' => 'Rapor bekleyen', 'value' => 7, 'note' => 'Tamamlanan etkinliklere ait', 'icon' => 'file-pen-line'],
];
$queue = [
    ['title' => 'Bilim ve Toplum Buluşması', 'meta' => 'MAY-2026-0142 • Merkez Konferans Salonu', 'date' => '12 Kas 2026', 'time' => '14.00 – 16.00', 'requester' => 'Ayşe Yılmaz', 'unit' => 'Mühendislik Fak.'],
    ['title' => 'Sosyal Sorumluluk Forumu', 'meta' => 'MAY-2026-0140 • İkinci Kampüs', 'date' => '09 Kas • 13.00', 'time' => '', 'requester' => 'Mert Kaya', 'unit' => ''],
    ['title' => 'Öğrenci Topluluğu', 'meta' => 'MAY-2026-0139 • Merkez Konferans Salonu', 'date' => '11 Kas • 11.00', 'time' => '', 'requester' => 'Elif Aksoy', 'unit' => ''],
];
$usage = [['Pzt', 60], ['Sal', 72], ['Çar', 80], ['Per', 52], ['Cum', 56]];
$today = [
    ['time' => '10.00', 'title' => 'Yeni Dönem Koordinasyon', 'hall' => 'Merkez Konferans Salonu'],
    ['time' => '13.00', 'title' => 'Birimler Arası Planlama', 'hall' => 'İkinci Kampüs Seminer Salonu'],
    ['time' => '15.00', 'title' => 'Araştırma Projeleri Oturumu', 'hall' => 'Merkez Seminer Salonu'],
];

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
                        'action' => '<a href="' . e(url('sks-review.php')) . '" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tümünü gör (12)</a>',
                    ]); ?>
                    <div class="ms-table-responsive">
                        <table class="ms-table">
                            <thead><tr><th>Etkinlik / Başvuru</th><th>Tarih</th><th>Talep eden</th><th>İşlem</th></tr></thead>
                            <tbody>
                            <?php foreach ($queue as $item): ?>
                                <tr>
                                    <td><span class="ms-cell-title"><?= e($item['title']) ?></span><span class="ms-cell-meta"><?= e($item['meta']) ?></span></td>
                                    <td><?= e($item['date']) ?><?php if ($item['time']): ?><span class="ms-cell-meta ms-fs-10"><?= e($item['time']) ?></span><?php endif; ?></td>
                                    <td><?= e($item['requester']) ?><?php if ($item['unit']): ?><span class="ms-cell-meta ms-fs-10"><?= e($item['unit']) ?></span><?php endif; ?></td>
                                    <td><a href="<?= e(url('sks-review.php')) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline">İncele →</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex align-items-center gap-3 mt-6 ms-fs-11 ms-text-muted">
                        <?= icon('clock-3', 'ms-icon-sm') ?> 12 başvuru SKS değerlendirmesi bekliyor.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ms-stack gap-5 h-100">
                <div class="ms-alert-info p-6" style="border-radius: 12px">
                    <span class="ms-text-accent"><?= icon('list-checks', 'ms-icon-lg') ?></span>
                    <h2 class="ms-card-title my-4" style="font-size: 18px">Onay kuyruğunuz hazır</h2>
                    <p class="ms-fs-12 ms-text-muted mb-6">Başvuruları salon uygunluğu ve etkinlik kapsamıyla birlikte inceleyin.</p>
                    <a href="<?= e(url('sks-review.php')) ?>" class="btn ms-btn ms-btn-primary"><?= icon('arrow-right') ?> Hızlı incelemeye başla</a>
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
                    <?php component('card-header', ['title' => 'Haftalık salon kullanımı', 'subtitle' => '2 – 6 Kasım 2026 • Rezerve edilen saat oranı']); ?>
                    <div class="ms-bars pt-6 pb-5 border-bottom">
                        <?php foreach ($usage as $i => [$day, $percent]): ?>
                            <div class="ms-bar<?= $i === 0 ? ' is-current' : '' ?>">
                                <span class="ms-bar-value">%<?= (int) $percent ?></span>
                                <span class="ms-bar-fill" style="height: <?= (int) $percent * 1.2 ?>px"></span>
                                <span><?= e($day) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="ms-fs-11 ms-text-muted mt-5 mb-0">4 salon • Toplam 180 saat • 115,2 saat rezerve</p>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Bugünkü salon programı',
                        'subtitle' => '2 Kasım 2026 • 5 etkinlikten sıradaki 3’ü',
                        'action' => '<span class="ms-badge ms-badge-muted">Günlük görünüm</span>',
                    ]); ?>
                    <div class="d-flex flex-column gap-6">
                        <?php foreach ($today as $item): ?>
                            <div class="d-flex align-items-center gap-6">
                                <span class="ms-text-accent fs-4"><?= e($item['time']) ?></span>
                                <div class="flex-grow-1">
                                    <div class="ms-fs-12 fw-semibold"><?= e($item['title']) ?></div>
                                    <div class="ms-fs-11 ms-text-muted mt-1"><?= e($item['hall']) ?></div>
                                </div>
                                <?php component('status-badge', ['status' => 'approved_short']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
