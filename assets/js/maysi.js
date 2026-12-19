/**
 * MAYSİ arayüz davranışları.
 * Metronic'in scripts.bundle.js dosyasından sonra yüklenir; her özellik data-* öznitelikleriyle bağlanır.
 */
(function () {
    'use strict';

    var THEME_KEY = 'data-bs-theme';
    var THEME_LABELS = { light: 'Açık tema', dark: 'Koyu tema', system: 'Sistem' };

    /* Tema (açık / koyu / sistem) ------------------------------------------ */
    function resolveTheme(mode) {
        if (mode === 'system') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return mode;
    }

    function applyTheme(mode) {
        localStorage.setItem(THEME_KEY, mode);
        document.documentElement.setAttribute('data-bs-theme', resolveTheme(mode));

        document.querySelectorAll('[data-ms-theme-label]').forEach(function (label) {
            label.textContent = THEME_LABELS[mode] || THEME_LABELS.light;
        });
        document.querySelectorAll('input[name="theme"]').forEach(function (input) {
            input.checked = input.value === mode;
        });
    }

    function initTheme() {
        var synced = document.body && document.body.getAttribute('data-ms-theme-sync');
        applyTheme(synced || localStorage.getItem(THEME_KEY) || 'light');

        document.addEventListener('click', function (event) {
            var option = event.target.closest('[data-ms-theme]');
            if (option) {
                applyTheme(option.getAttribute('data-ms-theme'));
            }

            if (event.target.closest('[data-ms-theme-cycle]')) {
                var current = localStorage.getItem(THEME_KEY) || 'light';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            }
        });

        document.addEventListener('change', function (event) {
            if (event.target.matches('input[name="theme"]')) {
                applyTheme(event.target.value);
            }
        });
    }

    /* Parola göster / gizle ------------------------------------------------ */
    function initPasswordToggle() {
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-ms-action="toggle-password"]');
            if (!button) {
                return;
            }

            var input = document.querySelector(button.getAttribute('data-ms-target'));
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
            }
        });
    }

    /* Yükleme alanında seçilen dosya adlarını göster ----------------------- */
    function initDropzones() {
        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches('.ms-dropzone input[type="file"]') || !input.files.length) {
                return;
            }

            var title = input.closest('.ms-dropzone').querySelector('.ms-dropzone-title');
            title.textContent = Array.prototype.map.call(input.files, function (file) {
                return file.name;
            }).join(', ');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initPasswordToggle();
        initDropzones();
    });
})();
