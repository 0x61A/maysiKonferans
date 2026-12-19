<?php

/**
 * SKS kontrol paneli, onay kuyruğu, salon uygunluk denetimi ve atomik karar işlemleri.
 */

declare(strict_types=1);

/** Onay bekleyen salon taleplerini en eskiden yeniye (FIFO) döndürür. */
function sks_pending_queue(?int $limit = null): array
{
    $sql = "SELECT r.*,
                   h.name AS hall_name, h.campus AS hall_campus, h.capacity AS hall_capacity,
                   u.name AS requester_name,
                   un.name AS unit_name, un.short_name AS unit_short_name
            FROM hall_requests r
            INNER JOIN halls h ON h.id = r.hall_id
            INNER JOIN users u ON u.id = r.user_id
            INNER JOIN units un ON un.id = r.unit_id
            WHERE r.status = 'pending'
            ORDER BY COALESCE(r.submitted_at, r.created_at) ASC, r.id ASC";

    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ?';
        return db_fetch_all($sql, [$limit]);
    }

    return db_fetch_all($sql);
}

/** SKS tarafından sonuçlandırılan son kararları döndürür. */
function sks_recent_decisions(int $limit = 6): array
{
    return db_fetch_all(
        "SELECT r.*,
                h.name AS hall_name,
                req.name AS requester_name,
                rev.name AS reviewer_name
         FROM hall_requests r
         INNER JOIN halls h ON h.id = r.hall_id
         INNER JOIN users req ON req.id = r.user_id
         LEFT JOIN users rev ON rev.id = r.reviewed_by
         WHERE r.status IN ('approved', 'rejected')
         ORDER BY r.reviewed_at DESC, r.id DESC
         LIMIT ?",
        [max(1, $limit)]
    );
}

/** Çalışma haftası (Pazartesi–Cuma) bazında salon doluluk oranlarını hesaplar. */
function sks_weekly_usage(?string $referenceDate = null): array
{
    $dt = $referenceDate !== null
        ? (DateTimeImmutable::createFromFormat('!Y-m-d', $referenceDate) ?: new DateTimeImmutable('today'))
        : new DateTimeImmutable('today');

    $dow = (int) $dt->format('N');
    $monday = $dow <= 5 ? $dt->modify('-' . ($dow - 1) . ' days') : $dt->modify('next monday');
    $friday = $monday->modify('+4 days');

    $mondayYmd = $monday->format('Y-m-d');
    $fridayYmd = $friday->format('Y-m-d');
    $todayYmd = (new DateTimeImmutable('today'))->format('Y-m-d');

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

    $halls = hall_find_all();
    $hallCount = count($halls);
    $dailyCapacityHours = 0.0;
    foreach ($halls as $hall) {
        $dailyCapacityHours += max(0.0, time_to_float((string) $hall['close_time']) - time_to_float((string) $hall['open_time']));
    }
    $totalHours = $dailyCapacityHours * 5.0;

    $approvedRows = db_fetch_all(
        "SELECT r.event_date, r.start_time, r.end_time
         FROM hall_requests r
         INNER JOIN halls h ON h.id = r.hall_id
         WHERE h.is_active = 1
           AND r.status = 'approved'
           AND r.event_date BETWEEN ? AND ?",
        [$mondayYmd, $fridayYmd]
    );

    $dayLabels = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum'];
    $dayHours = [0.0, 0.0, 0.0, 0.0, 0.0];
    $dayDates = [];
    $dateToIndex = [];

    for ($i = 0; $i < 5; $i++) {
        $ymd = $monday->modify('+' . $i . ' days')->format('Y-m-d');
        $dayDates[$i] = $ymd;
        $dateToIndex[$ymd] = $i;
    }

    $reservedHours = 0.0;
    foreach ($approvedRows as $row) {
        $ymd = (string) $row['event_date'];
        if (!isset($dateToIndex[$ymd])) {
            continue;
        }
        $dur = max(0.0, time_to_float((string) $row['end_time']) - time_to_float((string) $row['start_time']));
        $dayHours[$dateToIndex[$ymd]] += $dur;
        $reservedHours += $dur;
    }

    $days = [];
    for ($i = 0; $i < 5; $i++) {
        $pct = $dailyCapacityHours > 0 ? min(100, (int) round(($dayHours[$i] / $dailyCapacityHours) * 100)) : 0;
        $days[] = [
            'label' => $dayLabels[$i],
            'date' => $dayDates[$i],
            'hours' => $dayHours[$i],
            'percent' => $pct,
            'is_current' => $dayDates[$i] === $todayYmd,
        ];
    }

    if ($todayYmd < $mondayYmd || $todayYmd > $fridayYmd) {
        $days[0]['is_current'] = true;
    }

    $overallPercent = $totalHours > 0 ? min(100, (int) round(($reservedHours / $totalHours) * 100)) : 0;

    return [
        'week_label' => $weekLabel,
        'hall_count' => $hallCount,
        'total_hours' => $totalHours,
        'reserved_hours' => $reservedHours,
        'overall_percent' => $overallPercent,
        'days' => $days,
    ];
}

