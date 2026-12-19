<?php

/**
 * Etkinlik salon talep formu (talep adımı 3) ve bekleyen/taslak talep düzenleme.
 */
require __DIR__ . '/includes/init.php';

$user = require_auth();
sync_completed_requests();

$allHalls = hall_find_all();
if ($allHalls === []) {
    flash('danger', 'Sistemde aktif konferans salonu bulunamadı.');
    redirect(auth_home_url($user['role']));
}

$unitsList = units_find_active();
$unitOptions = [];
$unitIdByName = [];
foreach ($unitsList as $u) {
    $unitOptions[(string) $u['name']] = (string) $u['name'];
    $unitIdByName[(string) $u['name']] = (int) $u['id'];
}

$editCode = trim((string) ($_GET['duzenle'] ?? $_POST['edit_code'] ?? ''));
$editRequest = null;
if ($editCode !== '') {
    $editRequest = request_find_by_code($editCode);
    if ($editRequest === null || !request_can_edit($editRequest, $user)) {
        flash('danger', 'Bu talep bulunamadı veya artık düzenlenemez.');
        redirect('requests.php');
    }
}

$hallId = (int) ($_POST['hall_id'] ?? ($editRequest['hall_id'] ?? ($_GET['salon'] ?? $allHalls[0]['id'])));
$hall = hall_find_by_id($hallId) ?? $allHalls[0];
$timeOptions = hall_time_options($hall['open_time'], $hall['close_time']);

$eventDateDefault = $editRequest['event_date'] ?? default_booking_date((string) ($_GET['tarih'] ?? ''));
$startTimeDefault = $editRequest['start_time'] ?? (isset($_GET['baslangic']) && isset($timeOptions[(string) $_GET['baslangic']]) ? (string) $_GET['baslangic'] : '14:00');
$endTimeDefault = $editRequest['end_time'] ?? (isset($_GET['bitis']) && isset($timeOptions[(string) $_GET['bitis']]) ? (string) $_GET['bitis'] : '16:00');

$eventTypes = event_type_labels();
$equipmentLabels = request_equipment_options();

