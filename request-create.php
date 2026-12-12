<?php

/**
 * Etkinlik salon talep formu (talep adımı 3).
 * Backend: form POST ile kaydedilir; "draft" ve "submit" butonları aynı formu farklı action değeriyle gönderir.
 */
require __DIR__ . '/includes/init.php';

$user = current_user('user');
$halls = array_column(data('halls'), null, 'id');
$hall = $halls[(int) ($_GET['salon'] ?? 1)] ?? reset($halls);

$units = ['Mühendislik Fakültesi' => 'Mühendislik Fakültesi', 'Fen-Edebiyat Fakültesi' => 'Fen-Edebiyat Fakültesi', 'SKS Daire Başkanlığı' => 'SKS Daire Başkanlığı'];
$eventTypes = ['panel' => 'Panel / Söyleşi', 'seminar' => 'Seminer', 'conference' => 'Konferans', 'workshop' => 'Atölye', 'meeting' => 'Toplantı'];
$equipment = [
    'projection' => ['Projeksiyon / sunum ekranı', true],
    'microphone' => ['Kablosuz mikrofon (2 adet)', true],
    'sound' => ['Ses sistemi', true],
    'recording' => ['Kayıt / canlı yayın', false],
];

layout_start('app', ['title' => 'Etkinlik salon talep formu', 'role' => 'user', 'nav' => 'halls', 'breadcrumb' => ['Çalışma alanı', 'Konferans salonları']]);
?>

<?php component('page-header', [
    'title' => 'Etkinlik salon talep formu',
    'subtitle' => 'Etkinlik bilgilerini tamamlayın ve başvurunuzu SKS değerlendirmesine gönderin.',
    'actions' => '<span class="ms-fs-11 fw-semibold">• Yeni talep • Taslak</span>',
]); ?>

<?php component('stepper', ['current' => 3]); ?>

<form method="post" action="#" enctype="multipart/form-data" class="row g-6">
    <input type="hidden" name="hall_id" value="<?= (int) $hall['id'] ?>">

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
                    <?php component('card-header', ['title' => 'Etkinlik bilgileri']); ?>
                    <div class="row g-5">
                        <div class="col-12"><?php component('field', ['label' => 'Etkinlik adı', 'name' => 'title', 'value' => 'Bilim ve Toplum Buluşması', 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Etkinlik türü', 'name' => 'type', 'type' => 'select', 'options' => $eventTypes, 'value' => 'panel', 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Beklenen katılımcı sayısı', 'name' => 'attendees', 'type' => 'number', 'value' => '180', 'icon' => 'users', 'required' => true]); ?></div>
                        <div class="col-12"><?php component('field', ['label' => 'Etkinliğin amacı ve kapsamı', 'name' => 'description', 'type' => 'textarea', 'required' => true, 'value' => 'Bilimsel araştırmaların toplumsal etkisini öğrenciler ve akademisyenlerle ele almak; disiplinler arası bilgi paylaşımını ve üniversite–toplum etkileşimini güçlendirmek.']); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Sorumlu ve iletişim']); ?>
                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Etkinlik sorumlusu', 'name' => 'contact_name', 'value' => $user['name'], 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Sorumlu birim', 'name' => 'contact_unit', 'type' => 'select', 'options' => $units, 'value' => $user['unit'], 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'contact_email', 'type' => 'email', 'value' => 'ayse.yilmaz@kurum.example', 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Telefon / dahili', 'name' => 'contact_phone', 'value' => 'Dahili 1234 (örnek)', 'required' => true]); ?></div>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Teknik ihtiyaçlar ve ek belgeler']); ?>
                    <div class="row g-4 mb-6">
                        <?php foreach ($equipment as $key => [$label, $checked]): ?>
                            <div class="col-md-6">
                                <label class="ms-check-label">
                                    <input type="checkbox" class="form-check-input ms-check" name="equipment[]" value="<?= e($key) ?>"<?= $checked ? ' checked' : '' ?>>
                                    <?= e($label) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-5"><?php component('field', ['label' => 'Diğer ihtiyaçlar ve açıklamalar', 'name' => 'notes', 'value' => 'Sunum için HDMI bağlantısı ve konuşmacılar için sahnede 3 sandalye talep ediyoruz.']); ?></div>

                    <?php component('dropzone', ['title' => 'Etkinlik programı veya izin belgesi ekleyin', 'name' => 'attachments[]']); ?>

                    <div class="mt-5">
                        <?php component('file-item', [
                            'name' => 'Bilim_ve_Toplum_Program.pdf',
                            'meta' => '',
                            'boxed' => false,
                            'action' => '<span class="ms-fs-10 ms-text-muted me-3">248 KB</span><button type="button" class="ms-header-icon" aria-label="Kaldır">' . icon('x', 'ms-icon-sm') . '</button>',
                        ]); ?>
                    </div>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <label class="ms-check-label mb-6">
                        <input type="checkbox" class="form-check-input ms-check" name="terms" checked required>
                        Salon kullanım koşullarını okudum; bilgilerin doğruluğunu ve etkinlik sonrası raporu tamamlamayı kabul ediyorum.
                    </label>

                    <?php component('alert', ['text' => 'Gönderilen başvuru SKS onayından sonra kesinleşir. Karar ve güncellemeleri "Taleplerim" ekranından takip edebilirsiniz.']); ?>

                    <div class="d-flex justify-content-between gap-4 mt-6">
                        <button type="submit" name="action" value="draft" class="btn ms-btn ms-btn-outline"><?= icon('save') ?> Taslak kaydet</button>
                        <button type="submit" name="action" value="submit" class="btn ms-btn ms-btn-primary"><?= icon('send') ?> SKS onayına gönder</button>
                    </div>
                </div>
            </section>

            <p class="ms-fs-10 ms-text-muted mb-0">Örnek alanlar • Kurumun SKS formuna göre uyarlanacaktır</p>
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
                        <div><div class="ms-info-label ms-fs-10">Tarih</div><div class="ms-info-value ms-fs-12">12 Kasım 2026, Perşembe</div></div>
                        <div><div class="ms-info-label ms-fs-10">Saat / Süre</div><div class="ms-info-value ms-fs-12">14.00 – 16.00 / 2 saat</div></div>
                    </div>
                    <?php component('status-badge', ['label' => 'Seçilen aralık müsait', 'variant' => 'info']); ?>
                    <div class="mt-5">
                        <a href="<?= e(url('hall-calendar.php?salon=' . $hall['id'])) ?>" class="btn ms-btn ms-btn-sm ms-btn-outline"><?= icon('calendar-days') ?> Tarih ve saati değiştir</a>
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
