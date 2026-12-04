<?php

namespace App\Core;

/**
 * Modo mantenimiento: cierra el sitio al público mientras el Admin trabaja y prueba.
 *
 * Se enciende con la variable de entorno MAINTENANCE_MODE=true (Railway → servicio de la
 * app → Variables; en XAMPP, en config/.env). Opcional: MAINTENANCE_MESSAGE con un texto
 * propio para mostrar a los usuarios.
 *
 * Mientras está activo:
 *   - Solo el rol Admin puede iniciar sesión y usar el sistema.
 *   - Cliente, Recepción y Mecánico (incluso con sesión ya abierta) ven la pantalla
 *     "Sitio en mantenimiento" (HTTP 503) y la API también responde 503.
 *   - Siguen disponibles las pantallas de login y de cambio de contraseña con código,
 *     para que el Admin pueda entrar o recuperar su acceso.
 *
 * Se usa una variable de entorno (y no un archivo ni la BD) a propósito: sobrevive a los
 * despliegues y funciona aunque la base de datos esté en plena migración.
 */
class Mantenimiento
{
    /** Rutas que siguen abiertas para todos (el login bloquea a los no-Admin por dentro). */
    public const RUTAS_ABIERTAS = [
        'auth/login', 'auth/logout',
        'auth/olvide-password', 'auth/restablecer-password', 'auth/reenviar-codigo',
    ];

    public static function activo(): bool
    {
        $v = strtolower(trim((string) Config::get('MAINTENANCE_MODE', '')));
        return in_array($v, ['1', 'true', 'on', 'yes', 'si', 'sí'], true);
    }

    public static function mensaje(): string
    {
        return Config::get('MAINTENANCE_MESSAGE')
            ?? 'Estamos mejorando el sistema con nuevas funciones. Volveremos muy pronto.';
    }

    public static function esAdmin(): bool
    {
        return (Auth::usuario()['rol'] ?? '') === 'Admin';
    }

    /** ¿Hay que bloquear a quien hace esta petición? */
    public static function bloqueaA(string $ruta): bool
    {
        return self::activo() && !self::esAdmin() && !in_array($ruta, self::RUTAS_ABIERTAS, true);
    }

    /**
     * Aviso fijo para el Admin ("el público no puede entrar"). Si el modo está apagado o
     * quien mira no es Admin, no imprime nada. Llamarlo desde cualquier layout:
     *     \App\Core\Mantenimiento::mostrarAvisoAdmin();
     */
    public static function mostrarAvisoAdmin(): void
    {
        if (!self::activo() || !self::esAdmin()) {
            return;
        }
        echo '<div class="alert-info" style="margin-bottom:20px;">🚧 <strong>Modo mantenimiento activo:</strong> '
           . 'el público no puede entrar; solo tú (Admin) ves el sitio. Para abrirlo de nuevo, pon la variable '
           . '<code>MAINTENANCE_MODE</code> en <code>false</code> o bórrala.</div>';
    }

    /** Muestra la pantalla de mantenimiento y corta la ejecución. */
    public static function mostrar(): never
    {
        http_response_code(503);
        header('Retry-After: 3600');
        header('Cache-Control: no-store');
        require __DIR__ . '/../views/errores/mantenimiento.php';
        exit;
    }
}
