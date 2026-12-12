<?php
/**
 * Sayfa başlığı.
 * @var string      $title
 * @var string|null $subtitle
 * @var string|null $actions  Sağ taraftaki butonlar (hazır HTML)
 */
$subtitle ??= null;
$actions ??= null;
?>
<div class="ms-page-header">
    <div>
        <h1 class="ms-page-title"><?= e($title) ?></h1>
        <?php if ($subtitle): ?>
            <p class="ms-page-subtitle"><?= e($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($actions): ?>
        <div class="ms-page-actions"><?= $actions ?></div>
    <?php endif; ?>
</div>
