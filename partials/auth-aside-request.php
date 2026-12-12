<?php
$steps = [
    ['Yöneticinizle iletişime geçin', 'Kurumsal iletişim kanallarını kullanın.'],
    ['Bilgileriniz doğrulansın', 'Birim ve rolünüz yönetici tarafından belirlenir.'],
    ['Giriş bilgilerinizi alın', 'İlk oturumunuzda parolanızı güncelleyin.'],
];
?>
<aside class="ms-auth-aside is-narrow">
    <?php component('brand'); ?>

    <div>
        <h1 class="ms-auth-title">Kurumsal hesabınıza birlikte başlayalım.</h1>
        <p class="ms-auth-text ms-fs-13 mb-6" style="color: var(--ms-on-brand-muted)">
            <?= e(config('name')) ?> erişiminiz, görev yaptığınız birim ve yetkiniz doğrultusunda kurum yöneticiniz tarafından tanımlanır.
        </p>
        <div class="ms-auth-accent-line mb-10"></div>
        <ol class="ms-auth-steps">
            <?php foreach ($steps as $i => [$title, $text]): ?>
                <li>
                    <span class="ms-auth-step-no"><?= sprintf('%02d', $i + 1) ?></span>
                    <div>
                        <div class="ms-auth-step-title"><?= e($title) ?></div>
                        <div class="ms-auth-step-text"><?= e($text) ?></div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="ms-auth-footnote" style="color: var(--ms-on-brand-muted)"><?= e(config('full_name')) ?></div>
</aside>
