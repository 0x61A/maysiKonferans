<?php

/** Kullanıcı ve erişim yönetimi (sistem yöneticisi). Açık kayıt yoktur; hesaplar buradan manuel açılır. */
require __DIR__ . '/includes/init.php';

$stats = [
    ['label' => 'Toplam hesap', 'value' => 86, 'note' => 'Kurum yöneticisi tarafından açıldı', 'icon' => 'users'],
    ['label' => 'Aktif hesap', 'value' => 78, 'note' => 'Kurumsal erişimi açık', 'icon' => 'user-check'],
    ['label' => 'Pasif hesap', 'value' => 8, 'note' => 'Oturum açma yetkisi kapalı', 'icon' => 'user-x'],
    ['label' => 'Kurumsal birim', 'value' => 12, 'note' => 'Rektörlük, SKS ve fakülteler', 'icon' => 'building-2'],
];
$accounts = data('accounts');
$units = [['Rektörlük', 12], ['SKS Daire Başkanlığı', 8], ['Mühendislik Fakültesi', 24]];
$roles = [
    ['Kullanıcı', 'Salon seçimi, kendi taleplerini takip ve rapor girişi'],
    ['Personel', 'Kişisel salon işlemleri + yetkili dosya paylaşımı'],
    ['SKS_Personeli', 'Kişisel işlemler + talep onay/ret + dosya paylaşımı'],
];
$audit = [
    ['time' => '09.05', 'title' => 'Hesap aktifleştirildi', 'meta' => 'Mert Kaya • Ece Arslan'],
    ['time' => '08.51', 'title' => 'Belge erişim kapsamı güncellendi', 'meta' => 'SKS / Tüm personel • Ece Arslan'],
    ['time' => '08.40', 'title' => 'Hesap pasife alındı', 'meta' => 'Elif Aksoy • Ece Arslan'],
];

layout_start('app', ['title' => 'Kullanıcı yönetimi', 'role' => 'admin', 'nav' => 'users']);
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

<?php component('tabs', ['items' => [['label' => 'Kullanıcılar'], ['label' => 'Kurumsal birimler'], ['label' => 'Yetkilendirme'], ['label' => 'Denetim kaydı']]]); ?>

