<?php

/**
 * SKS talep inceleme ekranı.
 * Karar formu "approve" / "reject" action değeriyle gönderilir; ret için gerekçe zorunludur.
 */
require __DIR__ . '/includes/init.php';

$user = require_role(['sks']);
sync_completed_requests();

if (is_post()) {
    $postCode = trim((string) ($_POST['code'] ?? ''));
    $redirectTarget = 'sks-review.php' . ($postCode !== '' ? '?kod=' . urlencode($postCode) : '');
    require_csrf($redirectTarget);

    $requestId = (int) ($_POST['request_id'] ?? 0);
    $decision = (string) ($_POST['action'] ?? '');
    $decisionNote = (string) ($_POST['decision_note'] ?? '');

    $res = sks_decide_request($requestId, $decision, $decisionNote, $user);

    if (!$res['ok']) {
        set_old_input($_POST);
        flash('danger', (string) $res['error']);
        redirect($redirectTarget);
    }

    flash(
        'success',
        $res['status'] === 'approved'
            ? sprintf('Talep onaylandı (%s) ve salon takvimine işlendi.', (string) $res['code'])
            : sprintf('Talep reddedildi (%s) ve gerekçe başvuru sahibine iletildi.', (string) $res['code'])
    );
    redirect('sks-review.php?kod=' . urlencode((string) $res['code']));
}

$pendingQueue = sks_pending_queue();
$code = trim((string) ($_GET['kod'] ?? ''));

if ($code !== '') {
    $request = request_find_by_code($code);
    if ($request === null) {
        flash('danger', 'İncelenecek salon talebi bulunamadı.');
        redirect('sks-dashboard.php');
    }
} elseif ($pendingQueue !== []) {
    $request = request_find_by_code((string) $pendingQueue[0]['code']);
} else {
    $request = null;
}

$infoPairs = static function (array $pairs): void {
    echo '<div class="row g-5">';
    foreach ($pairs as [$label, $value]) {
        echo '<div class="col-md-6"><div class="ms-info-label">' . e($label) . '</div><div class="ms-info-value">' . e($value) . '</div></div>';
    }
    echo '</div>';
};

layout_start('app', ['title' => 'Talep inceleme', 'role' => 'sks', 'nav' => 'review']);
?>

<?php if ($request === null):
    $recentDecisions = sks_recent_decisions(6);
    ?>
    <?php component('page-header', [
        'title' => 'Talep inceleme',
        'subtitle' => 'Onay bekleyen tüm başvurular değerlendirilmiştir.',
        'actions' => '<a href="' . e(url('sks-dashboard.php')) . '" class="btn ms-btn ms-btn-outline">' . icon('arrow-left') . ' SKS paneline dön</a>',
    ]); ?>

    <div class="card ms-card mb-6">
        <div class="card-body py-10 text-center">
            <span class="ms-icon-box mx-auto mb-4"><?= icon('circle-check') ?></span>
            <h2 class="ms-card-title mb-2">İnceleme bekleyen başvuru kalmadı</h2>
            <p class="ms-fs-12 ms-text-muted mb-0">Yeni bir salon talebi gönderildiğinde burada ve SKS kontrol panelinde listelenecektir.</p>
        </div>
    </div>

    <?php if ($recentDecisions !== []): ?>
        <div class="card ms-card">
            <div class="card-body">
                <?php component('card-header', ['title' => 'Son sonuçlandırılan başvurular']); ?>
                <div class="ms-table-responsive">
                    <table class="ms-table">
                        <thead><tr><th>Etkinlik / Başvuru</th><th>Tarih</th><th>Karar</th><th>İşlem</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentDecisions as $item): ?>
                            <tr>
                                <td>
                                    <span class="ms-cell-title"><?= e($item['title']) ?></span>
                                    <span class="ms-cell-meta"><?= e($item['code']) ?> • <?= e($item['hall_name']) ?> • <?= e($item['requester_name']) ?></span>
                                </td>
                                <td><?= e(format_tr_short_date((string) $item['event_date'])) ?> • <?= e(format_time_range((string) $item['start_time'], (string) $item['end_time'])) ?></td>
                                <td><?php component('status-badge', ['status' => $item['status']]); ?></td>
                                <td><a href="<?= e(url('sks-review.php?kod=' . urlencode((string) $item['code']))) ?>" class="ms-link">Görüntüle</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

