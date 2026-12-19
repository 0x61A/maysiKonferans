<?php
/**
 * Giriş ekranları iskeleti: solda kurumsal panel, sağda form alanı.
 *
 * @var array  $page     title, aside (partials/auth-aside-*.php adı)
 * @var string $content  sayfa içeriği
 */
require ROOT_PATH . '/partials/head.php';
?>
<body id="kt_body" class="app-blank app-maysi">

<div class="d-flex flex-column flex-root" id="kt_app_root">
    <div class="ms-auth d-flex flex-column flex-lg-row flex-column-fluid">

        <?php require ROOT_PATH . '/partials/auth-aside-' . basename($page['aside'] ?? 'login') . '.php'; ?>

        <div class="ms-auth-main d-flex flex-column flex-lg-row-fluid<?= !empty($page['muted']) ? ' is-muted' : '' ?>">
            <?= $content ?>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/partials/scripts.php'; ?>
<?php if (function_exists('clear_form_state')) { clear_form_state(); } ?>
</body>
</html>
