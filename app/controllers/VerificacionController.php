<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Models\CodigoVerificacionRepository as Codigos;
use App\Models\UsuarioRepository;
use App\Models\VerificacionService;

/**
 * Confirmación de correo (al registrarse) y cambio de contraseña olvidada,
 * ambos con un código de 6 dígitos enviado al correo vinculado a la cuenta.
 * Sirve igual para Cliente, Mecánico, Recepción y Admin.
 *
 * Nunca se "recupera" la contraseña (está hasheada): se crea una nueva
 * después de demostrar que se controla el correo.
 */
class VerificacionController
{
    private UsuarioRepository $usuarios;
    private Codigos $codigos;
    private VerificacionService $servicio;

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
        $this->codigos  = new Codigos();
        $this->servicio = new VerificacionService();
    }

    /** Paso final del registro (o de un login con cuenta sin verificar): ingresar el código. */
    public function verificarCorreo(): void
    {
        $this->soloInvitados();

        $correo = $_SESSION['verif_correo'] ?? null;
        if (!$correo) {
            header('Location: index.php?ruta=auth/login');
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Actualice la página e intente de nuevo.';
            } else {
                $codigo = preg_replace('/\D/', '', $_POST['codigo'] ?? '');
                $resultado = $this->codigos->validar($correo, Codigos::PROPOSITO_VERIFICAR, $codigo);

                if ($resultado === Codigos::OK) {
                    $usuario = $this->usuarios->buscarPorCorreo($correo);
                    if ($usuario) {
                        $this->usuarios->marcarCorreoVerificado((int) $usuario['IdUsuario']);
                        unset($_SESSION['verif_correo']);
                        Auth::iniciarSesionUsuario($usuario);
                        Auth::flash('ok', '¡Correo confirmado! Bienvenido.');
                        header('Location: index.php?ruta=' . AuthController::destinoInicial());
                        exit;
                    }
                    $error = 'No encontramos la cuenta. Regístrate de nuevo.';
                } else {
                    $error = $this->mensajeError($resultado);
                }
            }
        }

        $this->renderizar('auth/verificar_correo', [
            'error'          => $error,
            'correoOculto'   => $this->ocultarCorreo($correo),
            'modoLog'        => Mailer::esModoLog(),
        ]);
    }

    /** "Reenviar código" para ambos flujos (solo POST). */
    public function reenviar(): void
    {
        $this->soloInvitados();

        $destinos = [
            Codigos::PROPOSITO_VERIFICAR => ['verif_correo', 'auth/verificar-correo'],
            Codigos::PROPOSITO_RECUPERAR => ['reset_correo', 'auth/restablecer-password'],
        ];
        $proposito = $_POST['proposito'] ?? '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($destinos[$proposito])) {
            header('Location: index.php?ruta=auth/login');
            exit;
        }

        [$claveSesion, $rutaDestino] = $destinos[$proposito];
        $correo = $_SESSION[$claveSesion] ?? null;

        if (!$correo) {
            header('Location: index.php?ruta=auth/login');
            exit;
        }

        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            Auth::flash('error', 'Su sesión expiró. Actualice la página e intente de nuevo.');
        } else {
            switch ($this->servicio->enviar($correo, $proposito)) {
                case VerificacionService::ESPERA:
                    Auth::flash('error', 'Espera un momento antes de pedir otro código (máximo 1 por minuto y 5 por hora).');
                    break;
                case VerificacionService::ERROR:
                    Auth::flash('error', 'No pudimos enviar el correo en este momento. Inténtalo de nuevo en unos minutos.');
                    break;
                default:
                    Auth::flash('ok', 'Listo. Si el correo está registrado, te enviamos un código nuevo.');
            }
        }

        header('Location: index.php?ruta=' . $rutaDestino);
        exit;
    }

    /** Paso 1 de "Olvidé mi contraseña": pedir el código al correo vinculado. */
    public function olvidePassword(): void
    {
        $this->soloInvitados();

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim($_POST['correo'] ?? '');

            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Actualice la página e intente de nuevo.';
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = 'Ingresa un correo válido.';
            } else {
                // El resultado se ignora a propósito: la respuesta es la misma exista o no la cuenta.
                $this->servicio->enviar($correo, Codigos::PROPOSITO_RECUPERAR);

                $_SESSION['reset_correo'] = $correo;
                Auth::flash('info', 'Si el correo está registrado, te enviamos un código de 6 dígitos. Revisa tu bandeja de entrada y la carpeta de spam.');
                header('Location: index.php?ruta=auth/restablecer-password');
                exit;
            }
        }

        $this->renderizar('auth/olvide_password', ['error' => $error]);
    }

    /** Paso 2: código + nueva contraseña. */
    public function restablecerPassword(): void
    {
        $this->soloInvitados();

        $correo = $_SESSION['reset_correo'] ?? null;
        if (!$correo) {
            header('Location: index.php?ruta=auth/olvide-password');
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $codigo    = preg_replace('/\D/', '', $_POST['codigo'] ?? '');
            $clave     = $_POST['password'] ?? '';
            $confirmar = $_POST['password_confirmar'] ?? '';

            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Actualice la página e intente de nuevo.';
            } elseif (strlen($clave) < 8) {
                // Se valida ANTES de consumir un intento del código.
                $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
            } elseif ($clave !== $confirmar) {
                $error = 'Las contraseñas no coinciden.';
            } else {
                $resultado = $this->codigos->validar($correo, Codigos::PROPOSITO_RECUPERAR, $codigo);

                if ($resultado === Codigos::OK) {
                    $usuario = $this->usuarios->buscarPorCorreo($correo);
                    if ($usuario) {
                        $this->usuarios->actualizarPassword((int) $usuario['IdUsuario'], password_hash($clave, PASSWORD_DEFAULT));
                        \App\Core\Auditoria::registrar('password_cambiada', 'Restablecida con código por correo', (int) $usuario['IdUsuario'], $usuario['Correo']);
                        // Si pudo leer el código en ese correo, también demostró que es suyo.
                        $this->usuarios->marcarCorreoVerificado((int) $usuario['IdUsuario']);
                    }
                    unset($_SESSION['reset_correo']);
                    Auth::flash('ok', 'Tu contraseña fue cambiada. Ya puedes iniciar sesión.');
                    header('Location: index.php?ruta=auth/login');
                    exit;
                }
                $error = $this->mensajeError($resultado);
            }
        }

        $this->renderizar('auth/restablecer_password', [
            'error'        => $error,
            'correoOculto' => $this->ocultarCorreo($correo),
            'modoLog'      => Mailer::esModoLog(),
        ]);
    }

    private function mensajeError(string $resultado): string
    {
        return $resultado === Codigos::INVALIDO
            ? 'El código es incorrecto. Revísalo e inténtalo de nuevo.'
            : 'El código venció o se agotaron los intentos. Solicita uno nuevo.';
    }

    /** ana.perez@correo.com → a*********@correo.com */
    private function ocultarCorreo(string $correo): string
    {
        [$usuario, $dominio] = array_pad(explode('@', $correo, 2), 2, '');
        return mb_substr($usuario, 0, 1) . str_repeat('*', max(2, mb_strlen($usuario) - 1)) . '@' . $dominio;
    }

    private function soloInvitados(): void
    {
        if (Auth::estaAutenticado()) {
            header('Location: index.php?ruta=inicio');
            exit;
        }
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
