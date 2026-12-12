<?php

/** Hesap talebi ve iletişim ekranı (açık kayıt yoktur, yönlendirme yapar). */
require __DIR__ . '/includes/init.php';

$channels = [
    ['icon' => 'mail', 'title' => 'Kurumsal e-posta', 'text' => 'Kurumunuzun Bilgi İşlem destek adresine hesap talebinizi iletin.'],
    ['icon' => 'phone', 'title' => 'Telefon / dahili hat', 'text' => 'Kurum içi rehberden MAYSİ yetkilisinin dahili hattına ulaşın.'],
    ['icon' => 'building-2', 'title' => 'Birim sorumlusu', 'text' => 'Birim sekreterliğiniz veya SKS yetkilisi üzerinden talep oluşturun.'],
];

layout_start('auth', ['title' => 'Hesap talebi', 'aside' => 'request', 'muted' => true]);
?>
<div class="ms-auth-panel ms-auth-panel-wide">
    <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-3 ms-fs-12 ms-text-muted">
        <?= icon('arrow-left', 'ms-icon-sm') ?> Oturum açmaya dön
    </a>

    <div class="pt-20">
        <div class="ms-fs-10 ms-text-accent text-uppercase">Hesap talebi</div>
        <h2 class="ms-auth-heading mt-4 mb-4">Kurum yöneticinize ulaşın</h2>
        <p class="ms-auth-lead ms-fs-13 mb-10">Bu sayfa otomatik kayıt oluşturmaz. Aşağıdaki seçeneklerle hesap açılışı için destek alabilirsiniz.</p>

        <div class="mb-8">
            <?php component('alert', ['text' => 'Hesabınız, yetkili yönetici tarafından manuel olarak oluşturulur. Kendi rolünüzü seçerek kayıt olamazsınız.']); ?>
        </div>

        <div class="card ms-card mb-8">
            <div class="card-body">
                <?php component('card-header', ['title' => 'Kurumsal iletişim kanalları', 'subtitle' => 'Örnek yönlendirmeler • Kurumunuz tarafından güncellenecektir']); ?>
                <div class="d-flex flex-column gap-6">
                    <?php foreach ($channels as $channel): ?>
                        <a href="#" class="d-flex align-items-start gap-5">
                            <span class="ms-icon-box ms-icon-box-sm"><?= icon($channel['icon']) ?></span>
                            <span class="flex-grow-1">
                                <span class="d-block ms-fs-13 fw-semibold"><?= e($channel['title']) ?></span>
                                <span class="d-block ms-fs-11 ms-text-muted mt-1"><?= e($channel['text']) ?></span>
                            </span>
                            <span class="ms-text-muted"><?= icon('arrow-up-right', 'ms-icon-sm') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card ms-card mb-8">
            <div class="card-body">
                <h3 class="ms-card-title mb-6">Talebinizde hangi bilgiler bulunmalı?</h3>
                <p class="ms-fs-12 ms-text-muted mb-0">Adınız ve soyadınız, kurumsal e-postanız, bağlı olduğunuz birim ve erişim ihtiyacınız. Parolanızı hiçbir iletişim kanalında paylaşmayın.</p>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between gap-4">
            <span class="ms-fs-10 ms-text-muted">Örnek iletişim metnidir; gerçek adres veya numara içermez.</span>
            <a href="<?= e(url('index.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Girişe dön</a>
        </div>
    </div>
</div>
<?php layout_end(); ?>
