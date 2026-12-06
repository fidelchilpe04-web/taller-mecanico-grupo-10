<?php

namespace App\Core;

/**
 * Límite de intentos (anti fuerza bruta) guardado en la tabla IntentosAcceso.
 *
 *  - Login: tras 5 fallos seguidos con el mismo correo en 15 minutos, ese correo queda bloqueado
 *    hasta que pasen 15 minutos desde el último fallo. Además, una misma IP no puede acumular
 *    más de 20 fallos en 15 minutos (así no se prueban muchos correos desde un solo lugar).
 *  - Registro público de clientes: máximo 5 registros por IP cada hora.
 *
 * Un login correcto borra los fallos de ese correo. Todo el tiempo se calcula con el reloj de
 * MySQL para no depender de la zona horaria de PHP. Si la tabla fallara, NO se bloquea a nadie
 * (se prefiere dejar entrar a un usuario legítimo que dejar el sitio inaccesible).
 */
class LimiteIntentos
{
    public const LOGIN_MAX_CORREO = 5;
    public const LOGIN_MAX_IP     = 20;
    public const LOGIN_VENTANA    = 900;   // 15 min
    public const REGISTRO_MAX     = 5;
    public const REGISTRO_VENTANA = 3600;  // 1 h

    /** Segundos que faltan para poder reintentar el login (0 = puede intentar). */
    public static function loginBloqueado(string $correo): int
    {
        $correo = self::normalizar($correo);
        $ip = Auditoria::ip();
        return max(
            self::segundosRestantes('login', 'Clave', $correo, self::LOGIN_MAX_CORREO, self::LOGIN_VENTANA),
            self::segundosRestantes('login', 'Ip', $ip, self::LOGIN_MAX_IP, self::LOGIN_VENTANA)
        );
    }

    /** Anota un fallo de login. Devuelve cuántos intentos le quedan a ese correo antes del bloqueo. */
    public static function loginFallo(string $correo): int
    {
        $correo = self::normalizar($correo);
        self::anotar('login', $correo);
        return max(0, self::LOGIN_MAX_CORREO - self::contar('login', 'Clave', $correo, self::LOGIN_VENTANA));
    }

    public static function loginExitoso(string $correo): void
    {
        try {
            $stmt = Database::getConnection()->prepare("DELETE FROM IntentosAcceso WHERE Tipo = 'login' AND Clave = :c");
            $stmt->execute([':c' => self::normalizar($correo)]);
        } catch (\Throwable $e) {
            error_log('LimiteIntentos: ' . $e->getMessage());
        }
    }

    /** Segundos de espera si esta IP ya hizo demasiados registros (0 = puede registrarse). */
    public static function registroBloqueado(): int
    {
        return self::segundosRestantes('registro', 'Clave', Auditoria::ip(), self::REGISTRO_MAX, self::REGISTRO_VENTANA);
    }

    public static function registroAnotar(): void
    {
        self::anotar('registro', Auditoria::ip());
    }

    public static function formatoEspera(int $segundos): string
    {
        $min = (int) ceil($segundos / 60);
        return $min <= 1 ? 'un minuto' : $min . ' minutos';
    }

    // ------------------------------------------------------------------

    private static function normalizar(string $correo): string
    {
        return mb_substr(mb_strtolower(trim($correo)), 0, 100);
    }

    private static function anotar(string $tipo, string $clave): void
    {
        try {
            $db = Database::getConnection();
            $db->prepare('INSERT INTO IntentosAcceso (Tipo, Clave, Ip) VALUES (:t, :c, :ip)')
               ->execute([':t' => $tipo, ':c' => $clave, ':ip' => Auditoria::ip()]);
            // Mantenimiento: lo que tiene más de un día ya no cuenta para nada.
            $db->exec('DELETE FROM IntentosAcceso WHERE CreatedAt < (NOW() - INTERVAL 1 DAY)');
        } catch (\Throwable $e) {
            error_log('LimiteIntentos: ' . $e->getMessage());
        }
    }

    private static function contar(string $tipo, string $columna, string $valor, int $ventana): int
    {
        $columna = $columna === 'Ip' ? 'Ip' : 'Clave'; // lista blanca: va dentro del SQL
        try {
            $stmt = Database::getConnection()->prepare(
                "SELECT COUNT(*) FROM IntentosAcceso
                 WHERE Tipo = :t AND $columna = :v AND CreatedAt > (NOW() - INTERVAL $ventana SECOND)"
            );
            $stmt->execute([':t' => $tipo, ':v' => $valor]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log('LimiteIntentos: ' . $e->getMessage());
            return 0;
        }
    }

    private static function segundosRestantes(string $tipo, string $columna, string $valor, int $max, int $ventana): int
    {
        if (self::contar($tipo, $columna, $valor, $ventana) < $max) {
            return 0;
        }
        try {
            $stmt = Database::getConnection()->prepare(
                "SELECT TIMESTAMPDIFF(SECOND, MAX(CreatedAt), NOW()) FROM IntentosAcceso WHERE Tipo = :t AND $columna = :v"
            );
            $stmt->execute([':t' => $tipo, ':v' => $valor]);
            return max(1, $ventana - (int) $stmt->fetchColumn());
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
