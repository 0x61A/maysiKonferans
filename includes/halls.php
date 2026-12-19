<?php

/**
 * Konferans salonları, haftalık takvim, talep yaşam döngüsü ve etkinlik sonrası rapor iş mantığı.
 */

declare(strict_types=1);

/** Etkinlik türü anahtar -> Türkçe etiketler. */
function event_type_labels(): array
{
    return [
        'panel' => 'Panel / Söyleşi',
        'seminar' => 'Seminer',
        'conference' => 'Konferans',
        'workshop' => 'Atölye',
        'meeting' => 'Toplantı',
    ];
}

/** Donanım anahtar -> Türkçe etiketler. */
function equipment_labels(): array
{
    return [
        'projection' => 'Projeksiyon',
        'microphone' => 'Kablosuz mikrofon',
        'sound' => 'Ses sistemi',
        'recording' => 'Kayıt / canlı yayın',
        'stage' => 'Sahne',
    ];
}

/** Talep formunda seçilebilen teknik ihtiyaç seçenekleri. */
function request_equipment_options(): array
{
    return [
        'projection' => 'Projeksiyon / sunum ekranı',
        'microphone' => 'Kablosuz mikrofon (2 adet)',
        'sound' => 'Ses sistemi',
        'recording' => 'Kayıt / canlı yayın',
    ];
}

function tr_months(): array
{
    return ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
}

function tr_short_months(): array
{
    return ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
}

function tr_days(): array
{
    return ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
}

function tr_short_days(): array
{
    return ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
}

/** "2026-11-12" -> "12 Kas" */
function format_tr_short_date(string $ymd): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    if ($dt === false) {
        return $ymd;
    }

    return sprintf('%02d %s', (int) $dt->format('j'), tr_short_months()[(int) $dt->format('n') - 1]);
}

/** "2026-11-12" -> "12 Kasım 2026" */
function format_tr_ymd_date(string $ymd): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    if ($dt === false) {
        return $ymd;
    }

    return sprintf('%d %s %d', (int) $dt->format('j'), tr_months()[(int) $dt->format('n') - 1], (int) $dt->format('Y'));
}

/** "2026-11-12" -> "12 Kasım 2026, Perşembe" */
function format_tr_day_date(string $ymd): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    if ($dt === false) {
        return $ymd;
    }

    return sprintf(
        '%d %s %d, %s',
        (int) $dt->format('j'),
        tr_months()[(int) $dt->format('n') - 1],
        (int) $dt->format('Y'),
        tr_days()[(int) $dt->format('w')]
    );
}

/** "14:00", "16:00" -> "14.00 – 16.00" */
function format_time_range(string $start, string $end): string
{
    return str_replace(':', '.', $start) . ' – ' . str_replace(':', '.', $end);
}

/** "14:00", "16:00" -> "2 saat", "11:00", "12:30" -> "1,5 saat" */
function format_duration_label(string $start, string $end): string
{
    $toMin = static function (string $hhmm): int {
        if (!preg_match('/^(\d{2}):(\d{2})$/', $hhmm, $m)) {
            return 0;
        }
        return ((int) $m[1]) * 60 + (int) $m[2];
    };

    $diff = max(0, $toMin($end) - $toMin($start));
    if ($diff === 0) {
        return '—';
    }
    if ($diff < 60) {
        return $diff . ' dakika';
    }
    if ($diff % 60 === 0) {
        return ($diff / 60) . ' saat';
    }

    return number_format($diff / 60, 1, ',', '.') . ' saat';
}

/** "12:30" -> 12.5 */
function time_to_float(string $hhmm): float
{
    if (!preg_match('/^(\d{2}):(\d{2})$/', $hhmm, $m)) {
        return 0.0;
    }

    return (int) $m[1] + ((int) $m[2]) / 60.0;
}

/** Varsayılan rezervasyon tarihini (geçerli hafta içi ya da bir sonraki Pazartesi) döndürür. */
function default_booking_date(?string $candidate = null): string
{
    if (is_string($candidate) && $candidate !== '') {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $candidate);
        if ($dt !== false && $dt->format('Y-m-d') === $candidate) {
            return $candidate;
        }
    }

    $now = new DateTimeImmutable('now');
    $dow = (int) $now->format('N');
    if ($dow <= 5 && $now->format('H:i') < '17:00') {
        return $now->format('Y-m-d');
    }

    return $now->modify('next monday')->format('Y-m-d');
}

