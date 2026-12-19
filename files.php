<?php

/** Kurumsal dosya ve doküman paylaşımı. */
require __DIR__ . '/includes/init.php';

$user = require_role(['staff', 'sks']);

if (is_post()) {
    $returnUrl = trim((string) ($_POST['return_url'] ?? 'files.php'));
    if ($returnUrl === '' || preg_match('#^(https?:)?//#i', $returnUrl) || str_contains($returnUrl, "\r") || str_contains($returnUrl, "\n")) {
        $returnUrl = 'files.php';
    }
    require_csrf($returnUrl);

    $formAction = (string) ($_POST['form_action'] ?? '');

    if ($formAction === 'upload_document') {
        $res = document_upload($_FILES['upload'] ?? [], $_POST, $user);
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
            redirect($returnUrl);
        }
        flash('success', sprintf('Belge yüklendi (%s).', (string) $res['code']));
        redirect('files.php?belge=' . (int) $res['document_id']);
    }

    if ($formAction === 'upload_version') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $res = document_upload_new_version($docId, $_FILES['version_file'] ?? [], (string) ($_POST['new_version'] ?? ''), $user);
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash('success', sprintf('Yeni sürüm (v%s) yüklendi.', (string) $res['version']));
        }
        redirect($returnUrl);
    }

    if ($formAction === 'share_document') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $targetUnitId = !empty($_POST['target_unit_id']) ? (int) $_POST['target_unit_id'] : null;
        $targetUserId = !empty($_POST['target_user_id']) ? (int) $_POST['target_user_id'] : null;
        $res = document_share($docId, $targetUnitId, $targetUserId, $user);
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash('success', 'Belge seçilen hedefle paylaşıldı ve bildirim gönderildi.');
        }
        redirect($returnUrl);
    }

    if ($formAction === 'toggle_star') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $res = document_toggle_star($docId, $user);
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash('info', $res['starred'] ? 'Belge yıldızlılara eklendi.' : 'Belge yıldızlılardan kaldırıldı.');
        }
        redirect($returnUrl);
    }

    if ($formAction === 'delete_document') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $res = document_delete($docId, $user);
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
            redirect($returnUrl);
        }
        flash('info', 'Belge silindi.');
        redirect('files.php');
    }

    if ($formAction === 'create_folder') {
        $res = document_create_folder(
            (string) ($_POST['folder_name'] ?? ''),
            (string) ($_POST['folder_scope'] ?? 'unit'),
            $user
        );
        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash('success', 'Yeni klasör oluşturuldu.');
        }
        redirect($returnUrl);
    }

    flash('danger', 'Geçersiz dosya işlemi.');
    redirect($returnUrl);
}

$tab = (string) ($_GET['sekme'] ?? 'all');
if (!in_array($tab, ['all', 'unit', 'shared', 'starred'], true)) {
    $tab = 'all';
}

$q = trim((string) ($_GET['q'] ?? ''));
$unitFilter = (int) ($_GET['birim'] ?? 0);
$typeFilter = strtoupper(trim((string) ($_GET['tur'] ?? '')));
$folderFilter = (int) ($_GET['klasor'] ?? 0);
$page = max(1, (int) ($_GET['sayfa'] ?? 1));
$selectedId = (int) ($_GET['belge'] ?? 0);

$counts = document_tab_counts($user);
$folders = document_accessible_folders($user);
$listing = document_list($user, [
    'tab' => $tab,
    'q' => $q,
    'unit_id' => $unitFilter,
    'folder_id' => $folderFilter,
    'type' => $typeFilter,
], $page, 6);
$documents = $listing['items'];

$selectedDoc = null;
if ($selectedId > 0) {
    $candidate = document_find_by_id($selectedId, $user);
    if ($candidate !== null && document_can_access($candidate, $user)) {
        $selectedDoc = $candidate;
    }
}
if ($selectedDoc === null && $documents !== []) {
    $selectedDoc = document_find_by_id((int) $documents[0]['id'], $user);
}

