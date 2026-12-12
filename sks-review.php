<?php

/**
 * SKS talep inceleme ekranı.
 * Backend: karar formu "approve" / "reject" action değeriyle gönderilir; ret için gerekçe zorunludur.
 */
require __DIR__ . '/includes/init.php';

$infoPairs = static function (array $pairs): void {
    echo '<div class="row g-5">';
    foreach ($pairs as [$label, $value]) {
        echo '<div class="col-md-6"><div class="ms-info-label">' . e($label) . '</div><div class="ms-info-value">' . e($value) . '</div></div>';
    }
    echo '</div>';
};

layout_start('app', ['title' => 'Talep inceleme', 'role' => 'sks', 'nav' => 'review']);
?>

<?php ob_start(); ?>
<?php component('status-badge', ['status' => 'pending']); ?>
<a href="<?= e(url('sks-dashboard.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Onay kuyruğu</a>
<?php $headerActions = ob_get_clean(); ?>

<?php component('page-header', [
    'title' => 'Salon talebini incele',
    'subtitle' => 'MAY-2026-0142 • 2 Kasım 2026, 09.42 tarihinde iletildi',
    'actions' => $headerActions,
]); ?>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Bilim ve Toplum Buluşması', 'subtitle' => 'Panel / Söyleşi • Mühendislik Fakültesi']); ?>
                    <?php $infoPairs([
                        ['Talep edilen salon', 'Merkez Konferans Salonu'],
                        ['Kampüs', 'Merkez Kampüs'],
                        ['Tarih / Saat', '12 Kasım 2026 • 14.00 – 16.00'],
                        ['Beklenen katılımcı', '180 kişi / 320 kişi kapasite'],
                    ]); ?>
                    <hr class="ms-divider my-6">
                    <div class="ms-info-label">Etkinliğin amacı ve kapsamı</div>
                    <div class="ms-info-value">Bilimsel araştırmaların toplumsal etkisini öğrenciler ve akademisyenlerle ele almak; disiplinler arası bilgi paylaşımını ve üniversite–toplum etkileşimini güçlendirmek.</div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Talep eden ve sorumlu']); ?>
                    <?php $infoPairs([
                        ['Talep eden', 'Ayşe Yılmaz'],
                        ['Birim', 'Mühendislik Fakültesi'],
                        ['Etkinlik sorumlusu', 'Ayşe Yılmaz'],
                        ['Telefon / Dahili', 'Dahili 1234 (örnek)'],
                        ['Kurumsal e-posta', 'ayse.yilmaz@kurum.example'],
                    ]); ?>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Teknik ihtiyaçlar ve belgeler']); ?>
                    <div class="d-flex flex-wrap gap-3 mb-6">
                        <?php foreach (['Projeksiyon', 'Ses sistemi', '2 kablosuz mikrofon'] as $need): ?>
                            <span class="ms-badge ms-badge-muted"><?= e($need) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="ms-info-label">Ek açıklama</div>
                    <div class="ms-info-value pb-6 border-bottom">Sunum için HDMI bağlantısı ve konuşmacılar için sahnede 3 sandalye talep ediyoruz.</div>
                    <div class="py-5">
                        <?php component('file-item', [
                            'name' => 'Bilim_ve_Toplum_Program.pdf',
                            'meta' => 'PDF • 248 KB • Başvuru eki',
                            'action' => '<a href="#" class="ms-link">Görüntüle</a>',
                        ]); ?>
                    </div>
                    <div class="d-flex align-items-center gap-3 ms-fs-11 ms-text-muted">
                        <span class="ms-text-accent"><?= icon('circle-check', 'ms-icon-sm') ?></span> Başvuru sahibi salon kullanım koşullarını kabul etti.
                    </div>
                </div>
            </section>

            <form method="post" action="#" class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Karar ve değerlendirme', 'subtitle' => 'Kararınız başvuru sahibine bildirilir ve denetim kaydına işlenir.']); ?>
                    <div class="mb-5">
                        <?php component('field', ['label' => 'Karar notu / Reddetme gerekçesi', 'name' => 'decision_note', 'type' => 'textarea', 'placeholder' => 'Kararınıza ilişkin açıklamayı yazın…']); ?>
                    </div>
                    <?php component('alert', ['variant' => 'warning', 'text' => 'Reddetme işleminde gerekçe zorunludur. İstenen değişikliği veya ret nedenini açıkça belirtin.']); ?>
                    <div class="d-flex justify-content-between gap-4 mt-6">
                        <button type="submit" name="action" value="reject" class="btn ms-btn ms-btn-danger"><?= icon('x') ?> Talebi reddet</button>
                        <button type="submit" name="action" value="approve" class="btn ms-btn ms-btn-primary"><?= icon('check') ?> Talebi onayla</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Salon uygunluğu</h2>
                    <?php component('status-badge', ['label' => 'Çakışma bulunamadı', 'variant' => 'info']); ?>
                    <p class="ms-fs-11 ms-text-muted my-5 pb-5 border-bottom">12 Kasım 2026 • 14.00–16.00 aralığı, bu başvuru dışındaki kayıtlarla karşılaştırıldı.</p>
                    <ul class="list-unstyled d-flex flex-column gap-4 ms-fs-11 mb-6">
                        <li class="d-flex gap-3"><span class="ms-text-accent"><?= icon('calendar-check', 'ms-icon-sm') ?></span> Zaman aralığı uygun</li>
                        <li class="d-flex gap-3"><span class="ms-text-accent"><?= icon('users', 'ms-icon-sm') ?></span> 180 / 320 kişi • Kapasite uygun</li>
                        <li class="d-flex gap-3"><span class="ms-text-accent"><?= icon('projector', 'ms-icon-sm') ?></span> Talep edilen donanım mevcut</li>
                    </ul>
                    <a href="<?= e(url('hall-calendar.php')) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline"><?= icon('calendar-days') ?> Salon takvimini aç</a>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">Aynı gün salon programı</h2>
                    <div class="pb-5 border-bottom">
                        <div class="ms-info-label ms-fs-10">09.00 – 11.00 / Onaylı</div>
                        <div class="ms-info-value ms-fs-12">Akademik Kurul</div>
                    </div>
                    <div class="pt-5">
                        <div class="ms-info-label ms-fs-10">14.00 – 16.00 / Bu başvuru</div>
                        <div class="ms-info-value ms-fs-12">Bilim ve Toplum Buluşması</div>
                    </div>
                    <p class="ms-fs-10 ms-text-accent mt-5 mb-0">Etkinlikler arasında 3 saat boşluk var.</p>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-5">İşlem bilgisi</h2>
                    <div class="ms-info-label">Başvuru kimliği</div>
                    <div class="ms-info-value mb-5">MAY-2026-0142</div>
                    <div class="ms-info-label">İnceleyen</div>
                    <div class="ms-info-value mb-5">Selin Demir • SKS Personeli</div>
                    <p class="ms-fs-10 ms-text-muted mb-0">Onay verilmeden önce salon uygunluğu yeniden kontrol edilir. Onay sonrasında talep takvimde kesinleşir.</p>
                </div>
            </section>
        </div>
    </div>
</div>

<?php layout_end(); ?>
