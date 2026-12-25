<?php
/**
 * Oliy Ta'lim Portal - MySQL (PDO) ulanishini boshqaruvchi OOP Singleton klass
 */

class Database
{
    private static ?self $instance = null;
    private PDO $connection;
    private static bool $schemaChecked = false;

    private function __construct()
    {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Baza hali yaratilmagan bo'lsa (SQLSTATE 1049), avtomatik yaratamiz
            if (strpos($e->getMessage(), '1049') !== false || (int) $e->getCode() === 1049) {
                $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
                $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                $serverPdo->exec(
                    'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
                $serverPdo->exec('USE `' . DB_NAME . '`');
                $this->connection = $serverPdo;
            } else {
                throw $e;
            }
        }

        if (!self::$schemaChecked) {
            self::$schemaChecked = true;
            if (function_exists('ensureSchemaAndSeed')) {
                ensureSchemaAndSeed($this->connection);
            }
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function __clone() {}

    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton Database.');
    }
}
