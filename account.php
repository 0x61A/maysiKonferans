<?php

/** Hesap ve ayarlar. Kurumsal alanlar salt okunurdur; tercih, parola ve oturum işlemleri buradan yönetilir. */
require __DIR__ . '/includes/init.php';

$user = require_auth(true);

$allowedTabs = ['general' => 0, 'security' => 1, 'notifications' => 2];
$tab = isset($_GET['tab']) && isset($allowedTabs[(string) $_GET['tab']]) ? (string) $_GET['tab'] : 'general';
$activeTabIndex = $allowedTabs[$tab];

if (is_post()) {
    require_csrf('account.php?tab=' . $tab);

    $formAction = (string) ($_POST['form_action'] ?? '');

    if ($formAction === 'save_preferences') {
        $v = validate($_POST, [
            'theme' => 'required|in:light,dark,system',
            'locale' => 'required|in:tr,en',
            'timezone' => 'required|in:Europe/Istanbul,UTC',
        ], [
            'theme' => 'Tema',
            'locale' => 'Arayüz dili',
            'timezone' => 'Saat dilimi',
        ]);

        if (!$v['ok']) {
            set_form_errors($v['errors']);
            flash('danger', (string) reset($v['errors']));
            redirect('account.php?tab=' . $tab);
        }

        $notifyStatus = !empty($_POST['notify_request_status']) ? 1 : 0;
        $notifyEvent = !empty($_POST['notify_event_reminder']) ? 1 : 0;
        $notifyReport = !empty($_POST['notify_report_reminder']) ? 1 : 0;

        db_update('users', [
            'theme' => $v['data']['theme'],
            'locale' => $v['data']['locale'],
            'timezone' => $v['data']['timezone'],
            'notify_request_status' => $notifyStatus,
            'notify_event_reminder' => $notifyEvent,
            'notify_report_reminder' => $notifyReport,
            'updated_at' => db_now(),
        ], 'id = ?', [$user['id']]);

        auth_reset_cache();
        $_SESSION['_sync_theme'] = (string) $v['data']['theme'];

        audit_log(
            'account.preferences_updated',
            'user',
            $user['id'],
            'Hesap ve görünüm tercihleri güncellendi',
            [
                'theme' => $v['data']['theme'],
                'locale' => $v['data']['locale'],
                'timezone' => $v['data']['timezone'],
            ]
        );

        flash('success', 'Hesap ve görünüm tercihleriniz kaydedildi.');
        redirect('account.php?tab=' . $tab);
    }

    if ($formAction === 'change_password') {
        $v = validate($_POST, [
            'current_password' => 'required',
            'new_password' => 'required|min_len:8|max_len:200',
            'new_password_confirm' => 'required',
        ], [
            'current_password' => 'Mevcut parola',
            'new_password' => 'Yeni parola',
            'new_password_confirm' => 'Yeni parola (tekrar)',
        ]);

        $errors = $v['errors'];
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['new_password_confirm'] ?? '');

        $freshRow = auth_find_user_by_id($user['id']);
        if (!isset($errors['current_password']) && ($freshRow === null || !verify_password($currentPassword, (string) $freshRow['password_hash']))) {
            $errors['current_password'] = 'Mevcut parolanız hatalı.';
        }

        if (!isset($errors['new_password'])) {
            $hasLetter = preg_match('/[a-zA-ZçğıöşüÇĞİÖŞÜ]/u', $newPassword) === 1;
            $hasDigit = preg_match('/\d/', $newPassword) === 1;
            if (!$hasLetter || !$hasDigit) {
                $errors['new_password'] = 'Yeni parola en az bir harf ve bir rakam içermelidir.';
            } elseif ($newPassword === $currentPassword) {
                $errors['new_password'] = 'Yeni parola mevcut parolanızdan farklı olmalıdır.';
            }
        }

        if (!isset($errors['new_password_confirm']) && $newPassword !== $confirmPassword) {
            $errors['new_password_confirm'] = 'Yeni parola tekrarı eşleşmiyor.';
        }

        if ($errors !== []) {
            set_form_errors($errors);
            flash('danger', (string) reset($errors));
            redirect('account.php?tab=security#guvenlik');
        }

        $keepSessionId = isset($_SESSION['session_record_id']) ? (int) $_SESSION['session_record_id'] : null;
        auth_change_password($user['id'], $newPassword, $keepSessionId);

        flash('success', 'Parolanız güncellendi ve diğer cihazlardaki oturumlar kapatıldı.');
        redirect('account.php?tab=security');
    }

    if ($formAction === 'revoke_sessions') {
        $keepSessionId = isset($_SESSION['session_record_id']) ? (int) $_SESSION['session_record_id'] : null;
        $revoked = auth_revoke_other_sessions($user['id'], $keepSessionId);

        flash(
            'info',
            $revoked > 0
                ? sprintf('%d diğer oturum kapatıldı.', $revoked)
                : 'Kapatılacak başka aktif oturum bulunamadı.'
        );
        redirect('account.php?tab=security');
    }

    flash('danger', 'Geçersiz form işlemi.');
    redirect('account.php?tab=' . $tab);
}

