<?php

/**
 * PDO veritabanı katmanı (SQLite + MySQL/MariaDB uyumlu).
 *
 * Bağlantı tembel (lazy) açılır; db() çağrılmadıkça veritabanına dokunulmaz.
 */

declare(strict_types=1);

/** Etkin veritabanı sürücüsünü döndürür ('sqlite' veya 'mysql'). */
function db_driver(): string
{
    $dbConfig = $GLOBALS['db_config'] ?? require ROOT_PATH . '/config/database.php';
    $driver = strtolower((string) ($dbConfig['default'] ?? 'sqlite'));

    return in_array($driver, ['sqlite', 'mysql'], true) ? $driver : 'sqlite';
}

/** SQLite dosya yolunu mutlak yol olarak döndürür. */
function db_sqlite_path(): string
{
    $dbConfig = $GLOBALS['db_config'] ?? require ROOT_PATH . '/config/database.php';
    $path = (string) ($dbConfig['connections']['sqlite']['database'] ?? 'storage/database.sqlite');

    if ($path === ':memory:' || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
        return $path;
    }

    return ROOT_PATH . '/' . ltrim($path, '/');
}

/** Ortak PDO bağlantısını döndürür. */
function db(): PDO
{
    if (isset($GLOBALS['__pdo']) && $GLOBALS['__pdo'] instanceof PDO) {
        return $GLOBALS['__pdo'];
    }

    $dbConfig = $GLOBALS['db_config'] ?? require ROOT_PATH . '/config/database.php';
    $driver = db_driver();
    $conn = $dbConfig['connections'][$driver] ?? [];

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($driver === 'mysql') {
        $host = (string) ($conn['host'] ?? '127.0.0.1');
        $port = (int) ($conn['port'] ?? 3306);
        $database = (string) ($conn['database'] ?? 'maysi_konferans');
        $charset = (string) ($conn['charset'] ?? 'utf8mb4');
        $username = (string) ($conn['username'] ?? 'root');
        $password = (string) ($conn['password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
        $pdo = new PDO($dsn, $username, $password, $options);
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        $pdo->exec("SET time_zone = '+03:00'");
    } else {
        $file = db_sqlite_path();
        if ($file !== ':memory:') {
            $dir = dirname($file);
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException('Veritabanı klasörü oluşturulamadı: ' . $dir);
            }
        }

        $pdo = new PDO('sqlite:' . $file, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }

    $GLOBALS['__pdo'] = $pdo;

    return $pdo;
}

/** Önbellekteki PDO bağlantısını kapatır (ör. test veya --fresh geçişi). */
function db_reset(): void
{
    $GLOBALS['__pdo'] = null;
}

/** Uygulama saat diliminde standart SQL tarih-saat damgası döndürür. */
function db_now(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
}

/** Temel tabloların kurulup kurulmadığını kontrol eder. */
function db_is_ready(): bool
{
    try {
        $pdo = db();
        if (db_driver() === 'mysql') {
            $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
            return $stmt !== false && $stmt->fetchColumn() !== false;
        }

        $stmt = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'users'");
        return $stmt !== false && $stmt->fetchColumn() !== false;
    } catch (Throwable) {
        return false;
    }
}

/** Tablo veya sütun adını güvenli biçimde doğrular ve tırnaklar. */
function db_ident(string $name): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
        throw new InvalidArgumentException('Geçersiz SQL tanımlayıcısı: ' . $name);
    }

    return db_driver() === 'mysql' ? '`' . $name . '`' : '"' . $name . '"';
}

/** Parametre dizisindeki bool değerleri SQLite/MySQL için 0/1'e çevirir. */
function db_normalize_params(array $params): array
{
    foreach ($params as $key => $value) {
        if (is_bool($value)) {
            $params[$key] = $value ? 1 : 0;
        }
    }

    return $params;
}

/** Hazırlanmış (prepared) sorgu çalıştırır ve PDOStatement döndürür. */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute(db_normalize_params($params));

    return $stmt;
}

/** Tek satır veya null döndürür. */
function db_fetch_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();

    return is_array($row) ? $row : null;
}

/** Tüm eşleşen satırları döndürür. */
function db_fetch_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

/** İlk sütunun tek değerini döndürür. */
function db_fetch_value(string $sql, array $params = [], mixed $default = null): mixed
{
    $value = db_query($sql, $params)->fetchColumn();

    return $value === false ? $default : $value;
}

/** INSERT/UPDATE/DELETE çalıştırır ve etkilenen satır sayısını döndürür. */
function db_execute(string $sql, array $params = []): int
{
    return db_query($sql, $params)->rowCount();
}

/** Yeni satır ekler ve otomatik artan ID'yi döndürür. */
function db_insert(string $table, array $data): int
{
    if ($data === []) {
        throw new InvalidArgumentException('Eklenecek veri boş olamaz.');
    }

    $columns = array_map('db_ident', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));

    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        db_ident($table),
        implode(', ', $columns),
        $placeholders
    );

    db_query($sql, array_values($data));

    return (int) db()->lastInsertId();
}

/** Kayıt günceller ve etkilenen satır sayısını döndürür. */
function db_update(string $table, array $data, string $whereSql, array $whereParams = []): int
{
    if ($data === []) {
        return 0;
    }

    $usePositional = $whereParams === [] || array_is_list($whereParams);
    $setClauses = [];
    $params = [];

    if ($usePositional) {
        foreach ($data as $column => $value) {
            $setClauses[] = db_ident((string) $column) . ' = ?';
            $params[] = $value;
        }
        $params = array_merge($params, $whereParams);
    } else {
        $i = 0;
        foreach ($data as $column => $value) {
            $paramName = ':__set_' . $i++;
            $setClauses[] = db_ident((string) $column) . ' = ' . $paramName;
            $params[$paramName] = $value;
        }
        $params = array_merge($params, $whereParams);
    }

    $sql = sprintf(
        'UPDATE %s SET %s WHERE %s',
        db_ident($table),
        implode(', ', $setClauses),
        $whereSql
    );

    return db_execute($sql, $params);
}

/** İşlemi veritabanı transaction'ı içinde güvenli biçimde yürütür. */
function db_transaction(callable $callback): mixed
{
    $pdo = db();
    $startedHere = !$pdo->inTransaction();

    if ($startedHere) {
        $pdo->beginTransaction();
    }

    try {
        $result = $callback($pdo);
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->commit();
        }

        return $result;
    } catch (Throwable $e) {
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Bir SQL dosyasını tırnak ve yorumlara duyarlı şekilde komutlara ayırır. */
function db_split_sql(string $sql): array
{
    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $inLineComment = false;
    $inBlockComment = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble) {
            if ($ch === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble) {
            if ($inSingle && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $inSingle = !$inSingle;
            $buffer .= $ch;
            continue;
        }

        if ($ch === '"' && !$inSingle) {
            $inDouble = !$inDouble;
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

/** Verilen SQL şema dosyasını sırayla çalıştırır ve yürütülen ifade sayısını döndürür. */
function db_exec_sql_file(PDO $pdo, string $filePath): int
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        throw new RuntimeException('SQL dosyası okunamadı: ' . $filePath);
    }

    $sql = (string) file_get_contents($filePath);
    $statements = db_split_sql($sql);
    $count = 0;

    foreach ($statements as $statement) {
        $pdo->exec($statement);
        $count++;
    }

    return $count;
}
