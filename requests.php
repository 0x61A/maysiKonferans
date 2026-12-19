<?php

/** Salon taleplerim: durum özeti, filtreler ve talep listesi. */
require __DIR__ . '/includes/init.php';

$user = require_auth();
sync_completed_requests();

if (is_post()) {
    require_csrf('requests.php');

    $formAction = (string) ($_POST['form_action'] ?? '');
    if ($formAction === 'cancel') {
        $code = trim((string) ($_POST['code'] ?? ''));
        $req = request_find_by_code($code);

        if ($req === null || !request_can_cancel($req, $user)) {
            flash('danger', 'Bu talep iptal edilemez veya yetkiniz bulunmuyor.');
            redirect('requests.php');
        }

        $now = db_now();
        $prevStatus = (string) $req['status'];
        db_update('hall_requests', [
            'status' => 'cancelled',
            'cancelled_at' => $now,
            'updated_at' => $now,
        ], 'id = ?', [(int) $req['id']]);

        audit_log('request.cancelled', 'request', (int) $req['id'], 'Talep kullanıcı tarafından iptal edildi (' . $req['code'] . ')', [
            'previous_status' => $prevStatus,
        ]);

        if (in_array($prevStatus, ['pending', 'approved'], true)) {
            notify_sks_users(
                'request_cancelled',
                'Salon talebi iptal edildi',
                sprintf('%s (%s) başvuru sahibi tarafından iptal edildi.', $req['title'], $req['code']),
                'sks-review.php?kod=' . $req['code']
            );
        }

        flash('info', 'Talep iptal edildi (' . $req['code'] . ').');
        redirect('requests.php');
    }

    flash('danger', 'Geçersiz işlem.');
    redirect('requests.php');
}

