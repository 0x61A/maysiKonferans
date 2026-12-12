<?php
/**
 * Dosya yükleme alanı.
 * @var string      $title
 * @var string|null $hint
 * @var string      $name
 */
$hint ??= 'PDF, DOCX, XLSX • En fazla 20 MB';
?>
<label class="ms-dropzone">
    <?= icon('cloud-upload') ?>
    <span class="ms-dropzone-title"><?= e($title) ?></span>
    <span class="ms-dropzone-hint"><?= e($hint) ?></span>
    <input type="file" name="<?= e($name) ?>" class="d-none" accept=".pdf,.docx,.xlsx" multiple>
</label>