/** Bitiş saati geçmiş onaylı talepleri otomatik "completed" durumuna geçirir. */
function sync_completed_requests(): int
{
    if (!empty($GLOBALS['__synced_completed'])) {
        return 0;
    }
    $GLOBALS['__synced_completed'] = true;

    if (!db_is_ready()) {
        return 0;
    }

    $nowDt = new DateTimeImmutable('now');
    $today = $nowDt->format('Y-m-d');
    $nowTime = $nowDt->format('H:i');
    $stamp = $nowDt->format('Y-m-d H:i:s');

    return db_execute(
        "UPDATE hall_requests
         SET status = 'completed', completed_at = COALESCE(completed_at, ?), updated_at = ?
         WHERE status = 'approved' AND (event_date < ? OR (event_date = ? AND end_time <= ?))",
        [$stamp, $stamp, $today, $today, $nowTime]
    );
}

/** Aktif kurumsal birimleri döndürür. */
function units_find_active(): array
{
    return db_fetch_all(
        'SELECT id, slug, name, short_name FROM units WHERE is_active = 1 ORDER BY name ASC'
    );
}

/** DB salon satırını uygulama yapısına çevirir. */
function hall_hydrate(array $row): array
{
    $features = json_decode((string) ($row['features_json'] ?? '[]'), true);
    $eqKeys = json_decode((string) ($row['equipment_keys_json'] ?? '[]'), true);

    return [
        'id' => (int) $row['id'],
        'slug' => (string) $row['slug'],
        'name' => (string) $row['name'],
        'campus' => (string) $row['campus'],
        'capacity' => (int) $row['capacity'],
        'features' => is_array($features) ? $features : [],
        'equipment_keys' => is_array($eqKeys) ? $eqKeys : [],
        'hours_label' => (string) ($row['hours_label'] ?? 'Hafta içi 09.00 – 18.00'),
        'open_time' => (string) ($row['open_time'] ?? '09:00'),
        'close_time' => (string) ($row['close_time'] ?? '18:00'),
        'photo' => (string) ($row['photo'] ?? ''),
        'is_accessible' => !empty($row['is_accessible']),
        'is_active' => !empty($row['is_active']),
    ];
}

/** Aktif kampüs adlarını döndürür. */
function hall_campuses(): array
{
    $rows = db_fetch_all(
        'SELECT DISTINCT campus FROM halls WHERE is_active = 1 ORDER BY id ASC'
    );

    return array_values(array_map(static fn (array $r): string => (string) $r['campus'], $rows));
}

/** ID ile aktif salonu döndürür. */
function hall_find_by_id(int $hallId): ?array
{
    if ($hallId <= 0) {
        return null;
    }

    $row = db_fetch_one('SELECT * FROM halls WHERE id = ? AND is_active = 1 LIMIT 1', [$hallId]);

    return $row !== null ? hall_hydrate($row) : null;
}

/** Salonları kampüs, kapasite, donanım ve arama metnine göre filtreler. */
function hall_find_all(array $filters = []): array
{
    $where = ['is_active = 1'];
    $params = [];

    $campus = trim((string) ($filters['campus'] ?? ''));
    if ($campus !== '') {
        $where[] = 'campus = ?';
        $params[] = $campus;
    }

    $capacity = trim((string) ($filters['capacity'] ?? ''));
    if ($capacity === '100') {
        $where[] = 'capacity <= 100';
    } elseif ($capacity === '250') {
        $where[] = 'capacity <= 250';
    } elseif ($capacity === '500') {
        $where[] = 'capacity > 250';
    }

    $sql = 'SELECT * FROM halls WHERE ' . implode(' AND ', $where) . ' ORDER BY id ASC';
    $rows = array_map('hall_hydrate', db_fetch_all($sql, $params));

    $equipment = trim((string) ($filters['equipment'] ?? ''));
    if ($equipment !== '') {
        $rows = array_values(array_filter(
            $rows,
            static fn (array $h): bool => in_array($equipment, $h['equipment_keys'], true)
        ));
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $rows = array_values(array_filter(
            $rows,
            static function (array $h) use ($q): bool {
                $haystack = $h['name'] . ' ' . $h['campus'] . ' ' . implode(' ', $h['features']);
                return mb_stripos($haystack, $q, 0, 'UTF-8') !== false;
            }
        ));
    }

    return $rows;
}

