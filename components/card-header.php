<?php
/**
 * Kart başlığı.
 * @var string      $title
 * @var string|null $subtitle
 * @var string|null $action  Sağ taraftaki öğe (hazır HTML)
 */
$subtitle ??= null;
$action ??= null;
?>
<div class="ms-card-header">
    <div>
        <h2 class="ms-card-title"><?= e($title) ?></h2>
        <?php if ($subtitle): ?>
            <p class="ms-card-subtitle"><?= e($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($action): ?>
        <div class="flex-shrink-0"><?= $action ?></div>
    <?php endif; ?>
</div>