$tab = (string) ($_GET['sekme'] ?? 'all');
if (!in_array($tab, ['all', 'active', 'report_pending', 'draft'], true)) {
    $tab = 'all';
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$period = trim((string) ($_GET['period'] ?? 'all'));
if (!in_array($period, ['all', 'term', 'month', 'upcoming'], true)) {
    $period = 'all';
}
$page = max(1, (int) ($_GET['sayfa'] ?? 1));

$counters = request_user_counters((int) $user['id']);
$listing = request_list_for_user((int) $user['id'], [
    'tab' => $tab,
    'q' => $q,
    'status' => $statusFilter,
    'period' => $period,
], $page, 6);
$requests = $listing['items'];

$summaryCards = [
    'pending' => $counters['pending'],
    'approved' => $counters['approved'],
    'rejected' => $counters['rejected'],
    'cancelled' => $counters['cancelled'],
    'completed' => $counters['completed'],
];

$tabUrl = static function (string $t) use ($q, $statusFilter, $period): string {
    $params = array_filter([
        'sekme' => $t === 'all' ? '' : $t,
        'q' => $q,
        'status' => $statusFilter,
        'period' => $period === 'all' ? '' : $period,
    ], static fn (string $v): bool => $v !== '');
    return 'requests.php' . ($params !== [] ? '?' . http_build_query($params) : '');
};

$tabKeys = ['all' => 0, 'active' => 1, 'report_pending' => 2, 'draft' => 3];
$tabItems = [
    ['label' => 'Tüm talepler (' . $counters['total'] . ')', 'url' => $tabUrl('all')],
    ['label' => 'Aktif talepler (' . $counters['active'] . ')', 'url' => $tabUrl('active')],
    ['label' => 'Rapor bekleyen (' . $counters['report_pending'] . ')', 'url' => $tabUrl('report_pending')],
    ['label' => 'Taslaklar (' . $counters['draft'] . ')', 'url' => $tabUrl('draft')],
];

$actionsFor = static function (array $request) use ($user): array {
    $link = static fn (string $label, string $href = '#'): string => '<a href="' . e(url($href)) . '" class="ms-link">' . e($label) . '</a>';
    $detail = $link('Detay', 'request-detail.php?kod=' . urlencode((string) $request['code']));

    $cancelForm = '';
    if (request_can_cancel($request, $user)) {
        $cancelForm = '<form method="post" action="' . e(url('requests.php')) . '" class="d-inline m-0">'
            . csrf_field()
            . '<input type="hidden" name="form_action" value="cancel">'
            . '<input type="hidden" name="code" value="' . e($request['code']) . '">'
            . '<button type="submit" class="btn btn-link p-0 border-0 ms-link-danger ms-fs-12 text-start">Talebi iptal et</button>'
            . '</form>';
    }

    return match ($request['status']) {
        'draft' => [$detail . ' · ' . $link('Düzenle', 'request-create.php?duzenle=' . urlencode((string) $request['code'])), $cancelForm],
        'pending' => [$detail . ' · ' . $link('Düzenle', 'request-create.php?duzenle=' . urlencode((string) $request['code'])), $cancelForm],
        'approved' => [$detail, $cancelForm],
        'completed' => ($request['report_status'] ?? '') === 'submitted'
            ? [$detail . ' · ' . $link('Raporu gör', 'request-detail.php?kod=' . urlencode((string) $request['code'])), '<span class="ms-fs-10 ms-text-accent">Rapor gönderildi</span>']
            : [$detail . ' · ' . $link('Rapor gir', 'request-detail.php?kod=' . urlencode((string) $request['code'])), '<span class="ms-fs-10 ms-text-warning">Rapor bekleniyor</span>'],
        'rejected' => [$detail . ' · ' . $link('Gerekçe', 'request-detail.php?kod=' . urlencode((string) $request['code'])), '<span class="ms-fs-10 ms-text-muted">' . e((string) ($request['decision_note'] ?? '')) . '</span>'],
        default => [$detail, ''],
    };
};

$paginationQuery = array_filter([
    'sekme' => $tab === 'all' ? '' : $tab,
    'q' => $q,
    'status' => $statusFilter,
    'period' => $period === 'all' ? '' : $period,
], static fn (string $v): bool => $v !== '');

$paginationSummary = $listing['total'] > 0
    ? sprintf('%d talepten %d–%d arası gösteriliyor', $listing['total'], $listing['from'], $listing['to'])
    : '0 talep gösteriliyor';

layout_start('app', ['title' => 'Taleplerim', 'role' => $user['role'], 'nav' => 'requests']);
?>

<?php component('page-header', [
    'title' => 'Salon taleplerim',
    'subtitle' => 'Başvurularınızın durumunu takip edin; uygun talepleri düzenleyin veya iptal edin.',
    'actions' => '<a href="' . e(url('halls.php')) . '" class="btn ms-btn ms-btn-primary">' . icon('plus') . ' Yeni salon talebi</a>',
]); ?>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-4 mb-6">
    <?php foreach ($summaryCards as $status => $count): ?>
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
        <?php component('tabs', ['items' => $tabItems, 'active' => $tabKeys[$tab]]); ?>

        <form method="get" action="<?= e(url('requests.php')) ?>" class="row g-4 mb-6 align-items-end">
            <?php if ($tab !== 'all'): ?>
                <input type="hidden" name="sekme" value="<?= e($tab) ?>">
            <?php endif; ?>
            <div class="col-md-4"><?php component('field', ['label' => 'Talep ara', 'name' => 'q', 'value' => $q, 'placeholder' => 'Etkinlik adı veya başvuru numarası', 'icon' => 'search']); ?></div>
            <div class="col-md-3"><?php component('field', ['label' => 'Durum', 'name' => 'status', 'type' => 'select', 'value' => $statusFilter, 'options' => ['' => 'Tüm durumlar', 'draft' => 'Taslak', 'pending' => 'Onay bekliyor', 'approved' => 'Onaylandı', 'rejected' => 'Reddedildi', 'cancelled' => 'İptal', 'completed' => 'Tamamlandı']]); ?></div>
            <div class="col-md-3"><?php component('field', ['label' => 'Tarih aralığı', 'name' => 'period', 'type' => 'select', 'value' => $period, 'options' => ['all' => 'Tüm tarihler', 'term' => 'Bu dönem', 'month' => 'Son 30 gün', 'upcoming' => 'Yaklaşan etkinlikler']]); ?></div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('search') ?> Filtrele</button>
                <?php if ($q !== '' || $statusFilter !== '' || $period !== 'all'): ?>
                    <a href="<?= e(url($tabUrl($tab === 'all' ? 'all' : $tab))) ?>" class="btn ms-btn ms-btn-outline" title="Temizle"><?= icon('x') ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($requests === []): ?>
            <div class="py-10 text-center">
                <h2 class="ms-card-title mb-2">Kayıtlı salon talebi bulunamadı</h2>
                <p class="ms-fs-12 ms-text-muted mb-5">Seçili filtrelere uygun talep yok veya henüz yeni bir salon talebi oluşturmadınız.</p>
                <a href="<?= e(url('halls.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('plus') ?> Salon talebi oluştur</a>
            </div>
        <?php else: ?>
            <div class="ms-table-responsive">
                <table class="ms-table">
                    <thead>
                    <tr><th style="width: 33%">Etkinlik / Başvuru</th><th>Tarih ve saat</th><th>Durum</th><th>İşlemler</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $request):
                        $detailHref = url('request-detail.php?kod=' . urlencode((string) $request['code']));
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e($detailHref) ?>" class="ms-cell-title text-reset"><?= e($request['title']) ?></a>
                                <span class="ms-cell-meta"><?= e($request['code']) ?> • <?= e($request['hall_name']) ?></span>
                            </td>
                            <td>
                                <?php if ($request['status'] === 'pending' || $request['status'] === 'draft'): ?>
                                    <?= e(format_tr_ymd_date((string) $request['event_date'])) ?><span class="ms-cell-meta"><?= e(format_time_range((string) $request['start_time'], (string) $request['end_time'])) ?></span>
                                <?php else: ?>
                                    <?= e(format_tr_short_date((string) $request['event_date'])) ?> • <?= e(format_time_range((string) $request['start_time'], (string) $request['end_time'])) ?>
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
        <?php endif; ?>

        <?php component('pagination', [
            'summary' => $paginationSummary,
            'pages' => $listing['pages'],
            'current' => $listing['page'],
            'baseUrl' => 'requests.php',
            'query' => $paginationQuery,
        ]); ?>
    </div>
</div>

<?php component('alert', ['text' => 'Bekleyen taleplerinizi düzenleyebilirsiniz. Onaylı taleplerde değişiklik için SKS ile iletişime geçin; iptal işlemi etkinlik başlamadan önce yapılabilir.']); ?>

<?php layout_end(); ?>