$buildUrl = static function (array $overrides = []) use ($tab, $q, $unitFilter, $typeFilter, $folderFilter): string {
    $params = array_filter([
        'sekme' => ($overrides['sekme'] ?? $tab) === 'all' ? '' : (string) ($overrides['sekme'] ?? $tab),
        'q' => (string) ($overrides['q'] ?? $q),
        'birim' => (string) (($overrides['birim'] ?? $unitFilter) ?: ''),
        'tur' => (string) ($overrides['tur'] ?? $typeFilter),
        'klasor' => (string) (($overrides['klasor'] ?? $folderFilter) ?: ''),
        'belge' => isset($overrides['belge']) && $overrides['belge'] > 0 ? (string) $overrides['belge'] : '',
    ], static fn (string $v): bool => $v !== '');

    return 'files.php' . ($params !== [] ? '?' . http_build_query($params) : '');
};

$currentUrl = $buildUrl($selectedDoc !== null ? ['belge' => (int) $selectedDoc['id']] : []);

$tabKeys = ['all' => 0, 'unit' => 1, 'shared' => 2, 'starred' => 3];
$tabItems = [
    ['label' => 'Tüm belgeler (' . $counts['all'] . ')', 'url' => $buildUrl(['sekme' => 'all', 'klasor' => 0])],
    ['label' => 'Birimim (' . $counts['unit'] . ')', 'url' => $buildUrl(['sekme' => 'unit', 'klasor' => 0])],
    ['label' => 'Benimle paylaşılan (' . $counts['shared'] . ')', 'url' => $buildUrl(['sekme' => 'shared', 'klasor' => 0])],
    ['label' => 'Yıldızlı belgeler (' . $counts['starred'] . ')', 'url' => $buildUrl(['sekme' => 'starred', 'klasor' => 0])],
];

$accessLabels = ['all' => ['Tüm personel', 'info'], 'unit' => ['Birim içi', 'muted']];

$unitOptions = ['' => 'Tüm yetkili birimler'];
foreach (units_find_active() as $uRow) {
    $unitOptions[(string) $uRow['id']] = (string) $uRow['name'];
}

$folderSelectOptions = ['' => 'Klasör seçilmedi'];
foreach ($folders as $fRow) {
    if ((int) $fRow['unit_id'] === (int) $user['unit_id']) {
        $folderSelectOptions[(string) $fRow['id']] = (string) $fRow['name'];
    }
}

$shareTargets = document_share_targets($user);
$shareUserOptions = ['' => 'Kişi seçin'];
foreach ($shareTargets['users'] as $su) {
    $shareUserOptions[(string) $su['id']] = $su['name'] . ' (' . $su['unit_short_name'] . ')';
}
$shareUnitOptions = ['' => 'Birim seçin'];
foreach ($shareTargets['units'] as $su) {
    $shareUnitOptions[(string) $su['id']] = (string) $su['name'];
}

$paginationQuery = array_filter([
    'sekme' => $tab === 'all' ? '' : $tab,
    'q' => $q,
    'birim' => $unitFilter ?: '',
    'tur' => $typeFilter,
    'klasor' => $folderFilter ?: '',
], static fn (string|int $v): bool => (string) $v !== '');
$paginationSummary = $listing['total'] > 0
    ? sprintf('%d belgeden %d–%d', $listing['total'], $listing['from'], $listing['to'])
    : '0 belge';

layout_start('app', ['title' => 'Dosya paylaşımı', 'role' => $user['role'], 'nav' => 'files']);
?>

<?php component('page-header', [
    'title' => 'Dosya ve doküman paylaşımı',
    'subtitle' => 'Yetkili olduğunuz kurumsal belgeleri bulun, sürümleyin ve birimler arası paylaşın.',
    'actions' => '<button type="button" class="btn ms-btn ms-btn-outline" data-bs-toggle="collapse" data-bs-target="#ms-folder-collapse">' . icon('folder-closed') . ' Klasör ekle</button>'
        . '<button type="button" class="btn ms-btn ms-btn-primary" data-bs-toggle="collapse" data-bs-target="#ms-upload-collapse">' . icon('upload') . ' Dosya yükle</button>',
]); ?>

