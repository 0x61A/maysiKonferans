<?php
/**
 * Bilgi / uyarı kutusu.
 * @var string      $text
 * @var string|null $variant  info | warning | danger
 * @var string|null $icon
 * @var string|null $action   Sağdaki bağlantı (hazır HTML)
 */
$variant ??= 'info';
$icon ??= 'info';
$action ??= null;
?>
<div class="ms-alert ms-alert-<?= e($variant) ?>">
    <?= icon($icon) ?>
    <div class="ms-alert-body"><?= e($text) ?></div>
    <?php if ($action): ?><?= $action ?><?php endif; ?>
</div>
