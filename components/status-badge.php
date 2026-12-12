<?php
/**
 * Durum rozeti. config/statuses.php içindeki bir anahtar ya da label + variant alır.
 * @var string|null $status
 * @var string|null $label
 * @var string|null $variant  info | primary | warning | danger | muted
 */
[$defaultLabel, $defaultVariant] = status($status ?? '');
$label ??= $defaultLabel;
$variant ??= $defaultVariant;
?>
<span class="ms-badge ms-badge-<?= e($variant) ?>"><?= e($label) ?></span>
