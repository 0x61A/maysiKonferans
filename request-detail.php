<?php

/** Talep detayı, başvuru ekleri, işlem geçmişi ve tamamlanan etkinlik sonrası raporu. */
require __DIR__ . '/includes/init.php';

$user = require_auth();
sync_completed_requests();

$code = trim((string) ($_GET['kod'] ?? ''));
if ($code !== '') {
    $request = request_find_by_code($code);
} else {
    $fallbackRow = db_fetch_one(
        "SELECT code FROM hall_requests WHERE user_id = ? ORDER BY CASE WHEN status = 'completed' THEN 0 ELSE 1 END, event_date DESC, id DESC LIMIT 1",
        [(int) $user['id']]
    );
    $request = $fallbackRow !== null ? request_find_by_code((string) $fallbackRow['code']) : null;
}

if ($request === null || !request_can_view($request, $user)) {
    flash('danger', 'Talep bulunamadı veya bu kaydı görüntüleme yetkiniz yok.');
    redirect(auth_home_url($user['role']));
}

$tab = (string) ($_GET['tab'] ?? 'overview');
if (!in_array($tab, ['overview', 'attachments', 'history'], true)) {
    $tab = 'overview';
}

$requestId = (int) $request['id'];
$isOwner = (int) $request['user_id'] === (int) $user['id'];
$report = report_find_by_request($requestId);
$selfUrl = 'request-detail.php?kod=' . urlencode((string) $request['code']);

