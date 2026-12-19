<?php

/** Personel ana menüsü. */
require __DIR__ . '/includes/init.php';

$user = require_role(['staff']);
sync_completed_requests();

$firstName = explode(' ', $user['name'])[0];
$docCounts = document_tab_counts($user);
$reqCounters = request_user_counters((int) $user['id']);

$stats = [
    ['label' => 'Erişilebilir belge', 'value' => $docCounts['all'], 'note' => 'Yetkili olduğunuz kapsamda', 'icon' => 'files'],
    ['label' => 'Birim klasörü', 'value' => $docCounts['unit_folders'], 'note' => $user['unit'], 'icon' => 'folder-closed'],
    ['label' => 'Yeni paylaşılan', 'value' => $docCounts['recent_shared_7d'], 'note' => 'Son 7 günde sizinle paylaşıldı', 'icon' => 'share-2'],
    ['label' => 'Aktif salon talebi', 'value' => $reqCounters['active'], 'note' => 'Taleplerim üzerinden takip edin', 'icon' => 'clipboard-list'],
];

$documents = document_list($user, [], 1, 4)['items'];
$folders = document_accessible_folders($user);

layout_start('app', ['title' => 'Ana menü', 'role' => 'staff', 'nav' => 'dashboard']);
?>

<?php component('page-header', [
    'title' => 'Hoş geldiniz, ' . $firstName,
    'subtitle' => 'Birim belgelerinize ulaşın, güvenle paylaşın ve güncel çalışmalarınızı takip edin.',
    'actions' => '<a href="' . e(url('files.php')) . '" class="btn ms-btn ms-btn-primary">' . icon('upload') . ' Dosya yükle</a>',
]); ?>

<div class="ms-stack">
    <section class="ms-hero">
        <span class="ms-icon-box"><?= icon('folders') ?></span>
        <div class="ms-hero-body">
            <h2 class="ms-hero-title mb-3">Kurumsal bilgi, ortak bir yerde.</h2>
            <p class="ms-hero-text">Yetkiniz olan belgeleri bulun, biriminizle güvenle paylaşın ve sürüm takibini yapın.</p>
        </div>
        <a href="<?= e(url('files.php')) ?>" class="btn ms-btn ms-btn-primary"><?= icon('arrow-right') ?> Dosya paylaşımını aç</a>
    </section>

    <div class="row g-4">
        <?php foreach ($stats as $stat): ?>
            <div class="col-sm-6 col-xl-3"><?php component('stat-card', $stat); ?></div>
        <?php endforeach; ?>
    </div>

    <div class="row g-6">
        <div class="col-xl-8">
            <div class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Son belgeler',
                        'subtitle' => 'Son eriştiğiniz ve sizinle paylaşılan dosyalar',
                        'action' => '<a href="' . e(url('files.php')) . '" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tüm belgeler →</a>',
                    ]); ?>
                    <?php if ($documents === []): ?>
                        <p class="ms-fs-12 ms-text-muted mb-0">Henüz erişebileceğiniz bir belge bulunmuyor.</p>
                    <?php else: ?>
                        <div class="ms-table-responsive">
                            <table class="ms-table">
                                <thead><tr><th style="width: 55%">Belge adı</th><th>Birim</th><th>Güncelleme</th></tr></thead>
                                <tbody>
                                <?php foreach ($documents as $document): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(url('files.php?belge=' . (int) $document['id'])) ?>" class="ms-cell-title text-reset"><?= e($document['title']) ?></a>
                                            <span class="ms-cell-meta ms-fs-10"><?= e($document['file_ext']) ?> • <?= e(format_bytes((int) $document['file_size'])) ?> • Sürüm <?= e($document['version']) ?></span>
                                        </td>
                                        <td><?= e($document['unit_name']) ?></td>
                                        <td><?= e(format_tr_date((string) $document['updated_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ms-stack gap-5">
                <div class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-4">Birim klasörleri</h2>
                        <?php if ($folders === []): ?>
                            <p class="ms-fs-12 ms-text-muted mb-0">Erişilebilir klasör bulunmuyor.</p>
                        <?php else: ?>
                            <div class="ms-list">
                                <?php foreach ($folders as $folder): ?>
                                    <a href="<?= e(url('files.php?klasor=' . (int) $folder['id'])) ?>" class="ms-list-item">
                                        <span class="ms-text-accent"><?= icon('folder-closed', 'ms-icon-lg') ?></span>
                                        <span class="ms-list-item-body">
                                            <span class="ms-list-item-title d-block"><?= e($folder['name']) ?></span>
                                            <span class="ms-list-item-meta d-block"><?= (int) $folder['doc_count'] ?> belge • <?= e($folder['scope_label']) ?></span>
                                        </span>
                                        <span class="ms-text-muted"><?= icon('chevron-right', 'ms-icon-sm') ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card ms-card">
                    <div class="card-body">
                        <h2 class="ms-card-title mb-5">Kişisel işlemler</h2>
                        <a href="<?= e(url('requests.php')) ?>" class="d-flex justify-content-between align-items-center pb-5 border-bottom ms-fs-12">
                            Salon talebi takibi <span class="ms-badge ms-badge-info"><?= (int) $reqCounters['active'] ?> aktif</span>
                        </a>
                        <a href="<?= e(url('account.php')) ?>" class="d-flex justify-content-between align-items-center pt-5 ms-fs-12">
                            Hesap ve ayarlar <span class="ms-text-muted"><?= icon('arrow-up-right', 'ms-icon-sm') ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php layout_end(); ?>