/** Bugünün veya en yakın yaklaşan günün onaylı salon programını döndürür. */
function sks_today_schedule(?string $dateYmd = null): array
{
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $targetDate = $dateYmd ?? $today;

    $fetchForDate = static function (string $d): array {
        return db_fetch_all(
            "SELECT r.id, r.code, r.title, r.event_date, r.start_time, r.end_time, h.name AS hall_name
             FROM hall_requests r
             INNER JOIN halls h ON h.id = r.hall_id
             WHERE r.status = 'approved' AND r.event_date = ?
             ORDER BY r.start_time ASC, r.id ASC",
            [$d]
        );
    };

    $rows = $fetchForDate($targetDate);
    $usedDate = $targetDate;

    if ($rows === [] && $dateYmd === null) {
        $nextDate = db_fetch_value(
            "SELECT MIN(event_date) FROM hall_requests WHERE status = 'approved' AND event_date > ?",
            [$today]
        );
        if (is_string($nextDate) && $nextDate !== '') {
            $usedDate = $nextDate;
            $rows = $fetchForDate($usedDate);
        }
    }

    return [
        'date' => $usedDate,
        'is_today' => $usedDate === $today,
        'total' => count($rows),
        'items' => $rows,
    ];
}

/** SKS kontrol paneli istatistiklerini döndürür. */
function sks_dashboard_stats(): array
{
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $last24h = (new DateTimeImmutable('-24 hours'))->format('Y-m-d H:i:s');

    $pendingCount = (int) db_fetch_value("SELECT COUNT(*) FROM hall_requests WHERE status = 'pending'", [], 0);
    $pending24h = (int) db_fetch_value(
        "SELECT COUNT(*) FROM hall_requests WHERE status = 'pending' AND COALESCE(submitted_at, created_at) >= ?",
        [$last24h],
        0
    );
    $todayEvents = (int) db_fetch_value(
        "SELECT COUNT(*) FROM hall_requests WHERE status = 'approved' AND event_date = ?",
        [$today],
        0
    );
    $todayHalls = (int) db_fetch_value(
        "SELECT COUNT(DISTINCT hall_id) FROM hall_requests WHERE status = 'approved' AND event_date = ?",
        [$today],
        0
    );
    $reportPending = (int) db_fetch_value(
        "SELECT COUNT(*)
         FROM hall_requests r
         LEFT JOIN event_reports rep ON rep.request_id = r.id
         WHERE r.status = 'completed'
           AND (rep.id IS NULL OR rep.status <> 'submitted')",
        [],
        0
    );

    return [
        'pending_count' => $pendingCount,
        'pending_last_24h' => $pending24h,
        'today_events_count' => $todayEvents,
        'today_halls_count' => $todayHalls,
        'report_pending_count' => $reportPending,
        'weekly_usage' => sks_weekly_usage(),
    ];
}

