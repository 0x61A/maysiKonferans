<?php

/** Kullanıcı ve erişim yönetimi (sistem yöneticisi). Açık kayıt yoktur; hesaplar buradan manuel açılır. */
require __DIR__ . '/includes/init.php';

$user = require_role(['admin']);

$tab = (string) ($_GET['sekme'] ?? 'users');
if (!in_array($tab, ['users', 'units', 'permissions', 'audit'], true)) {
    $tab = 'users';
}

if (is_post()) {
    $postTab = (string) ($_POST['sekme'] ?? $tab);
    if (!in_array($postTab, ['users', 'units', 'permissions', 'audit'], true)) {
        $postTab = 'users';
    }
    $redirectTab = 'admin-users.php?sekme=' . $postTab;

    require_csrf($redirectTab);

    $formAction = (string) ($_POST['form_action'] ?? '');

    if ($formAction === 'create_user') {
        $res = admin_create_user([
            'name' => $_POST['new_name'] ?? '',
            'email' => $_POST['new_email'] ?? '',
            'username' => $_POST['new_username'] ?? '',
            'phone' => $_POST['new_phone'] ?? '',
            'unit_id' => $_POST['new_unit_id'] ?? '',
            'role' => $_POST['new_role'] ?? 'staff',
            'active' => !empty($_POST['new_active']),
            'force_password' => !empty($_POST['new_force_password']),
        ], $user);

        if (!$res['ok']) {
            $mappedErrors = [];
            foreach ($res['errors'] as $field => $msg) {
                $mappedErrors['new_' . $field] = $msg;
            }
            set_old_input($_POST);
            set_form_errors($mappedErrors);
            flash('danger', (string) reset($res['errors']));
            redirect('admin-users.php?sekme=users');
        }

        $_SESSION['_temp_credentials'] = [
            'name' => $res['name'],
            'username' => $res['username'],
            'email' => $res['email'],
            'password' => $res['temp_password'],
            'kind' => 'created',
        ];
        flash('success', sprintf('Kullanıcı hesabı oluşturuldu: %s (%s).', $res['name'], $res['username']));
        redirect('admin-users.php?sekme=users');
    }

    if ($formAction === 'update_user') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $res = admin_update_user($targetId, [
            'name' => $_POST['edit_name'] ?? '',
            'email' => $_POST['edit_email'] ?? '',
            'phone' => $_POST['edit_phone'] ?? '',
            'unit_id' => $_POST['edit_unit_id'] ?? '',
            'role' => $_POST['edit_role'] ?? '',
            'status' => $_POST['edit_status'] ?? '',
            'reset_password' => !empty($_POST['reset_password']),
        ], $user);

        if (!$res['ok']) {
            $mappedErrors = [];
            foreach ($res['errors'] as $field => $msg) {
                $mappedErrors['edit_' . $field] = $msg;
            }
            set_old_input($_POST);
            set_form_errors($mappedErrors);
            flash('danger', (string) reset($res['errors']));
            redirect('admin-users.php?sekme=users&duzenle=' . $targetId);
        }

        if (!empty($res['temp_password'])) {
            $updatedUser = auth_find_user_by_id($targetId);
            $_SESSION['_temp_credentials'] = [
                'name' => (string) ($updatedUser['name'] ?? ''),
                'username' => (string) ($updatedUser['username'] ?? ''),
                'email' => (string) ($updatedUser['email'] ?? ''),
                'password' => (string) $res['temp_password'],
                'kind' => 'reset',
            ];
        }

        flash('success', 'Kullanıcı hesabı güncellendi.');
        redirect('admin-users.php?sekme=users');
    }

    if ($formAction === 'toggle_user_status') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $res = admin_toggle_user_status($targetId, $user);

        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash(
                'info',
                $res['status'] === 'active'
                    ? sprintf('%s hesabı aktifleştirildi.', (string) $res['name'])
                    : sprintf('%s hesabı pasife alındı ve aktif oturumları kapatıldı.', (string) $res['name'])
            );
        }
        redirect('admin-users.php?sekme=users');
    }

    if ($formAction === 'create_unit') {
        $res = admin_create_unit([
            'name' => $_POST['unit_name'] ?? '',
            'short_name' => $_POST['unit_short_name'] ?? '',
        ], $user);

        if (!$res['ok']) {
            $mapped = [];
            foreach ($res['errors'] as $k => $msg) {
                $mapped['unit_' . $k] = $msg;
            }
            set_old_input($_POST);
            set_form_errors($mapped);
            flash('danger', (string) reset($res['errors']));
            redirect('admin-users.php?sekme=units');
        }

        flash('success', 'Kurumsal birim eklendi.');
        redirect('admin-users.php?sekme=units');
    }

    if ($formAction === 'update_unit') {
        $unitId = (int) ($_POST['unit_id'] ?? 0);
        $res = admin_update_unit($unitId, [
            'name' => $_POST['unit_name'] ?? '',
            'short_name' => $_POST['unit_short_name'] ?? '',
        ], $user);

        if (!$res['ok']) {
            $mapped = [];
            foreach ($res['errors'] as $k => $msg) {
                $mapped['unit_' . $k] = $msg;
            }
            set_old_input($_POST);
            set_form_errors($mapped);
            flash('danger', (string) reset($res['errors']));
            redirect('admin-users.php?sekme=units&birim_duzenle=' . $unitId);
        }

        flash('success', 'Kurumsal birim güncellendi.');
        redirect('admin-users.php?sekme=units');
    }

    if ($formAction === 'toggle_unit_status') {
        $unitId = (int) ($_POST['unit_id'] ?? 0);
        $res = admin_toggle_unit_status($unitId, $user);

        if (!$res['ok']) {
            flash('danger', (string) $res['error']);
        } else {
            flash(
                'info',
                $res['is_active'] === 1
                    ? sprintf('%s birimi aktifleştirildi.', (string) $res['name'])
                    : sprintf('%s birimi pasife alındı.', (string) $res['name'])
            );
        }
        redirect('admin-users.php?sekme=units');
    }

    flash('danger', 'Geçersiz form işlemi.');
    redirect($redirectTab);
}

