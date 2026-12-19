<?php

/** Konferans salonu seçimi (talep adımı 1). */
require __DIR__ . '/includes/init.php';

$user = require_auth();

$campuses = hall_campuses();
$campusFilter = trim((string) ($_GET['kampus'] ?? ''));
if ($campusFilter !== '' && !in_array($campusFilter, $campuses, true)) {
    $campusFilter = '';
}

$q = trim((string) ($_GET['q'] ?? ''));
$capacity = trim((string) ($_GET['capacity'] ?? ''));
$equipment = trim((string) ($_GET['equipment'] ?? ''));
$date = default_booking_date((string) ($_GET['date'] ?? ''));
$selectedId = (int) ($_GET['salon'] ?? 0);

$halls = hall_find_all([
    'campus' => $campusFilter,
    'q' => $q,
    'capacity' => $capacity,
    'equipment' => $equipment,
]);

if ($selectedId <= 0 && $halls !== []) {
    $selectedId = $halls[0]['id'];
}

$buildFilterUrl = static function (array $overrides = []) use ($campusFilter, $q, $capacity, $equipment, $date): string {
    $params = array_filter([
        'kampus' => $overrides['kampus'] ?? $campusFilter,
        'q' => $overrides['q'] ?? $q,
        'capacity' => $overrides['capacity'] ?? $capacity,
        'equipment' => $overrides['equipment'] ?? $equipment,
        'date' => $overrides['date'] ?? $date,
    ], static fn (string $v): bool => $v !== '');

    return 'halls.php' . ($params !== [] ? '?' . http_build_query($params) : '');
};

$tabItems = [['label' => 'Tüm kampüsler', 'url' => $buildFilterUrl(['kampus' => ''])]];
$activeTab = 0;
foreach ($campuses as $idx => $campusName) {
    $tabItems[] = ['label' => $campusName, 'url' => $buildFilterUrl(['kampus' => $campusName])];
    if ($campusFilter === $campusName) {
        $activeTab = $idx + 1;
    }
}

$displayedCampuses = count(array_unique(array_column($halls, 'campus')));

layout_start('app', ['title' => 'Konferans salonları', 'role' => $user['role'], 'nav' => 'halls']);
?>

<?php component('page-header', [
    'title' => 'Etkinliğiniz için doğru salonu bulun',
    'subtitle' => 'Kampüsü ve ihtiyaçlarınızı seçin; salonların haftalık müsaitliğini karşılaştırın.',
    'actions' => '<a href="' . e(url('requests.php')) . '" class="btn ms-btn ms-btn-outline">' . icon('clipboard-list') . ' Taleplerim</a>',
]); ?>

<?php component('stepper', ['current' => 1]); ?>

<?php component('tabs', ['items' => $tabItems, 'active' => $activeTab]); ?>

<form method="get" action="<?= e(url('halls.php')) ?>" class="row g-4 mb-6 align-items-end">
    <?php if ($campusFilter !== ''): ?>
        <input type="hidden" name="kampus" value="<?= e($campusFilter) ?>">
    <?php endif; ?>
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Salon ara', 'name' => 'q', 'value' => $q, 'placeholder' => 'Salon adı veya donanım', 'icon' => 'search']); ?>
    </div>
    <div class="col-md-6 col-xl-2">
        <?php component('field', ['label' => 'Kapasite', 'name' => 'capacity', 'type' => 'select', 'value' => $capacity, 'options' => ['' => 'Tüm kapasiteler', '100' => '100 kişiye kadar', '250' => '250 kişiye kadar', '500' => '250 kişiden fazla']]); ?>
    </div>
    <div class="col-md-6 col-xl-2">
        <?php component('field', ['label' => 'Donanım', 'name' => 'equipment', 'type' => 'select', 'value' => $equipment, 'options' => ['' => 'Tüm donanımlar', 'projection' => 'Projeksiyon', 'sound' => 'Ses sistemi', 'stage' => 'Sahne', 'microphone' => 'Mikrofon', 'recording' => 'Kayıt sistemi']]); ?>
    </div>
    <div class="col-md-6 col-xl-3">
        <?php component('field', ['label' => 'Etkinlik tarihi', 'name' => 'date', 'type' => 'date', 'value' => $date]); ?>
    </div>
    <div class="col-12 col-xl-2 d-flex gap-2">
        <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('search') ?> Filtrele</button>
        <?php if ($campusFilter !== '' || $q !== '' || $capacity !== '' || $equipment !== ''): ?>
            <a href="<?= e(url('halls.php')) ?>" class="btn ms-btn ms-btn-outline" title="Filtreleri temizle"><?= icon('x') ?></a>
        <?php endif; ?>
    </div>
</form>

<div class="d-flex justify-content-between align-items-center mb-6">
    <strong class="ms-fs-13"><?= $displayedCampuses ?> kampüste <?= count($halls) ?> salon</strong>
    <span class="ms-fs-11 ms-text-muted">Müsaitlik, takvim üzerinden doğrulanır.</span>
</div>

<?php if ($halls === []): ?>
    <div class="card ms-card">
        <div class="card-body py-10 text-center">
            <h2 class="ms-card-title mb-3">Filtrelerle eşleşen salon bulunamadı</h2>
            <p class="ms-fs-12 ms-text-muted mb-6">Arama kriterlerini genişleterek veya tüm kampüsleri seçerek yeniden deneyebilirsiniz.</p>
            <a href="<?= e(url('halls.php')) ?>" class="btn ms-btn ms-btn-outline">Tüm salonları göster</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-6">
        <?php foreach ($halls as $hall):
            $isSelected = $hall['id'] === $selectedId;
            $calendarUrl = 'hall-calendar.php?' . http_build_query([
                'salon' => $hall['id'],
                'tarih' => $date,
            ]);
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
                            <?php if ($hall['is_accessible']): ?><span>Engelsiz erişim</span><?php endif; ?>
                        </div>
                        <div class="ms-hall-features"><?= e(implode(' • ', $hall['features'])) ?></div>
                        <div class="d-flex justify-content-between align-items-end">
                            <span class="ms-hall-hours"><?= e($hall['hours_label']) ?></span>
                            <a href="<?= e(url($calendarUrl)) ?>"
                               class="btn ms-btn ms-btn-sm <?= $isSelected ? 'ms-btn-primary' : 'ms-btn-outline' ?>">
                                <?= icon('calendar-days') ?> Takvimi görüntüle
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php layout_end(); ?>