if (is_post()) {
    $returnTarget = $editRequest !== null
        ? 'request-create.php?duzenle=' . urlencode((string) $editRequest['code'])
        : 'request-create.php?' . http_build_query([
            'salon' => $hall['id'],
            'tarih' => $eventDateDefault,
            'baslangic' => $startTimeDefault,
            'bitis' => $endTimeDefault,
        ]);

    require_csrf($returnTarget);

    $formAction = (string) ($_POST['form_action'] ?? 'save_request');

    if ($formAction === 'delete_attachment') {
        $attId = (int) ($_POST['attachment_id'] ?? 0);
        if ($editRequest === null || $attId <= 0) {
            flash('danger', 'Silinecek ek dosya bulunamadı.');
            redirect($returnTarget);
        }

        $att = db_fetch_one(
            'SELECT * FROM request_attachments WHERE id = ? AND request_id = ? LIMIT 1',
            [$attId, (int) $editRequest['id']]
        );
        if ($att !== null) {
            upload_delete((string) $att['stored_path']);
            db_execute('DELETE FROM request_attachments WHERE id = ?', [$attId]);
            audit_log('request.attachment_deleted', 'request', (int) $editRequest['id'], 'Başvuru eki silindi: ' . $att['original_name']);
            flash('info', 'Ek dosya kaldırıldı.');
        }

        redirect($returnTarget);
    }

    $submitMode = (string) ($_POST['action'] ?? 'submit');
    $isDraft = $submitMode === 'draft';

    $eventDate = trim((string) ($_POST['event_date'] ?? $eventDateDefault));
    $startTime = trim((string) ($_POST['start_time'] ?? $startTimeDefault));
    $endTime = trim((string) ($_POST['end_time'] ?? $endTimeDefault));
    $editId = $editRequest !== null ? (int) $editRequest['id'] : null;

    if ($isDraft) {
        $v = validate($_POST, [
            'title' => 'required|max_len:200',
            'type' => 'required|in:' . implode(',', array_keys($eventTypes)),
            'attendees' => 'nullable|int|min:1|max:5000',
            'description' => 'nullable|max_len:5000',
            'event_date' => 'required|date',
            'start_time' => 'required|time',
            'end_time' => 'required|time',
            'contact_name' => 'nullable|max_len:150',
            'contact_unit' => 'nullable|max_len:150',
            'contact_email' => 'nullable|email|max_len:190',
            'contact_phone' => 'nullable|max_len:60',
            'notes' => 'nullable|max_len:3000',
        ], [
            'title' => 'Etkinlik adı',
            'type' => 'Etkinlik türü',
            'attendees' => 'Beklenen katılımcı sayısı',
            'event_date' => 'Etkinlik tarihi',
            'start_time' => 'Başlangıç saati',
            'end_time' => 'Bitiş saati',
            'contact_email' => 'Kurumsal e-posta',
        ]);
        $errors = $v['errors'];
    } else {
        $v = validate($_POST, [
            'title' => 'required|min_len:3|max_len:200',
            'type' => 'required|in:' . implode(',', array_keys($eventTypes)),
            'attendees' => 'required|int|min:1|max:5000',
            'description' => 'required|min_len:10|max_len:5000',
            'event_date' => 'required|date',
            'start_time' => 'required|time',
            'end_time' => 'required|time',
            'contact_name' => 'required|max_len:150',
            'contact_unit' => 'required|max_len:150',
            'contact_email' => 'required|email|max_len:190',
            'contact_phone' => 'required|max_len:60',
            'notes' => 'nullable|max_len:3000',
        ], [
            'title' => 'Etkinlik adı',
            'type' => 'Etkinlik türü',
            'attendees' => 'Beklenen katılımcı sayısı',
            'description' => 'Etkinliğin amacı ve kapsamı',
            'event_date' => 'Etkinlik tarihi',
            'start_time' => 'Başlangıç saati',
            'end_time' => 'Bitiş saati',
            'contact_name' => 'Etkinlik sorumlusu',
            'contact_unit' => 'Sorumlu birim',
            'contact_email' => 'Kurumsal e-posta',
            'contact_phone' => 'Telefon / dahili',
        ]);
        $errors = $v['errors'];

        if (!isset($errors['attendees']) && (int) $v['data']['attendees'] > (int) $hall['capacity']) {
            $errors['attendees'] = sprintf(
                'Katılımcı sayısı seçilen salonun kapasitesini (%d kişi) aşamaz.',
                (int) $hall['capacity']
            );
        }

        if (!isset($errors['event_date'], $errors['start_time'], $errors['end_time'])) {
            $slotErr = hall_validate_booking_slot($hall, $eventDate, $startTime, $endTime, $editId);
            if ($slotErr !== null) {
                $errors['event_date'] = $slotErr;
            }
        }

        if (empty($_POST['terms'])) {
            $errors['terms'] = 'Başvuruyu göndermek için salon kullanım koşullarını onaylamanız gerekir.';
        }
    }

    if ($errors !== []) {
        set_old_input($_POST);
        set_form_errors($errors);
        flash('danger', (string) reset($errors));
        redirect($returnTarget);
    }

    $selectedEquipment = array_values(array_intersect(
        array_keys($equipmentLabels),
        is_array($_POST['equipment'] ?? null) ? $_POST['equipment'] : []
    ));

    $contactUnitName = (string) ($v['data']['contact_unit'] ?: $user['unit']);
    $contactUnitId = $unitIdByName[$contactUnitName] ?? $user['unit_id'];
    $targetStatus = $isDraft ? 'draft' : 'pending';
    $now = db_now();

    $recordData = [
        'hall_id' => (int) $hall['id'],
        'title' => (string) $v['data']['title'],
        'event_type' => (string) $v['data']['type'],
        'expected_attendees' => (int) ($v['data']['attendees'] ?? 0),
        'description' => (string) ($v['data']['description'] ?? ''),
        'event_date' => $eventDate,
        'start_time' => $startTime,
        'end_time' => $endTime,
        'contact_name' => (string) ($v['data']['contact_name'] ?: $user['name']),
        'contact_unit_id' => $contactUnitId,
        'contact_unit_name' => $contactUnitName,
        'contact_email' => (string) ($v['data']['contact_email'] ?: $user['email']),
        'contact_phone' => (string) ($v['data']['contact_phone'] ?: ($user['phone'] ?? '')),
        'equipment_json' => json_encode($selectedEquipment, JSON_UNESCAPED_UNICODE),
        'notes' => $v['data']['notes'] !== null && $v['data']['notes'] !== '' ? (string) $v['data']['notes'] : null,
        'terms_accepted' => !empty($_POST['terms']) ? 1 : 0,
        'status' => $targetStatus,
        'updated_at' => $now,
    ];

    try {
        $savedCode = db_transaction(static function () use ($editRequest, $recordData, $user, $isDraft, $hall, $eventDate, $startTime, $endTime, $now): string {
            if (!$isDraft) {
                $excludeId = $editRequest !== null ? (int) $editRequest['id'] : null;
                $recheckErr = hall_validate_booking_slot($hall, $eventDate, $startTime, $endTime, $excludeId);
                if ($recheckErr !== null) {
                    throw new DomainException($recheckErr);
                }
            }

            if ($editRequest !== null) {
                $requestId = (int) $editRequest['id'];
                $requestCode = (string) $editRequest['code'];
                if (!$isDraft && empty($editRequest['submitted_at'])) {
                    $recordData['submitted_at'] = $now;
                }
                db_update('hall_requests', $recordData, 'id = ?', [$requestId]);
            } else {
                $requestCode = request_generate_code();
                $recordData['code'] = $requestCode;
                $recordData['user_id'] = (int) $user['id'];
                $recordData['unit_id'] = (int) $user['unit_id'];
                $recordData['submitted_at'] = $isDraft ? null : $now;
                $recordData['created_at'] = $now;
                $requestId = db_insert('hall_requests', $recordData);
            }

            if (!empty($_FILES['attachments'])) {
                $storedFiles = upload_store_many($_FILES['attachments'], 'requests', 'attachment');
                foreach ($storedFiles as $file) {
                    db_insert('request_attachments', [
                        'request_id' => $requestId,
                        'uploaded_by' => (int) $user['id'],
                        'original_name' => $file['original_name'],
                        'stored_path' => $file['stored_path'],
                        'mime_type' => $file['mime_type'],
                        'file_size' => $file['file_size'],
                        'created_at' => $now,
                    ]);
                }
            }

            $actionName = $isDraft
                ? 'request.draft_saved'
                : ($editRequest !== null && $editRequest['status'] === 'pending' ? 'request.updated' : 'request.submitted');
            $summary = match ($actionName) {
                'request.draft_saved' => 'Talep taslağı kaydedildi (' . $requestCode . ')',
                'request.updated' => 'Bekleyen salon talebi güncellendi (' . $requestCode . ')',
                default => 'Salon talebi SKS onayına gönderildi (' . $requestCode . ')',
            };
            audit_log($actionName, 'request', $requestId, $summary, ['hall' => $hall['name'], 'date' => $eventDate]);

            if (!$isDraft && ($editRequest === null || $editRequest['status'] === 'draft')) {
                notify_sks_users(
                    'request_submitted',
                    'Yeni salon talebi onay bekliyor',
                    sprintf('%s (%s) SKS değerlendirmesi için iletildi.', $recordData['title'], $requestCode),
                    'sks-review.php?kod=' . $requestCode
                );
            }

            return $requestCode;
        });
    } catch (DomainException|RuntimeException $e) {
        set_old_input($_POST);
        flash('danger', $e->getMessage());
        redirect($returnTarget);
    }

    flash(
        'success',
        $isDraft
            ? 'Talebiniz taslak olarak kaydedildi.'
            : 'Başvurunuz SKS onayına gönderildi (' . $savedCode . ').'
    );
    redirect('request-detail.php?kod=' . urlencode($savedCode));
}

