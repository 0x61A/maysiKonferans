<?php
/**
 * MAYSİ logosu.
 * @var string|null $href
 */
$href ??= null;
$tag = $href ? 'a' : 'div';
?>
<<?= $tag ?> class="ms-brand"<?= $href ? ' href="' . e(url($href)) . '"' : '' ?>>
    <span class="ms-brand-mark"><?= icon('landmark') ?></span>
    <span class="ms-brand-text">
        <span class="ms-brand-name"><?= e(config('name')) ?></span>
        <span class="ms-brand-tagline"><?= e(mb_strtoupper(config('tagline'))) ?></span>
    </span>
</<?= $tag ?>>