/** Belirtilen salon ve tarih-saat aralığıyla çakışan onaylı/bekleyen talepleri döndürür. */
function hall_conflicts(
    int $hallId,
    string $eventDate,
    string $startTime,
    string $endTime,
    ?int $excludeRequestId = null
): array {
    $sql = "SELECT id, code, title, start_time, end_time, status
            FROM hall_requests
            WHERE hall_id = ?
              AND event_date = ?
              AND status IN ('approved', 'pending')
              AND start_time < ?
              AND end_time > ?";
    $params = [$hallId, $eventDate, $endTime, $startTime];

    if ($excludeRequestId !== null && $excludeRequestId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeRequestId;
    }

    $sql .= ' ORDER BY start_time ASC';

    return db_fetch_all($sql, $params);
}

/** Tarihin hafta içi (Pazartesi–Cuma) olup olmadığını kontrol eder. */
function hall_is_weekday(string $eventDate): bool
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $eventDate);
    if ($dt === false || $dt->format('Y-m-d') !== $eventDate) {
        return false;
    }

    return (int) $dt->format('N') <= 5;
}

/** Rezervasyon tarih/saat aralığını hafta içi, mesai saati ve çakışma kurallarına göre doğrular. */
function hall_validate_booking_slot(
    array $hall,
    string $eventDate,
    string $startTime,
    string $endTime,
    ?int $excludeRequestId = null
): ?string {
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $eventDate);
    if ($dt === false || $dt->format('Y-m-d') !== $eventDate) {
        return 'Etkinlik tarihi geçerli bir tarih olmalıdır (YYYY-AA-GG).';
    }

    if (!hall_is_weekday($eventDate)) {
        return 'Salon rezervasyonları yalnızca hafta içi (Pazartesi–Cuma) günler için oluşturulabilir.';
    }

    $slotErr = validate_time_slot(
        $startTime,
        $endTime,
        (string) ($hall['open_time'] ?? '09:00'),
        (string) ($hall['close_time'] ?? '18:00')
    );
    if ($slotErr !== null) {
        return $slotErr;
    }

    $conflicts = hall_conflicts((int) $hall['id'], $eventDate, $startTime, $endTime, $excludeRequestId);
    if ($conflicts !== []) {
        $first = $conflicts[0];
        $kind = $first['status'] === 'approved' ? 'onaylı etkinlik' : 'onay bekleyen talep';
        return sprintf(
            'Seçilen aralık %s (%s) ile çakışıyor (%s).',
            format_time_range((string) $first['start_time'], (string) $first['end_time']),
            $kind,
            (string) $first['title']
        );
    }

    return null;
}

/** Takvim ve talep formunda kullanılacak 30 dakikalık saat seçeneklerini döndürür. */
function hall_time_options(string $open = '09:00', string $close = '18:00', int $stepMinutes = 30): array
{
    $toMin = static function (string $hhmm): int {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $h * 60 + $m;
    };

    $startMin = $toMin($open);
    $endMin = $toMin($close);
    $options = [];

    for ($m = $startMin; $m <= $endMin; $m += $stepMinutes) {
        $hhmm = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        $options[$hhmm] = str_replace(':', '.', $hhmm);
    }

    return $options;
}

