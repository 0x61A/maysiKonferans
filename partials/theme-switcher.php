<div class="dropup ms-theme-switcher">
    <button type="button" class="ms-theme-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <?= icon('sun', 'ms-icon-sm') ?>
        <span data-ms-theme-label>Açık tema</span>
        <?= icon('chevron-down', 'ms-icon-xs') ?>
    </button>
    <ul class="dropdown-menu">
        <li><button type="button" class="dropdown-item" data-ms-theme="light"><?= icon('sun', 'ms-icon-sm') ?> Açık tema</button></li>
        <li><button type="button" class="dropdown-item" data-ms-theme="dark"><?= icon('moon', 'ms-icon-sm') ?> Koyu tema</button></li>
        <li><button type="button" class="dropdown-item" data-ms-theme="system"><?= icon('settings-2', 'ms-icon-sm') ?> Sistem</button></li>
    </ul>
</div>
