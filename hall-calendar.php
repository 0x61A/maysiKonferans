<?php

/** Salon müsaitlik takvimi (talep adımı 2). */
require __DIR__ . '/includes/init.php';

$user = require_auth();
sync_completed_requests();

$allHalls = hall_find_all();
if ($allHalls === []) {
    flash('danger', 'Sistemde aktif konferans salonu bulunamadı.');
    redirect(auth_home_url($user['role']));
}

$hall = hall_find_by_id((int) ($_GET['salon'] ?? 0)) ?? $allHalls[0];

$weekAnchorParam = isset($_GET['hafta']) ? (string) $_GET['hafta'] : null;
$dateParam = isset($_GET['tarih']) ? (string) $_GET['tarih'] : null;

$weekAnchor = default_booking_date($weekAnchorParam ?? $dateParam);
$baseSchedule = hall_week_schedule($hall, $weekAnchor);
$weekDayDates = $baseSchedule['day_dates'];

if ($dateParam !== null && isset($baseSchedule['day_options'][$dateParam])) {
    $selectedDate = $dateParam;
} elseif ($dateParam !== null && $weekAnchorParam === null && hall_is_weekday($dateParam)) {
    $selectedDate = $dateParam;
} else {
    $selectedDate = $weekDayDates[3] ?? $weekDayDates[0]; // Perşembe veya ilk müsait gün
}

$timeOptions = hall_time_options($hall['open_time'], $hall['close_time']);
$startTime = isset($_GET['baslangic']) && isset($timeOptions[(string) $_GET['baslangic']]) ? (string) $_GET['baslangic'] : '14:00';
$endTime = isset($_GET['bitis']) && isset($timeOptions[(string) $_GET['bitis']]) ? (string) $_GET['bitis'] : '16:00';

$slotError = hall_validate_booking_slot($hall, $selectedDate, $startTime, $endTime);
$isAvailable = $slotError === null;

$schedule = hall_week_schedule($hall, $weekAnchor, [
    'date' => $selectedDate,
    'start' => $startTime,
    'end' => $endTime,
    'available' => $isAvailable,
]);

$todayWeekUrl = 'hall-calendar.php?' . http_build_query([
    'salon' => $hall['id'],
    'hafta' => default_booking_date(),
    'baslangic' => $startTime,
    'bitis' => $endTime,
]);
$prevWeekUrl = 'hall-calendar.php?' . http_build_query([
    'salon' => $hall['id'],
    'hafta' => $schedule['prev_week'],
    'baslangic' => $startTime,
    'bitis' => $endTime,
]);
$nextWeekUrl = 'hall-calendar.php?' . http_build_query([
    'salon' => $hall['id'],
    'hafta' => $schedule['next_week'],
    'baslangic' => $startTime,
    'bitis' => $endTime,
]);
$createUrl = 'request-create.php?' . http_build_query([
    'salon' => $hall['id'],
    'tarih' => $selectedDate,
    'baslangic' => $startTime,
    'bitis' => $endTime,
]);

layout_start('app', ['title' => 'Konferans salonları', 'role' => $user['role'], 'nav' => 'halls']);
?>

<?php component('page-header', [
    'title' => 'Salon müsaitlik takvimi',
    'subtitle' => 'Müsait bir tarih ve saat aralığı seçerek salon talebinize devam edin.',
    'actions' => '<a href="' . e(url('halls.php?salon=' . $hall['id'] . '&date=' . $selectedDate)) . '" class="btn ms-btn ms-btn-outline">' . icon('arrow-left') . ' Salonları değiştir</a>',
]); ?>

<?php component('stepper', ['current' => 2]); ?>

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
                        <a href="<?= e(url($todayWeekUrl)) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline">Bugün</a>
                        <a href="<?= e(url($prevWeekUrl)) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline" aria-label="Önceki hafta"><?= icon('chevron-left') ?></a>
                        <a href="<?= e(url($nextWeekUrl)) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline" aria-label="Sonraki hafta"><?= icon('chevron-right') ?></a>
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
                    <?php if ($isAvailable): ?>
                        <?php component('status-badge', ['label' => 'Müsait • Çakışma yok', 'variant' => 'info']); ?>
                    <?php else: ?>
                        <?php component('status-badge', ['label' => 'Uygun değil', 'variant' => 'danger']); ?>
                        <p class="ms-fs-11 text-danger mt-3 mb-0"><?= e((string) $slotError) ?></p>
                    <?php endif; ?>

                    <form method="get" action="<?= e(url('hall-calendar.php')) ?>" class="d-flex flex-column gap-4 my-5 pb-5 border-bottom">
                        <input type="hidden" name="salon" value="<?= (int) $hall['id'] ?>">
                        <input type="hidden" name="hafta" value="<?= e($schedule['week_start']) ?>">
                        <?php component('field', [
                            'label' => 'Gün seçimi',
                            'name' => 'tarih',
                            'type' => 'select',
                            'value' => $selectedDate,
                            'options' => $schedule['day_options'],
                        ]); ?>
                        <div class="row g-3">
                            <div class="col-6">
                                <?php component('field', [
                                    'label' => 'Başlangıç',
                                    'name' => 'baslangic',
                                    'type' => 'select',
                                    'value' => $startTime,
                                    'options' => array_slice($timeOptions, 0, -1, true),
                                ]); ?>
                            </div>
                            <div class="col-6">
                                <?php component('field', [
                                    'label' => 'Bitiş',
                                    'name' => 'bitis',
                                    'type' => 'select',
                                    'value' => $endTime,
                                    'options' => array_slice($timeOptions, 1, null, true),
                                ]); ?>
                            </div>
                        </div>
                        <button type="submit" class="btn ms-btn ms-btn-sm ms-btn-outline">
                            <?= icon('search') ?> Müsaitliği kontrol et
                        </button>
                    </form>

                    <div class="d-flex flex-column gap-4 mb-6">
                        <div><div class="ms-info-label">Tarih</div><div class="ms-info-value"><?= e(format_tr_day_date($selectedDate)) ?></div></div>
                        <div><div class="ms-info-label">Saat aralığı</div><div class="ms-info-value"><?= e(format_time_range($startTime, $endTime)) ?> (<?= e(format_duration_label($startTime, $endTime)) ?>)</div></div>
                        <div><div class="ms-info-label">Salon</div><div class="ms-info-value"><?= e($hall['name']) ?></div></div>
                    </div>

                    <?php if ($isAvailable): ?>
                        <a href="<?= e(url($createUrl)) ?>" class="btn ms-btn ms-btn-primary"><?= icon('arrow-right') ?> Talep formunu aç</a>
                    <?php else: ?>
                        <button type="button" class="btn ms-btn ms-btn-outline" disabled>Müsait saat seçin</button>
                    <?php endif; ?>
                    <p class="ms-fs-11 ms-text-muted mt-6 mb-0">Seçiminiz, talep gönderildiğinde SKS onayına sunulur. Bu adım rezervasyon oluşturmaz.</p>
                </div>
            </div>

            <?php component('alert', ['text' => 'Etkinliğinizin hazırlık ve toparlanma süresini seçtiğiniz saat aralığına dahil edin.']); ?>

            <div class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Kullanım bilgisi</h2>
                    <p class="ms-fs-12 ms-text-muted mb-0">Salon kullanım saatleri <?= e($hall['hours_label']) ?> arasındadır. Farklı saatler için SKS birimiyle iletişime geçin.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
