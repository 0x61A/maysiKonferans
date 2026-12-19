<?php
/**
 * Sayfalama.
 * @var string      $summary   "9 talepten 1–6 arası gösteriliyor"
 * @var int         $pages
 * @var int|null    $current
 * @var bool|null   $arrows    Önceki/Sonraki yerine ok ikonları
 * @var string|null $baseUrl   Bağlantı üretilecek sayfa (ör. "requests.php")
 * @var array|null  $query     Korunacak GET parametreleri
 */
$current ??= 1;
$arrows ??= false;
$baseUrl ??= null;
$query ??= [];

$pageUrl = static function (int $p) use ($baseUrl, $query): string {
    if ($baseUrl === null) {
        return '#';
    }
    $params = array_merge($query, ['sayfa' => $p]);
    return url($baseUrl . '?' . http_build_query($params));
};
?>
<div class="ms-pagination">
    <span><?= e($summary) ?></span>
    <?php if ($pages > 1): ?>
        <nav class="ms-pages" aria-label="Sayfalar">
            <?php if ($current <= 1): ?>
                <span class="ms-page" aria-disabled="true" style="pointer-events:none;opacity:.5"><?= $arrows ? icon('arrow-left', 'ms-icon-sm') : 'Önceki' ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl($current - 1)) ?>" class="ms-page"><?= $arrows ? icon('arrow-left', 'ms-icon-sm') : 'Önceki' ?></a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="<?= e($pageUrl($i)) ?>" class="ms-page<?= $i === $current ? ' active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($current >= $pages): ?>
                <span class="ms-page" aria-disabled="true" style="pointer-events:none;opacity:.5"><?= $arrows ? icon('arrow-right', 'ms-icon-sm') : 'Sonraki' ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl($current + 1)) ?>" class="ms-page"><?= $arrows ? icon('arrow-right', 'ms-icon-sm') : 'Sonraki' ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
