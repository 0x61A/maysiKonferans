<?php
/**
 * Özet göstergesi kartı.
 * @var string     $label
 * @var string|int $value
 * @var string     $note
 * @var string     $icon
 */
?>
<div class="card ms-card h-100">
    <div class="ms-stat">
        <div class="ms-stat-head">
            <span><?= e($label) ?></span>
            <?= icon($icon) ?>
        </div>
        <div class="ms-stat-value"><?= e($value) ?></div>
        <div class="ms-stat-note"><?= e($note) ?></div>
    </div>
</div>
