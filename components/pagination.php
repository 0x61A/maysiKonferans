<?php
/**
 * Sayfalama.
 * @var string    $summary   "9 talepten 1–6 arası gösteriliyor"
 * @var int       $pages
 * @var int|null  $current
 * @var bool|null $arrows    Önceki/Sonraki yerine ok ikonları
 */
$current ??= 1;
$arrows ??= false;
?>
<div class="ms-pagination">
    <span><?= e($summary) ?></span>
    <nav class="ms-pages" aria-label="Sayfalar">
        <a href="#" class="ms-page"><?= $arrows ? icon('arrow-left', 'ms-icon-sm') : 'Önceki' ?></a>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="#" class="ms-page<?= $i === $current ? ' active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <a href="#" class="ms-page"><?= $arrows ? icon('arrow-right', 'ms-icon-sm') : 'Sonraki' ?></a>
    </nav>
</div>
