<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Models\CodigoVerificacionRepository as Codigos;
use App\Models\UsuarioRepository;
use App\Models\VerificacionService;

/**
 * Opciones de «Mi cuenta» para cualquier usuario con sesión (Cliente, Mecánico,
 * Recepción, Admin): cambiar el correo y confirmar el correo actual.
 *
 *  - Cambiar correo: pide la contraseña actual, manda un código al correo NUEVO y
 *    solo lo cambia cuando se ingresa ese código.
 *  - Confirmar correo: para quien entró sin confirmarlo al registrarse.
 */
class CuentaController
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

    /** Paso 1: contraseña actual + correo nuevo. */
    public function cambiarCorreo(): void
    {
        $sesion = Auth::usuario();
        $usuario = $this->usuarios->buscarPorId($sesion['id']);
        $error = null;
        $nuevo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();

            $clave = (string) ($_POST['password_actual'] ?? '');
            $nuevo = trim($_POST['correo_nuevo'] ?? '');

            if (($_SESSION['cambio_correo_bloqueo'] ?? 0) > time()) {
                $error = 'Demasiados intentos fallidos. Espera unos minutos e intenta de nuevo.';
            } elseif ($usuario === null || !password_verify($clave, $usuario['Password'])) {
                $fallos = (int) ($_SESSION['cambio_correo_fallos'] ?? 0) + 1;
                $_SESSION['cambio_correo_fallos'] = $fallos;
                if ($fallos >= 5) {
                    $_SESSION['cambio_correo_bloqueo'] = time() + 300;
                    $_SESSION['cambio_correo_fallos']  = 0;
                    $error = 'Demasiados intentos fallidos. Espera 5 minutos e intenta de nuevo.';
                } else {
                    $error = 'La contraseña actual no es correcta.';
                }
            } elseif (!filter_var($nuevo, FILTER_VALIDATE_EMAIL) || mb_strlen($nuevo) > 100) {
                $error = 'Escribe un correo válido (por ejemplo: nombre@correo.com).';
            } elseif (strcasecmp($nuevo, $usuario['Correo']) === 0) {
                $error = 'Ese ya es el correo de tu cuenta.';
            } elseif ($this->usuarios->buscarPorCorreo($nuevo)) {
                $error = 'Ese correo ya está en uso por otra cuenta.';
            } else {
                unset($_SESSION['cambio_correo_fallos'], $_SESSION['cambio_correo_bloqueo']);
                $_SESSION['correo_nuevo'] = $nuevo;

                $envio = $this->servicio->enviarCambioCorreo($usuario, $nuevo);
                if ($envio === VerificacionService::ENVIADO) {
                    Auth::flash('info', 'Te enviamos un código de 6 dígitos al correo nuevo. Ingrésalo para terminar el cambio.');
                } elseif ($envio === VerificacionService::ESPERA) {
                    Auth::flash('info', 'Ya te enviamos un código hace poco. Usa ese o espera un minuto para pedir otro.');
                } else {
                    Auth::flash('error', 'No pudimos enviar el correo en este momento. Pulsa «Reenviar código» en unos minutos.');
                }
                header('Location: index.php?ruta=cuenta/correo/confirmar');
                exit;
            }
        }

        $this->renderizar('cuenta/cambiar_correo', [
            'error' => $error, 'correoActual' => $usuario['Correo'] ?? $sesion['correo'], 'nuevo' => $nuevo,
        ]);
    }

    /** Paso 2: código recibido en el correo nuevo. */
    public function confirmarCorreoNuevo(): void
    {
        $sesion = Auth::usuario();
        $nuevo = $_SESSION['correo_nuevo'] ?? null;
        if (!$nuevo) {
            header('Location: index.php?ruta=cuenta/correo');
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            $accion = $_POST['accion'] ?? 'confirmar';

            if ($accion === 'cancelar') {
                unset($_SESSION['correo_nuevo']);
                Auth::flash('info', 'Cambio de correo cancelado.');
                header('Location: index.php?ruta=cuenta/correo');
                exit;
            }

            if ($accion === 'reenviar') {
                $usuario = $this->usuarios->buscarPorId($sesion['id']);
                $envio = $usuario ? $this->servicio->enviarCambioCorreo($usuario, $nuevo) : VerificacionService::ERROR;
                $this->flashEnvio($envio);
                header('Location: index.php?ruta=cuenta/correo/confirmar');
                exit;
            }

            $codigo = preg_replace('/\D/', '', $_POST['codigo'] ?? '');
            $resultado = $this->codigos->validar($nuevo, Codigos::PROPOSITO_CAMBIAR_CORREO, $codigo);

            if ($resultado === Codigos::OK) {
                if ($this->usuarios->buscarPorCorreo($nuevo)) {
                    // Alguien registró ese correo mientras tanto.
                    unset($_SESSION['correo_nuevo']);
                    Auth::flash('error', 'Ese correo ya fue tomado por otra cuenta. Elige uno distinto.');
                    header('Location: index.php?ruta=cuenta/correo');
                    exit;
                }
                try {
                    $this->usuarios->actualizarCorreo($sesion['id'], $nuevo);
                    \App\Core\Auditoria::registrar('correo_cambiado', 'De ' . $sesion['correo'] . ' a ' . $nuevo);
                } catch (\PDOException $e) {
                    error_log('Error al cambiar correo: ' . $e->getMessage());
                    unset($_SESSION['correo_nuevo']);
                    Auth::flash('error', 'No se pudo cambiar el correo. Inténtalo de nuevo.');
                    header('Location: index.php?ruta=cuenta/correo');
                    exit;
                }
                unset($_SESSION['correo_nuevo']);
                $_SESSION['usuario_correo'] = $nuevo;
                $_SESSION['usuario_verificado'] = true;
                session_regenerate_id(true);
                Csrf::regenerar();
                Auth::flash('ok', 'Listo: tu correo ahora es ' . $nuevo . ' y ya está confirmado.');
                header('Location: index.php?ruta=' . ($sesion['rol'] === 'Cliente' ? 'cliente/panel' : 'inicio'));
                exit;
            }
            $error = $resultado === Codigos::INVALIDO
                ? 'El código es incorrecto. Revísalo e inténtalo de nuevo.'
                : 'El código venció o se agotaron los intentos. Pulsa «Reenviar código».';
        }

        $this->renderizar('cuenta/confirmar_correo', [
            'error' => $error, 'correoNuevo' => $nuevo, 'modoLog' => Mailer::esModoLog(),
        ]);
    }

    /** Confirmar el correo ACTUAL de la cuenta (quien entró sin confirmarlo). */
    public function verificarMiCorreo(): void
    {
        $sesion = Auth::usuario();
        $usuario = $this->usuarios->buscarPorId($sesion['id']);

        if ($usuario === null || !empty($usuario['CorreoVerificado'])) {
            $_SESSION['usuario_verificado'] = true;
            Auth::flash('info', 'Tu correo ya está confirmado.');
            header('Location: index.php?ruta=' . ($sesion['rol'] === 'Cliente' ? 'cliente/panel' : 'inicio'));
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();

            if (($_POST['accion'] ?? '') === 'enviar') {
                $this->flashEnvio($this->servicio->enviar($usuario['Correo'], Codigos::PROPOSITO_VERIFICAR));
                header('Location: index.php?ruta=cuenta/verificar-correo');
                exit;
            }

            $codigo = preg_replace('/\D/', '', $_POST['codigo'] ?? '');
            $resultado = $this->codigos->validar($usuario['Correo'], Codigos::PROPOSITO_VERIFICAR, $codigo);

            if ($resultado === Codigos::OK) {
                $this->usuarios->marcarCorreoVerificado((int) $usuario['IdUsuario']);
                $_SESSION['usuario_verificado'] = true;
                Auth::flash('ok', '¡Correo confirmado! Ya puedes recuperar tu contraseña si algún día la olvidas.');
                header('Location: index.php?ruta=' . ($sesion['rol'] === 'Cliente' ? 'cliente/panel' : 'inicio'));
                exit;
            }
            $error = $resultado === Codigos::INVALIDO
                ? 'El código es incorrecto. Revísalo e inténtalo de nuevo.'
                : 'No hay un código vigente (venció o se agotaron los intentos). Pulsa «Enviarme un código».';
        }

        $this->renderizar('cuenta/verificar_correo', [
            'error' => $error, 'correo' => $usuario['Correo'], 'modoLog' => Mailer::esModoLog(),
        ]);
    }

    // ------------------------------------------------------------------

    private function flashEnvio(string $envio): void
    {
        switch ($envio) {
            case VerificacionService::ESPERA:
                Auth::flash('error', 'Espera un momento antes de pedir otro código (máximo 1 por minuto y 5 por hora).');
                break;
            case VerificacionService::ERROR:
                Auth::flash('error', 'No pudimos enviar el correo en este momento. Inténtalo de nuevo en unos minutos.');
                break;
            default:
                Auth::flash('ok', 'Listo. Te enviamos un código de 6 dígitos.');
        }
    }

    private function exigirCsrf(): void
    {
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
    }

    private function renderizar(string $vista, array $datos): void
    {
        $datos['esCliente'] = (Auth::usuario()['rol'] ?? '') === 'Cliente';
        $datos['csrfToken'] = Csrf::token();
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
