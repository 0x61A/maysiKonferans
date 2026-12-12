<?php

/** Yapay zekâ destekli dosya ve doküman paylaşımı. */
require __DIR__ . '/includes/init.php';

$documents = data('documents');
$folders = data('folders');
$accessLabels = ['all' => ['Tüm personel', 'info'], 'unit' => ['Birim içi', 'muted']];
$summary = [
    ['title' => 'Başvuru hazırlığı', 'text' => 'Salon, tarih, etkinlik kapsamı ve sorumlu bilgileri başvurudan önce netleştirilir. [1]'],
    ['title' => 'Teknik koordinasyon', 'text' => 'Donanım ihtiyaçları başvuruda belirtilir; SKS uygunluk kontrolünü yürütür. [2]'],
    ['title' => 'Etkinlik sonrası', 'text' => 'Gerçekleşen katılım ve sonuçlar ilgili talebin raporuna eklenir. [3]'],
];
$references = [['[1] Başvuru hazırlığı', 's. 3'], ['[2] Teknik koordinasyon', 's. 6'], ['[3] Etkinlik sonrası rapor', 's. 9']];

layout_start('app', ['title' => 'Dosya paylaşımı', 'role' => 'staff', 'nav' => 'files']);
?>

<?php component('page-header', [
    'title' => 'Dosya ve doküman paylaşımı',
    'subtitle' => 'Yetkili olduğunuz kurumsal belgeleri bulun, paylaşın ve kaynaklarıyla birlikte özetleyin.',
    'actions' => '<a href="#" class="btn ms-btn ms-btn-outline">' . icon('share-2') . ' Paylaş</a>'
        . '<label class="btn ms-btn ms-btn-primary mb-0">' . icon('upload') . ' Dosya yükle<input type="file" class="d-none" name="upload"></label>',
]); ?>

<?php component('tabs', ['items' => [['label' => 'Tüm belgeler (124)'], ['label' => 'Birimim'], ['label' => 'Benimle paylaşılan'], ['label' => 'Yıldızlı belgeler']]]); ?>

<form method="get" class="row g-4 mb-6">
    <div class="col-lg-5"><?php component('field', ['label' => 'Belgelerde ara', 'name' => 'q', 'placeholder' => 'Belge adı, etiket veya içerik ara', 'icon' => 'search']); ?></div>
    <div class="col-md-4 col-lg-3"><?php component('field', ['label' => 'Birim', 'name' => 'unit', 'type' => 'select', 'options' => ['' => 'Tüm yetkili birimler'] + array_column($folders, 'name', 'short')]); ?></div>
    <div class="col-md-4 col-lg-2"><?php component('field', ['label' => 'Dosya türü', 'name' => 'type', 'type' => 'select', 'options' => ['' => 'Tüm türler', 'pdf' => 'PDF', 'docx' => 'DOCX', 'xlsx' => 'XLSX']]); ?></div>
    <div class="col-md-4 col-lg-2"><?php component('field', ['label' => 'Erişim kapsamı', 'name' => 'scope', 'value' => 'Erişebildiklerim', 'icon' => 'shield-check', 'readonly' => true]); ?></div>
</form>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <div class="row g-4">
                <?php foreach ($folders as $folder): ?>
                    <div class="col-md-4">
                        <a href="#" class="card ms-card ms-folder">
                            <?= icon('folder-closed') ?>
                            <div class="ms-folder-name"><?= e($folder['short']) ?></div>
                            <div class="ms-folder-meta"><?= e($folder['note']) ?></div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card ms-card">
                <div class="card-body px-5">
                    <?php component('card-header', [
                        'title' => 'Belgeler',
                        'subtitle' => '124 belge • Son güncellenene göre',
                        'action' => '<button type="button" class="ms-header-icon" aria-label="Liste görünümü">' . icon('list') . '</button>',
                    ]); ?>
                    <div class="ms-table-responsive">
                        <table class="ms-table">
                            <thead><tr><th style="width: 55%">Belge adı</th><th>Birim</th><th>Erişim</th></tr></thead>
                            <tbody>
                            <?php foreach ($documents as $i => $document):
                                [$accessLabel, $accessVariant] = $accessLabels[$document['access']];
                                ?>
                                <tr>
                                    <td>
                                        <?php if ($i === 0): ?>
                                            <span class="ms-cell-title fw-normal ms-text-accent d-flex align-items-center gap-2"><?= icon('file-text', 'ms-icon-sm') ?> <?= e($document['name']) ?></span>
                                        <?php else: ?>
                                            <span class="ms-cell-title fw-normal"><?= e($document['name']) ?></span>
                                        <?php endif; ?>
                                        <span class="ms-cell-meta ms-fs-10"><?= e($document['size']) ?> • <?= e($document['updated']) ?> • v<?= e($document['version']) ?><?= $i === 0 ? ' • Seçili' : '' ?></span>
                                    </td>
                                    <td><?= e($document['unit_short']) ?></td>
                                    <td><?php component('status-badge', ['label' => $accessLabel, 'variant' => $accessVariant]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php component('pagination', ['summary' => '124 belgeden 1–5', 'pages' => 2, 'arrows' => true]); ?>
                </div>
            </div>

            <?php component('alert', ['icon' => 'shield-check', 'text' => 'Arama, paylaşım ve yapay zekâ yalnızca erişim izniniz olan belgelerle sınırlıdır. Paylaşım yaparken hedef birim ve erişim kapsamını kontrol edin.']); ?>
        </div>
    </div>

    <div class="col-xl-4">
        <aside class="card ms-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-6">
                    <h2 class="ms-card-title d-flex align-items-center gap-3"><span class="ms-text-accent"><?= icon('sparkles') ?></span> Yapay zekâ özeti</h2>
                    <span class="ms-badge ms-badge-info">AI</span>
                </div>
                <h3 class="ms-fs-13 fw-semibold mb-5" style="font-size: 14px !important">2026–2027 Etkinlik Organizasyon Rehberi</h3>
                <div class="ms-fs-10 ms-text-muted pb-6 border-bottom">BEL-2026-0048 • 12 sayfa • Sürüm 1.2</div>

                <div class="d-flex flex-column gap-6 py-6 border-bottom">
                    <p class="ms-fs-12 ms-text-muted mb-0">Rehber; etkinlik planlama, salon talebi ve etkinlik sonrası değerlendirme adımlarını açıklar.</p>
                    <?php foreach ($summary as $item): ?>
                        <div>
                            <div class="ms-fs-12 mb-2"><?= e($item['title']) ?></div>
                            <div class="ms-fs-12 ms-text-muted"><?= e($item['text']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="ms-eyebrow ms-fs-10 pt-6 mb-5">Kaynak belge referansları</div>
                <ul class="list-unstyled d-flex flex-column gap-4 mb-6">
                    <?php foreach ($references as [$label, $page]): ?>
                        <li class="d-flex align-items-center gap-2 ms-fs-11">
                            <a href="#" class="ms-link ms-fs-11"><?= e($label) ?></a>
                            <span class="ms-text-muted ms-fs-10 ms-2"><?= e($page) ?></span>
                            <span class="ms-text-accent ms-2"><?= icon('arrow-up-right', 'ms-icon-xs') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="#" class="btn ms-btn ms-btn-outline mb-5"><?= icon('external-link') ?> Kaynak dokümanı aç</a>
                <p class="ms-fs-10 ms-text-muted mb-0">AI özeti hata içerebilir; karar vermeden önce kaynak dokümanı doğrulayın. Örnek kurumsal belge içeriğidir.</p>
            </div>
        </aside>
    </div>
</div>

<?php layout_end(); ?>
