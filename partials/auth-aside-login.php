<aside class="ms-auth-aside">
    <img src="<?= asset('media/auth/campus.jpg') ?>" alt="" class="ms-auth-aside-photo">
    <div class="ms-auth-aside-overlay"></div>

    <?php component('brand'); ?>

    <div>
        <h1 class="ms-auth-title">Üniversitenizin yönetimi, tek bir çalışma alanında.</h1>
        <p class="ms-auth-text">Salon taleplerinizi yönetin, kurumsal belgelerinize ulaşın ve süreçleri güvenle takip edin.</p>
        <div class="ms-auth-features">
            <span><?= icon('calendar-days') ?> Salon yönetimi</span>
            <span><?= icon('shield-check') ?> Güvenli erişim</span>
        </div>
    </div>

    <div class="ms-auth-footnote"><?= e(config('full_name')) ?></div>
</aside>