<div id="ms-folder-collapse" class="collapse mb-5">
    <form method="post" action="<?= e(url($currentUrl)) ?>" class="card ms-card">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="create_folder">
        <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
        <div class="card-body">
            <?php component('card-header', ['title' => 'Yeni birim klasörü', 'subtitle' => $user['unit'] . ' altında klasör oluşturun']); ?>
            <div class="row g-4 align-items-end">
                <div class="col-md-6"><?php component('field', ['label' => 'Klasör adı', 'name' => 'folder_name', 'placeholder' => 'Ör. Proje Belgeleri', 'required' => true]); ?></div>
                <div class="col-md-4"><?php component('field', ['label' => 'Görünürlük kapsamı', 'name' => 'folder_scope', 'type' => 'select', 'value' => 'unit', 'options' => ['unit' => 'Yalnızca birim içi', 'shared' => 'Paylaşılan', 'all' => 'Tüm personel']]); ?></div>
                <div class="col-md-2"><button type="submit" class="btn ms-btn ms-btn-primary w-100"><?= icon('plus') ?> Oluştur</button></div>
            </div>
        </div>
    </form>
</div>

<div id="ms-upload-collapse" class="collapse mb-5">
    <form method="post" action="<?= e(url($currentUrl)) ?>" enctype="multipart/form-data" class="card ms-card">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="upload_document">
        <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
        <div class="card-body">
            <?php component('card-header', ['title' => 'Yeni kurumsal belge yükle', 'subtitle' => 'PDF, DOCX, XLSX veya PPTX • En fazla 10 MB']); ?>
            <div class="row g-4 mb-4">
                <div class="col-md-5"><?php component('field', ['label' => 'Belge başlığı', 'name' => 'title', 'placeholder' => 'Boş bırakılırsa dosya adı kullanılır']); ?></div>
                <div class="col-md-3"><?php component('field', ['label' => 'Erişim kapsamı', 'name' => 'access_scope', 'type' => 'select', 'value' => 'unit', 'options' => ['unit' => 'Birim içi (' . $user['unit_short'] . ')', 'all' => 'Tüm personel']]); ?></div>
                <div class="col-md-2"><?php component('field', ['label' => 'Sürüm', 'name' => 'version', 'value' => '1.0']); ?></div>
                <div class="col-md-2"><?php component('field', ['label' => 'Klasör', 'name' => 'folder_id', 'type' => 'select', 'options' => $folderSelectOptions]); ?></div>
                <div class="col-md-6"><?php component('field', ['label' => 'Etiketler', 'name' => 'tags', 'placeholder' => 'Ör. rehber, etkinlik, sks']); ?></div>
                <div class="col-md-6">
                    <label class="ms-form-label" for="field-upload-doc">Dosya seçin *</label>
                    <input type="file" id="field-upload-doc" name="upload" class="form-control ms-input" accept=".pdf,.docx,.xlsx,.pptx" required>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn ms-btn ms-btn-primary"><?= icon('upload') ?> Belgeyi yükle</button>
            </div>
        </div>
    </form>
</div>

<?php component('tabs', ['items' => $tabItems, 'active' => $tabKeys[$tab]]); ?>

