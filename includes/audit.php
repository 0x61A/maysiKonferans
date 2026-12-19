<?php

/**
 * Denetim kaydı (audit_logs) ve uygulama içi bildirim (notifications) yardımcıları.
 */

declare(strict_types=1);

/**
 * Önemli sistem işlemlerini audit_logs tablosuna işler.
 *
 * @param array<string, mixed>      $meta
 * @param array<string, mixed>|null $actor  Belirtilmezse oturumdaki kullanıcıdan alınır.
 */
function audit_log(
    string $action,
    string $entityType,
    ?int $entityId,
    string $summary,
    array $meta = [],
    ?array $actor = null
): int {
    $actor ??= $_SESSION['user'] ?? null;
    $actorId = isset($actor['id']) ? (int) $actor['id'] : null;
    $actorName = (string) ($actor['name'] ?? 'Sistem');

    return db_insert('audit_logs', [
        'actor_id' => $actorId,
        'actor_name' => $actorName,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'summary' => $summary,
        'meta_json' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        'ip_address' => is_cli() ? 'cli' : client_ip(),
        'created_at' => db_now(),
    ]);
}

/** Kullanıcıya uygulama içi bildirim oluşturur. */
function notify_user(
    int $userId,
    string $type,
    string $title,
    ?string $body = null,
    ?string $link = null
): int {
    return db_insert('notifications', [
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'body' => $body,
        'link' => $link,
        'is_read' => 0,
        'read_at' => null,
        'created_at' => db_now(),
    ]);
}

/** Kullanıcının okunmamış bildirim sayısını döndürür. */
function notifications_unread_count(int $userId): int
{
    if ($userId <= 0 || !db_is_ready()) {
        return 0;
    }

    return (int) db_fetch_value(
        'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
        [$userId],
        0
    );
}

/** Kullanıcının son bildirimlerini (önce okunmamışlar, sonra en yeniler) döndürür. */
function notifications_for_user(int $userId, int $limit = 10): array
{
    if ($userId <= 0 || !db_is_ready()) {
        return [];
    }

    return db_fetch_all(
        'SELECT * FROM notifications
         WHERE user_id = ?
         ORDER BY is_read ASC, created_at DESC, id DESC
         LIMIT ?',
        [$userId, max(1, $limit)]
    );
}

/** Tek bir bildirimi okundu olarak işaretler ve kaydı döndürür. */
function notification_mark_read(int $notificationId, int $userId): ?array
{
    if ($notificationId <= 0 || $userId <= 0) {
        return null;
    }

    $row = db_fetch_one(
        'SELECT * FROM notifications WHERE id = ? AND user_id = ? LIMIT 1',
        [$notificationId, $userId]
    );
    if ($row === null) {
        return null;
    }

    if (empty($row['is_read'])) {
        $now = db_now();
        db_update('notifications', [
            'is_read' => 1,
            'read_at' => $now,
        ], 'id = ? AND user_id = ?', [$notificationId, $userId]);
        $row['is_read'] = 1;
        $row['read_at'] = $now;
    }

    return $row;
}

/** Kullanıcının tüm okunmamış bildirimlerini okundu olarak işaretler. */
function notifications_mark_all_read(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    return db_execute(
        'UPDATE notifications SET is_read = 1, read_at = ? WHERE user_id = ? AND is_read = 0',
        [db_now(), $userId]
    );
}