if (is_post()) {
    require_csrf($selfUrl . '&tab=' . $tab);

    $formAction = (string) ($_POST['form_action'] ?? '');

    if ($formAction === 'cancel_request') {
        if (!request_can_cancel($request, $user)) {
            flash('danger', 'Bu talep şu anda iptal edilemez.');
            redirect($selfUrl);
        }

        $now = db_now();
        $prevStatus = (string) $request['status'];
        db_update('hall_requests', [
            'status' => 'cancelled',
            'cancelled_at' => $now,
            'updated_at' => $now,
        ], 'id = ?', [$requestId]);

        audit_log('request.cancelled', 'request', $requestId, 'Talep kullanıcı tarafından iptal edildi (' . $request['code'] . ')', [
            'previous_status' => $prevStatus,
        ]);

        if (in_array($prevStatus, ['pending', 'approved'], true)) {
            notify_sks_users(
                'request_cancelled',
                'Salon talebi iptal edildi',
                sprintf('%s (%s) başvuru sahibi tarafından iptal edildi.', $request['title'], $request['code']),
                'sks-review.php?kod=' . $request['code']
            );
        }

        flash('info', 'Talep iptal edildi.');
        redirect($selfUrl);
    }

    if ($formAction === 'delete_report_file') {
        if (!$isOwner || $report === null || $report['status'] === 'submitted') {
            flash('danger', 'Bu rapor eki silinemez.');
            redirect($selfUrl . '&tab=' . $tab);
        }

        $attId = (int) ($_POST['attachment_id'] ?? 0);
        $att = db_fetch_one(
            'SELECT * FROM report_attachments WHERE id = ? AND report_id = ? LIMIT 1',
            [$attId, (int) $report['id']]
        );
        if ($att !== null) {
            upload_delete((string) $att['stored_path']);
            db_execute('DELETE FROM report_attachments WHERE id = ?', [$attId]);
            audit_log('report.attachment_deleted', 'request', $requestId, 'Etkinlik raporu eki kaldırıldı: ' . $att['original_name']);
            flash('info', 'Rapor eki kaldırıldı.');
        }

        redirect($selfUrl . '&tab=' . $tab);
    }

    if ($formAction === 'save_report') {
        if (!$isOwner || $request['status'] !== 'completed') {
            flash('danger', 'Etkinlik sonrası rapor yalnızca tamamlanan kendi talepleriniz için girilebilir.');
            redirect($selfUrl);
        }

        if ($report !== null && $report['status'] === 'submitted') {
            flash('warning', 'Bu etkinliğin raporu daha önce gönderildiği için değiştirilemez.');
            redirect($selfUrl);
        }

        $submitMode = (string) ($_POST['action'] ?? 'submit');
        $isDraft = $submitMode === 'draft';

        $rules = $isDraft
            ? [
                'actual_attendees' => 'nullable|int|min:0|max:5000',
                'actual_duration' => 'nullable|max_len:60',
                'outcome' => 'nullable|max_len:5000',
                'feedback' => 'nullable|max_len:3000',
            ]
            : [
                'actual_attendees' => 'required|int|min:0|max:5000',
                'actual_duration' => 'required|max_len:60',
                'outcome' => 'required|min_len:10|max_len:5000',
                'feedback' => 'nullable|max_len:3000',
            ];

        $v = validate($_POST, $rules, [
            'actual_attendees' => 'Gerçekleşen katılımcı sayısı',
            'actual_duration' => 'Gerçekleşen süre',
            'outcome' => 'Etkinlik sonucu ve değerlendirme',
            'feedback' => 'Teknik / organizasyonel geri bildirim',
        ]);

        if (!$v['ok']) {
            set_old_input($_POST);
            set_form_errors($v['errors']);
            flash('danger', (string) reset($v['errors']));
            redirect($selfUrl);
        }

        $now = db_now();
        $targetStatus = $isDraft ? 'draft' : 'submitted';

        try {
            db_transaction(static function () use ($report, $requestId, $user, $v, $targetStatus, $isDraft, $now, $request): void {
                $payload = [
                    'actual_attendees' => $v['data']['actual_attendees'],
                    'actual_duration' => $v['data']['actual_duration'],
                    'outcome' => $v['data']['outcome'],
                    'feedback' => $v['data']['feedback'],
                    'status' => $targetStatus,
                    'submitted_at' => $isDraft ? null : $now,
                    'updated_at' => $now,
                ];

                if ($report !== null) {
                    $reportId = (int) $report['id'];
                    db_update('event_reports', $payload, 'id = ?', [$reportId]);
                } else {
                    $payload['request_id'] = $requestId;
                    $payload['user_id'] = (int) $user['id'];
                    $payload['created_at'] = $now;
                    $reportId = db_insert('event_reports', $payload);
                }

                if (!empty($_FILES['report_files'])) {
                    $storedFiles = upload_store_many($_FILES['report_files'], 'reports', 'attachment');
                    foreach ($storedFiles as $file) {
                        db_insert('report_attachments', [
                            'report_id' => $reportId,
                            'uploaded_by' => (int) $user['id'],
                            'original_name' => $file['original_name'],
                            'stored_path' => $file['stored_path'],
                            'mime_type' => $file['mime_type'],
                            'file_size' => $file['file_size'],
                            'created_at' => $now,
                        ]);
                    }
                }

                audit_log(
                    $isDraft ? 'report.draft_saved' : 'report.submitted',
                    'request',
                    $requestId,
                    $isDraft
                        ? 'Etkinlik sonrası rapor taslağı kaydedildi (' . $request['code'] . ')'
                        : 'Etkinlik sonrası rapor SKS birimine gönderildi (' . $request['code'] . ')'
                );

                if (!$isDraft) {
                    notify_sks_users(
                        'report_submitted',
                        'Etkinlik sonrası rapor gönderildi',
                        sprintf('%s (%s) etkinliğinin sonuç raporu tamamlandı.', $request['title'], $request['code']),
                        'request-detail.php?kod=' . $request['code']
                    );
                }
            });
        } catch (RuntimeException $e) {
            set_old_input($_POST);
            flash('danger', $e->getMessage());
            redirect($selfUrl);
        }

        flash('success', $isDraft ? 'Etkinlik raporu taslak olarak kaydedildi.' : 'Etkinlik sonrası rapor başarıyla gönderildi.');
        redirect($selfUrl);
    }

    flash('danger', 'Geçersiz form işlemi.');
    redirect($selfUrl);
}

