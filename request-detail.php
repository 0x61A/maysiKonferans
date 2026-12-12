<?php

/** Tamamlanan talep detayı ve etkinlik sonrası rapor. */
require __DIR__ . '/includes/init.php';

$timeline = [
    ['icon' => 'circle-check', 'title' => 'Talep oluşturuldu', 'date' => '18 Ekim 2026 • 09.20', 'note' => 'Ayşe Yılmaz'],
    ['icon' => 'circle-check', 'title' => 'SKS onayı verildi', 'date' => '19 Ekim 2026 • 14.15', 'note' => 'Selin Demir'],
    ['icon' => 'circle-check', 'title' => 'Etkinlik tamamlandı', 'date' => '22 Ekim 2026 • 12.00', 'note' => 'Salon kullanımı sona erdi'],
    ['icon' => 'file-pen-line', 'title' => 'Etkinlik raporu bekleniyor', 'date' => 'Sonraki adım', 'note' => 'Rapor henüz gönderilmedi', 'waiting' => true],
];

layout_start('app', ['title' => 'Akademik Uyum Semineri', 'role' => 'user', 'nav' => 'requests', 'breadcrumb' => ['Çalışma alanı', 'Taleplerim']]);
?>

<?php ob_start(); ?>
<?php component('status-badge', ['status' => 'completed']); ?>
<a href="<?= e(url('requests.php')) ?>" class="btn ms-btn ms-btn-outline"><?= icon('arrow-left') ?> Taleplerime dön</a>
<?php $headerActions = ob_get_clean(); ?>

<?php component('page-header', [
    'title' => 'Akademik Uyum Semineri',
    'subtitle' => 'MAY-2026-0108 • Talep detayı ve etkinlik sonrası değerlendirme',
    'actions' => $headerActions,
]); ?>

<?php component('tabs', ['items' => [['label' => 'Etkinlik ve rapor'], ['label' => 'Başvuru belgeleri'], ['label' => 'İşlem geçmişi']]]); ?>

<div class="mb-6">
    <?php component('alert', ['icon' => 'calendar-check', 'text' => 'Etkinlik 22 Ekim 2026 tarihinde tamamlandı. Etkinlik sonrası raporunuzu artık doldurabilirsiniz.']); ?>
</div>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Etkinlik bilgileri', 'action' => '<span class="ms-badge ms-badge-muted">Geçmiş etkinlik</span>']); ?>
                    <div class="row g-5 pb-5 border-bottom">
                        <div class="col-md-6"><div class="ms-info-label">Salon / Kampüs</div><div class="ms-info-value">Merkez Konferans Salonu / Merkez Kampüs</div></div>
                        <div class="col-md-6"><div class="ms-info-label">Tarih ve saat</div><div class="ms-info-value">22 Ekim 2026 • 10.00 – 12.00</div></div>
                        <div class="col-md-6"><div class="ms-info-label">Talep eden / Birim</div><div class="ms-info-value">Ayşe Yılmaz / Mühendislik Fakültesi</div></div>
                        <div class="col-md-6"><div class="ms-info-label">Etkinlik türü / Beklenen katılım</div><div class="ms-info-value">Seminer / 200 kişi</div></div>
                    </div>
                    <p class="ms-fs-12 ms-text-muted mt-5 mb-0">Yeni öğrencilerin akademik süreçlere, kampüs olanaklarına ve birim hizmetlerine uyumunu destekleyen bilgilendirme semineri.</p>
                </div>
            </section>

            <form method="post" action="#" enctype="multipart/form-data" class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Etkinlik sonrası rapor',
                        'subtitle' => 'Gerçekleşen bilgileri ve değerlendirmenizi kaydedin.',
                        'action' => '<span class="ms-badge ms-badge-warning">Rapor taslak</span>',
                    ]); ?>

                    <div class="row g-5">
                        <div class="col-md-6"><?php component('field', ['label' => 'Gerçekleşen katılımcı sayısı', 'name' => 'actual_attendees', 'type' => 'number', 'value' => '164', 'icon' => 'users', 'required' => true]); ?></div>
                        <div class="col-md-6"><?php component('field', ['label' => 'Gerçekleşen süre', 'name' => 'actual_duration', 'value' => '2 saat', 'icon' => 'clock-3']); ?></div>
                        <div class="col-12"><?php component('field', ['label' => 'Etkinlik sonucu ve değerlendirme', 'name' => 'outcome', 'type' => 'textarea', 'required' => true, 'value' => 'Seminer 164 katılımcıyla planlanan saat aralığında gerçekleştirildi. Akademik danışmanlık, öğrenci hizmetleri ve kampüs olanakları hakkında bilgi verildi. Soru-cevap bölümünde öğrencilerin kayıt ve ders seçimi konularındaki soruları yanıtlandı.']); ?></div>
                        <div class="col-12"><?php component('field', ['label' => 'Teknik / organizasyonel geri bildirim', 'name' => 'feedback', 'type' => 'textarea', 'value' => 'Ses sistemi ve projeksiyon sorunsuz çalıştı. Sonraki etkinliklerde kayıt masası için ek yönlendirme levhaları önerilmektedir.']); ?></div>
                        <div class="col-12"><?php component('dropzone', ['title' => 'Katılım listesi, fotoğraf veya sonuç belgesi ekleyin', 'name' => 'report_files[]']); ?></div>
                        <div class="col-12">
                            <?php component('file-item', [
                                'name' => 'Uyum_Semineri_Katilim_Listesi.pdf',
                                'meta' => 'PDF • 420 KB • Yalnızca yetkili kişiler',
                                'action' => '<button type="button" class="btn p-0 ms-link">Kaldır</button>',
                            ]); ?>
                        </div>
                    </div>

                    <hr class="ms-divider my-6">
                    <p class="ms-fs-11 ms-text-muted">Katılımcı bilgileri içeren belgeleri kurumunuzun kişisel veri ve saklama kurallarına uygun yükleyin.</p>

                    <div class="d-flex justify-content-between gap-4">
                        <button type="submit" name="action" value="draft" class="btn ms-btn ms-btn-outline"><?= icon('save') ?> Taslak kaydet</button>
                        <button type="submit" name="action" value="submit" class="btn ms-btn ms-btn-primary"><?= icon('send') ?> Raporu gönder</button>
                    </div>
                </div>
            </form>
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
                    <h2 class="ms-card-title mb-6">Onay bilgisi</h2>
                    <div class="ms-info-label">Onaylayan</div>
                    <div class="ms-info-value mb-5">Selin Demir • SKS Personeli</div>
                    <p class="ms-fs-12 ms-text-muted mb-0">“Salon ve teknik donanım uygunluğu kontrol edilmiştir. Talep onaylanmıştır.”</p>
                </div>
            </section>

            <section class="card ms-card">
                <div class="card-body">
                    <h2 class="ms-card-title mb-6">Başvuru eki</h2>
                    <?php component('file-item', [
                        'name' => 'Uyum_Semineri_Program.pdf',
                        'meta' => 'PDF • 185 KB',
                        'action' => '<a href="#" class="ms-link">İndir</a>',
                    ]); ?>
                </div>
            </section>
        </div>
    </div>
</div>

<?php layout_end(); ?>