/** Verilen hafta için Pazartesi–Cuma takvim verisini ve slotları üretir. */
function hall_week_schedule(array $hall, string $referenceDate, ?array $selectedSlot = null): array
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $referenceDate);
    if ($dt === false) {
        $dt = new DateTimeImmutable(default_booking_date());
    }

    $dow = (int) $dt->format('N');
    $monday = $dow <= 5 ? $dt->modify('-' . ($dow - 1) . ' days') : $dt->modify('next monday');
    $friday = $monday->modify('+4 days');

    $mondayYmd = $monday->format('Y-m-d');
    $fridayYmd = $friday->format('Y-m-d');
    $todayYmd = (new DateTimeImmutable('today'))->format('Y-m-d');

    $days = [];
    $dayDates = [];
    $dayOptions = [];
    $todayIdx = -1;
    $shortDays = tr_short_days();

    for ($i = 0; $i < 5; $i++) {
        $dayDt = $monday->modify('+' . $i . ' days');
        $ymd = $dayDt->format('Y-m-d');
        $days[$i] = sprintf('%02d %s', (int) $dayDt->format('j'), $shortDays[(int) $dayDt->format('w')]);
        $dayDates[$i] = $ymd;
        $dayOptions[$ymd] = format_tr_day_date($ymd);
        if ($ymd === $todayYmd) {
            $todayIdx = $i;
        }
    }

    if ((int) $monday->format('n') === (int) $friday->format('n')) {
        $weekLabel = sprintf(
            '%d – %d %s %d',
            (int) $monday->format('j'),
            (int) $friday->format('j'),
            tr_months()[(int) $friday->format('n') - 1],
            (int) $friday->format('Y')
        );
    } else {
        $weekLabel = sprintf(
            '%d %s – %d %s %d',
            (int) $monday->format('j'),
            tr_short_months()[(int) $monday->format('n') - 1],
            (int) $friday->format('j'),
            tr_short_months()[(int) $friday->format('n') - 1],
            (int) $friday->format('Y')
        );
    }

    $rows = db_fetch_all(
        "SELECT id, code, title, event_date, start_time, end_time, status
         FROM hall_requests
         WHERE hall_id = ?
           AND event_date BETWEEN ? AND ?
           AND status IN ('approved', 'pending')
         ORDER BY event_date ASC, start_time ASC",
        [(int) $hall['id'], $mondayYmd, $fridayYmd]
    );

    $dateToIndex = array_flip($dayDates);
    $slots = [];

    foreach ($rows as $row) {
        $ymd = (string) $row['event_date'];
        if (!isset($dateToIndex[$ymd])) {
            continue;
        }
        $slots[] = [
            'day' => $dateToIndex[$ymd],
            'start' => time_to_float((string) $row['start_time']),
            'end' => time_to_float((string) $row['end_time']),
            'title' => (string) $row['title'],
            'state' => $row['status'] === 'approved' ? 'busy' : 'pending',
            'note' => $row['status'] === 'pending' ? 'Onay bekliyor' : '',
        ];
    }

    if (
        $selectedSlot !== null
        && !empty($selectedSlot['available'])
        && isset($dateToIndex[$selectedSlot['date'] ?? ''])
    ) {
        $slots[] = [
            'day' => $dateToIndex[$selectedSlot['date']],
            'start' => time_to_float((string) $selectedSlot['start']),
            'end' => time_to_float((string) $selectedSlot['end']),
            'title' => 'Yeni salon talebiniz',
            'state' => 'selected',
            'note' => 'Seçili · Müsait',
        ];
    }

    return [
        'week_label' => $weekLabel,
        'week_start' => $mondayYmd,
        'week_end' => $fridayYmd,
        'prev_week' => $monday->modify('-7 days')->format('Y-m-d'),
        'next_week' => $monday->modify('+7 days')->format('Y-m-d'),
        'today' => $todayIdx,
        'days' => $days,
        'day_dates' => $dayDates,
        'day_options' => $dayOptions,
        'start_hour' => (int) substr((string) ($hall['open_time'] ?? '09:00'), 0, 2),
        'end_hour' => (int) substr((string) ($hall['close_time'] ?? '18:00'), 0, 2),
        'slots' => $slots,
    ];
}

