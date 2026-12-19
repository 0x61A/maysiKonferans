<?php

/**
 * Örnek (demo) verileri veritabanına yükleyen idempotent seed betiği (CLI).
 *
 * Kullanım:
 *   php database/seed.php
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/init.php';

if (!is_cli()) {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

if (!db_is_ready()) {
    fwrite(STDERR, "Hata: Tablolar bulunamadı. Önce 'php database/migrate.php' çalıştırın.\n");
    exit(1);
}

$now = db_now();

$userRows = [
    [
        'unit' => 'rektorluk',
        'name' => 'Ahmet Şerif Kart',
        'username' => 'ahmet.kart',
        'email' => 'ahmet.kart@bartin.edu.tr',
        'phone' => 'Dahili 1001',
        'role' => 'admin',
        'status' => 'active',
        'password' => 'AhmetKart2026!',
    ],
    [
        'unit' => 'sks',
        'name' => 'Fetret Zaman',
        'username' => 'fetret.zaman',
        'email' => 'fetret.zaman@bartin.edu.tr',
        'phone' => 'Dahili 1104',
        'role' => 'sks',
        'status' => 'active',
        'password' => 'Fetret2026!',
    ],
    [
        'unit' => 'muhendislik',
        'name' => 'Ömer Dikbasan',
        'username' => 'omer.dikbasan',
        'email' => 'omer.dikbasan@bartin.edu.tr',
        'phone' => 'Dahili 1210',
        'role' => 'staff',
        'status' => 'active',
        'password' => 'Omer2026!',
    ],
    [
        'unit' => 'muhendislik',
        'name' => 'Mehmet Yanbasan',
        'username' => 'mehmet.yanbasan',
        'email' => 'mehmet.yanbasan@bartin.edu.tr',
        'phone' => 'Dahili 1234',
        'role' => 'user',
        'status' => 'active',
        'password' => 'Mehmet2026!',
    ],
    [
        'unit' => 'ogrenci-isleri',
        'name' => 'Ahmet Akkaya',
        'username' => 'ahmet.akkaya',
        'email' => 'ahmet.akkaya@bartin.edu.tr',
        'phone' => 'Dahili 1312',
        'role' => 'user',
        'status' => 'active',
        'password' => 'AhmetAkkaya2026!',
    ],
    [
        'unit' => 'fen-edebiyat',
        'name' => 'Haktan Temur',
        'username' => 'haktan.temur',
        'email' => 'haktan.temur@bartin.edu.tr',
        'phone' => 'Dahili 1408',
        'role' => 'staff',
        'status' => 'passive',
        'password' => 'Haktan2026!',
    ],
];

$counts = [
    'units' => 0,
    'users' => 0,
    'halls' => 0,
    'hall_requests' => 0,
    'event_reports' => 0,
    'folders' => 0,
    'documents' => 0,
    'notifications' => 0,
    'audit_logs' => 0,
];

try {
    db_transaction(static function () use ($now, $userRows, &$counts): void {
        /* 1. Kurumsal birimler -------------------------------------------- */
        $unitRows = [
            ['slug' => 'rektorluk', 'name' => 'Rektörlük', 'short_name' => 'Rektörlük'],
            ['slug' => 'sks', 'name' => 'SKS Daire Başkanlığı', 'short_name' => 'SKS'],
            ['slug' => 'muhendislik', 'name' => 'Mühendislik Fakültesi', 'short_name' => 'Mühendislik Fak.'],
            ['slug' => 'fen-edebiyat', 'name' => 'Fen-Edebiyat Fakültesi', 'short_name' => 'Fen-Edebiyat Fak.'],
            ['slug' => 'ogrenci-isleri', 'name' => 'Öğrenci İşleri Daire Başkanlığı', 'short_name' => 'Öğrenci İşleri'],
        ];

        $unitIds = [];
        foreach ($unitRows as $row) {
            $existing = db_fetch_value('SELECT id FROM units WHERE slug = ?', [$row['slug']]);
            if ($existing !== null) {
                $unitIds[$row['slug']] = (int) $existing;
                continue;
            }
            $unitIds[$row['slug']] = db_insert('units', [
                'slug' => $row['slug'],
                'name' => $row['name'],
                'short_name' => $row['short_name'],
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $counts['units']++;
        }

        /* 2. Demo kullanıcılar -------------------------------------------- */
        $userIds = [];
        foreach ($userRows as $row) {
            $existing = db_fetch_value('SELECT id FROM users WHERE username = ?', [$row['username']]);
            if ($existing !== null) {
                $userIds[$row['username']] = (int) $existing;
                continue;
            }
            $userIds[$row['username']] = db_insert('users', [
                'unit_id' => $unitIds[$row['unit']],
                'name' => $row['name'],
                'username' => $row['username'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'password_hash' => hash_password($row['password']),
                'role' => $row['role'],
                'status' => $row['status'],
                'force_password_change' => 0,
                'password_changed_at' => '2026-09-15 10:00:00',
                'theme' => 'light',
                'locale' => 'tr',
                'timezone' => 'Europe/Istanbul',
                'notify_request_status' => 1,
                'notify_event_reminder' => 1,
                'notify_report_reminder' => 1,
                'created_by' => $userIds['ahmet.kart'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $counts['users']++;
        }

        /* 3. Konferans salonları ------------------------------------------ */
        $hallRows = [
            [
                'slug' => 'merkez-konferans',
                'name' => 'Merkez Konferans Salonu',
                'campus' => 'Merkez Kampüs',
                'capacity' => 320,
                'features' => ['Projeksiyon', 'Ses sistemi', 'Sahne', '4 mikrofon'],
                'equipment_keys' => ['projection', 'sound', 'stage', 'microphone'],
                'photo' => 'media/halls/merkez-konferans.jpg',
            ],
            [
                'slug' => 'merkez-seminer',
                'name' => 'Merkez Seminer Salonu',
                'campus' => 'Merkez Kampüs',
                'capacity' => 80,
                'features' => ['Akıllı ekran', 'Kablosuz mikrofon', 'Kürsü'],
                'equipment_keys' => ['projection', 'microphone'],
                'photo' => 'media/halls/merkez-seminer.jpg',
            ],
            [
                'slug' => 'ikinci-konferans',
                'name' => 'İkinci Kampüs Konferans Salonu',
                'campus' => 'İkinci Kampüs',
                'capacity' => 240,
                'features' => ['Projeksiyon', 'Ses sistemi', 'Sahne', 'Kayıt sistemi'],
                'equipment_keys' => ['projection', 'sound', 'stage', 'recording'],
                'photo' => 'media/halls/ikinci-konferans.jpg',
            ],
            [
                'slug' => 'ikinci-seminer',
                'name' => 'İkinci Kampüs Seminer Salonu',
                'campus' => 'İkinci Kampüs',
                'capacity' => 120,
                'features' => ['Projeksiyon', '2 mikrofon', 'Taşınabilir kürsü'],
                'equipment_keys' => ['projection', 'microphone'],
                'photo' => 'media/halls/ikinci-seminer.jpg',
            ],
        ];

        $hallIds = [];
        foreach ($hallRows as $row) {
            $existing = db_fetch_value('SELECT id FROM halls WHERE slug = ?', [$row['slug']]);
            if ($existing !== null) {
                $hallIds[$row['slug']] = (int) $existing;
                continue;
            }
            $hallIds[$row['slug']] = db_insert('halls', [
                'slug' => $row['slug'],
                'name' => $row['name'],
                'campus' => $row['campus'],
                'capacity' => $row['capacity'],
                'features_json' => json_encode($row['features'], JSON_UNESCAPED_UNICODE),
                'equipment_keys_json' => json_encode($row['equipment_keys'], JSON_UNESCAPED_UNICODE),
                'hours_label' => 'Hafta içi 09.00 – 18.00',
                'open_time' => '09:00',
                'close_time' => '18:00',
                'photo' => $row['photo'],
                'is_accessible' => 1,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $counts['halls']++;
        }

        /* 4. Dinamik tarihli örnek salon talepleri ------------------------ */
        $today = new DateTimeImmutable('today');
        $dow = (int) $today->format('N'); // 1=Pzt .. 7=Paz
        $anchorMon = $dow <= 4
            ? $today->modify('-' . ($dow - 1) . ' days')
            : $today->modify('next monday');

        $mon = $anchorMon->format('Y-m-d');
        $tue = $anchorMon->modify('+1 day')->format('Y-m-d');
        $wed = $anchorMon->modify('+2 days')->format('Y-m-d');
        $thu = $anchorMon->modify('+3 days')->format('Y-m-d');
        $fri = $anchorMon->modify('+4 days')->format('Y-m-d');

        $pastCompletedDate = $anchorMon->modify('-14 days')->format('Y-m-d');
        $pastRejectedDate = $anchorMon->modify('-21 days')->format('Y-m-d');
        $pastCancelledDate = $anchorMon->modify('-28 days')->format('Y-m-d');

        $subBase = $anchorMon->modify('-7 days');

        $requestRows = [
            [
                'code' => 'MAY-2026-0142',
                'hall' => 'merkez-konferans',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Bilim ve Toplum Buluşması',
                'event_type' => 'panel',
                'expected_attendees' => 180,
                'description' => 'Bilimsel araştırmaların toplumsal etkisini öğrenciler ve akademisyenlerle ele almak; disiplinler arası bilgi paylaşımını ve üniversite–toplum etkileşimini güçlendirmek.',
                'event_date' => $thu,
                'start_time' => '14:00',
                'end_time' => '16:00',
                'equipment' => ['projection', 'microphone', 'sound'],
                'notes' => 'Sunum için HDMI bağlantısı ve konuşmacılar için sahnede 3 sandalye talep ediyoruz.',
                'status' => 'pending',
                'submitted_at' => $subBase->modify('+5 days')->format('Y-m-d') . ' 09:42:00',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'decision_note' => null,
            ],
            [
                'code' => 'MAY-2026-0140',
                'hall' => 'ikinci-konferans',
                'user' => 'ahmet.akkaya',
                'unit' => 'ogrenci-isleri',
                'title' => 'Sosyal Sorumluluk Forumu',
                'event_type' => 'conference',
                'expected_attendees' => 150,
                'description' => 'Öğrenci topluluklarının sosyal sorumluluk projelerini sunduğu yıllık değerlendirme forumu.',
                'event_date' => $mon,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'equipment' => ['projection', 'sound'],
                'notes' => null,
                'status' => 'pending',
                'submitted_at' => $subBase->modify('+4 days')->format('Y-m-d') . ' 15:10:00',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'decision_note' => null,
            ],
            [
                'code' => 'MAY-2026-0139',
                'hall' => 'merkez-konferans',
                'user' => 'omer.dikbasan',
                'unit' => 'muhendislik',
                'title' => 'Öğrenci Topluluğu Buluşması',
                'event_type' => 'meeting',
                'expected_attendees' => 110,
                'description' => 'Dönem içi topluluk etkinlik takviminin planlanması.',
                'event_date' => $wed,
                'start_time' => '11:00',
                'end_time' => '12:30',
                'equipment' => ['projection', 'microphone'],
                'notes' => null,
                'status' => 'pending',
                'submitted_at' => $subBase->modify('+4 days')->format('Y-m-d') . ' 11:20:00',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'decision_note' => null,
            ],
            [
                'code' => 'MAY-2026-0136',
                'hall' => 'merkez-konferans',
                'user' => 'omer.dikbasan',
                'unit' => 'muhendislik',
                'title' => 'Akademik Kurul',
                'event_type' => 'meeting',
                'expected_attendees' => 95,
                'description' => 'Fakülte dönem ortası akademik kurul toplantısı.',
                'event_date' => $thu,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'equipment' => ['projection', 'sound'],
                'notes' => null,
                'status' => 'approved',
                'submitted_at' => $subBase->modify('+1 day')->format('Y-m-d') . ' 10:00:00',
                'reviewed_by' => 'fetret.zaman',
                'reviewed_at' => $subBase->modify('+2 days')->format('Y-m-d') . ' 11:30:00',
                'decision_note' => 'Salon ve teknik donanım uygunluğu onaylanmıştır.',
            ],
            [
                'code' => 'MAY-2026-0135',
                'hall' => 'ikinci-seminer',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Girişimcilik Atölyesi',
                'event_type' => 'workshop',
                'expected_attendees' => 75,
                'description' => 'Öğrencilere yönelik iş modeli geliştirme ve prototipleme atölyesi.',
                'event_date' => $tue,
                'start_time' => '10:00',
                'end_time' => '12:00',
                'equipment' => ['projection', 'microphone'],
                'notes' => null,
                'status' => 'approved',
                'submitted_at' => $subBase->format('Y-m-d') . ' 14:00:00',
                'reviewed_by' => 'fetret.zaman',
                'reviewed_at' => $subBase->modify('+1 day')->format('Y-m-d') . ' 09:45:00',
                'decision_note' => 'Uygun görülmüştür.',
            ],
            [
                'code' => 'MAY-2026-0131',
                'hall' => 'merkez-seminer',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Sürdürülebilir Kampüs Paneli',
                'event_type' => 'panel',
                'expected_attendees' => 60,
                'description' => 'Kampüste enerji verimliliği ve sıfır atık uygulamaları paneli.',
                'event_date' => $fri,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'equipment' => ['projection', 'microphone'],
                'notes' => null,
                'status' => 'approved',
                'submitted_at' => $subBase->modify('-1 day')->format('Y-m-d') . ' 11:15:00',
                'reviewed_by' => 'fetret.zaman',
                'reviewed_at' => $subBase->format('Y-m-d') . ' 16:00:00',
                'decision_note' => 'Talep onaylandı.',
            ],
            [
                'code' => 'MAY-2026-0108',
                'hall' => 'merkez-konferans',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Akademik Uyum Semineri',
                'event_type' => 'seminar',
                'expected_attendees' => 200,
                'description' => 'Yeni öğrencilerin akademik süreçlere, kampüs olanaklarına ve birim hizmetlerine uyumunu destekleyen bilgilendirme semineri.',
                'event_date' => $pastCompletedDate,
                'start_time' => '10:00',
                'end_time' => '12:00',
                'equipment' => ['projection', 'sound', 'microphone'],
                'notes' => null,
                'status' => 'completed',
                'submitted_at' => $anchorMon->modify('-18 days')->format('Y-m-d') . ' 09:20:00',
                'reviewed_by' => 'fetret.zaman',
                'reviewed_at' => $anchorMon->modify('-17 days')->format('Y-m-d') . ' 14:15:00',
                'decision_note' => 'Salon ve teknik donanım uygunluğu kontrol edilmiştir. Talep onaylanmıştır.',
                'completed_at' => $pastCompletedDate . ' 12:00:00',
            ],
            [
                'code' => 'MAY-2026-0097',
                'hall' => 'merkez-seminer',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Öğrenci Projeleri Sergisi',
                'event_type' => 'conference',
                'expected_attendees' => 140,
                'description' => 'Bitirme projelerinin poster ve demo sunumu.',
                'event_date' => $pastRejectedDate,
                'start_time' => '14:00',
                'end_time' => '16:00',
                'equipment' => ['projection'],
                'notes' => null,
                'status' => 'rejected',
                'submitted_at' => $anchorMon->modify('-26 days')->format('Y-m-d') . ' 13:00:00',
                'reviewed_by' => 'fetret.zaman',
                'reviewed_at' => $anchorMon->modify('-25 days')->format('Y-m-d') . ' 10:30:00',
                'decision_note' => 'Kapasite uygun değil (salon kapasitesi 80 kişi).',
            ],
            [
                'code' => 'MAY-2026-0090',
                'hall' => 'ikinci-seminer',
                'user' => 'mehmet.yanbasan',
                'unit' => 'muhendislik',
                'title' => 'Kulüp Tanıtım Toplantısı',
                'event_type' => 'meeting',
                'expected_attendees' => 50,
                'description' => 'Yeni dönem kulüp üyelik bilgilendirmesi.',
                'event_date' => $pastCancelledDate,
                'start_time' => '11:00',
                'end_time' => '12:00',
                'equipment' => ['projection'],
                'notes' => null,
                'status' => 'cancelled',
                'submitted_at' => $anchorMon->modify('-33 days')->format('Y-m-d') . ' 09:00:00',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'decision_note' => null,
                'cancelled_at' => $anchorMon->modify('-30 days')->format('Y-m-d') . ' 15:20:00',
            ],
        ];

        $requestIds = [];
        $unitNamesBySlug = [
            'rektorluk' => 'Rektörlük',
            'sks' => 'SKS Daire Başkanlığı',
            'muhendislik' => 'Mühendislik Fakültesi',
            'fen-edebiyat' => 'Fen-Edebiyat Fakültesi',
            'ogrenci-isleri' => 'Öğrenci İşleri Daire Başkanlığı',
        ];
        $userLookup = [];
        foreach ($userRows as $u) {
            $userLookup[$u['username']] = $u;
        }

        foreach ($requestRows as $row) {
            $existing = db_fetch_value('SELECT id FROM hall_requests WHERE code = ?', [$row['code']]);
            if ($existing !== null) {
                $requestIds[$row['code']] = (int) $existing;
                continue;
            }
            $requester = $userLookup[$row['user']];
            $requestIds[$row['code']] = db_insert('hall_requests', [
                'code' => $row['code'],
                'hall_id' => $hallIds[$row['hall']],
                'user_id' => $userIds[$row['user']],
                'unit_id' => $unitIds[$row['unit']],
                'title' => $row['title'],
                'event_type' => $row['event_type'],
                'expected_attendees' => $row['expected_attendees'],
                'description' => $row['description'],
                'event_date' => $row['event_date'],
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'contact_name' => $requester['name'],
                'contact_unit_id' => $unitIds[$row['unit']],
                'contact_unit_name' => $unitNamesBySlug[$row['unit']],
                'contact_email' => $requester['email'],
                'contact_phone' => $requester['phone'],
                'equipment_json' => json_encode($row['equipment'], JSON_UNESCAPED_UNICODE),
                'notes' => $row['notes'],
                'terms_accepted' => 1,
                'status' => $row['status'],
                'submitted_at' => $row['submitted_at'],
                'reviewed_by' => $row['reviewed_by'] !== null ? $userIds[$row['reviewed_by']] : null,
                'reviewed_at' => $row['reviewed_at'],
                'decision_note' => $row['decision_note'],
                'cancelled_at' => $row['cancelled_at'] ?? null,
                'completed_at' => $row['completed_at'] ?? null,
                'created_at' => $row['submitted_at'] ?? $now,
                'updated_at' => $now,
            ]);
            $counts['hall_requests']++;
        }

        /* 5. Tamamlanan etkinlik için taslak rapor ------------------------ */
        if (isset($requestIds['MAY-2026-0108'])) {
            $repExists = db_fetch_value('SELECT id FROM event_reports WHERE request_id = ?', [$requestIds['MAY-2026-0108']]);
            if ($repExists === null) {
                db_insert('event_reports', [
                    'request_id' => $requestIds['MAY-2026-0108'],
                    'user_id' => $userIds['mehmet.yanbasan'],
                    'actual_attendees' => 164,
                    'actual_duration' => '2 saat',
                    'outcome' => 'Seminer 164 katılımcıyla planlanan saat aralığında gerçekleştirildi. Akademik danışmanlık, öğrenci hizmetleri ve kampüs olanakları hakkında bilgi verildi.',
                    'feedback' => 'Ses sistemi ve projeksiyon sorunsuz çalıştı. Sonraki etkinliklerde kayıt masası için ek yönlendirme levhaları önerilmektedir.',
                    'status' => 'draft',
                    'submitted_at' => null,
                    'created_at' => $anchorMon->modify('-13 days')->format('Y-m-d') . ' 11:00:00',
                    'updated_at' => $now,
                ]);
                $counts['event_reports']++;
            }
        }

        /* 6. Birim klasörleri ve örnek kurumsal belgeler ------------------ */
        $folderRows = [
            ['unit' => 'muhendislik', 'name' => 'Mühendislik Fakültesi Belgeleri', 'scope' => 'unit'],
            ['unit' => 'sks', 'name' => 'SKS Yönergeleri ve Rehberler', 'scope' => 'all'],
            ['unit' => 'rektorluk', 'name' => 'Rektörlük Kurumsal Esaslar', 'scope' => 'all'],
        ];

        $folderIds = [];
        foreach ($folderRows as $row) {
            $existing = db_fetch_value(
                'SELECT id FROM folders WHERE unit_id = ? AND name = ?',
                [$unitIds[$row['unit']], $row['name']]
            );
            if ($existing !== null) {
                $folderIds[$row['unit']] = (int) $existing;
                continue;
            }
            $folderIds[$row['unit']] = db_insert('folders', [
                'unit_id' => $unitIds[$row['unit']],
                'parent_id' => null,
                'name' => $row['name'],
                'scope' => $row['scope'],
                'created_by' => $userIds['ahmet.kart'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $counts['folders']++;
        }

        $docRows = [
            [
                'code' => 'BEL-2026-0048',
                'unit' => 'sks',
                'uploader' => 'fetret.zaman',
                'title' => '2026–2027 Etkinlik Organizasyon Rehberi',
                'original_name' => '2026–2027 Etkinlik Organizasyon Rehberi.pdf',
                'file_ext' => 'PDF',
                'mime_type' => 'application/pdf',
                'file_size' => 1887436,
                'page_count' => 12,
                'version' => '1.2',
                'access_scope' => 'all',
                'tags' => 'etkinlik,sks,rehber',
            ],
            [
                'code' => 'BEL-2026-0047',
                'unit' => 'muhendislik',
                'uploader' => 'omer.dikbasan',
                'title' => 'Birim Faaliyet Planı',
                'original_name' => 'Birim Faaliyet Planı.xlsx',
                'file_ext' => 'XLSX',
                'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'file_size' => 348160,
                'page_count' => null,
                'version' => '2.0',
                'access_scope' => 'unit',
                'tags' => 'plan,muhendislik',
            ],
            [
                'code' => 'BEL-2026-0045',
                'unit' => 'rektorluk',
                'uploader' => 'ahmet.kart',
                'title' => 'Kurumsal Yazışma Esasları',
                'original_name' => 'Kurumsal Yazışma Esasları.pdf',
                'file_ext' => 'PDF',
                'mime_type' => 'application/pdf',
                'file_size' => 737280,
                'page_count' => 18,
                'version' => '1.0',
                'access_scope' => 'all',
                'tags' => 'yazisma,rektorluk',
            ],
            [
                'code' => 'BEL-2026-0042',
                'unit' => 'sks',
                'uploader' => 'fetret.zaman',
                'title' => 'Salon Kullanım Yönergesi',
                'original_name' => 'Salon Kullanım Yönergesi.pdf',
                'file_ext' => 'PDF',
                'mime_type' => 'application/pdf',
                'file_size' => 573440,
                'page_count' => 8,
                'version' => '1.0',
                'access_scope' => 'all',
                'tags' => 'salon,yonerge,sks',
            ],
        ];

        foreach ($docRows as $row) {
            $existing = db_fetch_value('SELECT id FROM documents WHERE code = ?', [$row['code']]);
            if ($existing !== null) {
                continue;
            }
            db_insert('documents', [
                'code' => $row['code'],
                'folder_id' => $folderIds[$row['unit']] ?? null,
                'unit_id' => $unitIds[$row['unit']],
                'uploaded_by' => $userIds[$row['uploader']],
                'title' => $row['title'],
                'original_name' => $row['original_name'],
                'stored_path' => 'seed/' . strtolower($row['code']) . '.' . strtolower($row['file_ext']),
                'file_ext' => $row['file_ext'],
                'mime_type' => $row['mime_type'],
                'file_size' => $row['file_size'],
                'page_count' => $row['page_count'],
                'version' => $row['version'],
                'access_scope' => $row['access_scope'],
                'tags' => $row['tags'],
                'ai_summary_json' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $counts['documents']++;
        }

        /* 7. İlk bildirimler ve denetim kayıtları ------------------------- */
        if ((int) db_fetch_value('SELECT COUNT(*) FROM notifications') === 0) {
            notify_user(
                $userIds['mehmet.yanbasan'],
                'report_reminder',
                'Etkinlik sonrası raporunuz bekleniyor',
                'Akademik Uyum Semineri (MAY-2026-0108) için etkinlik raporunuzu tamamlayabilirsiniz.',
                'request-detail.php?kod=MAY-2026-0108'
            );
            notify_user(
                $userIds['fetret.zaman'],
                'request_submitted',
                'Yeni salon talebi onay bekliyor',
                'Bilim ve Toplum Buluşması (MAY-2026-0142) SKS değerlendirmesi için iletildi.',
                'sks-review.php?kod=MAY-2026-0142'
            );
            $counts['notifications'] += 2;
        }

        if ((int) db_fetch_value('SELECT COUNT(*) FROM audit_logs') === 0) {
            $adminActor = ['id' => $userIds['ahmet.kart'], 'name' => 'Ahmet Şerif Kart'];
            $sksActor = ['id' => $userIds['fetret.zaman'], 'name' => 'Fetret Zaman'];
            $userActor = ['id' => $userIds['mehmet.yanbasan'], 'name' => 'Mehmet Yanbasan'];

            audit_log('user.activated', 'user', $userIds['ahmet.akkaya'], 'Hesap aktifleştirildi (Ahmet Akkaya)', [], $adminActor);
            audit_log('user.deactivated', 'user', $userIds['haktan.temur'], 'Hesap pasife alındı (Haktan Temur)', [], $adminActor);
            audit_log('request.submitted', 'request', $requestIds['MAY-2026-0142'], 'Salon talebi SKS onayına gönderildi (MAY-2026-0142)', [], $userActor);
            audit_log('request.approved', 'request', $requestIds['MAY-2026-0108'], 'SKS onayı verildi (MAY-2026-0108)', [], $sksActor);
            $counts['audit_logs'] += 4;
        }
    });

    echo '[' . db_driver() . "] Demo verileri yüklendi:\n";
    foreach ($counts as $table => $added) {
        echo sprintf("  - %-16s +%d\n", $table, $added);
    }
    echo "\nDemo hesaplar (@bartin.edu.tr):\n";
    foreach ($userRows as $u) {
        echo sprintf(
            "  - %-7s (%-7s) : %-16s | %-32s | %s\n",
            $u['role'],
            $u['status'],
            $u['username'],
            $u['email'],
            $u['password']
        );
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Seed hatası: {$e->getMessage()}\n");
    exit(1);
}