$existingAttachments = $editRequest !== null ? request_attachments((int) $editRequest['id']) : [];
$formEventDate = (string) old('event_date', $eventDateDefault);
$formStartTime = (string) old('start_time', $startTimeDefault);
$formEndTime = (string) old('end_time', $endTimeDefault);
$formTitle = (string) old('title', $editRequest['title'] ?? '');
$formType = (string) old('type', $editRequest['event_type'] ?? 'panel');
$formAttendees = (string) old('attendees', $editRequest !== null ? (string) $editRequest['expected_attendees'] : '');
$formDescription = (string) old('description', $editRequest['description'] ?? '');
$formContactName = (string) old('contact_name', $editRequest['contact_name'] ?? $user['name']);
$formContactUnit = (string) old('contact_unit', $editRequest['contact_unit_name'] ?? $user['unit']);
$formContactEmail = (string) old('contact_email', $editRequest['contact_email'] ?? $user['email']);
$formContactPhone = (string) old('contact_phone', $editRequest['contact_phone'] ?? ($user['phone'] ?? ''));
$formNotes = (string) old('notes', $editRequest['notes'] ?? '');
$oldEquipment = old('equipment', null);
$formEquipment = is_array($oldEquipment)
    ? $oldEquipment
    : ($editRequest !== null ? $editRequest['equipment'] : ['projection', 'microphone', 'sound']);