<div class="row g-6 mb-6">
    <div class="col-xl-8">
        <div class="ms-stack gap-5">
            <section class="card ms-card">
                <div class="card-body">
                    <?php component('card-header', ['title' => 'Kurumsal hesaplar', 'subtitle' => '86 hesap • 5 kayıt gösteriliyor']); ?>
                    <form method="get" class="row g-4 mb-6">
                        <div class="col-md-6"><?php component('field', ['label' => 'Kullanıcı ara', 'name' => 'q', 'placeholder' => 'Ad, e-posta veya kullanıcı adı', 'icon' => 'search']); ?></div>
                        <div class="col-md-3"><?php component('field', ['label' => 'Rol', 'name' => 'role', 'type' => 'select', 'options' => ['' => 'Tüm roller', 'user' => 'Kullanıcı', 'staff' => 'Personel', 'sks' => 'SKS_Personeli']]); ?></div>
                        <div class="col-md-3"><?php component('field', ['label' => 'Durum', 'name' => 'status', 'type' => 'select', 'options' => ['' => 'Tümü', 'active' => 'Aktif', 'passive' => 'Pasif']]); ?></div>
                    </form>
                    <div class="ms-table-responsive">
                        <table class="ms-table ms-table-sm">
                            <thead><tr><th>Kullanıcı / Birim</th><th>Rol</th><th>Durum</th><th>İşlem</th></tr></thead>
                            <tbody>
                            <?php foreach ($accounts as $account): ?>
                                <tr>
                                    <td>
                                        <span class="ms-cell-title ms-fs-12"><?= e($account['name']) ?></span>
                                        <span class="ms-cell-meta ms-fs-10"><?= e($account['username']) ?> • <?= e($account['unit']) ?></span>
                                    </td>
                                    <td><?= e($account['role']) ?></td>
                                    <td><?php component('status-badge', ['status' => $account['status']]); ?></td>
                                    <td><a href="#" class="ms-link ms-fs-11"><?= e($account['action']) ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php component('pagination', ['summary' => '1–5 / 86 hesap', 'pages' => 2]); ?>
                </div>
            </section>

            <?php component('alert', ['icon' => 'shield-check', 'text' => 'Hesabı pasife almak erişimi kapatır; önceki başvurular ve denetim kayıtları korunur. Rol değişiklikleri kayıt altına alınır.']); ?>
        </div>
    </div>

    <div class="col-xl-4">
        <form method="post" action="#" class="card ms-card">
            <div class="card-body">
                <?php component('card-header', ['title' => 'Manuel kullanıcı ekle', 'subtitle' => 'Açık kayıt yoktur. Hesabı yalnızca yönetici açabilir.']); ?>
                <div class="d-flex align-items-center gap-3 mb-5">
                    <span class="ms-text-accent"><?= icon('user-plus') ?></span>
                    <span class="ms-badge ms-badge-info">Yeni hesap</span>
                </div>
                <div class="d-flex flex-column gap-5">
                    <?php component('field', ['label' => 'Ad soyad', 'name' => 'new_name', 'placeholder' => 'Ör. Zeynep Koç', 'required' => true]); ?>
                    <?php component('field', ['label' => 'Kurumsal e-posta', 'name' => 'new_email', 'type' => 'email', 'placeholder' => 'ad.soyad@kurum.example', 'required' => true]); ?>
                    <?php component('field', ['label' => 'Kullanıcı adı', 'name' => 'new_username', 'placeholder' => 'ad.soyad', 'required' => true]); ?>
                    <?php component('field', ['label' => 'Kurumsal birim', 'name' => 'new_unit', 'type' => 'select', 'required' => true, 'options' => ['' => 'Birim seçin', 'rektorluk' => 'Rektörlük', 'sks' => 'SKS Daire Başkanlığı', 'muhendislik' => 'Mühendislik Fakültesi']]); ?>
                    <div>
                        <?php component('field', ['label' => 'Rol', 'name' => 'new_role', 'type' => 'select', 'required' => true, 'value' => 'staff', 'options' => ['user' => 'Kullanıcı', 'staff' => 'Personel', 'sks' => 'SKS_Personeli']]); ?>
                        <p class="ms-form-hint ms-fs-10">Roller: SKS_Personeli, Personel, Kullanıcı</p>
                    </div>
                    <label class="ms-check-label"><input type="checkbox" class="form-check-input ms-check" name="new_active" checked> Hesap aktif olarak oluşturulsun</label>
                    <label class="ms-check-label"><input type="checkbox" class="form-check-input ms-check" name="new_force_password" checked> İlk girişte parola değişikliği zorunlu</label>
                    <div><button type="submit" class="btn ms-btn ms-btn-primary"><?= icon('plus') ?> Hesabı oluştur</button></div>
                    <p class="ms-fs-10 ms-text-muted mb-0">Giriş bilgileri kurumunuzun güvenli teslim yöntemiyle kullanıcıya iletilmelidir.</p>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-6 mb-6">
    <div class="col-xl-5">
        <section class="card ms-card h-100">
            <div class="card-body">
                <?php component('card-header', ['title' => 'Kurumsal birimler', 'action' => '<a href="#" class="ms-link ms-fs-11">Yönet →</a>']); ?>
                <div class="d-flex flex-column gap-5">
                    <?php foreach ($units as [$unit, $count]): ?>
                        <div class="d-flex align-items-center gap-3 ms-fs-12">
                            <span class="ms-text-muted"><?= icon('building-2', 'ms-icon-sm') ?></span>
                            <span class="flex-grow-1"><?= e($unit) ?></span>
                            <span class="ms-fs-10 ms-text-muted"><?= (int) $count ?> hesap</span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="ms-fs-11 ms-text-muted mt-6 mb-0">Diğer 9 birimde 42 hesap</p>
            </div>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="card ms-card h-100">
            <div class="card-body">
                <?php component('card-header', ['title' => 'Rol ve yetkilendirme özeti']); ?>
                <table class="ms-table ms-table-sm">
                    <thead><tr><th style="width: 28%">Rol</th><th>Yetki kapsamı</th></tr></thead>
                    <tbody>
                    <?php foreach ($roles as [$roleName, $scope]): ?>
                        <tr><td><?= e($roleName) ?></td><td><?= e($scope) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="ms-fs-10 ms-text-muted mt-5 mb-0">Hesap ve tema ayarları tüm rollere açıktır. Hesap yönetimi yalnızca ayrıca tanımlanmış Admin yetkisine aittir.</p>
            </div>
        </section>
    </div>
</div>

<section class="card ms-card">
    <div class="card-body">
        <?php component('card-header', [
            'title' => 'Son denetim kayıtları',
            'subtitle' => '2 Kasım 2026 • İşlemler yetkili yönetici kimliğiyle saklanır.',
            'action' => '<a href="#" class="btn ms-btn ms-btn-sm ms-btn-ghost">Tüm kayıtlar →</a>',
        ]); ?>
        <div class="row g-5">
            <?php foreach ($audit as $entry): ?>
                <div class="col-md-4 d-flex gap-3">
                    <span class="ms-text-accent"><?= icon('history') ?></span>
                    <div>
                        <div class="ms-fs-10 ms-text-muted"><?= e($entry['time']) ?></div>
                        <div class="ms-fs-12 my-1"><?= e($entry['title']) ?></div>
                        <div class="ms-fs-10 ms-text-muted"><?= e($entry['meta']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php layout_end(); ?>