$tempCredentials = $_SESSION['_temp_credentials'] ?? null;
unset($_SESSION['_temp_credentials']);

$adminStats = admin_stats();
$stats = [
    ['label' => 'Toplam hesap', 'value' => $adminStats['total_users'], 'note' => 'Kurum yöneticisi tarafından açıldı', 'icon' => 'users'],
    ['label' => 'Aktif hesap', 'value' => $adminStats['active_users'], 'note' => 'Kurumsal erişimi açık', 'icon' => 'user-check'],
    ['label' => 'Pasif hesap', 'value' => $adminStats['passive_users'], 'note' => 'Oturum açma yetkisi kapalı', 'icon' => 'user-x'],
    ['label' => 'Kurumsal birim', 'value' => $adminStats['total_units'], 'note' => $adminStats['active_units'] . ' aktif birim', 'icon' => 'building-2'],
];

$allUnitsWithCounts = admin_units_with_counts();
$activeUnitsOptions = ['' => 'Birim seçin'];
foreach ($allUnitsWithCounts as $unitRow) {
    if (!empty($unitRow['is_active'])) {
        $activeUnitsOptions[(string) $unitRow['id']] = (string) $unitRow['name'];
    }
}
$roleOptions = [
    'user' => 'Kullanıcı',
    'staff' => 'Personel',
    'sks' => 'SKS_Personeli',
    'admin' => 'Sistem yöneticisi',
];
$roleCounts = admin_role_counts();

$tabKeys = ['users' => 0, 'units' => 1, 'permissions' => 2, 'audit' => 3];

layout_start('app', ['title' => 'Kullanıcı yönetimi', 'role' => 'admin', 'nav' => $tab]);
?>

<?php component('page-header', [
    'title' => 'Kullanıcı ve erişim yönetimi',
    'subtitle' => 'Hesapları manuel oluşturun; kurumsal birim ve rol yetkilerini kontrollü yönetin.',
    'actions' => '<span class="ms-badge ms-badge-info">Yalnızca sistem yöneticisi</span>',
]); ?>

<div class="row g-4 mb-6">
    <?php foreach ($stats as $stat): ?>
        <div class="col-sm-6 col-xl-3"><?php component('stat-card', $stat); ?></div>
    <?php endforeach; ?>
