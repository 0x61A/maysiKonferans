<?php

/**
 * Veritabanı kurulum / migration betiği (CLI).
 *
 * Kullanım:
 *   php database/migrate.php           # Şemayı kurar (mevcut tabloları korur)
 *   php database/migrate.php --fresh   # Tüm tabloları sıfırlayıp yeniden kurar
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/init.php';

if (!is_cli()) {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

$fresh = in_array('--fresh', $argv ?? [], true);
$driver = db_driver();
$schemaFile = __DIR__ . '/schema.' . $driver . '.sql';
$migrationVersion = '2026_12_12_000001_initial_schema';

if (!is_file($schemaFile)) {
    fwrite(STDERR, "Hata: Şema dosyası bulunamadı: {$schemaFile}\n");
    exit(1);
}

try {
    if ($fresh) {
        if ($driver === 'sqlite') {
            db_reset();
            $sqliteFile = db_sqlite_path();
            if ($sqliteFile !== ':memory:') {
                foreach ([$sqliteFile, $sqliteFile . '-wal', $sqliteFile . '-shm'] as $path) {
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
            }
            echo "[sqlite] Eski veritabanı dosyası temizlendi.\n";
        } else {
            $pdo = db();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $tables = [
                'audit_logs',
                'notifications',
                'document_stars',
                'document_shares',
                'documents',
                'folders',
                'report_attachments',
                'event_reports',
                'request_attachments',
                'hall_requests',
                'halls',
                'user_sessions',
                'users',
                'units',
                'schema_migrations',
            ];
            foreach ($tables as $table) {
                $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            echo "[mysql] Mevcut tablolar sıfırlandı.\n";
        }
    }

    $pdo = db();
    $executed = db_exec_sql_file($pdo, $schemaFile);

    $exists = db_fetch_value(
        'SELECT 1 FROM schema_migrations WHERE version = ?',
        [$migrationVersion]
    );
    if ($exists === null) {
        db_insert('schema_migrations', [
            'version' => $migrationVersion,
            'applied_at' => db_now(),
        ]);
    }

    echo sprintf("[%s] Şema uygulandı (%d SQL ifadesi). Sürüm: %s\n", $driver, $executed, $migrationVersion);
    if ($driver === 'sqlite') {
        echo 'SQLite dosyası: ' . db_sqlite_path() . "\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Migration hatası: {$e->getMessage()}\n");
    exit(1);
}