<form method="get" action="<?= e(url('files.php')) ?>" class="row g-4 mb-6 align-items-end">
    <?php if ($tab !== 'all'): ?>
        <input type="hidden" name="sekme" value="<?= e($tab) ?>">
    <?php endif; ?>
    <?php if ($folderFilter > 0): ?>
        <input type="hidden" name="klasor" value="<?= $folderFilter ?>">
    <?php endif; ?>
    <div class="col-lg-5"><?php component('field', ['label' => 'Belgelerde ara', 'name' => 'q', 'value' => $q, 'placeholder' => 'Belge adı, kod veya etiket ara', 'icon' => 'search']); ?></div>
    <div class="col-md-4 col-lg-3"><?php component('field', ['label' => 'Birim', 'name' => 'birim', 'type' => 'select', 'value' => (string) ($unitFilter ?: ''), 'options' => $unitOptions]); ?></div>
    <div class="col-md-4 col-lg-2"><?php component('field', ['label' => 'Dosya türü', 'name' => 'tur', 'type' => 'select', 'value' => $typeFilter, 'options' => ['' => 'Tüm türler', 'PDF' => 'PDF', 'DOCX' => 'DOCX', 'XLSX' => 'XLSX', 'PPTX' => 'PPTX']]); ?></div>
    <div class="col-md-4 col-lg-2 d-flex gap-2">
        <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('search') ?> Filtrele</button>
        <?php if ($q !== '' || $unitFilter > 0 || $typeFilter !== '' || $folderFilter > 0): ?>
            <a href="<?= e(url($buildUrl(['q' => '', 'birim' => 0, 'tur' => '', 'klasor' => 0]))) ?>" class="btn ms-btn ms-btn-outline" title="Temizle"><?= icon('x') ?></a>
        <?php endif; ?>
    </div>
</form>

