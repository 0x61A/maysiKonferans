<?php
/**
 * Panel iskeleti (Metronic 8 demo1 yapısı): sol menü + üst bar + içerik + alt bilgi.
 *
 * @var array  $page     title, role, nav, breadcrumb
 * @var string $content  sayfa içeriği
 */
$role = $page['role'] ?? 'user';
$user = current_user($role);
$syncTheme = null;
if (!empty($_SESSION['_sync_theme'])) {
    $syncTheme = (string) $_SESSION['_sync_theme'];
    unset($_SESSION['_sync_theme']);
}

require ROOT_PATH . '/partials/head.php';
?>
<body id="kt_app_body" class="app-default app-maysi"
      data-kt-app-header-fixed="true"
      data-kt-app-sidebar-enabled="true"
      data-kt-app-sidebar-fixed="true"
      data-kt-app-sidebar-push-header="true"
      data-kt-app-sidebar-push-footer="true"<?= $syncTheme !== null ? ' data-ms-theme-sync="' . e($syncTheme) . '"' : '' ?>>

<div class="d-flex flex-column flex-root app-root" id="kt_app_root">
    <div class="app-page flex-column flex-column-fluid" id="kt_app_page">

        <?php require ROOT_PATH . '/partials/header.php'; ?>

        <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">

            <?php require ROOT_PATH . '/partials/sidebar.php'; ?>

            <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                <div class="d-flex flex-column flex-column-fluid">
                    <div id="kt_app_content" class="app-content flex-column-fluid">
                        <div id="kt_app_content_container" class="app-container container-fluid">
                            <?php component('flash-messages'); ?>
                            <?= $content ?>
                        </div>
                    </div>
                </div>

                <?php require ROOT_PATH . '/partials/footer.php'; ?>
            </div>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/partials/scripts.php'; ?>
<?php if (function_exists('clear_form_state')) { clear_form_state(); } ?>
</body>
</html>
