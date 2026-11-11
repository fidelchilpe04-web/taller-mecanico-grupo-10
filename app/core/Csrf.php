<?php

namespace App\Core;

/**
 * Protección CSRF (Cross-Site Request Forgery).
 * Rol: Seguridad y API REST.
 *
 * Todas las vistas del proyecto ya leen $_SESSION['csrf_token'] para
 * imprimirlo en un <input type="hidden">. Esta clase es la única
 * responsable de generar y validar ese valor, así que basta con
 * llamar a Csrf::token() una vez por request (lo hace Auth::iniciar())
 * para que todos los formularios ya existentes queden protegidos,
 * sin tener que tocar las vistas.
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Devuelve el token vigente de la sesión actual, generando uno
     * nuevo si todavía no existe.
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Fuerza la generación de un token nuevo (se usa tras el login,
     * para no reutilizar el token de una sesión anónima).
     */
    public static function regenerar(): string
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Valida un token recibido (de $_POST o de un header X-CSRF-Token)
     * contra el guardado en sesión, usando comparación en tiempo
     * constante para evitar ataques de timing.
     */
    public static function validar(?string $tokenRecibido): bool
    {
        if (empty($_SESSION[self::SESSION_KEY]) || empty($tokenRecibido)) {
            return false;
        }

        return hash_equals($_SESSION[self::SESSION_KEY], $tokenRecibido);
    }
}