$requestFiles = request_attachments($requestId);
$reportFiles = $report !== null ? report_attachments((int) $report['id']) : [];
$timeline = request_timeline($request, $report);
$history = request_audit_history($requestId);
$eventTypes = event_type_labels();
$equipmentMap = equipment_labels();
$timelineSubtitle = format_tr_ymd_date((string) $request['event_date']) . ' • ' . format_time_range((string) $request['start_time'], (string) $request['end_time']);
$isReportLocked = $report !== null && $report['status'] === 'submitted';

$tabKeys = ['overview' => 0, 'attachments' => 1, 'history' => 2];

layout_start('app', [
    'title' => (string) $request['title'],
    'role' => $user['role'],
    'nav' => 'requests',
    'breadcrumb' => ['Çalışma alanı', 'Taleplerim'],
]);
?>

<?php ob_start(); ?>
<?php component('status-badge', ['status' => $request['status']]); ?>
<?php if (request_can_edit($request, $user)): ?>
    <a href="<?= e(url('request-create.php?duzenle=' . urlencode((string) $request['code']))) ?>" class="btn ms-btn ms-btn-outline"><?= icon('file-pen-line') ?> Düzenle</a>
<?php endif; ?>
<?php if (request_can_cancel($request, $user)): ?>
    <button type="submit" form="cancel-request-form" class="btn ms-btn ms-btn-danger"><?= icon('x') ?> Talebi iptal et</button>
<?php endif; ?>
<a href="<?= e(url('requests.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Taleplerime dön</a>
<?php $headerActions = ob_get_clean(); ?>

<?php if (request_can_cancel($request, $user)): ?>
    <form id="cancel-request-form" method="post" action="<?= e(url($selfUrl)) ?>" class="d-none">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="cancel_request">
    </form>
<?php endif; ?>

<?php component('page-header', [
    'title' => (string) $request['title'],
    'subtitle' => $request['code'] . ' • Talep detayı ve süreç takibi',
    'actions' => $headerActions,
]); ?>

<?php component('tabs', [
    'active' => $tabKeys[$tab],
    'items' => [
        ['label' => 'Etkinlik ve rapor', 'url' => $selfUrl . '&tab=overview'],
        ['label' => 'Başvuru belgeleri (' . (count($requestFiles) + count($reportFiles)) . ')', 'url' => $selfUrl . '&tab=attachments'],
        ['label' => 'İşlem geçmişi (' . count($history) . ')', 'url' => $selfUrl . '&tab=history'],
    ],
]); ?>

<?php if ($request['status'] === 'completed'): ?>
    <div class="mb-6">
        <?php if ($isReportLocked): ?>
            <?php component('alert', ['icon' => 'circle-check', 'text' => 'Etkinlik ' . format_tr_ymd_date((string) $request['event_date']) . ' tarihinde tamamlandı ve etkinlik sonrası raporunuz SKS birimine iletildi.']); ?>
        <?php else: ?>
            <?php component('alert', ['icon' => 'calendar-check', 'text' => 'Etkinlik ' . format_tr_ymd_date((string) $request['event_date']) . ' tarihinde tamamlandı. Etkinlik sonrası raporunuzu aşağıdan doldurup gönderebilirsiniz.']); ?>
        <?php endif; ?>
    </div>
<?php elseif ($request['status'] === 'rejected'): ?>
    <div class="mb-6">
        <?php component('alert', ['variant' => 'danger', 'icon' => 'x', 'text' => 'Talep SKS tarafından reddedildi. Gerekçe: ' . ($request['decision_note'] ?: 'Belirtilmedi.')]); ?>
    </div>