$formTermsChecked = old('title', null) !== null ? (old('terms') !== '') : ($editRequest !== null ? !empty($editRequest['terms_accepted']) : true);

$slotErrPreview = hall_validate_booking_slot($hall, $formEventDate, $formStartTime, $formEndTime, $editRequest ? (int) $editRequest['id'] : null);
$calendarChangeUrl = 'hall-calendar.php?' . http_build_query([
    'salon' => $hall['id'],
    'tarih' => $formEventDate,
    'baslangic' => $formStartTime,
    'bitis' => $formEndTime,
]);
$formActionUrl = $editRequest !== null
    ? 'request-create.php?duzenle=' . urlencode((string) $editRequest['code'])
    : 'request-create.php';

layout_start('app', [
    'title' => $editRequest !== null ? 'Talebi düzenle' : 'Etkinlik salon talep formu',
    'role' => $user['role'],
    'nav' => $editRequest !== null ? 'requests' : 'halls',
    'breadcrumb' => ['Çalışma alanı', $editRequest !== null ? 'Taleplerim' : 'Konferans salonları'],
]);
?>

<?php component('page-header', [
    'title' => $editRequest !== null ? 'Salon talebini düzenle' : 'Etkinlik salon talep formu',
    'subtitle' => 'Etkinlik bilgilerini tamamlayın ve başvurunuzu SKS değerlendirmesine gönderin.',
    'actions' => '<span class="ms-fs-11 fw-semibold">' . ($editRequest !== null ? e($editRequest['code']) . ' • Düzenleme' : '• Yeni talep • Taslak') . '</span>',
]); ?>

<?php component('stepper', ['current' => 3]); ?>

<?php foreach ($existingAttachments as $att): ?>
    <form id="delete-att-<?= (int) $att['id'] ?>" method="post" action="<?= e(url($formActionUrl)) ?>" class="d-none">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="delete_attachment">
        <input type="hidden" name="attachment_id" value="<?= (int) $att['id'] ?>">
    </form>
<?php endforeach; ?>

