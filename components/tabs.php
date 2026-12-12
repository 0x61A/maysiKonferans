<?php
/**
 * Alt çizgili sekmeler.
 * @var array  $items   [['label' => 'Tüm talepler (9)', 'url' => '#'], ...]
 * @var int    $active  Aktif sekmenin sırası
 */
$active ??= 0;
?>
<ul class="ms-tabs" role="tablist">
    <?php foreach ($items as $i => $item): ?>
        <li><a href="<?= e(url($item['url'] ?? '#')) ?>" class="ms-tab<?= $i === $active ? ' active' : '' ?>"><?= e($item['label']) ?></a></li>
    <?php endforeach; ?>
</ul>
