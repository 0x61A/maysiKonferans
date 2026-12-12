<?php

/** Salon müsaitlik takvimi (talep adımı 2). */
require __DIR__ . '/includes/init.php';

$halls = array_column(data('halls'), null, 'id');
$hall = $halls[(int) ($_GET['salon'] ?? 1)] ?? reset($halls);
$schedule = data('hall-schedule');

layout_start('app', ['title' => 'Konferans salonları', 'role' => 'user', 'nav' => 'halls']);
?>

<?php component('page-header', [
    'title' => 'Salon müsaitlik takvimi',
    'subtitle' => 'Müsait bir tarih ve saat aralığı seçerek salon talebinize devam edin.',
    'actions' => '<a href="' . e(url('halls.php')) . '" class="btn ms-btn ms-btn-outline">' . icon('arrow-left') . ' Salonları değiştir</a>',
]); ?>

<div class="card ms-card mb-6">
    <div class="card-body d-flex align-items-center gap-5 py-5">
        <span class="ms-icon-box"><?= icon('presentation') ?></span>
        <div class="flex-grow-1">
            <h2 class="ms-card-title"><?= e($hall['name']) ?></h2>
            <div class="ms-fs-12 ms-text-muted mt-1">
                <?= e($hall['campus']) ?> • <?= (int) $hall['capacity'] ?> kişi • <?= e(mb_strtolower(implode(', ', array_slice($hall['features'], 0, 3)))) ?>
            </div>
        </div>
        <?php component('status-badge', ['status' => 'open', 'variant' => 'info']); ?>
    </div>
</div>

<div class="row g-6">
    <div class="col-xl-9">
        <div class="card ms-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-6">
                    <div>
                        <h2 class="ms-card-title fs-2"><?= e($schedule['week_label']) ?></h2>
                        <p class="ms-card-subtitle ms-fs-11">Hafta görünümü • Yerel saat (UTC+3)</p>
                    </div>
                    <div class="d-flex gap-3">
                        <a href="#" class="btn ms-btn ms-btn-sm ms-btn-outline">Bugün</a>
                        <a href="#" class="btn ms-btn ms-btn-sm ms-btn-outline" aria-label="Önceki hafta"><?= icon('chevron-left') ?></a>
                        <a href="#" class="btn ms-btn ms-btn-sm ms-btn-outline" aria-label="Sonraki hafta"><?= icon('chevron-right') ?></a>
                    </div>
                </div>

                <?php component('week-calendar', ['schedule' => $schedule]); ?>

                <p class="ms-fs-11 ms-text-muted mt-8 mb-0">Beyaz alanlar müsaittir. Bekleyen talepler SKS değerlendirmesi tamamlanana kadar geçici olarak ayrılır.</p>
            </div>
        </div>
    </div>

    <div class="col-xl-3">
        <div class="ms-stack gap-5">
            <div class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Seçili zaman aralığı</h2>
                    <?php component('status-badge', ['label' => 'Müsait • Çakışma yok', 'variant' => 'info']); ?>

                    <div class="d-flex flex-column gap-5 my-6">
                        <div><div class="ms-info-label">Tarih</div><div class="ms-info-value">12 Kasım 2026, Perşembe</div></div>
                        <div><div class="ms-info-label">Saat aralığı</div><div class="ms-info-value">14.00 – 16.00 (2 saat)</div></div>
                        <div><div class="ms-info-label">Salon</div><div class="ms-info-value"><?= e($hall['name']) ?></div></div>
                    </div>

                    <a href="<?= e(url('request-create.php?salon=' . $hall['id'])) ?>" class="btn ms-btn ms-btn-primary"><?= icon('arrow-right') ?> Talep formunu aç</a>
                    <p class="ms-fs-11 ms-text-muted mt-6 mb-0">Seçiminiz, talep gönderildiğinde SKS onayına sunulur. Bu adım rezervasyon oluşturmaz.</p>
                </div>
            </div>

            <?php component('alert', ['text' => 'Etkinliğinizin hazırlık ve toparlanma süresini seçtiğiniz saat aralığına dahil edin.']); ?>

            <div class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Kullanım bilgisi</h2>
                    <p class="ms-fs-12 ms-text-muted mb-0">Salon kullanım saatleri hafta içi 09.00–18.00 arasındadır. Farklı saatler için SKS birimiyle iletişime geçin.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