/** Talebin zaman, kapasite ve donanım uygunluğunu değerlendirir. */
function sks_evaluate_suitability(array $request): array
{
    $hall = hall_find_by_id((int) $request['hall_id']);
    $eventDate = (string) $request['event_date'];
    $startTime = (string) $request['start_time'];
    $endTime = (string) $request['end_time'];

    $isWeekday = hall_is_weekday($eventDate);
    $hoursErr = $hall !== null
        ? validate_time_slot($startTime, $endTime, (string) $hall['open_time'], (string) $hall['close_time'])
        : 'Salon aktif değil.';

    $conflicts = hall_conflicts((int) $request['hall_id'], $eventDate, $startTime, $endTime, (int) $request['id']);
    $approvedConflicts = array_values(array_filter($conflicts, static fn (array $c): bool => $c['status'] === 'approved'));
    $pendingConflicts = array_values(array_filter($conflicts, static fn (array $c): bool => $c['status'] === 'pending'));

    $timeOk = $isWeekday && $hoursErr === null && $approvedConflicts === [];
    if (!$isWeekday) {
        $timeNote = 'Hafta sonu günü seçilmiş';
    } elseif ($hoursErr !== null) {
        $timeNote = $hoursErr;
    } elseif ($approvedConflicts !== []) {
        $c = $approvedConflicts[0];
        $timeNote = sprintf('%s (%s) ile saat çakışması var', $c['code'], $c['title']);
    } elseif ($pendingConflicts !== []) {
        $timeNote = sprintf('Zaman aralığı uygun (%d bekleyen çakışma adayı var)', count($pendingConflicts));
    } else {
        $timeNote = 'Zaman aralığı uygun';
    }

    $expected = (int) $request['expected_attendees'];
    $capacity = (int) $request['hall_capacity'];
    $capacityOk = $expected <= $capacity;
    $capacityNote = $capacityOk
        ? sprintf('%d / %d kişi • Kapasite uygun', $expected, $capacity)
        : sprintf('%d / %d kişi • Kapasite aşılıyor', $expected, $capacity);

    $requestedEq = is_array($request['equipment'] ?? null) ? $request['equipment'] : [];
    $hallEq = $hall['equipment_keys'] ?? [];
    $eqLabels = equipment_labels();
    $missingEq = [];
    foreach ($requestedEq as $eqKey) {
        if (!in_array($eqKey, $hallEq, true)) {
            $missingEq[] = $eqLabels[$eqKey] ?? (string) $eqKey;
        }
    }
    $equipmentOk = $missingEq === [];
    $equipmentNote = $equipmentOk
        ? 'Talep edilen donanım mevcut'
        : 'Eksik donanım: ' . implode(', ', $missingEq);

    if (!$timeOk) {
        [$badgeLabel, $badgeVariant] = ['Çakışma / saat engeli', 'danger'];
    } elseif ($pendingConflicts !== []) {
        [$badgeLabel, $badgeVariant] = ['Bekleyen çakışma var', 'warning'];
    } elseif (!$capacityOk || !$equipmentOk) {
        [$badgeLabel, $badgeVariant] = ['Kapasite / donanım uyarısı', 'warning'];
    } else {
        [$badgeLabel, $badgeVariant] = ['Çakışma bulunamadı', 'info'];
    }

    return [
        'can_approve' => $timeOk,
        'time_ok' => $timeOk,
        'time_note' => $timeNote,
        'capacity_ok' => $capacityOk,
        'capacity_note' => $capacityNote,
        'equipment_ok' => $equipmentOk,
        'equipment_note' => $equipmentNote,
        'approved_conflicts' => $approvedConflicts,
        'pending_conflicts' => $pendingConflicts,
        'badge_label' => $badgeLabel,
        'badge_variant' => $badgeVariant,
    ];
}

/** Aynı salon ve güne ait onaylı etkinlikler ile incelenen başvuruyu sıralar. */
function sks_same_day_schedule(array $request): array
{
    $others = db_fetch_all(
        "SELECT id, code, title, start_time, end_time, status
         FROM hall_requests
         WHERE hall_id = ?
           AND event_date = ?
           AND status = 'approved'
           AND id <> ?
         ORDER BY start_time ASC, id ASC",
        [(int) $request['hall_id'], (string) $request['event_date'], (int) $request['id']]
    );

    $items = [];
    foreach ($others as $o) {
        $items[] = [
            'start_time' => (string) $o['start_time'],
            'end_time' => (string) $o['end_time'],
            'title' => (string) $o['title'],
            'tag' => 'Onaylı',
            'is_current' => false,
        ];
    }

    $items[] = [
        'start_time' => (string) $request['start_time'],
        'end_time' => (string) $request['end_time'],
        'title' => (string) $request['title'],
        'tag' => 'Bu başvuru',
        'is_current' => true,
    ];

    usort($items, static fn (array $a, array $b): int => strcmp($a['start_time'], $b['start_time']));

    $toMin = static function (string $hhmm): int {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $h * 60 + $m;
    };

    $curStart = $toMin((string) $request['start_time']);
    $curEnd = $toMin((string) $request['end_time']);
    $hasOverlap = false;
    $minGap = null;

    foreach ($others as $o) {
        $oStart = $toMin((string) $o['start_time']);
        $oEnd = $toMin((string) $o['end_time']);

        if ($oStart < $curEnd && $oEnd > $curStart) {
            $hasOverlap = true;
            break;
        }

        $gap = $oEnd <= $curStart ? ($curStart - $oEnd) : ($oStart - $curEnd);
        if ($minGap === null || $gap < $minGap) {
            $minGap = $gap;
        }
    }

    if ($others === []) {
        $gapNote = 'Aynı gün başka onaylı etkinlik bulunmuyor.';
    } elseif ($hasOverlap) {
        $gapNote = 'Aynı gün onaylı bir etkinlikle saat çakışması var!';
    } elseif ($minGap === 0) {
        $gapNote = 'Bitişik saatte onaylı başka bir etkinlik var.';
    } elseif ($minGap % 60 === 0) {
        $gapNote = sprintf('Etkinlikler arasında %d saat boşluk var.', intdiv($minGap, 60));
    } else {
        $gapNote = sprintf('Etkinlikler arasında %d dakika boşluk var.', $minGap);
    }

    return [
        'items' => $items,
        'gap_note' => $gapNote,
        'has_overlap' => $hasOverlap,
    ];
}

