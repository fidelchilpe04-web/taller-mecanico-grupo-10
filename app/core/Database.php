<?php

namespace App\Core;

class Database
{
    private static ?\PDO $instance = null;

    public static function getConnection(): \PDO
    {
        if (self::$instance === null) {
            $config = self::loadEnv();

            $host   = $config['DB_HOST'] ?? '127.0.0.1';
            $port   = $config['DB_PORT'] ?? '3306';
            $dbname = $config['DB_NAME'] ?? 'TallerMecanico';
            $user   = $config['DB_USER'] ?? 'root';
            $pass   = $config['DB_PASS'] ?? '';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

            try {
                self::$instance = new \PDO($dsn, $user, $pass, [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // Que NOW() y los TIMESTAMP de MySQL usen la misma hora que la app (Ecuador por defecto);
                // si no, «las ventas de hoy» cambiarían de día a las 19:00 (hora de Ecuador) en un servidor en UTC.
                self::$instance->exec("SET time_zone = '" . date('P') . "'");
            } catch (\PDOException $e) {
                error_log('Error de conexion a BD: ' . $e->getMessage());
                http_response_code(500);
                die('Error interno del servidor. Intente mas tarde.');
            }
        }

        return self::$instance;
    }

    private static function loadEnv(): array
    {
        $path = __DIR__ . '/../../config/.env';
        $config = [];

        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) continue;
                [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
                $config[trim($key)] = trim($value);
            }
        }

        // En hosts en la nube (Railway/Render, etc.) las credenciales llegan
        // como variables de entorno reales, no como un archivo .env subido
        // (ese archivo nunca se publica en GitHub). Si existen, tienen
        // prioridad sobre lo leído del .env local.
        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $clave) {
            $valorEntorno = getenv($clave);
            if ($valorEntorno !== false && $valorEntorno !== '') {
                $config[$clave] = $valorEntorno;
            }
        }

        return $config;
    }
}