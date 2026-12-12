<?php

/** Konferans salonu seçimi (talep adımı 1). */
require __DIR__ . '/includes/init.php';

$halls = data('halls');
$selectedId = (int) ($_GET['salon'] ?? 1);
$campuses = array_values(array_unique(array_column($halls, 'campus')));

layout_start('app', ['title' => 'Konferans salonları', 'role' => 'user', 'nav' => 'halls']);
?>

<?php component('page-header', [
    'title' => 'Etkinliğiniz için doğru salonu bulun',
    'subtitle' => 'Kampüsü ve ihtiyaçlarınızı seçin; salonların haftalık müsaitliğini karşılaştırın.',
    'actions' => '<a href="' . e(url('requests.php')) . '" class="btn ms-btn ms-btn-outline">' . icon('clipboard-list') . ' Taleplerim</a>',
]); ?>

<?php component('stepper', ['current' => 1]); ?>

<?php component('tabs', ['items' => array_merge([['label' => 'Tüm kampüsler']], array_map(static fn (string $c): array => ['label' => $c], $campuses))]); ?>

<form method="get" class="row g-4 mb-6">
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Salon ara', 'name' => 'q', 'placeholder' => 'Salon adı veya donanım', 'icon' => 'search']); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Kapasite', 'name' => 'capacity', 'type' => 'select', 'options' => ['' => 'Tüm kapasiteler', '100' => '100 kişiye kadar', '250' => '250 kişiye kadar', '500' => '250 kişiden fazla']]); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Donanım', 'name' => 'equipment', 'type' => 'select', 'options' => ['' => 'Tüm donanımlar', 'projection' => 'Projeksiyon', 'sound' => 'Ses sistemi', 'stage' => 'Sahne']]); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Etkinlik tarihi', 'name' => 'date', 'value' => '12 Kasım 2026', 'icon' => 'calendar-days']); ?>
    </div>
</form>

<div class="d-flex justify-content-between align-items-center mb-6">
    <strong class="ms-fs-13"><?= count($campuses) ?> kampüste <?= count($halls) ?> salon</strong>
    <span class="ms-fs-11 ms-text-muted">Müsaitlik, takvim üzerinden doğrulanır.</span>
</div>

<div class="row g-6">
    <?php foreach ($halls as $hall):
        $isSelected = $hall['id'] === $selectedId;
        ?>
        <div class="col-lg-6">
            <article class="card ms-card ms-hall h-100<?= $isSelected ? ' is-selected' : '' ?>">
                <img src="<?= e(asset($hall['photo'])) ?>" alt="<?= e($hall['name']) ?>" class="ms-hall-photo" loading="lazy">
                <div class="ms-hall-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="ms-hall-campus"><?= icon('map-pin') ?> <?= e($hall['campus']) ?></span>
                        <?php component('status-badge', ['status' => $isSelected ? 'selected' : 'open']); ?>
                    </div>
                    <h2 class="ms-hall-name"><?= e($hall['name']) ?></h2>
                    <div class="ms-hall-capacity">
                        <strong><?= icon('users') ?> <?= (int) $hall['capacity'] ?> kişi</strong>
                        <?php if ($hall['accessible']): ?><span>Engelsiz erişim</span><?php endif; ?>
                    </div>
                    <div class="ms-hall-features"><?= e(implode(' • ', $hall['features'])) ?></div>
                    <div class="d-flex justify-content-between align-items-end">
                        <span class="ms-hall-hours"><?= e($hall['hours']) ?></span>
                        <a href="<?= e(url('hall-calendar.php?salon=' . $hall['id'])) ?>"
                           class="btn ms-btn ms-btn-sm <?= $isSelected ? 'ms-btn-primary' : 'ms-btn-outline' ?>">
                            <?= icon('calendar-days') ?> Takvimi görüntüle
                        </a>
                    </div>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<?php layout_end(); ?>