$themes = [
    'light' => ['Açık', ''],
    'dark' => ['Koyu', 'is-dark'],
    'system' => ['Sistem', ''],
];
$notifications = [
    'notify_request_status' => ['Salon talebi durum değişiklikleri', $user['notify_request_status']],
    'notify_event_reminder' => ['Yaklaşan etkinlik hatırlatmaları', $user['notify_event_reminder']],
    'notify_report_reminder' => ['Etkinlik sonrası rapor hatırlatmaları', $user['notify_report_reminder']],
];
$activeSessionCount = auth_active_session_count($user['id']);
$hasPasswordError = form_error('current_password') !== null
    || form_error('new_password') !== null
    || form_error('new_password_confirm') !== null;
$passwordCollapseOpen = $tab === 'security' || $user['force_password_change'] || $hasPasswordError;

layout_start('app', ['title' => 'Hesap ve ayarlar', 'role' => $user['role'], 'nav' => 'account']);
?>

<form id="preferences-form" method="post" action="<?= e(url('account.php?tab=' . $tab)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="save_preferences">
</form>

<?php component('page-header', [
    'title' => 'Hesap ve ayarlar',
    'subtitle' => 'Kurumsal profilinizi inceleyin; güvenlik ve görünüm tercihlerinizi yönetin.',
    'actions' => '<button type="submit" form="preferences-form" class="btn ms-btn ms-btn-primary">' . icon('save') . ' Değişiklikleri kaydet</button>',
]); ?>

