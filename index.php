<?php

/**
 * Oturum açma ekranı.
 */
require __DIR__ . '/includes/init.php';

if (auth_check() && !is_post()) {
    $loggedUser = auth_user();
    if (!empty($loggedUser['force_password_change'])) {
        redirect('account.php?tab=security');
    }
    redirect(auth_home_url($loggedUser['role']));
}

if (is_post()) {
    require_csrf('index.php');

    $v = validate($_POST, [
        'username' => 'required|max_len:190',
        'password' => 'required|max_len:200',
    ], [
        'username' => 'Kullanıcı adı veya e-posta',
        'password' => 'Parola',
    ]);

    if (!$v['ok']) {
        set_old_input($_POST);
        set_form_errors($v['errors']);
        redirect('index.php');
    }

    $remember = !empty($_POST['remember']);
    $res = auth_login((string) $v['data']['username'], (string) ($_POST['password'] ?? ''), $remember);

    if (!$res['ok']) {
        set_old_input($_POST);
        flash('danger', (string) $res['error']);
        redirect('index.php');
    }

    $loggedUser = $res['user'];
    if (!empty($loggedUser['force_password_change'])) {
        flash('warning', 'İlk girişiniz nedeniyle lütfen yeni bir parola belirleyin.');
        redirect('account.php?tab=security');
    }

    redirect(auth_pull_intended_url(auth_home_url($loggedUser['role'])));
}

layout_start('auth', ['title' => 'Oturum açma', 'aside' => 'login']);
?>
<div class="ms-auth-panel">
    <div class="d-flex align-items-center justify-content-between ms-fs-11 ms-text-muted">
        <span>Türkçe</span>
        <button type="button" class="ms-header-icon" data-ms-theme-cycle aria-label="Temayı değiştir"><?= icon('sun') ?></button>
    </div>

    <div class="my-auto py-10">
        <span class="ms-icon-box"><?= icon('log-in') ?></span>
        <h2 class="ms-auth-heading"><?= e(config('name')) ?>’ye hoş geldiniz</h2>
        <p class="ms-auth-lead mb-8">Devam etmek için kurumsal hesabınızla oturum açın.</p>

        <?php component('flash-messages'); ?>

        <form method="post" action="<?= e(url('index.php')) ?>" class="d-flex flex-column gap-6" novalidate>
            <?= csrf_field() ?>

            <?php component('field', [
                'label' => 'Kullanıcı adı veya kurumsal e-posta',
                'name' => 'username',
                'value' => (string) old('username'),
                'placeholder' => 'Kullanıcı adınızı girin',
                'icon' => 'user-round',
            ]); ?>

            <?php component('field', [
                'label' => 'Parola',
                'name' => 'password',
                'type' => 'password',
                'placeholder' => 'Parolanızı girin',
                'icon' => 'eye-off',
                'iconAction' => 'toggle-password',
            ]); ?>

            <div class="d-flex align-items-center justify-content-between">
                <label class="ms-check-label">
                    <input type="checkbox" class="form-check-input ms-check" name="remember" value="1"> Beni hatırla
                </label>
                <a href="<?= e(url('account-request.php')) ?>" class="ms-link">Parolamı unuttum</a>
            </div>

            <button type="submit" class="btn ms-btn ms-btn-primary ms-btn-block mt-2">
                Oturum aç <?= icon('arrow-right') ?>
            </button>
        </form>

        <hr class="ms-divider my-8">

        <div class="text-center">
            <p class="ms-fs-13 ms-text-muted mb-4">Henüz bir hesabınız yok mu?</p>
            <a href="<?= e(url('account-request.php')) ?>" class="btn ms-btn ms-btn-outline">
                <?= icon('user-plus') ?> Yeni hesap oluştur
            </a>
            <p class="ms-fs-11 ms-text-muted mt-4 mb-0">Hesaplar yalnızca kurum yöneticisi tarafından açılır. Açık kayıt bulunmamaktadır.</p>
        </div>
    </div>

    <div class="ms-auth-legal">
        <span>© <?= date('Y') ?> <?= e(config('name')) ?></span>
        <span><a href="#">Gizlilik ve KVKK</a> · <a href="#">Yardım</a></span>
    </div>
</div>
<?php layout_end(); ?>
