<?php
/**
 * Singleton PDO database wrapper.
 *
 * Enforces:
 *  - InnoDB / utf8mb4 connection
 *  - Exceptions on error (never silent failures)
 *  - Real server-side prepared statements (EMULATE_PREPARES = false)
 *  - Associative fetch mode by default
 */

declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;
    private static array $dbConfig = [];

    /**
     * Store DB configuration once during bootstrap.
     */
    public static function configure(array $dbConfig): void
    {
        self::$dbConfig = $dbConfig;
    }

    /**
     * Return the shared PDO connection (lazy — connects only when first needed).
     */
    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        if (empty(self::$dbConfig)) {
            throw new RuntimeException('Database configuration has not been loaded.');
        }

        $host    = self::$dbConfig['host'] ?? '127.0.0.1';
        $port    = (int) (self::$dbConfig['port'] ?? 3306);
        $dbName  = self::$dbConfig['database'] ?? '';
        $charset = self::$dbConfig['charset'] ?? 'utf8mb4';
        $user    = self::$dbConfig['username'] ?? '';
        $pass    = self::$dbConfig['password'] ?? '';

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

        self::$instance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 2,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE utf8mb4_unicode_ci, time_zone = '+05:30'",
        ]);

        return self::$instance;
    }

    /**
     * Quick connectivity check without crashing the app (used by /health).
     */
    public static function isAvailable(): bool
    {
        try {
            self::connection()->query('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Prepare and execute a parameterized query.
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch a single row or null.
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Fetch all matching rows.
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Insert a row using an associative column => value array and return its ID.
     */
    public static function insert(string $table, array $data): int
    {
        if (empty($data)) {
            throw new InvalidArgumentException('Insert data cannot be empty.');
        }

        $safeTable = self::quoteIdentifier($table);
        $columns = array_map([self::class, 'quoteIdentifier'], array_keys($data));
        $placeholders = array_map(static fn (string $col): string => ':' . $col, array_keys($data));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $safeTable,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $params = [];
        foreach ($data as $key => $value) {
            $params[':' . $key] = $value;
        }

        self::query($sql, $params);
        return (int) self::connection()->lastInsertId();
    }

    /**
     * Execute a callback inside a database transaction.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Allow only valid SQL identifier characters to prevent identifier injection.
     */
    private static function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }
        return '`' . $identifier . '`';
    }
}
