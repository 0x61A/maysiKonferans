<?php
/**
 * Etiketli form alanı (input / textarea / select).
 * @var string      $label
 * @var string      $name
 * @var string|null $type         text | email | password | number | textarea | select
 * @var string|null $value
 * @var string|null $placeholder
 * @var string|null $icon         Sağdaki ikon
 * @var array|null  $options      select için [değer => etiket]
 * @var bool|null   $required
 * @var bool|null   $readonly
 * @var int|null    $rows
 * @var string|null $iconAction   İkon bir butonsa data-ms-action değeri (ör. toggle-password)
 * @var string|null $form         Bağlı form ID'si
 * @var string|null $error        Doğrulama hata iletisi
 */
$type ??= 'text';
$value ??= '';
$placeholder ??= '';
$icon ??= null;
$options ??= [];
$required ??= false;
$readonly ??= false;
$rows ??= 3;
$iconAction ??= null;
$form ??= null;
$error ??= (function_exists('form_error') ? form_error($name) : null);
$id = 'field-' . $name;
$attrs = ($required ? ' required' : '') . ($readonly ? ' readonly' : '') . ($form ? ' form="' . e($form) . '"' : '');
$invalidClass = ($error !== null && $error !== '') ? ' is-invalid' : '';
?>
<div>
    <label class="ms-form-label" for="<?= e($id) ?>"><?= e($label) ?><?= $required ? ' *' : '' ?></label>
    <div class="<?= $icon ? 'ms-input-group' : '' ?>">
        <?php if ($type === 'textarea'): ?>
            <textarea class="form-control ms-input<?= $invalidClass ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int) $rows ?>" placeholder="<?= e($placeholder) ?>"<?= $attrs ?>><?= e($value) ?></textarea>
        <?php elseif ($type === 'select'): ?>
            <select class="form-select ms-input<?= $invalidClass ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $attrs ?>>
                <?php foreach ($options as $optionValue => $optionLabel): ?>
                    <option value="<?= e($optionValue) ?>"<?= (string) $optionValue === (string) $value ? ' selected' : '' ?>><?= e($optionLabel) ?></option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <input class="form-control ms-input<?= $invalidClass ?>" type="<?= e($type) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" placeholder="<?= e($placeholder) ?>"<?= $attrs ?>>
        <?php endif; ?>

        <?php if ($icon && $iconAction): ?>
            <button type="button" class="ms-input-icon" data-ms-action="<?= e($iconAction) ?>" data-ms-target="#<?= e($id) ?>" aria-label="Göster / gizle"><?= icon($icon) ?></button>
        <?php elseif ($icon): ?>
            <span class="ms-input-icon"><?= icon($icon) ?></span>
        <?php endif; ?>
    </div>
    <?php if ($error !== null && $error !== ''): ?>
        <div class="ms-fs-11 text-danger mt-2"><?= e($error) ?></div>
    <?php endif; ?>
</div>
