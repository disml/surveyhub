<?php
// includes/db.php  –  PDO singleton connection
require_once __DIR__ . '/config.php';

class DB {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST
                 . ';dbname=' . DB_NAME
                 . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
        return self::$instance;
    }

    // Convenience: prepare + execute + return statement
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // Return all rows
    public static function all(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    // Return single row
    public static function one(string $sql, array $params = []): array|false {
        return self::query($sql, $params)->fetch();
    }

    // Return single scalar value
    public static function scalar(string $sql, array $params = []): mixed {
        return self::query($sql, $params)->fetchColumn();
    }

    // Last insert id
    public static function lastId(): string {
        return self::getInstance()->lastInsertId();
    }
}

// ── Encryption helpers ──────────────────────────────────────
// Nëse ENCRYPT_EMAIL_IN_DB është false, ruhet plain text në DB

function encryptField(string $value): string {
    if (!defined('ENCRYPT_EMAIL_IN_DB') || !ENCRYPT_EMAIL_IN_DB) {
        return $value; // ruaj plain text
    }
    $key  = substr(hash('sha256', ENCRYPTION_KEY, true), 0, 32);
    $iv   = openssl_random_pseudo_bytes(16);
    $enc  = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $enc);
}

function decryptField(string $value): string {
    if (!defined('ENCRYPT_EMAIL_IN_DB') || !ENCRYPT_EMAIL_IN_DB) {
        return $value; // plain text, kthe direkt
    }
    // Detekto nëse është enkriptuar (base64 e vlefshme dhe gjatësi e duhur)
    $decoded = base64_decode($value, true);
    if ($decoded === false || strlen($decoded) < 17) {
        return $value; // plain text i vjetër, kthe direkt
    }
    $key  = substr(hash('sha256', ENCRYPTION_KEY, true), 0, 32);
    $iv   = substr($decoded, 0, 16);
    $enc  = substr($decoded, 16);
    $result = openssl_decrypt($enc, 'AES-256-CBC', $key, 0, $iv);
    return $result !== false ? $result : $value;
}

    // Reset connection (useful for long-running scripts)
    public static function reset(): void {
        self::$instance = null;
    }

function dbReconnect(): void {
    DB::reset();
    DB::getInstance();
}