<?php elseif ($request['status'] === 'pending'): ?>
    <div class="mb-6">
        <?php component('alert', ['variant' => 'warning', 'icon' => 'clock-3', 'text' => 'Başvurunuz SKS değerlendirme kuyruğunda. Karar verilene kadar talebinizi düzenleyebilir veya iptal edebilirsiniz.']); ?>
    </div>
<?php elseif ($request['status'] === 'draft'): ?>
    <div class="mb-6">
        <?php component('alert', ['variant' => 'warning', 'icon' => 'file-pen-line', 'text' => 'Bu başvuru henüz taslak durumundadır ve SKS onayına iletilmemiştir.']); ?>
    </div>
<?php elseif ($request['status'] === 'cancelled'): ?>
    <div class="mb-6">
        <?php component('alert', ['icon' => 'info', 'text' => 'Bu talep ' . format_tr_date((string) $request['cancelled_at'], true) . ' tarihinde iptal edildi.']); ?>
    </div>
<?php endif; ?>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <?php if ($tab === 'overview'): ?>
                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', [
                            'title' => 'Etkinlik bilgileri',
                            'action' => $request['status'] === 'completed' ? '<span class="ms-badge ms-badge-muted">Geçmiş etkinlik</span>' : '',
                        ]); ?>
                        <div class="row g-5 pb-5 border-bottom">
                            <div class="col-md-6"><div class="ms-info-label">Salon / Kampüs</div><div class="ms-info-value"><?= e($request['hall_name']) ?> / <?= e($request['hall_campus']) ?></div></div>
                            <div class="col-md-6"><div class="ms-info-label">Tarih ve saat</div><div class="ms-info-value"><?= e($timelineSubtitle) ?></div></div>
                            <div class="col-md-6"><div class="ms-info-label">Talep eden / Birim</div><div class="ms-info-value"><?= e($request['requester_name']) ?> / <?= e($request['unit_name']) ?></div></div>
                            <div class="col-md-6"><div class="ms-info-label">Etkinlik türü / Beklenen katılım</div><div class="ms-info-value"><?= e($eventTypes[$request['event_type']] ?? $request['event_type']) ?> / <?= (int) $request['expected_attendees'] ?> kişi</div></div>
                        </div>
                        <?php if (!empty($request['description'])): ?>
                            <p class="ms-fs-12 ms-text-muted mt-5 mb-0"><?= e($request['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($request['equipment']) || !empty($request['notes'])): ?>
                            <div class="pt-5 mt-5 border-top">
                                <?php if (!empty($request['equipment'])): ?>
                                    <div class="d-flex flex-wrap gap-3 mb-3">
                                        <?php foreach ($request['equipment'] as $eqKey): ?>
                                            <span class="ms-badge ms-badge-muted"><?= e($equipmentMap[$eqKey] ?? $eqKey) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($request['notes'])): ?>
                                    <div class="ms-fs-12 ms-text-muted"><?= e($request['notes']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($request['status'] === 'completed' && $isOwner): ?>
                    <?php foreach ($reportFiles as $rf): ?>
                        <?php if (!$isReportLocked): ?>
                            <form id="del-rep-file-<?= (int) $rf['id'] ?>" method="post" action="<?= e(url($selfUrl)) ?>" class="d-none">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="delete_report_file">
                                <input type="hidden" name="attachment_id" value="<?= (int) $rf['id'] ?>">
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <form method="post" action="<?= e(url($selfUrl)) ?>" enctype="multipart/form-data" class="card ms-card">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="save_report">
                        <div class="card-body">
                            <?php component('card-header', [
                                'title' => 'Etkinlik sonrası rapor',
                                'subtitle' => 'Gerçekleşen bilgileri ve değerlendirmenizi kaydedin.',
                                'action' => $isReportLocked
                                    ? '<span class="ms-badge ms-badge-info">Rapor gönderildi</span>'
                                    : '<span class="ms-badge ms-badge-warning">' . ($report !== null ? 'Rapor taslak' : 'Rapor bekleniyor') . '</span>',
                            ]); ?>

                            <div class="row g-5">
                                <div class="col-md-6"><?php component('field', [
                                    'label' => 'Gerçekleşen katılımcı sayısı',
                                    'name' => 'actual_attendees',
                                    'type' => 'number',
                                    'value' => (string) old('actual_attendees', $report['actual_attendees'] ?? ''),
                                    'icon' => 'users',
                                    'required' => true,
                                    'readonly' => $isReportLocked,
                                ]); ?></div>
                                <div class="col-md-6"><?php component('field', [
                                    'label' => 'Gerçekleşen süre',
                                    'name' => 'actual_duration',
                                    'value' => (string) old('actual_duration', $report['actual_duration'] ?? format_duration_label((string) $request['start_time'], (string) $request['end_time'])),
                                    'icon' => 'clock-3',
                                    'readonly' => $isReportLocked,
                                ]); ?></div>
                                <div class="col-12"><?php component('field', [
                                    'label' => 'Etkinlik sonucu ve değerlendirme',
                                    'name' => 'outcome',
                                    'type' => 'textarea',
                                    'value' => (string) old('outcome', $report['outcome'] ?? ''),
                                    'placeholder' => 'Etkinliğin gerçekleşme özetini ve sonuçlarını yazın.',
                                    'required' => true,
                                    'readonly' => $isReportLocked,
                                ]); ?></div>
                                <div class="col-12"><?php component('field', [
                                    'label' => 'Teknik / organizasyonel geri bildirim',
                                    'name' => 'feedback',
                                    'type' => 'textarea',
                                    'value' => (string) old('feedback', $report['feedback'] ?? ''),
                                    'placeholder' => 'Salon ve donanım deneyimine ilişkin geri bildiriminiz (isteğe bağlı).',
                                    'readonly' => $isReportLocked,
                                ]); ?></div>

                                <?php if (!$isReportLocked): ?>
                                    <div class="col-12"><?php component('dropzone', ['title' => 'Katılım listesi, fotoğraf veya sonuç belgesi ekleyin', 'hint' => 'PDF, DOCX, XLSX, JPG, PNG • En fazla 10 MB', 'name' => 'report_files[]']); ?></div>
                                <?php endif; ?>

                                <?php if ($reportFiles !== []): ?>
                                    <div class="col-12 d-flex flex-column gap-3">
                                        <?php foreach ($reportFiles as $rf):
                                            $rfActions = '<a href="' . e(url('download.php?tur=report&id=' . (int) $rf['id'])) . '" class="ms-link me-3">İndir</a>';
                                            if (!$isReportLocked) {
                                                $rfActions .= '<button type="submit" form="del-rep-file-' . (int) $rf['id'] . '" class="btn p-0 ms-link-danger">Kaldır</button>';
                                            }
                                            ?>
                                            <?php component('file-item', [
                                                'name' => (string) $rf['original_name'],
                                                'meta' => strtoupper(pathinfo((string) $rf['original_name'], PATHINFO_EXTENSION)) . ' • ' . format_bytes((int) $rf['file_size']) . ' • Yalnızca yetkili kişiler',
                                                'action' => $rfActions,
                                            ]); ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!$isReportLocked): ?>
                                <hr class="ms-divider my-6">
                                <p class="ms-fs-11 ms-text-muted">Katılımcı bilgileri içeren belgeleri kurumunuzun kişisel veri ve saklama kurallarına uygun yükleyin.</p>

                                <div class="d-flex justify-content-between gap-4">
                                    <button type="submit" name="action" value="draft" class="btn ms-btn ms-btn-outline" formnovalidate><?= icon('save') ?> Taslak kaydet</button>
                                    <button type="submit" name="action" value="submit" class="btn ms-btn ms-btn-primary"><?= icon('send') ?> Raporu gönder</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>

            <?php elseif ($tab === 'attachments'): ?>
                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', ['title' => 'Başvuru ve rapor belgeleri', 'subtitle' => 'Bu taleple ilişkili yüklenmiş tüm dosyalar']); ?>
                        <?php if ($requestFiles === [] && $reportFiles === []): ?>
                            <p class="ms-fs-12 ms-text-muted mb-0">Bu talep için henüz dosya yüklenmemiştir.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-4">
                                <?php foreach ($requestFiles as $rf): ?>
                                    <?php component('file-item', [
                                        'name' => (string) $rf['original_name'],
                                        'meta' => 'Başvuru eki • ' . format_bytes((int) $rf['file_size']),
                                        'action' => '<a href="' . e(url('download.php?tur=request&id=' . (int) $rf['id'])) . '" class="ms-link">İndir</a>',
                                    ]); ?>
                                <?php endforeach; ?>
                                <?php foreach ($reportFiles as $rf): ?>
                                    <?php component('file-item', [
                                        'name' => (string) $rf['original_name'],
                                        'meta' => 'Etkinlik raporu eki • ' . format_bytes((int) $rf['file_size']),
                                        'action' => '<a href="' . e(url('download.php?tur=report&id=' . (int) $rf['id'])) . '" class="ms-link">İndir</a>',
                                    ]); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

            <?php else: ?>
                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', ['title' => 'İşlem geçmişi', 'subtitle' => 'Başvuru ve rapor hareketlerinin denetim kaydı']); ?>
                        <?php if ($history === []): ?>
                            <p class="ms-fs-12 ms-text-muted mb-0">Bu talep için henüz denetim kaydı bulunmuyor.</p>
                        <?php else: ?>
                            <div class="ms-table-responsive">
                                <table class="ms-table ms-table-sm">
                                    <thead><tr><th>Tarih</th><th>İşlem</th><th>Yetkili</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($history as $item): ?>
                                        <tr>
                                            <td><?= e(format_tr_date((string) $item['created_at'], true)) ?></td>
                                            <td><?= e($item['summary']) ?></td>
                                            <td><?= e($item['actor_name']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Süreç zaman çizelgesi</h2>
                    <ol class="ms-timeline">
                        <?php foreach ($timeline as $step): ?>
                            <li class="ms-timeline-item<?= !empty($step['waiting']) ? ' is-waiting' : '' ?>">
                                <?= icon($step['icon']) ?>
                                <div>
                                    <div class="ms-timeline-title"><?= e($step['title']) ?></div>
                                    <div class="ms-timeline-date"><?= e($step['date']) ?></div>
                                    <div class="ms-timeline-note"><?= e($step['note']) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Değerlendirme bilgisi</h2>
                    <?php if (!empty($request['reviewer_name'])): ?>
                        <div class="ms-info-label"><?= $request['status'] === 'rejected' ? 'Reddeden' : 'Onaylayan' ?></div>
                        <div class="ms-info-value mb-5"><?= e($request['reviewer_name']) ?> • SKS Personeli</div>
                        <?php if (!empty($request['decision_note'])): ?>
                            <p class="ms-fs-12 ms-text-muted mb-0">“<?= e($request['decision_note']) ?>”</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Başvuru henüz SKS tarafından değerlendirilmemiştir.</p>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Başvuru eki</h2>
                    <?php if ($requestFiles === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Ekli başvuru dosyası yok.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($requestFiles as $rf): ?>
                                <?php component('file-item', [
                                    'name' => (string) $rf['original_name'],
                                    'meta' => strtoupper(pathinfo((string) $rf['original_name'], PATHINFO_EXTENSION)) . ' • ' . format_bytes((int) $rf['file_size']),
                                    'action' => '<a href="' . e(url('download.php?tur=request&id=' . (int) $rf['id'])) . '" class="ms-link">İndir</a>',
                                ]); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>

<?php layout_end(); ?>