<?php else:
    $suitability = sks_evaluate_suitability($request);
    $sameDay = sks_same_day_schedule($request);
    $attachments = request_attachments((int) $request['id']);
    $eventTypes = event_type_labels();
    $equipmentMap = equipment_labels();
    $nextPendingCode = null;
    foreach ($pendingQueue as $pq) {
        if ($pq['code'] !== $request['code']) {
            $nextPendingCode = (string) $pq['code'];
            break;
        }
    }
    $submittedLabel = format_tr_date((string) ($request['submitted_at'] ?: $request['created_at']), true);
    ?>

    <?php ob_start(); ?>
    <?php component('status-badge', ['status' => $request['status']]); ?>
    <a href="<?= e(url('sks-dashboard.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Onay kuyruğu</a>
    <?php $headerActions = ob_get_clean(); ?>

    <?php component('page-header', [
        'title' => 'Salon talebini incele',
        'subtitle' => $request['code'] . ' • ' . $submittedLabel . ' tarihinde iletildi',
        'actions' => $headerActions,
    ]); ?>

    <?php if (count($pendingQueue) > 1): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-6">
            <span class="ms-fs-11 ms-text-muted me-2">Bekleyen kuyruk (<?= count($pendingQueue) ?>):</span>
            <?php foreach ($pendingQueue as $pq):
                $isCurrent = $pq['code'] === $request['code'];
                ?>
                <a href="<?= e(url('sks-review.php?kod=' . urlencode((string) $pq['code']))) ?>"
                   class="btn ms-btn ms-btn-sm <?= $isCurrent ? 'ms-btn-primary' : 'ms-btn-outline' ?>">
                    <?= e($pq['code']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row g-6">
        <div class="col-xl-8">
            <div class="ms-stack gap-5">
                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', [
                            'title' => (string) $request['title'],
                            'subtitle' => ($eventTypes[$request['event_type']] ?? $request['event_type']) . ' • ' . $request['unit_name'],
                        ]); ?>
                        <?php $infoPairs([
                            ['Talep edilen salon', (string) $request['hall_name']],
                            ['Kampüs', (string) $request['hall_campus']],
                            ['Tarih / Saat', format_tr_ymd_date((string) $request['event_date']) . ' • ' . format_time_range((string) $request['start_time'], (string) $request['end_time'])],
                            ['Beklenen katılımcı', (int) $request['expected_attendees'] . ' kişi / ' . (int) $request['hall_capacity'] . ' kişi kapasite'],
                        ]); ?>
                        <hr class="ms-divider my-6">
                        <div class="ms-info-label">Etkinliğin amacı ve kapsamı</div>
                        <div class="ms-info-value"><?= e($request['description'] ?: 'Açıklama girilmedi.') ?></div>
                    </div>
                </section>

                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', ['title' => 'Talep eden ve sorumlu']); ?>
                        <?php $infoPairs([
                            ['Talep eden', (string) $request['requester_name']],
                            ['Birim', (string) $request['unit_name']],
                            ['Etkinlik sorumlusu', (string) $request['contact_name']],
                            ['Telefon / Dahili', (string) $request['contact_phone']],
                            ['Kurumsal e-posta', (string) $request['contact_email']],
                        ]); ?>
                    </div>
                </section>

                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', ['title' => 'Teknik ihtiyaçlar ve belgeler']); ?>
                        <?php if (!empty($request['equipment'])): ?>
                            <div class="d-flex flex-wrap gap-3 mb-6">
                                <?php foreach ($request['equipment'] as $eqKey): ?>
                                    <span class="ms-badge ms-badge-muted"><?= e($equipmentMap[$eqKey] ?? $eqKey) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="ms-info-label">Ek açıklama</div>
                        <div class="ms-info-value pb-6 border-bottom"><?= e($request['notes'] ?: 'Ek açıklama belirtilmedi.') ?></div>
                        <div class="py-5">
                            <?php if ($attachments === []): ?>
                                <p class="ms-fs-12 ms-text-muted mb-0">Bu başvuruya eklenmiş belge bulunmuyor.</p>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($attachments as $att): ?>
                                        <?php component('file-item', [
                                            'name' => (string) $att['original_name'],
                                            'meta' => strtoupper(pathinfo((string) $att['original_name'], PATHINFO_EXTENSION)) . ' • ' . format_bytes((int) $att['file_size']) . ' • Başvuru eki',
                                            'action' => '<a href="' . e(url('download.php?tur=request&id=' . (int) $att['id'] . '&inline=1')) . '" class="ms-link" target="_blank" rel="noopener">Görüntüle</a>',
                                        ]); ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-3 ms-fs-11 ms-text-muted">
                            <span class="ms-text-accent"><?= icon('circle-check', 'ms-icon-sm') ?></span>
                            <?= !empty($request['terms_accepted'])
                                ? 'Başvuru sahibi salon kullanım koşullarını kabul etti.'
                                : 'Salon kullanım koşulları henüz onaylanmamış.' ?>
                        </div>
                    </div>
                </section>

                <?php if ($request['status'] === 'pending'): ?>
                    <form method="post" action="<?= e(url('sks-review.php?kod=' . urlencode((string) $request['code']))) ?>" class="card ms-card">
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                        <input type="hidden" name="code" value="<?= e($request['code']) ?>">
                        <div class="card-body">
                            <?php component('card-header', ['title' => 'Karar ve değerlendirme', 'subtitle' => 'Kararınız başvuru sahibine bildirilir ve denetim kaydına işlenir.']); ?>
                            <div class="mb-5">
                                <?php component('field', [
                                    'label' => 'Karar notu / Reddetme gerekçesi',
                                    'name' => 'decision_note',
                                    'type' => 'textarea',
                                    'value' => (string) old('decision_note', ''),
                                    'placeholder' => 'Kararınıza ilişkin açıklamayı yazın…',
                                ]); ?>
                            </div>
                            <?php if (!$suitability['can_approve']): ?>
                                <div class="mb-4">
                                    <?php component('alert', ['variant' => 'danger', 'icon' => 'x', 'text' => 'Bu saat aralığında onaylı bir çakışma veya mesai saati engeli olduğu için talep onaylanamaz. Gerekçeli olarak reddedebilirsiniz.']); ?>
                                </div>
                            <?php else: ?>
                                <?php component('alert', ['variant' => 'warning', 'text' => 'Reddetme işleminde gerekçe zorunludur. İstenen değişikliği veya ret nedenini açıkça belirtin.']); ?>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between gap-4 mt-6">
                                <button type="submit" name="action" value="reject" class="btn ms-btn ms-btn-danger"><?= icon('x') ?> Talebi reddet</button>
                                <button type="submit" name="action" value="approve" class="btn ms-btn ms-btn-primary"<?= !$suitability['can_approve'] ? ' disabled' : '' ?>><?= icon('check') ?> Talebi onayla</button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <section class="card ms-card">
                        <div class="card-body">
                            <?php component('card-header', [
                                'title' => 'Değerlendirme sonucu',
                                'action' => '<span class="ms-badge ms-badge-' . e(status((string) $request['status'])[1]) . '">' . e(status((string) $request['status'])[0]) . '</span>',
                            ]); ?>
                            <div class="row g-5 mb-5">
                                <div class="col-md-6"><div class="ms-info-label">Kararı veren</div><div class="ms-info-value"><?= e($request['reviewer_name'] ?: '—') ?></div></div>
                                <div class="col-md-6"><div class="ms-info-label">Karar zamanı</div><div class="ms-info-value"><?= e(format_tr_date((string) ($request['reviewed_at'] ?? ''), true)) ?></div></div>
                            </div>
                            <div class="ms-info-label">Karar notu</div>
                            <div class="ms-info-value mb-6"><?= e($request['decision_note'] ?: 'Not girilmedi.') ?></div>
                            <div class="d-flex flex-wrap gap-3">
                                <a href="<?= e(url('request-detail.php?kod=' . urlencode((string) $request['code']))) ?>" class="btn ms-btn ms-btn-outline">Talep detayını aç</a>
                                <?php if ($nextPendingCode !== null): ?>
                                    <a href="<?= e(url('sks-review.php?kod=' . urlencode($nextPendingCode))) ?>" class="btn ms-btn ms-btn-primary">Sıradaki başvuruyu incele <?= icon('arrow-right') ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ms-stack gap-5">
                <section class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-5">Salon uygunluğu</h2>
                        <?php component('status-badge', ['label' => $suitability['badge_label'], 'variant' => $suitability['badge_variant']]); ?>
                        <p class="ms-fs-11 ms-text-muted my-5 pb-5 border-bottom">
                            <?= e(format_tr_ymd_date((string) $request['event_date'])) ?> • <?= e(format_time_range((string) $request['start_time'], (string) $request['end_time'])) ?> aralığı, bu başvuru dışındaki kayıtlarla karşılaştırıldı.
                        </p>
                        <ul class="list-unstyled d-flex flex-column gap-4 ms-fs-11 mb-6">
                            <li class="d-flex gap-3">
                                <span class="<?= $suitability['time_ok'] ? 'ms-text-accent' : 'text-danger' ?>"><?= icon('calendar-check', 'ms-icon-sm') ?></span>
                                <?= e($suitability['time_note']) ?>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="<?= $suitability['capacity_ok'] ? 'ms-text-accent' : 'text-danger' ?>"><?= icon('users', 'ms-icon-sm') ?></span>
                                <?= e($suitability['capacity_note']) ?>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="<?= $suitability['equipment_ok'] ? 'ms-text-accent' : 'text-danger' ?>"><?= icon('projector', 'ms-icon-sm') ?></span>
                                <?= e($suitability['equipment_note']) ?>
                            </li>
                        </ul>
                        <a href="<?= e(url('hall-calendar.php?' . http_build_query(['salon' => $request['hall_id'], 'tarih' => $request['event_date']]))) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline">
                            <?= icon('calendar-days') ?> Salon takvimini aç
                        </a>
                    </div>
                </section>

                <section class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-5">Aynı gün salon programı</h2>
                        <?php $lastIdx = count($sameDay['items']) - 1; ?>
                        <?php foreach ($sameDay['items'] as $idx => $item): ?>
                            <div class="<?= $idx === 0 ? '' : 'pt-5 ' ?><?= $idx < $lastIdx ? 'pb-5 border-bottom' : '' ?>">
                                <div class="ms-info-label ms-fs-10"><?= e(format_time_range($item['start_time'], $item['end_time'])) ?> / <?= e($item['tag']) ?></div>
                                <div class="ms-info-value ms-fs-12"><?= e($item['title']) ?></div>
                            </div>
                        <?php endforeach; ?>
                        <p class="ms-fs-10 <?= $sameDay['has_overlap'] ? 'text-danger' : 'ms-text-accent' ?> mt-5 mb-0"><?= e($sameDay['gap_note']) ?></p>
                    </div>
                </section>

                <section class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-5">İşlem bilgisi</h2>
                        <div class="ms-info-label">Başvuru kimliği</div>
                        <div class="ms-info-value mb-5"><?= e($request['code']) ?></div>
                        <div class="ms-info-label">İnceleyen</div>
                        <div class="ms-info-value mb-5"><?= e($user['name']) ?> • <?= e($user['role_label']) ?></div>
                        <p class="ms-fs-10 ms-text-muted mb-0">Onay verilmeden önce salon uygunluğu yeniden kontrol edilir. Onay sonrasında talep takvimde kesinleşir.</p>
                    </div>
                </section>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php layout_end(); ?>
