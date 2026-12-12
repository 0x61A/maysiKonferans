<?php
/**
 * Dosya satırı.
 * @var string      $name
 * @var string      $meta
 * @var string|null $action  Sağdaki bağlantı (hazır HTML)
 * @var bool|null   $boxed   İkon kutulu mu
 */
$action ??= null;
$boxed ??= true;
?>
<div class="ms-file">
    <?php if ($boxed): ?>
        <span class="ms-icon-box ms-icon-box-sm ms-icon-box-muted"><?= icon('file-text') ?></span>
    <?php else: ?>
        <span class="ms-text-accent"><?= icon('file-text', 'ms-icon-sm') ?></span>
    <?php endif; ?>
    <div class="ms-file-body">
        <div class="ms-file-name"><?= e($name) ?></div>
        <?php if ($meta !== ''): ?><div class="ms-file-meta"><?= e($meta) ?></div><?php endif; ?>
    </div>
    <?php if ($action): ?><?= $action ?><?php endif; ?>
</div>
