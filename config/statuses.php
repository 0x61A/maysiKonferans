<?php

/**
 * Durum etiketleri: anahtar => [görünen metin, renk varyantı].
 * Renk varyantları assets/css/maysi.css içindeki .ms-badge-* sınıflarına karşılık gelir.
 */
return [
    'draft' => ['Taslak', 'muted'],
    'pending' => ['Onay bekliyor', 'warning'],
    'approved' => ['Onaylandı', 'info'],
    'approved_short' => ['Onaylı', 'info'],
    'rejected' => ['Reddedildi', 'danger'],
    'cancelled' => ['İptal', 'muted'],
    'completed' => ['Tamamlandı', 'primary'],
    'active' => ['Aktif', 'info'],
    'passive' => ['Pasif', 'muted'],
    'open' => ['Rezervasyona açık', 'muted'],
    'selected' => ['Seçili salon', 'info'],
    'draft_report' => ['Rapor taslak', 'warning'],
    'submitted_report' => ['Rapor gönderildi', 'info'],
    'past' => ['Geçmiş etkinlik', 'muted'],
];