<form method="post" action="<?= e(url($formActionUrl)) ?>" enctype="multipart/form-data" class="row g-6">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="save_request">
    <input type="hidden" name="hall_id" value="<?= (int) $hall['id'] ?>">
    <?php if ($editRequest !== null): ?>
        <input type="hidden" name="edit_code" value="<?= e($editRequest['code']) ?>">
    <?php endif; ?>

    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Talep eden bilgileri', 'subtitle' => 'Kurumsal profilinizden alınmıştır.']); ?>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Ad soyad', 'name' => 'requester_name', 'value' => $user['name'], 'readonly' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Birim', 'name' => 'requester_unit', 'value' => $user['unit'], 'readonly' => true]); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Tarih ve saat aralığı']); ?>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Etkinlik tarihi', 'name' => 'event_date', 'type' => 'date', 'value' => $formEventDate, 'required' => true]); ?></div>
                        <div class="col-md-3"><?php component('field', ['label' => 'Başlangıç', 'name' => 'start_time', 'type' => 'select', 'options' => array_slice($timeOptions, 0, -1, true), 'value' => $formStartTime, 'required' => true]); ?></div>
                        <div class="col-md-3"><?php component('field', ['label' => 'Bitiş', 'name' => 'end_time', 'type' => 'select', 'options' => array_slice($timeOptions, 1, null, true), 'value' => $formEndTime, 'required' => true]); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Etkinlik bilgileri']); ?>
                    <div class="row g-5">
                        <div class="col-12"><?php component('field', ['label' => 'Etkinlik adı', 'name' => 'title', 'value' => $formTitle, 'placeholder' => 'Ör. Bilim ve Toplum Buluşması', 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Etkinlik türü', 'name' => 'type', 'type' => 'select', 'options' => $eventTypes, 'value' => $formType, 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Beklenen katılımcı sayısı', 'name' => 'attendees', 'type' => 'number', 'value' => $formAttendees, 'placeholder' => 'Maks. ' . (int) $hall['capacity'] . ' kişi', 'icon' => 'users', 'required' => true]); ?></div>
                        <div class="col-12"><?php component('field', ['label' => 'Etkinliğin amacı ve kapsamı', 'name' => 'description', 'type' => 'textarea', 'value' => $formDescription, 'placeholder' => 'Etkinliğin hedef kitlesini, kapsamını ve konuşmacı bilgilerini kısaca açıklayın.', 'required' => true]); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Sorumlu ve iletişim']); ?>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Etkinlik sorumlusu', 'name' => 'contact_name', 'value' => $formContactName, 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Sorumlu birim', 'name' => 'contact_unit', 'type' => 'select', 'options' => $unitOptions, 'value' => $formContactUnit, 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'contact_email', 'type' => 'email', 'value' => $formContactEmail, 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Telefon / dahili', 'name' => 'contact_phone', 'value' => $formContactPhone, 'required' => true]); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Teknik ihtiyaçlar ve ek belgeler']); ?>
                    <div class="row g-4 mb-6">
                        <?php foreach ($equipmentLabels as $key => $label): ?>
                            <div class="col-md-6">
                                <label class="ms-check-label">
                                    <input type="checkbox" class="form-check-input ms-check" name="equipment[]" value="<?= e($key) ?>"<?= in_array($key, $formEquipment, true) ? ' checked' : '' ?>>
                                    <?= e($label) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-5"><?php component('field', ['label' => 'Diğer ihtiyaçlar ve açıklamalar', 'name' => 'notes', 'value' => $formNotes, 'placeholder' => 'HDMI bağlantısı, sahne düzeni vb. özel ihtiyaçlarınızı yazabilirsiniz.']); ?></div>

                    <?php component('dropzone', ['title' => 'Etkinlik programı veya izin belgesi ekleyin', 'hint' => 'PDF, DOCX, XLSX, JPG, PNG • En fazla 10 MB', 'name' => 'attachments[]']); ?>

                    <?php if ($existingAttachments !== []): ?>
                        <div class="d-flex flex-column gap-3 mt-5">
                            <?php foreach ($existingAttachments as $att): ?>
                                <?php component('file-item', [
                                    'name' => (string) $att['original_name'],
                                    'meta' => '',
                                    'boxed' => false,
                                    'action' => '<span class="ms-fs-10 ms-text-muted me-3">' . e(format_bytes((int) $att['file_size'])) . '</span>'
                                        . '<a href="' . e(url('download.php?tur=request&id=' . (int) $att['id'])) . '" class="ms-link ms-fs-11 me-3">İndir</a>'
                                        . '<button type="submit" form="delete-att-' . (int) $att['id'] . '" class="ms-header-icon" aria-label="Kaldır">' . icon('x', 'ms-icon-sm') . '</button>',
                                ]); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <label class="ms-check-label mb-2">
                        <input type="checkbox" class="form-check-input ms-check" name="terms" value="1"<?= $formTermsChecked ? ' checked' : '' ?>>
                        Salon kullanım koşullarını okudum; bilgilerin doğruluğunu ve etkinlik sonrası raporu tamamlamayı kabul ediyorum.
                    </label>
                    <?php if (form_error('terms') !== null): ?>
                        <div class="ms-fs-11 text-danger mb-4"><?= e((string) form_error('terms')) ?></div>
                    <?php else: ?>
                        <div class="mb-6"></div>
                    <?php endif; ?>

                    <?php component('alert', ['text' => 'Gönderilen başvuru SKS onayından sonra kesinleşir. Karar ve güncellemeleri "Taleplerim" ekranından takip edebilirsiniz.']); ?>

                    <div class="d-flex justify-content-between gap-4 mt-6">
                        <button type="submit" name="action" value="draft" class="btn ms-btn ms-btn-outline" formnovalidate><?= icon('save') ?> Taslak kaydet</button>
                        <button type="submit" name="action" value="submit" class="btn ms-btn ms-btn-primary"><?= icon('send') ?> SKS onayına gönder</button>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Salon ve zaman</h2>
                    <span class="ms-icon-box"><?= icon('presentation') ?></span>
                    <h3 class="ms-fs-13 fw-bold mt-6 mb-3" style="font-size: 17px !important"><?= e($hall['name']) ?></h3>
                    <div class="ms-fs-11 ms-text-muted pb-5 border-bottom"><?= e($hall['campus']) ?> • <?= (int) $hall['capacity'] ?> kişi</div>
                    <div class="d-flex flex-column gap-4 my-5">
                        <div><div class="ms-info-label ms-fs-10">Tarih</div><div class="ms-info-value ms-fs-12"><?= e(format_tr_day_date($formEventDate)) ?></div></div>
                        <div><div class="ms-info-label ms-fs-10">Saat / Süre</div><div class="ms-info-value ms-fs-12"><?= e(format_time_range($formStartTime, $formEndTime)) ?> / <?= e(format_duration_label($formStartTime, $formEndTime)) ?></div></div>
                    </div>
                    <?php if ($slotErrPreview === null): ?>
                        <?php component('status-badge', ['label' => 'Seçilen aralık müsait', 'variant' => 'info']); ?>
                    <?php else: ?>
                        <?php component('status-badge', ['label' => 'Çakışma / saat uyarısı', 'variant' => 'danger']); ?>
                        <p class="ms-fs-11 text-danger mt-3 mb-0"><?= e($slotErrPreview) ?></p>
                    <?php endif; ?>
                    <div class="mt-5">
                        <a href="<?= e(url($calendarChangeUrl)) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline"><?= icon('calendar-days') ?> Tarih ve saati değiştir</a>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Gönderdikten sonra</h2>
                    <ol class="list-unstyled d-flex flex-column gap-5 mb-0 ms-fs-11 ms-text-muted">
                        <li><span class="ms-text-accent me-3">01</span> SKS başvurunuzu inceler.</li>
                        <li><span class="ms-text-accent me-3">02</span> Karar bildirimi hesabınıza iletilir.</li>
                        <li><span class="ms-text-accent me-3">03</span> Onaylanan etkinlik takvime işlenir.</li>
                    </ol>
                </div>
            </section>

            <p class="ms-fs-10 ms-text-muted mb-0">* İşaretli alanlar zorunludur. Taslak kayıtlar SKS’ye iletilmez.</p>
        </div>
    </div>
</form>

<?php layout_end(); ?>
