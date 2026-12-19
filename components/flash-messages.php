<?php
/**
 * Oturumdaki flash mesajlarını MAYSİ uyarı bileşeniyle gösterir.
 */
if (!function_exists('flash_has') || !flash_has()) {
    return;
}

$messages = flash_pull();
?>
<div class="d-flex flex-column gap-3 mb-6">
    <?php foreach ($messages as $item):
        $type = (string) ($item['type'] ?? 'info');
        $variant = match ($type) {
            'danger' => 'danger',
            'warning' => 'warning',
            default => 'info',
        };
        $iconName = match ($type) {
            'success' => 'circle-check',
            'danger' => 'x',
            default => 'info',
        };
        component('alert', [
            'variant' => $variant,
            'icon' => $iconName,
            'text' => (string) ($item['message'] ?? ''),
        ]);
    endforeach; ?>
</div>
