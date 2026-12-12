<?php

/**
 * Haftalık salon programı (örnek veri).
 * start / end: 09.00 = 9.0, 12.30 = 12.5 · state: busy | pending | selected
 */
return [
    'week_label' => '9 – 13 Kasım 2026',
    'today' => 3,
    'days' => ['09 Pzt', '10 Sal', '11 Çar', '12 Per', '13 Cum'],
    'start_hour' => 9,
    'end_hour' => 18,
    'slots' => [
        ['day' => 0, 'start' => 10, 'end' => 12, 'title' => 'Kariyer Söyleşisi', 'state' => 'busy'],
        ['day' => 0, 'start' => 15, 'end' => 16, 'title' => 'Birim Toplantısı', 'state' => 'busy'],
        ['day' => 1, 'start' => 10, 'end' => 12, 'title' => 'Araştırma Yöntemleri', 'state' => 'busy'],
        ['day' => 2, 'start' => 11, 'end' => 12.5, 'title' => 'Öğrenci Topluluğu', 'state' => 'pending'],
        ['day' => 2, 'start' => 14, 'end' => 16, 'title' => 'Proje Sunumları', 'state' => 'busy'],
        ['day' => 3, 'start' => 9, 'end' => 11, 'title' => 'Akademik Kurul', 'state' => 'busy'],
        ['day' => 3, 'start' => 14, 'end' => 16, 'title' => 'Yeni salon talebiniz', 'state' => 'selected', 'note' => 'Seçili · Müsait'],
        ['day' => 4, 'start' => 13, 'end' => 15, 'title' => 'Mezun Buluşması', 'state' => 'busy'],
    ],
];
