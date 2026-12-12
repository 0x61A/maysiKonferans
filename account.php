<?php

/** Hesap ve ayarlar. Kurumsal alanlar salt okunurdur; yalnızca tercih alanları kaydedilir. */
require __DIR__ . '/includes/init.php';

$role = $_GET['rol'] ?? 'user';
$user = current_user(array_key_exists($role, data('demo-users')) ? $role : 'user');
$username = 'ayse.yilmaz';

$themes = [
    'light' => ['Açık', ''],
    'dark' => ['Koyu', 'is-dark'],
    'system' => ['Sistem', ''],
];
$notifications = ['Salon talebi durum değişiklikleri', 'Yaklaşan etkinlik hatırlatmaları', 'Etkinlik sonrası rapor hatırlatmaları'];

layout_start('app', ['title' => 'Hesap ve ayarlar', 'role' => $user['role'], 'nav' => 'account']);
?>

<form method="post" action="#">
    <?php component('page-header', [
        'title' => 'Hesap ve ayarlar',
        'subtitle' => 'Kurumsal profilinizi inceleyin; güvenlik ve görünüm tercihlerinizi yönetin.',
        'actions' => '<button type="submit" class="btn ms-btn ms-btn-primary">' . icon('save') . ' Değişiklikleri kaydet</button>',
    ]); ?>

    <?php component('tabs', ['items' => [['label' => 'Genel ayarlar'], ['label' => 'Güvenlik'], ['label' => 'Bildirim tercihleri']]]); ?>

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
                            <span class="ms-badge ms-badge-info">Aktif hesap</span>
                        </div>
                        <div class="row g-5">
                            <div class="col-md-6"><?php component('field', ['label' => 'Ad soyad', 'name' => 'name', 'value' => $user['name'], 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                            <div class="col-md-6"><?php component('field', ['label' => 'Kullanıcı adı', 'name' => 'username', 'value' => $username, 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
                            <div class="col-12"><?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'email', 'value' => $username . '@kurum.example', 'icon' => 'lock-keyhole', 'readonly' => true]); ?></div>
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
                                            <input type="radio" name="theme" value="<?= e($value) ?>" class="form-check-input ms-check rounded-circle m-0"<?= $value === 'light' ? ' checked' : '' ?>>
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
                            <div class="col-md-6"><?php component('field', ['label' => 'Arayüz dili', 'name' => 'locale', 'type' => 'select', 'options' => ['tr' => 'Türkçe', 'en' => 'English']]); ?></div>
                            <div class="col-md-6"><?php component('field', ['label' => 'Saat dilimi', 'name' => 'timezone', 'type' => 'select', 'options' => ['Europe/Istanbul' => 'Türkiye (UTC+3)']]); ?></div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ms-stack gap-5">
                <section class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-6">Güvenlik</h2>
                        <div class="d-flex align-items-center gap-3 ms-fs-12 fw-semibold mb-6">
                            <span class="ms-text-accent"><?= icon('shield-check') ?></span> Kurumsal hesabınız güvende
                        </div>
                        <div class="ms-info-label">Son parola değişikliği</div>
                        <div class="ms-info-value mb-5">15 Eylül 2026</div>
                        <a href="#" class="btn ms-btn ms-btn-outline"><?= icon('key-round') ?> Parolayı değiştir</a>
                        <hr class="ms-divider my-6">
                        <div class="ms-info-label">Son başarılı oturum</div>
                        <div class="ms-info-value mb-4">2 Kasım 2026 • 09.12</div>
                        <div class="ms-fs-11 ms-text-muted mb-5">Chrome / Windows • Bu cihaz</div>
                        <a href="#" class="btn ms-btn ms-btn-outline"><?= icon('log-out') ?> Diğer oturumları kapat</a>
                    </div>
                </section>

                <section class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-6">Bildirim tercihleri</h2>
                        <div class="d-flex flex-column gap-5 mb-6">
                            <?php foreach ($notifications as $i => $label): ?>
                                <label class="ms-check-label">
                                    <input type="checkbox" class="form-check-input ms-check" name="notifications[]" value="<?= $i ?>" checked> <?= e($label) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="ms-form-hint mb-0">Bildirimler uygulama içinde gösterilir.</p>
                    </div>
                </section>

                <?php component('alert', ['icon' => 'shield-check', 'text' => 'Bu hesap salon talebi oluşturabilir ve kendi taleplerini takip edebilir. Yönetim ve SKS onay yetkisi içermez.']); ?>
            </div>
        </div>
    </div>
</form>

<?php layout_end(); ?>
