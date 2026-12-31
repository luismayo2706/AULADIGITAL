<?php
/**
 * Conexión PDO única a MySQL (una por petición).
 */
final class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $cfg = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['database'],
                isset($cfg['charset']) ? $cfg['charset'] : 'utf8mb4'
            );
            try {
                self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);
                self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (PDOException $e) {
                error_log('[AulaGaleana] Error de conexión a MySQL: ' . $e->getMessage());
                if (config('debug')) {
                    http_response_code(500);
                    exit('No se pudo conectar con la base de datos: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
                }
                http_response_code(500);
                exit('El servicio de datos no está disponible en este momento. Inténtalo nuevamente.');
            }
        }
        return self::$pdo;
    }
}