/** Benzersiz sıralı başvuru kodu üretir (MAY-YYYY-NNNN). */
function request_generate_code(?string $year = null): string
{
    $year ??= date('Y');
    $prefix = 'MAY-' . $year . '-';

    $lastCode = db_fetch_value(
        'SELECT code FROM hall_requests WHERE code LIKE ? ORDER BY code DESC LIMIT 1',
        [$prefix . '%']
    );

    $nextSeq = 1;
    if (is_string($lastCode) && preg_match('/^MAY-\d{4}-(\d+)$/', $lastCode, $m)) {
        $nextSeq = ((int) $m[1]) + 1;
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/** Talebi ilişkili salon, kullanıcı, birim, inceleyen ve rapor alanlarıyla birlikte getirir. */
function request_find_by_code(string $code): ?array
{
    $code = trim($code);
    if ($code === '') {
        return null;
    }

    $row = db_fetch_one(
        'SELECT r.*,
                h.name AS hall_name, h.campus AS hall_campus, h.capacity AS hall_capacity,
                h.open_time AS hall_open_time, h.close_time AS hall_close_time,
                req.name AS requester_name, req.email AS requester_email,
                un.name AS unit_name, un.short_name AS unit_short_name,
                rev.name AS reviewer_name, rev.role AS reviewer_role,
                rep.id AS report_id, rep.status AS report_status
         FROM hall_requests r
         INNER JOIN halls h ON h.id = r.hall_id
         INNER JOIN users req ON req.id = r.user_id
         INNER JOIN units un ON un.id = r.unit_id
         LEFT JOIN users rev ON rev.id = r.reviewed_by
         LEFT JOIN event_reports rep ON rep.request_id = r.id
         WHERE r.code = ?
         LIMIT 1',
        [$code]
    );

    if ($row === null) {
        return null;
    }

    $row['equipment'] = json_decode((string) ($row['equipment_json'] ?? '[]'), true) ?: [];

    return $row;
}

/** ID ile talep detayını getirir. */
function request_find_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $code = db_fetch_value('SELECT code FROM hall_requests WHERE id = ? LIMIT 1', [$id]);

    return is_string($code) ? request_find_by_code($code) : null;
}

/** Kullanıcının talebi görüntüleme yetkisi var mı? */
function request_can_view(array $request, array $user): bool
{
    return (int) $request['user_id'] === (int) $user['id']
        || in_array($user['role'], ['sks', 'admin'], true);
}

/** Kullanıcının talebi düzenleme yetkisi var mı? */
function request_can_edit(array $request, array $user): bool
{
    return (int) $request['user_id'] === (int) $user['id']
        && in_array($request['status'], ['draft', 'pending'], true);
}

/** Kullanıcının talebi iptal etme yetkisi var mı? */
function request_can_cancel(array $request, array $user): bool
{
    if ((int) $request['user_id'] !== (int) $user['id']) {
        return false;
    }

    if (in_array($request['status'], ['draft', 'pending'], true)) {
        return true;
    }

    if ($request['status'] === 'approved') {
        $startStamp = $request['event_date'] . ' ' . $request['start_time'];
        return $startStamp > (new DateTimeImmutable('now'))->format('Y-m-d H:i');
    }

    return false;
}

/** Başvuru eklerini döndürür. */
function request_attachments(int $requestId): array
{
    return db_fetch_all(
        'SELECT * FROM request_attachments WHERE request_id = ? ORDER BY id ASC',
        [$requestId]
    );
}

/** Etkinlik sonrası raporu getirir. */
function report_find_by_request(int $requestId): ?array
{
    return db_fetch_one('SELECT * FROM event_reports WHERE request_id = ? LIMIT 1', [$requestId]);
}

/** Rapor eklerini döndürür. */
function report_attachments(int $reportId): array
{
    return db_fetch_all(
        'SELECT * FROM report_attachments WHERE report_id = ? ORDER BY id ASC',
        [$reportId]
    );
}

/** Talep işlem geçmişini denetim kayıtlarından getirir. */
function request_audit_history(int $requestId): array
{
    return db_fetch_all(
        "SELECT * FROM audit_logs WHERE entity_type = 'request' AND entity_id = ? ORDER BY created_at DESC, id DESC",
        [$requestId]
    );
}

/** Talep detayındaki süreç zaman çizelgesini oluşturur. */
function request_timeline(array $request, ?array $report): array
{
    $items = [];
    $status = (string) $request['status'];

    if ($status === 'draft') {
        $items[] = [
            'icon' => 'file-pen-line',
            'title' => 'Taslak oluşturuldu',
            'date' => format_tr_date((string) $request['created_at'], true),
            'note' => (string) $request['requester_name'],
            'waiting' => true,
        ];
        return $items;
    }

    $items[] = [
        'icon' => 'circle-check',
        'title' => 'Talep oluşturuldu',
        'date' => format_tr_date((string) ($request['submitted_at'] ?: $request['created_at']), true),
        'note' => (string) $request['requester_name'],
    ];

    if ($status === 'pending') {
        $items[] = [
            'icon' => 'clock-3',
            'title' => 'SKS değerlendirmesi bekleniyor',
            'date' => 'Sıradaki adım',
            'note' => 'Başvuru onay kuyruğunda',
            'waiting' => true,
        ];
        return $items;
    }

    if ($status === 'rejected') {
        $items[] = [
            'icon' => 'x',
            'title' => 'SKS tarafından reddedildi',
            'date' => format_tr_date((string) ($request['reviewed_at'] ?? ''), true),
            'note' => (string) ($request['reviewer_name'] ?: 'SKS Personeli'),
        ];
        return $items;
    }

    if ($status === 'cancelled') {
        if (!empty($request['reviewed_at'])) {
            $items[] = [
                'icon' => 'circle-check',
                'title' => 'SKS onayı verildi',
                'date' => format_tr_date((string) $request['reviewed_at'], true),
                'note' => (string) ($request['reviewer_name'] ?: 'SKS Personeli'),
            ];
        }
        $items[] = [
            'icon' => 'x',
            'title' => 'Talep iptal edildi',
            'date' => format_tr_date((string) ($request['cancelled_at'] ?? ''), true),
            'note' => (string) $request['requester_name'],
        ];
        return $items;
    }

    $items[] = [
        'icon' => 'circle-check',
        'title' => 'SKS onayı verildi',
        'date' => format_tr_date((string) ($request['reviewed_at'] ?? ''), true),
        'note' => (string) ($request['reviewer_name'] ?: 'SKS Personeli'),
    ];

    if ($status === 'approved') {
        $items[] = [
            'icon' => 'calendar-check',
            'title' => 'Etkinlik planlandı',
            'date' => format_tr_ymd_date((string) $request['event_date']) . ' • ' . format_time_range((string) $request['start_time'], (string) $request['end_time']),
            'note' => (string) $request['hall_name'],
            'waiting' => true,
        ];
        return $items;
    }

    $items[] = [
        'icon' => 'circle-check',
        'title' => 'Etkinlik tamamlandı',
        'date' => format_tr_ymd_date((string) $request['event_date']) . ' • ' . str_replace(':', '.', (string) $request['end_time']),
        'note' => 'Salon kullanımı sona erdi',
    ];

    if ($report !== null && ($report['status'] ?? '') === 'submitted') {
        $items[] = [
            'icon' => 'circle-check',
            'title' => 'Etkinlik raporu gönderildi',
            'date' => format_tr_date((string) ($report['submitted_at'] ?? ''), true),
            'note' => (string) $request['requester_name'],
        ];
    } else {
        $items[] = [
            'icon' => 'file-pen-line',
            'title' => 'Etkinlik raporu bekleniyor',
            'date' => 'Sonraki adım',
            'note' => $report !== null ? 'Taslak kaydedildi, gönderilmedi' : 'Rapor henüz gönderilmedi',
            'waiting' => true,
        ];
    }

    return $items;
}

/** Kullanıcının durum bazlı talep sayaçlarını döndürür. */
function request_user_counters(int $userId): array
{
    $rows = db_fetch_all(
        'SELECT status, COUNT(*) AS cnt FROM hall_requests WHERE user_id = ? GROUP BY status',
        [$userId]
    );

    $counters = [
        'draft' => 0,
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0,
        'cancelled' => 0,
        'completed' => 0,
    ];

    foreach ($rows as $row) {
        $st = (string) $row['status'];
        if (isset($counters[$st])) {
            $counters[$st] = (int) $row['cnt'];
        }
    }

    $reportPending = (int) db_fetch_value(
        "SELECT COUNT(*)
         FROM hall_requests r
         LEFT JOIN event_reports rep ON rep.request_id = r.id
         WHERE r.user_id = ?
           AND r.status = 'completed'
           AND (rep.id IS NULL OR rep.status <> 'submitted')",
        [$userId],
        0
    );

    $counters['active'] = $counters['pending'] + $counters['approved'];
    $counters['report_pending'] = $reportPending;
    $counters['total'] = array_sum([
        $counters['draft'],
        $counters['pending'],
        $counters['approved'],
        $counters['rejected'],
        $counters['cancelled'],
        $counters['completed'],
    ]);

    return $counters;
}

/** Kullanıcının taleplerini sekme, durum, dönem, arama ve sayfalamayla listeler. */
function request_list_for_user(int $userId, array $filters = [], int $page = 1, int $perPage = 6): array
{
    $where = ['r.user_id = ?'];
    $params = [$userId];

    $tab = (string) ($filters['tab'] ?? 'all');
    if ($tab === 'active') {
        $where[] = "r.status IN ('pending', 'approved')";
    } elseif ($tab === 'report_pending') {
        $where[] = "r.status = 'completed' AND (rep.id IS NULL OR rep.status <> 'submitted')";
    } elseif ($tab === 'draft') {
        $where[] = "r.status = 'draft'";
    }

    $status = trim((string) ($filters['status'] ?? ''));
    if ($status !== '' && in_array($status, ['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'], true)) {
        $where[] = 'r.status = ?';
        $params[] = $status;
    }

    $period = trim((string) ($filters['period'] ?? 'all'));
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    if ($period === 'upcoming') {
        $where[] = 'r.event_date >= ?';
        $params[] = $today;
    } elseif ($period === 'month') {
        $monthAgo = (new DateTimeImmutable('-30 days'))->format('Y-m-d');
        $where[] = 'r.event_date >= ?';
        $params[] = $monthAgo;
    } elseif ($period === 'term') {
        $termAgo = (new DateTimeImmutable('-180 days'))->format('Y-m-d');
        $where[] = 'r.event_date >= ?';
        $params[] = $termAgo;
    }

    $sql = 'SELECT r.*,
                   h.name AS hall_name,
                   h.campus AS hall_campus,
                   rep.status AS report_status
            FROM hall_requests r
            INNER JOIN halls h ON h.id = r.hall_id
            LEFT JOIN event_reports rep ON rep.request_id = r.id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY r.event_date DESC, r.start_time DESC, r.id DESC';

    $rows = db_fetch_all($sql, $params);

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $rows = array_values(array_filter(
            $rows,
            static function (array $r) use ($q): bool {
                $haystack = $r['title'] . ' ' . $r['code'] . ' ' . $r['hall_name'];
                return mb_stripos($haystack, $q, 0, 'UTF-8') !== false;
            }
        ));
    }

    $total = count($rows);
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $items = array_slice($rows, $offset, $perPage);

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'from' => $total > 0 ? $offset + 1 : 0,
        'to' => $total > 0 ? min($total, $offset + count($items)) : 0,
    ];
}