</div>

<?php component('tabs', [
    'active' => $tabKeys[$tab],
    'items' => [
        ['label' => 'Kullanıcılar (' . $adminStats['total_users'] . ')', 'url' => 'admin-users.php?sekme=users'],
        ['label' => 'Kurumsal birimler (' . $adminStats['total_units'] . ')', 'url' => 'admin-users.php?sekme=units'],
        ['label' => 'Yetkilendirme', 'url' => 'admin-users.php?sekme=permissions'],
        ['label' => 'Denetim kaydı', 'url' => 'admin-users.php?sekme=audit'],
    ],
]); ?>

<?php if (is_array($tempCredentials)): ?>
    <div class="card ms-card mb-6 border-primary">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
                <div>
                    <div class="ms-fs-12 fw-semibold mb-1">
                        <?= $tempCredentials['kind'] === 'reset' ? 'Yeni geçici parola üretildi' : 'Geçici giriş bilgileri (yalnızca bir kez gösterilir)' ?>
                    </div>
                    <div class="ms-fs-12 ms-text-muted">
                        <strong><?= e($tempCredentials['name']) ?></strong> • Kullanıcı adı: <code><?= e($tempCredentials['username']) ?></code> • E-posta: <code><?= e($tempCredentials['email']) ?></code>
                    </div>
                </div>
                <div class="px-4 py-2 rounded bg-light">
                    <span class="ms-fs-11 ms-text-muted me-2">Geçici parola:</span>
                    <code class="fs-5 fw-bold"><?= e($tempCredentials['password']) ?></code>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($tab === 'users'):
    $q = trim((string) ($_GET['q'] ?? ''));
    $roleFilter = trim((string) ($_GET['role'] ?? ''));
    $statusFilter = trim((string) ($_GET['status'] ?? ''));
    $page = max(1, (int) ($_GET['sayfa'] ?? 1));

    $userListing = admin_list_users([
        'q' => $q,
        'role' => $roleFilter,
        'status' => $statusFilter,
    ], $page, 6);
    $accounts = $userListing['items'];

    $editId = (int) ($_GET['duzenle'] ?? 0);
    $editTarget = $editId > 0 ? auth_find_user_by_id($editId) : null;

    $latestAudit = admin_list_audit_logs([], 1, 3)['items'];
    $paginationSummary = $userListing['total'] > 0
        ? sprintf('%d–%d / %d hesap', $userListing['from'], $userListing['to'], $userListing['total'])
        : '0 hesap';
    $paginationQuery = array_filter([
        'sekme' => 'users',
        'q' => $q,
        'role' => $roleFilter,
        'status' => $statusFilter,
    ], static fn (string $v): bool => $v !== '');
    ?>

    <div class="row g-6 mb-6">
        <div class="col-xl-8">
            <div class="ms-stack gap-5">
                <section class="card ms-card">
                    <div class="card-body">
                        <?php component('card-header', [
                            'title' => 'Kurumsal hesaplar',
                            'subtitle' => $userListing['total'] . ' hesap • ' . count($accounts) . ' kayıt gösteriliyor',
                        ]); ?>
                        <form method="get" action="<?= e(url('admin-users.php')) ?>" class="row g-4 mb-6 align-items-end">
                            <input type="hidden" name="sekme" value="users">
                            <div class="col-md-5"><?php component('field', ['label' => 'Kullanıcı ara', 'name' => 'q', 'value' => $q, 'placeholder' => 'Ad, e-posta veya kullanıcı adı', 'icon' => 'search']); ?></div>
                            <div class="col-md-3"><?php component('field', ['label' => 'Rol', 'name' => 'role', 'type' => 'select', 'value' => $roleFilter, 'options' => ['' => 'Tüm roller'] + $roleOptions]); ?></div>
                            <div class="col-md-2"><?php component('field', ['label' => 'Durum', 'name' => 'status', 'type' => 'select', 'value' => $statusFilter, 'options' => ['' => 'Tümü', 'active' => 'Aktif', 'passive' => 'Pasif']]); ?></div>
                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('search') ?></button>
                                <?php if ($q !== '' || $roleFilter !== '' || $statusFilter !== ''): ?>
                                    <a href="<?= e(url('admin-users.php?sekme=users')) ?>" class="btn ms-btn ms-btn-outline" title="Temizle"><?= icon('x') ?></a>
                                <?php endif; ?>
                            </div>
                        </form>

                        <?php if ($accounts === []): ?>
                            <p class="ms-fs-12 ms-text-muted mb-0">Filtrelere uygun kullanıcı hesabı bulunamadı.</p>
                        <?php else: ?>
                            <div class="ms-table-responsive">
                                <table class="ms-table ms-table-sm">
                                    <thead><tr><th>Kullanıcı / Birim</th><th>Rol</th><th>Durum</th><th>İşlem</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($accounts as $account):
                                        $isSelf = (int) $account['id'] === (int) $user['id'];
                                        $isActive = $account['status'] === 'active';
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="ms-cell-title ms-fs-12"><?= e($account['name']) ?></span>
                                                <span class="ms-cell-meta ms-fs-10"><?= e($account['username']) ?> • <?= e($account['unit_short_name']) ?></span>
                                            </td>
                                            <td><?= e(role_label((string) $account['role'])) ?></td>
                                            <td><?php component('status-badge', ['status' => $account['status']]); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <a href="<?= e(url('admin-users.php?sekme=users&duzenle=' . (int) $account['id'])) ?>" class="ms-link ms-fs-11">Düzenle</a>
                                                    <?php if (!$isSelf): ?>
                                                        <form method="post" action="<?= e(url('admin-users.php?sekme=users')) ?>" class="d-inline m-0">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="sekme" value="users">
                                                            <input type="hidden" name="form_action" value="toggle_user_status">
                                                            <input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>">
                                                            <button type="submit" class="btn btn-link p-0 border-0 ms-fs-11 <?= $isActive ? 'ms-link-danger' : 'ms-link' ?>">
                                                                <?= $isActive ? 'Pasife al' : 'Aktifleştir' ?>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php component('pagination', [
                            'summary' => $paginationSummary,
                            'pages' => $userListing['pages'],
                            'current' => $userListing['page'],
                            'baseUrl' => 'admin-users.php',
                            'query' => $paginationQuery,
                        ]); ?>
                    </div>
                </section>

                <?php component('alert', ['icon' => 'shield-check', 'text' => 'Hesabı pasife almak erişimi kapatır; önceki başvurular ve denetim kayıtları korunur. Rol değişiklikleri kayıt altına alınır.']); ?>
            </div>
        </div>

        <div class="col-xl-4">
            <?php if ($editTarget !== null): ?>
                <form method="post" action="<?= e(url('admin-users.php?sekme=users&duzenle=' . (int) $editTarget['id'])) ?>" class="card ms-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="sekme" value="users">
                    <input type="hidden" name="form_action" value="update_user">
                    <input type="hidden" name="user_id" value="<?= (int) $editTarget['id'] ?>">
                    <div class="card-body">
                        <?php component('card-header', [
                            'title' => 'Hesabı düzenle',
                            'subtitle' => '@' . $editTarget['username'],
                            'action' => '<a href="' . e(url('admin-users.php?sekme=users')) . '" class="ms-link ms-fs-11">İptal</a>',
                        ]); ?>
                        <div class="d-flex flex-column gap-4">
                            <?php component('field', ['label' => 'Ad soyad', 'name' => 'edit_name', 'value' => (string) old('edit_name', $editTarget['name']), 'required' => true]); ?>
                            <?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'edit_email', 'type' => 'email', 'value' => (string) old('edit_email', $editTarget['email']), 'required' => true]); ?>
                            <?php component('field', ['label' => 'Telefon / dahili', 'name' => 'edit_phone', 'value' => (string) old('edit_phone', $editTarget['phone'] ?? '')]); ?>
                            <?php component('field', ['label' => 'Kurumsal birim', 'name' => 'edit_unit_id', 'type' => 'select', 'value' => (string) old('edit_unit_id', (string) $editTarget['unit_id']), 'options' => $activeUnitsOptions, 'required' => true]); ?>
                            <?php component('field', ['label' => 'Rol', 'name' => 'edit_role', 'type' => 'select', 'value' => (string) old('edit_role', $editTarget['role']), 'options' => $roleOptions, 'required' => true]); ?>
                            <?php component('field', ['label' => 'Durum', 'name' => 'edit_status', 'type' => 'select', 'value' => (string) old('edit_status', $editTarget['status']), 'options' => ['active' => 'Aktif', 'passive' => 'Pasif'], 'required' => true]); ?>
                            <label class="ms-check-label">
                                <input type="checkbox" class="form-check-input ms-check" name="reset_password" value="1"> Yeni geçici parola üret ve ilk girişte değiştirmeyi zorunlu kıl
                            </label>
                            <div class="d-flex gap-3">
                                <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('save') ?> Değişiklikleri kaydet</button>
                                <a href="<?= e(url('admin-users.php?sekme=users')) ?>" class="btn ms-btn ms-btn-outline">Vazgeç</a>
                            </div>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <form method="post" action="<?= e(url('admin-users.php?sekme=users')) ?>" class="card ms-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="sekme" value="users">
                    <input type="hidden" name="form_action" value="create_user">
                    <div class="card-body">
                        <?php component('card-header', ['title' => 'Manuel kullanıcı ekle', 'subtitle' => 'Açık kayıt yoktur. Hesabı yalnızca yönetici açabilir.']); ?>
                        <div class="d-flex align-items-center gap-3 mb-5">
                            <span class="ms-text-accent"><?= icon('user-plus') ?></span>
                            <span class="ms-badge ms-badge-info">Yeni hesap</span>
                        </div>
                        <div class="d-flex flex-column gap-4">
                            <?php component('field', ['label' => 'Ad soyad', 'name' => 'new_name', 'value' => (string) old('new_name', ''), 'placeholder' => 'Ör. Zeynep Koç', 'required' => true]); ?>
                            <?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'new_email', 'type' => 'email', 'value' => (string) old('new_email', ''), 'placeholder' => 'ad.soyad@bartin.edu.tr', 'required' => true]); ?>
                            <?php component('field', ['label' => 'Kullanıcı adı', 'name' => 'new_username', 'value' => (string) old('new_username', ''), 'placeholder' => 'ad.soyad', 'required' => true]); ?>
                            <?php component('field', ['label' => 'Telefon / dahili', 'name' => 'new_phone', 'value' => (string) old('new_phone', ''), 'placeholder' => 'Dahili 1500']); ?>
                            <?php component('field', ['label' => 'Kurumsal birim', 'name' => 'new_unit_id', 'type' => 'select', 'required' => true, 'value' => (string) old('new_unit_id', ''), 'options' => $activeUnitsOptions]); ?>
                            <div>
                                <?php component('field', ['label' => 'Rol', 'name' => 'new_role', 'type' => 'select', 'required' => true, 'value' => (string) old('new_role', 'staff'), 'options' => $roleOptions]); ?>
                                <p class="ms-form-hint ms-fs-10">Roller: SKS_Personeli, Personel, Kullanıcı, Yönetici</p>
                            </div>
                            <label class="ms-check-label"><input type="checkbox" class="form-check-input ms-check" name="new_active" value="1" checked> Hesap aktif olarak oluşturulsun</label>
                            <label class="ms-check-label"><input type="checkbox" class="form-check-input ms-check" name="new_force_password" value="1" checked> İlk girişte parola değişikliği zorunlu</label>
                            <div><button type="submit" class="btn ms-btn ms-btn-primary"><?= icon('plus') ?> Hesabı oluştur</button></div>
                            <p class="ms-fs-10 ms-text-muted mb-0">Oluşturulan geçici parola kayıt sonrası ekranda bir kez gösterilir.</p>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-6 mb-6">
        <div class="col-xl-5">
            <section class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Kurumsal birimler', 'action' => '<a href="' . e(url('admin-users.php?sekme=units')) . '" class="ms-link ms-fs-11">Yönet →</a>']); ?>
                    <div class="d-flex flex-column gap-5">
                        <?php foreach (array_slice($allUnitsWithCounts, 0, 4) as $uRow): ?>
                            <div class="d-flex align-items-center gap-3 ms-fs-12">
                                <span class="ms-text-muted"><?= icon('building-2', 'ms-icon-sm') ?></span>
                                <span class="flex-grow-1"><?= e($uRow['name']) ?></span>
                                <span class="ms-fs-10 ms-text-muted"><?= (int) $uRow['user_count'] ?> hesap</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($allUnitsWithCounts) > 4): ?>
                        <p class="ms-fs-11 ms-text-muted mt-6 mb-0">Toplam <?= count($allUnitsWithCounts) ?> birim kayıtlıdır.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <div class="col-xl-7">
            <section class="card ms-card h-100">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Rol ve yetkilendirme özeti', 'action' => '<a href="' . e(url('admin-users.php?sekme=permissions')) . '" class="ms-link ms-fs-11">Detay →</a>']); ?>
                    <table class="ms-table ms-table-sm">
                        <thead><tr><th style="width: 28%">Rol</th><th>Yetki kapsamı</th><th class="text-end">Hesap</th></tr></thead>
                        <tbody>
                        <tr><td>Kullanıcı</td><td>Salon seçimi, kendi taleplerini takip ve rapor girişi</td><td class="text-end"><?= (int) $roleCounts['user'] ?></td></tr>
                        <tr><td>Personel</td><td>Kişisel salon işlemleri + yetkili dosya paylaşımı</td><td class="text-end"><?= (int) $roleCounts['staff'] ?></td></tr>
                        <tr><td>SKS_Personeli</td><td>Kişisel işlemler + talep onay/ret + dosya paylaşımı</td><td class="text-end"><?= (int) $roleCounts['sks'] ?></td></tr>
                        <tr><td>Sistem yöneticisi</td><td>Hesap, birim, rol ve sistem denetim kaydı yönetimi</td><td class="text-end"><?= (int) $roleCounts['admin'] ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <section class="card ms-card">
        <div class="card-body">
            <?php component('card-header', [
                'title' => 'Son denetim kayıtları',
                'subtitle' => 'İşlemler yetkili kullanıcı kimliğiyle saklanır.',
                'action' => '<a href="' . e(url('admin-users.php?sekme=audit')) . '" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tüm kayıtlar →</a>',
            ]); ?>
            <?php if ($latestAudit === []): ?>
                <p class="ms-fs-12 ms-text-muted mb-0">Henüz denetim kaydı yok.</p>
            <?php else: ?>
                <div class="row g-5">
                    <?php foreach ($latestAudit as $entry): ?>
                        <div class="col-md-4 d-flex gap-3">
                            <span class="ms-text-accent"><?= icon('history') ?></span>
                            <div>
                                <div class="ms-fs-10 ms-text-muted"><?= e(format_tr_date((string) $entry['created_at'], true)) ?></div>
                                <div class="ms-fs-12 my-1"><?= e($entry['summary']) ?></div>
                                <div class="ms-fs-10 ms-text-muted"><?= e($entry['actor_name']) ?> • <?= e($entry['action']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php elseif ($tab === 'units'):
    $editUnitId = (int) ($_GET['birim_duzenle'] ?? 0);
    $editUnit = null;
    if ($editUnitId > 0) {
        foreach ($allUnitsWithCounts as $uRow) {
            if ((int) $uRow['id'] === $editUnitId) {
                $editUnit = $uRow;
                break;
            }
        }
    }
    ?>

    <div class="row g-6">
        <div class="col-xl-8">
            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => 'Kurumsal birimler',
                        'subtitle' => count($allUnitsWithCounts) . ' birim • Fakülte, daire başkanlığı ve rektörlük birimleri',
                    ]); ?>
                    <div class="ms-table-responsive">
                        <table class="ms-table">
                            <thead><tr><th>Birim adı</th><th>Kısa ad</th><th>Hesap</th><th>Durum</th><th>İşlem</th></tr></thead>
                            <tbody>
                            <?php foreach ($allUnitsWithCounts as $uRow):
                                $isActive = !empty($uRow['is_active']);
                                ?>
                                <tr>
                                    <td>
                                        <span class="ms-cell-title"><?= e($uRow['name']) ?></span>
                                        <span class="ms-cell-meta"><?= e($uRow['slug']) ?></span>
                                    </td>
                                    <td><?= e($uRow['short_name']) ?></td>
                                    <td><?= (int) $uRow['user_count'] ?> (<?= (int) ($uRow['active_user_count'] ?? 0) ?> aktif)</td>
                                    <td><?php component('status-badge', ['status' => $isActive ? 'active' : 'passive']); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="<?= e(url('admin-users.php?sekme=units&birim_duzenle=' . (int) $uRow['id'])) ?>" class="ms-link ms-fs-11">Düzenle</a>
                                            <form method="post" action="<?= e(url('admin-users.php?sekme=units')) ?>" class="d-inline m-0">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="sekme" value="units">
                                                <input type="hidden" name="form_action" value="toggle_unit_status">
                                                <input type="hidden" name="unit_id" value="<?= (int) $uRow['id'] ?>">
                                                <button type="submit" class="btn btn-link p-0 border-0 ms-fs-11 <?= $isActive ? 'ms-link-danger' : 'ms-link' ?>">
                                                    <?= $isActive ? 'Pasife al' : 'Aktifleştir' ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <form method="post" action="<?= e(url('admin-users.php?sekme=units' . ($editUnit !== null ? '&birim_duzenle=' . (int) $editUnit['id'] : ''))) ?>" class="card ms-card">
                <?= csrf_field() ?>
                <input type="hidden" name="sekme" value="units">
                <input type="hidden" name="form_action" value="<?= $editUnit !== null ? 'update_unit' : 'create_unit' ?>">
                <?php if ($editUnit !== null): ?>
                    <input type="hidden" name="unit_id" value="<?= (int) $editUnit['id'] ?>">
                <?php endif; ?>
                <div class="card-body">
                    <?php component('card-header', [
                        'title' => $editUnit !== null ? 'Birimi düzenle' : 'Yeni kurumsal birim ekle',
                        'subtitle' => $editUnit !== null ? $editUnit['slug'] : 'Kullanıcı ve salon taleplerinde seçilebilir birim tanımı',
                    ]); ?>
                    <div class="d-flex flex-column gap-4">
                        <?php component('field', [
                            'label' => 'Birim tam adı',
                            'name' => 'unit_name',
                            'value' => (string) old('unit_name', $editUnit['name'] ?? ''),
                            'placeholder' => 'Ör. Eğitim Fakültesi',
                            'required' => true,
                        ]); ?>
                        <?php component('field', [
                            'label' => 'Kısa ad',
                            'name' => 'unit_short_name',
                            'value' => (string) old('unit_short_name', $editUnit['short_name'] ?? ''),
                            'placeholder' => 'Ör. Eğitim Fak.',
                            'required' => true,
                        ]); ?>
                        <div class="d-flex gap-3">
                            <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1">
                                <?= icon($editUnit !== null ? 'save' : 'plus') ?> <?= $editUnit !== null ? 'Birimi güncelle' : 'Birimi ekle' ?>
                            </button>
                            <?php if ($editUnit !== null): ?>
                                <a href="<?= e(url('admin-users.php?sekme=units')) ?>" class="btn ms-btn ms-btn-outline">İptal</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($tab === 'permissions'):
    $matrix = [
        ['user', 'Kullanıcı', 'Salon seçimi, takvim kontrolü, kendi taleplerini oluşturma/iptal ve tamamlanan etkinlik raporu girişi'],
        ['staff', 'Personel', 'Kullanıcı yetkilerine ek olarak yetkili birim klasörleri ve kurumsal dosya paylaşımı'],
        ['sks', 'SKS Personeli', 'Tüm salon başvurularını inceleme, çakışma kontrolü, onay/ret kararı ve SKS belgeleri yönetimi'],
        ['admin', 'Sistem yöneticisi', 'Manuel hesap açma, rol/durum yönetimi, kurumsal birim tanımlama ve denetim kayıtlarını izleme'],
    ];
    ?>

    <section class="card ms-card">
        <div class="card-body">
            <?php component('card-header', ['title' => 'Rol ve yetkilendirme matrisi', 'subtitle' => 'Rol bazlı erişim kapsamları ve mevcut hesap dağılımı']); ?>
            <div class="ms-table-responsive">
                <table class="ms-table">
                    <thead><tr><th>Rol</th><th>Yetki kapsamı</th><th>Kayıtlı hesap</th><th>İşlem</th></tr></thead>
                    <tbody>
                    <?php foreach ($matrix as [$rKey, $rName, $rDesc]): ?>
                        <tr>
                            <td><strong><?= e($rName) ?></strong><span class="ms-cell-meta"><?= e($rKey) ?></span></td>
                            <td><?= e($rDesc) ?></td>
                            <td><?= (int) ($roleCounts[$rKey] ?? 0) ?> hesap</td>
                            <td><a href="<?= e(url('admin-users.php?sekme=users&role=' . $rKey)) ?>" class="ms-link">Hesapları filtrele →</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