<div class="row g-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <?php if ($folders !== []): ?>
                <div class="row g-4">
                    <?php foreach (array_slice($folders, 0, 6) as $folder):
                        $isFolderActive = (int) $folder['id'] === $folderFilter;
                        $folderHref = $buildUrl(['klasor' => $isFolderActive ? 0 : (int) $folder['id']]);
                        ?>
                        <div class="col-md-4">
                            <a href="<?= e(url($folderHref)) ?>" class="card ms-card ms-folder<?= $isFolderActive ? ' border-primary' : '' ?>">
                                <?= icon('folder-closed') ?>
                                <div class="ms-folder-name"><?= e($folder['name']) ?></div>
                                <div class="ms-folder-meta"><?= (int) $folder['doc_count'] ?> belge • <?= e($folder['unit_short_name']) ?></div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card ms-card">
                <div class="card-body px-5">
                    <?php component('card-header', [
                        'title' => 'Belgeler',
                        'subtitle' => $listing['total'] . ' belge • Son güncellenene göre',
                    ]); ?>
                    <?php if ($documents === []): ?>
                        <p class="ms-fs-12 ms-text-muted py-4 mb-0">Bu kapsam veya filtrelerle eşleşen belge bulunmuyor.</p>
                    <?php else: ?>
                        <div class="ms-table-responsive">
                            <table class="ms-table">
                                <thead><tr><th style="width: 55%">Belge adı</th><th>Birim</th><th>Erişim</th></tr></thead>
                                <tbody>
                                <?php foreach ($documents as $document):
                                    $isSelected = $selectedDoc !== null && (int) $document['id'] === (int) $selectedDoc['id'];
                                    [$accessLabel, $accessVariant] = $accessLabels[$document['access_scope']] ?? [$document['access_scope'], 'muted'];
                                    $docHref = $buildUrl(['belge' => (int) $document['id']]);
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(url($docHref)) ?>" class="ms-cell-title fw-normal d-flex align-items-center gap-2 <?= $isSelected ? 'ms-text-accent' : 'text-reset' ?>">
                                                <?= icon('file-text', 'ms-icon-sm') ?>
                                                <span><?= e($document['title']) ?></span>
                                                <?php if ($document['is_starred']): ?>
                                                    <span class="ms-badge ms-badge-warning" style="font-size: 9px; padding: 1px 6px;">Yıldızlı</span>
                                                <?php endif; ?>
                                            </a>
                                            <span class="ms-cell-meta ms-fs-10">
                                                <?= e($document['file_ext']) ?> • <?= e(format_bytes((int) $document['file_size'])) ?> • <?= e(format_tr_date((string) $document['updated_at'])) ?> • v<?= e($document['version']) ?><?= $isSelected ? ' • Seçili' : '' ?>
                                            </span>
                                        </td>
                                        <td><?= e($document['unit_short_name']) ?></td>
                                        <td><?php component('status-badge', ['label' => $accessLabel, 'variant' => $accessVariant]); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <?php component('pagination', [
                        'summary' => $paginationSummary,
                        'pages' => $listing['pages'],
                        'current' => $listing['page'],
                        'arrows' => true,
                        'baseUrl' => 'files.php',
                        'query' => $paginationQuery,
                    ]); ?>
                </div>
            </div>

            <?php component('alert', ['icon' => 'shield-check', 'text' => 'Arama, indirme ve paylaşım yalnızca erişim izniniz olan belgelerle sınırlıdır. Paylaşım yaparken hedef birim ve erişim kapsamını kontrol edin.']); ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="ms-stack gap-5">
            <?php if ($selectedDoc !== null):
                $docId = (int) $selectedDoc['id'];
                $canManage = document_can_manage($selectedDoc, $user);
                $shares = document_shares_for($docId);
                [$selAccessLabel, $selAccessVariant] = $accessLabels[$selectedDoc['access_scope']] ?? [$selectedDoc['access_scope'], 'muted'];
                ?>
                <form id="star-doc-form" method="post" action="<?= e(url($currentUrl)) ?>" class="d-none">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="toggle_star">
                    <input type="hidden" name="document_id" value="<?= $docId ?>">
                    <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
                </form>

                <?php if ($canManage): ?>
                    <form id="delete-doc-form" method="post" action="<?= e(url($currentUrl)) ?>" class="d-none">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="delete_document">
                        <input type="hidden" name="document_id" value="<?= $docId ?>">
                        <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
                    </form>
                <?php endif; ?>

                <aside class="card ms-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="ms-card-title">Belge detayı</h2>
                            <?php component('status-badge', ['label' => $selAccessLabel, 'variant' => $selAccessVariant]); ?>
                        </div>
                        <h3 class="ms-fs-13 fw-semibold mb-2" style="font-size: 14px !important"><?= e($selectedDoc['title']) ?></h3>
                        <div class="ms-fs-10 ms-text-muted pb-5 border-bottom">
                            <?= e($selectedDoc['code']) ?> • <?= e($selectedDoc['file_ext']) ?> • <?= e(format_bytes((int) $selectedDoc['file_size'])) ?> • Sürüm <?= e($selectedDoc['version']) ?>
                        </div>

                        <div class="d-flex flex-column gap-3 py-5 border-bottom">
                            <div><div class="ms-info-label">Birim</div><div class="ms-info-value ms-fs-12"><?= e($selectedDoc['unit_name']) ?></div></div>
                            <div><div class="ms-info-label">Yükleyen</div><div class="ms-info-value ms-fs-12"><?= e($selectedDoc['uploader_name']) ?></div></div>
                            <div><div class="ms-info-label">Son güncelleme</div><div class="ms-info-value ms-fs-12"><?= e(format_tr_date((string) $selectedDoc['updated_at'], true)) ?></div></div>
                            <?php if (!empty($selectedDoc['tags'])): ?>
                                <div><div class="ms-info-label">Etiketler</div><div class="ms-fs-11 ms-text-muted"><?= e($selectedDoc['tags']) ?></div></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-3 py-5 border-bottom">
                            <a href="<?= e(url('download.php?tur=document&id=' . $docId)) ?>" class="btn ms-btn ms-btn-sm ms-btn-primary">
                                <?= icon('external-link') ?> İndir
                            </a>
                            <?php if ($selectedDoc['file_exists'] && $selectedDoc['file_ext'] === 'PDF'): ?>
                                <a href="<?= e(url('download.php?tur=document&id=' . $docId . '&inline=1')) ?>" target="_blank" rel="noopener" class="btn ms-btn ms-btn-sm ms-btn-outline">Önizle</a>
                            <?php endif; ?>
                            <button type="submit" form="star-doc-form" class="btn ms-btn ms-btn-sm ms-btn-outline">
                                <?= $selectedDoc['is_starred'] ? 'Yıldızı kaldır' : 'Yıldızla' ?>
                            </button>
                            <button type="button" class="btn ms-btn ms-btn-sm ms-btn-outline" data-bs-toggle="collapse" data-bs-target="#ms-share-collapse">
                                <?= icon('share-2') ?> Paylaş
                            </button>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn ms-btn ms-btn-sm ms-btn-outline" data-bs-toggle="collapse" data-bs-target="#ms-version-collapse">
                                    <?= icon('upload') ?> Yeni sürüm
                                </button>
                                <button type="submit" form="delete-doc-form" class="btn ms-btn ms-btn-sm ms-btn-danger">
                                    <?= icon('x') ?> Sil
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if (!$selectedDoc['file_exists']): ?>
                            <p class="ms-fs-10 ms-text-muted mt-4 mb-0">Bu örnek kayıt için fiziksel dosya henüz yüklenmemiş; yönetici/sahibi yeni sürüm yükleyebilir.</p>
                        <?php endif; ?>

                        <div id="ms-share-collapse" class="collapse pt-5">
                            <form method="post" action="<?= e(url($currentUrl)) ?>" class="d-flex flex-column gap-3 pb-4 border-bottom">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="share_document">
                                <input type="hidden" name="document_id" value="<?= $docId ?>">
                                <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
                                <?php component('field', ['label' => 'Kullanıcı ile paylaş', 'name' => 'target_user_id', 'type' => 'select', 'options' => $shareUserOptions]); ?>
                                <?php component('field', ['label' => 'Veya birim ile paylaş', 'name' => 'target_unit_id', 'type' => 'select', 'options' => $shareUnitOptions]); ?>
                                <button type="submit" class="btn ms-btn ms-btn-sm ms-btn-primary"><?= icon('share-2') ?> Paylaşımı kaydet</button>
                            </form>
                        </div>

                        <?php if ($canManage): ?>
                            <div id="ms-version-collapse" class="collapse pt-5">
                                <form method="post" action="<?= e(url($currentUrl)) ?>" enctype="multipart/form-data" class="d-flex flex-column gap-3 pb-4 border-bottom">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="form_action" value="upload_version">
                                    <input type="hidden" name="document_id" value="<?= $docId ?>">
                                    <input type="hidden" name="return_url" value="<?= e($currentUrl) ?>">
                                    <?php component('field', ['label' => 'Yeni sürüm numarası', 'name' => 'new_version', 'placeholder' => 'Boş bırakılırsa otomatik artar']); ?>
                                    <div>
                                        <label class="ms-form-label" for="field-version-file">Güncel dosya *</label>
                                        <input type="file" id="field-version-file" name="version_file" class="form-control ms-input" accept=".pdf,.docx,.xlsx,.pptx" required>
                                    </div>
                                    <button type="submit" class="btn ms-btn ms-btn-sm ms-btn-primary"><?= icon('upload') ?> Sürümü yükle</button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <?php if ($shares !== []): ?>
                            <div class="pt-5">
                                <div class="ms-eyebrow ms-fs-10 mb-3">Paylaşılan kişi / birimler</div>
                                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 ms-fs-11">
                                    <?php foreach ($shares as $sh): ?>
                                        <li class="d-flex justify-content-between">
                                            <span><?= e($sh['target_user_name'] ?: ($sh['target_unit_name'] . ' (Birim)')) ?></span>
                                            <span class="ms-text-muted ms-fs-10"><?= e($sh['shared_by_name']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
            <?php endif; ?>

            <aside class="card ms-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="ms-card-title d-flex align-items-center gap-3"><span class="ms-text-accent"><?= icon('sparkles') ?></span> Yapay zekâ özeti</h2>
                        <span class="ms-badge ms-badge-muted">Yakında</span>
                    </div>
                    <p class="ms-fs-12 ms-text-muted mb-0">Yapay zekâ destekli belge özetleme özelliği şimdilik devre dışı bırakılmıştır. İleride etkinleştirildiğinde seçili belgenin özeti ve sayfa referansları burada görüntülenecektir.</p>
                </div>
            </aside>
        </div>
    </div>
</div>

<?php layout_end(); ?>