<?php component('tabs', [
    'active' => $activeTabIndex,
    'items' => [
        ['label' => 'Genel ayarlar', 'url' => 'account.php?tab=general'],
        ['label' => 'Güvenlik', 'url' => 'account.php?tab=security#guvenlik'],
        ['label' => 'Bildirim tercihleri', 'url' => 'account.php?tab=notifications#bildirimler'],
    ],
]); ?>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Hesap bilgileri</h2>
                    <div class="d-flex align-items-center gap-5 pb-6 mb-6 border-bottom">
                        <span class="ms-avatar ms-avatar-lg"><?= e(initials($user['name'])) ?></span>
                        <div class="flex-grow-1">
                            <div class="fs-3"><?= e($user['name']) ?></div>
                            <div class="ms-fs-12 ms-text-muted mt-1"><?= e($user['unit']) ?></div>
                        </div>
                        <?php component('status-badge', ['label' => $user['status'] === 'active' ? 'Aktif hesap' : 'Pasif hesap', 'variant' => $user['status'] === 'active' ? 'info' : 'muted']); ?>
                    </div>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Ad soyad', 'name' => 'name', 'value' => $user['name'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Kullanıcı adı', 'name' => 'username', 'value' => $user['username'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                        <div class="col-12"><?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'email', 'value' => $user['email'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Birim', 'name' => 'unit', 'value' => $user['unit'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Rol', 'name' => 'role', 'value' => $user['role_label'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                    </div>
                    <p class="ms-form-hint mt-5 mb-0">Hesap, birim ve rol değişiklikleri için kurum yöneticinizle iletişime geçin.</p>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Görünüm ve tema', 'subtitle' => 'Tercihiniz tüm MAYSİ modüllerinde uygulanır.']); ?>
                    <div class="row g-4">
                        <?php foreach ($themes as $value => [$label, $modifier]): ?>
                            <div class="col-md-4">
                                <label class="ms-theme-option">
                                    <span class="ms-theme-preview <?= $modifier ?>">
                                        <span class="is-side"></span>
                                        <span class="is-main"><i></i><i></i><i></i><i></i></span>
                                    </span>
                                    <span class="ms-theme-caption">
                                        <input type="radio" form="preferences-form" name="theme" value="<?= e($value) ?>" class="form-check-input ms-check rounded-circle m-0"<?= $user['theme'] === $value ? ' checked' : '' ?>>
                                        <?= e($label) ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="ms-form-hint mt-6 mb-0">Koyu tema örneği aynı gezinme, kart ve teal vurgu dilini korur. Sistem seçeneği cihaz tercihini izler.</p>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Dil ve bölge']); ?>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Arayüz dili', 'name' => 'locale', 'type' => 'select', 'form' => 'preferences-form', 'value' => $user['locale'], 'options' => ['tr' => 'Türkçe', 'en' => 'English']]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Saat dilimi', 'name' => 'timezone', 'type' => 'select', 'form' => 'preferences-form', 'value' => $user['timezone'], 'options' => ['Europe/Istanbul' => 'Türkiye (UTC+3)', 'UTC' => 'UTC']]); ?></div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="ms-stack gap-5">
            <section id="guvenlik" class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Güvenlik</h2>
                    <?php if ($user['force_password_change']): ?>
                        <div class="mb-5">
                            <?php component('alert', ['variant' => 'warning', 'icon' => 'key-round', 'text' => 'İlk girişiniz nedeniyle lütfen geçici parolanızı güncelleyin.']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex align-items-center gap-3 ms-fs-12 fw-semibold mb-6">
                        <span class="ms-text-accent"><?= icon('shield-check') ?></span> Kurumsal hesabınız güvende
                    </div>
                    <div class="ms-info-label">Son parola değişikliği</div>
                    <div class="ms-info-value mb-5"><?= e(format_tr_date($user['password_changed_at'])) ?></div>

                    <button type="button"
                            class="btn ms-btn ms-btn-outline"
                            data-bs-toggle="collapse"
                            data-bs-target="#ms-password-collapse"
                            aria-expanded="<?= $passwordCollapseOpen ? 'true' : 'false' ?>"
                            aria-controls="ms-password-collapse">
                        <?= icon('key-round') ?> Parolayı değiştir
                    </button>

                    <div id="ms-password-collapse" class="collapse<?= $passwordCollapseOpen ? ' show' : '' ?> mt-5">
                        <form method="post" action="<?= e(url('account.php?tab=security')) ?>" class="d-flex flex-column gap-4 pt-5 border-top">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="change_password">
                            <?php component('field', [
                                'label' => 'Mevcut parola',
                                'name' => 'current_password',
                                'type' => 'password',
                                'icon' => 'eye-off',
                                'iconAction' => 'toggle-password',
                                'required' => true,
                            ]); ?>
                            <?php component('field', [
                                'label' => 'Yeni parola',
                                'name' => 'new_password',
                                'type' => 'password',
                                'placeholder' => 'En az 8 karakter (harf ve rakam)',
                                'icon' => 'eye-off',
                                'iconAction' => 'toggle-password',
                                'required' => true,
                            ]); ?>
                            <?php component('field', [
                                'label' => 'Yeni parola (tekrar)',
                                'name' => 'new_password_confirm',
                                'type' => 'password',
                                'icon' => 'eye-off',
                                'iconAction' => 'toggle-password',
                                'required' => true,
                            ]); ?>
                            <div>
                                <button type="submit" class="btn ms-btn ms-btn-primary btn-sm">
                                    <?= icon('save') ?> Parolayı güncelle
                                </button>
                            </div>
                        </form>
                    </div>

                    <hr class="ms-divider my-6">
                    <div class="ms-info-label">Son başarılı oturum</div>
                    <div class="ms-info-value mb-4"><?= e(format_tr_date($user['last_login_at'], true)) ?></div>
                    <div class="ms-fs-11 ms-text-muted mb-5">
                        <?= e(device_summary($user['last_login_agent'])) ?> • <?= (int) $activeSessionCount ?> aktif oturum
                    </div>

                    <form method="post" action="<?= e(url('account.php?tab=security')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="revoke_sessions">
                        <button type="submit" class="btn ms-btn ms-btn-outline"><?= icon('log-out') ?> Diğer oturumları kapat</button>
                    </form>
                </div>
            </section>

            <section id="bildirimler" class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Bildirim tercihleri</h2>
                    <div class="d-flex flex-column gap-5 mb-6">
                        <?php foreach ($notifications as $fieldName => [$label, $checked]): ?>
                            <label class="ms-check-label">
                                <input type="checkbox" form="preferences-form" class="form-check-input ms-check" name="<?= e($fieldName) ?>" value="1"<?= $checked ? ' checked' : '' ?>> <?= e($label) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="ms-form-hint mb-0">Bildirimler uygulama içinde gösterilir.</p>
                </div>
            </section>

            <?php component('alert', ['icon' => 'shield-check', 'text' => auth_role_description($user['role'])]); ?>
        </div>
    </div>
</div>

<?php layout_end(); ?>