<?php else:
    $entityFilter = trim((string) ($_GET['tur'] ?? ''));
    $auditQ = trim((string) ($_GET['aq'] ?? ''));
    $auditPage = max(1, (int) ($_GET['sayfa'] ?? 1));

    $auditListing = admin_list_audit_logs([
        'entity_type' => $entityFilter,
        'q' => $auditQ,
    ], $auditPage, 15);
    $auditItems = $auditListing['items'];
    $auditSummary = $auditListing['total'] > 0
        ? sprintf('%d kayıttan %d–%d arası gösteriliyor', $auditListing['total'], $auditListing['from'], $auditListing['to'])
        : '0 kayıt';
    $auditQuery = array_filter([
        'sekme' => 'audit',
        'tur' => $entityFilter,
        'aq' => $auditQ,
    ], static fn (string $v): bool => $v !== '');
    ?>

    <section class="card ms-card">
        <div class="card-body">
            <?php component('card-header', ['title' => 'Sistem denetim kayıtları', 'subtitle' => 'Tüm kritik oturum, talep, karar, kullanıcı ve birim işlemleri']); ?>
            <form method="get" action="<?= e(url('admin-users.php')) ?>" class="row g-4 mb-6 align-items-end">
                <input type="hidden" name="sekme" value="audit">
                <div class="col-md-5"><?php component('field', ['label' => 'Kayıtlarda ara', 'name' => 'aq', 'value' => $auditQ, 'placeholder' => 'Özet, işlem veya yetkili adı', 'icon' => 'search']); ?></div>
                <div class="col-md-4"><?php component('field', ['label' => 'Kayıt türü', 'name' => 'tur', 'type' => 'select', 'value' => $entityFilter, 'options' => ['' => 'Tüm türler', 'auth' => 'Oturum (auth)', 'user' => 'Kullanıcı (user)', 'unit' => 'Birim (unit)', 'request' => 'Talep (request)', 'document' => 'Belge (document)']]); ?></div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn ms-btn ms-btn-primary flex-grow-1"><?= icon('search') ?> Filtrele</button>
                    <?php if ($auditQ !== '' || $entityFilter !== ''): ?>
                        <a href="<?= e(url('admin-users.php?sekme=audit')) ?>" class="btn ms-btn ms-btn-outline" title="Temizle"><?= icon('x') ?></a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($auditItems === []): ?>
                <p class="ms-fs-12 ms-text-muted mb-0">Filtrelerle eşleşen denetim kaydı bulunamadı.</p>
            <?php else: ?>
                <div class="ms-table-responsive">
                    <table class="ms-table ms-table-sm">
                        <thead><tr><th>Tarih</th><th>Yetkili</th><th>İşlem</th><th>Özet</th><th>IP</th></tr></thead>
                        <tbody>
                        <?php foreach ($auditItems as $row): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_tr_date((string) $row['created_at'], true)) ?></td>
                                <td><?= e($row['actor_name']) ?></td>
                                <td><code><?= e($row['action']) ?></code></td>
                                <td><?= e($row['summary']) ?></td>
                                <td class="ms-fs-11 ms-text-muted"><?= e($row['ip_address'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php component('pagination', [
                'summary' => $auditSummary,
                'pages' => $auditListing['pages'],
                'current' => $auditListing['page'],
                'baseUrl' => 'admin-users.php',
                'query' => $auditQuery,
            ]); ?>
        </div>
    </section>
<?php endif; ?>

<?php layout_end(); ?>
