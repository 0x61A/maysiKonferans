<?php
/**
 * Salon talebi adımları.
 * @var int $current  Aktif adım (1-4)
 */
$steps = ['Salon seçimi', 'Tarih ve saat', 'Talep formu', 'SKS onayı'];
?>
<ol class="ms-stepper">
    <?php foreach ($steps as $i => $step):
        $no = $i + 1;
        $state = $no < $current ? 'is-done' : ($no === $current ? 'is-current' : '');
        ?>
        <li class="ms-step <?= $state ?>">
            <?= $no < $current ? icon('check', 'ms-icon-xs') : '<span>' . $no . '</span>' ?>
            <span><?= e($step) ?></span>
        </li>
        <?php if ($no < count($steps)): ?>
            <li class="ms-step-sep" aria-hidden="true"><?= icon('chevron-right', 'ms-icon-sm') ?></li>
        <?php endif; ?>
    <?php endforeach; ?>
</ol>