/**
 * SKS onay/ret kararını transaction ve çakışma kilidiyle atomik biçimde uygular.
 *
 * @return array{ok: bool, error: ?string, status: ?string, code: ?string}
 */
function sks_decide_request(int $requestId, string $decision, string $decisionNote, array $reviewer): array
{
    if (!in_array($decision, ['approve', 'reject'], true)) {
        return ['ok' => false, 'error' => 'Geçersiz karar işlemi.', 'status' => null, 'code' => null];
    }

    $note = trim($decisionNote);
    if ($decision === 'reject' && mb_strlen($note, 'UTF-8') < 5) {
        return [
            'ok' => false,
            'error' => 'Reddetme işleminde en az 5 karakterlik gerekçe yazılması zorunludur.',
            'status' => null,
            'code' => null,
        ];
    }

    return db_transaction(static function (PDO $pdo) use ($requestId, $decision, $note, $reviewer): array {
        $lockSuffix = db_driver() === 'mysql' ? ' FOR UPDATE' : '';
        $stmt = $pdo->prepare('SELECT * FROM hall_requests WHERE id = ? LIMIT 1' . $lockSuffix);
        $stmt->execute([$requestId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return ['ok' => false, 'error' => 'Başvuru bulunamadı.', 'status' => null, 'code' => null];
        }

        $code = (string) $row['code'];
        if ((string) $row['status'] !== 'pending') {
            return [
                'ok' => false,
                'error' => 'Bu başvuru artık onay bekliyor durumunda değil.',
                'status' => (string) $row['status'],
                'code' => $code,
            ];
        }

        if ($decision === 'approve') {
            $hall = hall_find_by_id((int) $row['hall_id']);
            if ($hall === null) {
                return ['ok' => false, 'error' => 'Seçilen salon şu anda aktif değil.', 'status' => 'pending', 'code' => $code];
            }

            if (!hall_is_weekday((string) $row['event_date'])) {
                return [
                    'ok' => false,
                    'error' => 'Onay verilemedi: hafta sonu günü için salon rezervasyonu yapılamaz.',
                    'status' => 'pending',
                    'code' => $code,
                ];
            }

            $hoursErr = validate_time_slot(
                (string) $row['start_time'],
                (string) $row['end_time'],
                (string) $hall['open_time'],
                (string) $hall['close_time']
            );
            if ($hoursErr !== null) {
                return ['ok' => false, 'error' => 'Onay verilemedi: ' . $hoursErr, 'status' => 'pending', 'code' => $code];
            }

            $conflict = db_fetch_one(
                "SELECT id, code, title, start_time, end_time
                 FROM hall_requests
                 WHERE hall_id = ?
                   AND event_date = ?
                   AND status = 'approved'
                   AND start_time < ?
                   AND end_time > ?
                   AND id <> ?
                 LIMIT 1",
                [(int) $row['hall_id'], (string) $row['event_date'], (string) $row['end_time'], (string) $row['start_time'], $requestId]
            );
            if ($conflict !== null) {
                return [
                    'ok' => false,
                    'error' => sprintf(
                        'Onay verilemedi: seçilen saat aralığı %s (%s) etkinliğiyle çakışıyor.',
                        $conflict['code'],
                        $conflict['title']
                    ),
                    'status' => 'pending',
                    'code' => $code,
                ];
            }
        }

        $now = db_now();
        $newStatus = $decision === 'approve' ? 'approved' : 'rejected';
        $finalNote = $note !== ''
            ? $note
            : ($decision === 'approve' ? 'Salon ve teknik donanım uygunluğu onaylanmıştır.' : null);

        db_update('hall_requests', [
            'status' => $newStatus,
            'reviewed_by' => (int) $reviewer['id'],
            'reviewed_at' => $now,
            'decision_note' => $finalNote,
            'updated_at' => $now,
        ], 'id = ?', [$requestId]);

        audit_log(
            'request.' . $newStatus,
            'request',
            $requestId,
            $newStatus === 'approved'
                ? 'SKS onayı verildi (' . $code . ')'
                : 'Talep SKS tarafından reddedildi (' . $code . ')',
            ['decision_note' => $finalNote],
            $reviewer
        );

        notify_user(
            (int) $row['user_id'],
            'request_' . $newStatus,
            $newStatus === 'approved' ? 'Salon talebiniz onaylandı' : 'Salon talebiniz reddedildi',
            $newStatus === 'approved'
                ? sprintf('%s (%s) başvurunuz SKS tarafından onaylandı.', $row['title'], $code)
                : sprintf('%s (%s) başvurunuz reddedildi. Gerekçe: %s', $row['title'], $code, (string) $finalNote),
            'request-detail.php?kod=' . $code
        );

        return ['ok' => true, 'error' => null, 'status' => $newStatus, 'code' => $code];
    });
}
