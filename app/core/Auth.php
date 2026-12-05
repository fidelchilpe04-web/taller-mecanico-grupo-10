<?php

namespace App\Core;

/**
 * Autenticación y control de sesión.
 * Rol: Seguridad y API REST.
 *
 * Centraliza todo lo que toca $_SESSION para que ningún Controller
 * tenga que manipular sesiones directamente. El login real (verificar
 * correo/clave contra la BD) vive en AuthController, que usa esta
 * clase solo para "abrir" y "cerrar" la sesión una vez validado el
 * usuario contra UsuarioRepository.
 */
class Auth
{
    /**
     * Arranca la sesión (con cookies httpOnly/SameSite) y asegura que
     * exista un token CSRF vigente. Debe llamarse una sola vez, al
     * principio del front controller (public/index.php).
     */
    public static function iniciar(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
            session_start();
        }

        Csrf::token();
    }

    public static function estaAutenticado(): bool
    {
        return !empty($_SESSION['usuario_id']);
    }

    /** Devuelve los datos del usuario logueado, o null si no hay sesión. */
    public static function usuario(): ?array
    {
        if (!self::estaAutenticado()) {
            return null;
        }

        return [
            'id'     => (int) $_SESSION['usuario_id'],
            'nombre' => $_SESSION['usuario_nombre'] ?? '',
            'correo' => $_SESSION['usuario_correo'] ?? '',
            'rol'    => $_SESSION['usuario_rol'] ?? '',
            // false = entró sin confirmar su correo (sesiones antiguas sin el dato cuentan como confirmadas).
            'verificado' => $_SESSION['usuario_verificado'] ?? true,
        ];
    }

    /**
     * Abre la sesión de un usuario ya autenticado (password_verify ya
     * validado por quien llama). Regenera el ID de sesión para evitar
     * "session fixation" y emite un token CSRF nuevo.
     */
    public static function iniciarSesionUsuario(array $usuario): void
    {
        session_regenerate_id(true);

        $_SESSION['usuario_id']     = (int) $usuario['IdUsuario'];
        $_SESSION['usuario_nombre'] = $usuario['Nombre'];
        $_SESSION['usuario_correo'] = $usuario['Correo'];
        $_SESSION['usuario_rol']    = $usuario['Rol'];
        $_SESSION['usuario_verificado'] = !empty($usuario['CorreoVerificado']);

        Csrf::regenerar();
    }

    /** Cierra sesión por completo (logout). */
    public static function cerrarSesion(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /** Guarda un mensaje de una sola vez (se muestra en la siguiente pantalla). $tipo: 'ok' | 'error' | 'info'. */
    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $mensaje];
    }

    /** Devuelve y borra el mensaje pendiente (o null). */
    public static function tomarFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    /** Imprime el mensaje pendiente (si hay) con las clases CSS del proyecto. */
    public static function mostrarFlash(): void
    {
        $f = self::tomarFlash();
        if (!$f) {
            return;
        }
        $clase = ['ok' => 'alert-ok', 'info' => 'alert-info'][$f['tipo']] ?? 'alert-error';
        echo '<div class="' . $clase . '">' . htmlspecialchars($f['msg']) . '</div>';
    }

    /** Corta la ejecución y redirige al login si no hay sesión activa. */
    public static function requerirLogin(): void
    {
        if (!self::estaAutenticado()) {
            header('Location: index.php?ruta=auth/login');
            exit;
        }
    }

    /** Igual que requerirLogin(), pero además exige uno de los roles indicados. */
    public static function requerirRol(array $rolesPermitidos): void
    {
        self::requerirLogin();

        $usuario = self::usuario();
        if (!in_array($usuario['rol'], $rolesPermitidos, true)) {
            self::denegarAcceso();
        }
    }

    /**
     * Página de "acceso no disponible" (en vez de un 403 en texto plano),
     * usada tanto aquí como desde el front controller para bloquear al
     * rol Cliente fuera de su propia área.
     */
    public static function denegarAcceso(): never
    {
        http_response_code(403);
        require __DIR__ . '/../views/errores/403.php';
        exit;
    }
}
