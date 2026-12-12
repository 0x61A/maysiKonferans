<?php
/** @var array $page */
$title = isset($page['title']) ? $page['title'] . ' | ' . config('name') : config('name') . ' | ' . config('full_name');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="icon" href="<?= asset('media/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700">
    <link rel="stylesheet" href="<?= theme_asset('css/style.bundle.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/maysi.css') ?>">
    <script>
        // Tema tercihi sayfa çizilmeden uygulanır (açık / koyu / sistem).
        (function () {
            var mode = localStorage.getItem('data-bs-theme') || 'light';
            if (mode === 'system') {
                mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', mode);
        })();
    </script>
</head>