/** Rapor bekleyen en güncel tamamlanmış talebi döndürür (yoksa null). */
function request_pending_report_item(int $userId): ?array
{
    return db_fetch_one(
        "SELECT r.id, r.code, r.title, r.event_date
         FROM hall_requests r
         LEFT JOIN event_reports rep ON rep.request_id = r.id
         WHERE r.user_id = ?
           AND r.status = 'completed'
           AND (rep.id IS NULL OR rep.status <> 'submitted')
         ORDER BY r.event_date DESC, r.id DESC
         LIMIT 1",
        [$userId]
    );
}

/** Yaklaşan onaylı kampüs etkinliklerini döndürür. */
function upcoming_campus_events(int $limit = 4): array
{
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $rows = db_fetch_all(
        "SELECT r.code, r.title, r.event_date, r.start_time, r.end_time, h.name AS hall_name
         FROM hall_requests r
         INNER JOIN halls h ON h.id = r.hall_id
         WHERE r.status = 'approved' AND r.event_date >= ?
         ORDER BY r.event_date ASC, r.start_time ASC
         LIMIT ?",
        [$today, max(1, $limit)]
    );

    $events = [];
    foreach ($rows as $row) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row['event_date']);
        $events[] = [
            'code' => (string) $row['code'],
            'day' => $dt !== false ? $dt->format('d') : '—',
            'month' => $dt !== false ? mb_strtoupper(tr_short_months()[(int) $dt->format('n') - 1], 'UTF-8') : '',
            'title' => (string) $row['title'],
            'place' => (string) $row['hall_name'],
            'time' => format_time_range((string) $row['start_time'], (string) $row['end_time']),
        ];
    }

    return $events;
}

/** Tüm aktif SKS kullanıcılarına bildirim gönderir. */
function notify_sks_users(string $type, string $title, ?string $body = null, ?string $link = null): void
{
    $sksUsers = db_fetch_all(
        "SELECT id FROM users WHERE role = 'sks' AND status = 'active'"
    );

    foreach ($sksUsers as $row) {
        notify_user((int) $row['id'], $type, $title, $body, $link);
    }
}
