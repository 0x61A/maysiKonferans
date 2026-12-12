<?php

/** Salon taleplerim: durum özeti, filtreler ve talep listesi. */
require __DIR__ . '/includes/init.php';

$requests = data('requests');
$counters = ['pending' => 1, 'approved' => 2, 'rejected' => 1, 'cancelled' => 1, 'completed' => 4];

/** Talep durumuna göre "İşlemler" sütunu: [bağlantılar, alt satır]. */
$actionsFor = static function (array $request): array {
    $link = static fn (string $label, string $href = '#'): string => '<a href="' . e(url($href)) . '" class="ms-link">' . e($label) . '</a>';
    $detail = $link('Detay', 'request-detail.php?kod=' . $request['code']);
    $cancel = '<a href="#" class="ms-link-danger">Talebi iptal et</a>';

    return match ($request['status']) {
        'pending' => [$detail . ' · ' . $link('Düzenle'), $cancel],
        'approved' => $request['code'] === 'MAY-2026-0131' ? [$detail . ' · ' . $link('İptal et'), ''] : [$detail, $cancel],
        'completed' => [$detail . ' · ' . $link('Rapor gir', 'request-detail.php'), '<span class="ms-fs-10 ms-text-warning">Rapor bekleniyor</span>'],
        'rejected' => [$detail . ' · ' . $link('Gerekçe'), '<span class="ms-fs-10 ms-text-muted">' . e($request['reason'] ?? '') . '</span>'],
        default => [$detail, ''],
    };
};

layout_start('app', ['title' => 'Taleplerim', 'role' => 'user', 'nav' => 'requests']);
?>

<?php component('page-header', [
    'title' => 'Salon taleplerim',
    'subtitle' => 'Başvurularınızın durumunu takip edin; uygun talepleri düzenleyin veya iptal edin.',
    'actions' => '<a href="' . e(url('halls.php')) . '" class="btn ms-btn ms-btn-primary">' . icon('plus') . ' Yeni salon talebi</a>',
]); ?>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-4 mb-6">
    <?php foreach ($counters as $status => $count): ?>
        <div class="col">
            <div class="card ms-card h-100" style="border-radius: 10px">
                <div class="d-flex align-items-center gap-4 p-5">
                    <span style="font-size: 25px"><?= (int) $count ?></span>
                    <?php component('status-badge', ['status' => $status]); ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card ms-card mb-6">
    <div class="card-body">
        <?php component('tabs', ['items' => [['label' => 'Tüm talepler (9)'], ['label' => 'Aktif talepler (3)'], ['label' => 'Rapor bekleyen (1)']]]); ?>

        <form method="get" class="row g-4 mb-6">
            <div class="col-md-4"><?php component('field', ['label' => 'Talep ara', 'name' => 'q', 'placeholder' => 'Etkinlik adı veya başvuru numarası', 'icon' => 'search']); ?></div>
            <div class="col-md-4"><?php component('field', ['label' => 'Durum', 'name' => 'status', 'type' => 'select', 'options' => ['' => 'Tüm durumlar', 'pending' => 'Onay bekliyor', 'approved' => 'Onaylandı', 'rejected' => 'Reddedildi', 'cancelled' => 'İptal', 'completed' => 'Tamamlandı']]); ?></div>
            <div class="col-md-4"><?php component('field', ['label' => 'Tarih aralığı', 'name' => 'period', 'value' => 'Bu dönem', 'icon' => 'calendar-days']); ?></div>
        </form>

        <div class="ms-table-responsive">
            <table class="ms-table">
                <thead>
                <tr><th style="width: 33%">Etkinlik / Başvuru</th><th>Tarih ve saat</th><th>Durum</th><th>İşlemler</th></tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td>
                            <span class="ms-cell-title"><?= e($request['title']) ?></span>
                            <span class="ms-cell-meta"><?= e($request['code']) ?> • <?= e($request['hall']) ?></span>
                        </td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                                <?= e($request['date']) ?><span class="ms-cell-meta"><?= e($request['time']) ?></span>
                            <?php else: ?>
                                <?= e($request['short_date']) ?> • <?= e($request['time']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?php component('status-badge', ['status' => $request['status']]); ?></td>
                        <td>
                            <?php [$links, $note] = $actionsFor($request); ?>
                            <div class="ms-table-actions"><span class="ms-link"><?= $links ?></span><?= $note ?></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php component('pagination', ['summary' => '9 talepten 1–6 arası gösteriliyor', 'pages' => 2]); ?>
    </div>
</div>

<?php component('alert', ['text' => 'Bekleyen taleplerinizi düzenleyebilirsiniz. Onaylı taleplerde değişiklik için SKS ile iletişime geçin; iptal işlemi etkinlik başlamadan önce yapılabilir.']); ?>

<?php layout_end(); ?>
