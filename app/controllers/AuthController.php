<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\LimiteIntentos;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Mantenimiento;
use App\Models\CarritoRepository;
use App\Models\ClienteRepository;
use App\Models\CodigoVerificacionRepository;
use App\Models\PromocionRepository;
use App\Models\UsuarioRepository;
use App\Models\VerificacionService;

/**
 * Controller de autenticación (login / logout / registro).
 * Rol: Seguridad y API REST.
 *
 * Reglas de seguridad aplicadas aquí:
 *  - Nunca se guardan ni se comparan contraseñas en texto plano.
 *  - password_hash() al registrar, password_verify() al iniciar sesión.
 *  - Mensaje de error genérico en login (no revela si falló el correo
 *    o la clave, para dificultar la enumeración de usuarios).
 *  - Todo formulario que modifica datos exige un token CSRF válido.
 */
class AuthController
{
    private UsuarioRepository $usuarios;
    private VerificacionService $verificacion;

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
        $this->verificacion = new VerificacionService();
    }

    public function login(): void
    {
        if (Auth::estaAutenticado()) {
            header('Location: index.php?ruta=inicio');
            exit;
        }

        $error = null;

        // Venía del catálogo público pulsando «Agregar al carrito»: se recuerda qué quería
        // para devolverlo al catálogo (con la promoción ya en su carrito) al entrar.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            unset($_SESSION['retorno']);
            if (($_GET['siguiente'] ?? '') === 'cliente/catalogo') {
                $_SESSION['retorno'] = ['agregar' => (int) ($_GET['agregar'] ?? 0)];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Vuelva a intentarlo.';
            } else {
                $correo = trim($_POST['correo'] ?? '');
                $clave  = $_POST['password'] ?? '';

                // Límite de intentos: 5 fallos por correo (o 20 por IP) en 15 minutos bloquean el acceso un rato.
                $espera = LimiteIntentos::loginBloqueado($correo);
                if ($espera > 0) {
                    Auditoria::registrar('login_bloqueado', 'Intento durante el bloqueo', null, mb_substr($correo, 0, 100));
                    $error = 'Demasiados intentos fallidos. Espera ' . LimiteIntentos::formatoEspera($espera) . ' e inténtalo de nuevo.';
                } else {
                    $usuario = $correo !== '' ? $this->usuarios->buscarPorCorreo($correo) : null;

                    if ($usuario && password_verify($clave, $usuario['Password'])) {
                        // Sitio en mantenimiento: solo el Admin abre sesión.
                        if (Mantenimiento::activo() && $usuario['Rol'] !== 'Admin') {
                            Mantenimiento::mostrar();
                        }

                        // Cliente desactivado por el taller: la clave es correcta pero no entra.
                        if (!(new ClienteRepository())->usuarioActivo((int) $usuario['IdUsuario'])) {
                            Auditoria::registrar('login_fallido', 'Cuenta de cliente desactivada', (int) $usuario['IdUsuario'], $usuario['Correo']);
                            $error = 'Tu cuenta está desactivada. Comunícate con el taller para reactivarla.';
                        } else {
                            LimiteIntentos::loginExitoso($correo);
                            // El correo sin confirmar YA NO impide entrar: la cuenta funciona y un aviso
                            // permanente (partials/aviso_correo.php) invita a confirmarlo desde el panel.
                            Auth::iniciarSesionUsuario($usuario);
                            Auditoria::registrar('login_ok', 'Rol ' . $usuario['Rol']);
                            header('Location: index.php?ruta=' . self::destinoInicial());
                            exit;
                        }
                    } else {
                        $quedan = LimiteIntentos::loginFallo($correo);
                        Auditoria::registrar('login_fallido', 'Correo o contraseña incorrectos', null, mb_substr($correo, 0, 100));
                        $error = 'Correo o contraseña incorrectos.'
                            . ($quedan > 0 && $quedan <= 2 ? ' Te quedan ' . $quedan . ' intento' . ($quedan > 1 ? 's' : '') . ' antes de un bloqueo temporal.' : '');
                        if ($quedan === 0) {
                            $error = 'Demasiados intentos fallidos. Espera ' . LimiteIntentos::formatoEspera(LimiteIntentos::LOGIN_VENTANA) . ' e inténtalo de nuevo.';
                        }
                    }
                }
            }
        }

        $this->renderizar('auth/login', ['error' => $error, 'viniendoDeCompra' => isset($_SESSION['retorno'])]);
    }

    /**
     * Ruta a la que va quien acaba de entrar. Si venía del catálogo público con una
     * promoción elegida y es Cliente, esa promoción se agrega a su carrito.
     * También la usa la confirmación de correo del registro.
     */
    public static function destinoInicial(): string
    {
        $retorno = $_SESSION['retorno'] ?? null;
        unset($_SESSION['retorno']);

        if (!$retorno || ($_SESSION['usuario_rol'] ?? '') !== 'Cliente') {
            return 'inicio';
        }

        $id = (int) ($retorno['agregar'] ?? 0);
        if ($id > 0) {
            $vigentes = (new PromocionRepository())->listarVigentesPorIds([$id], date('Y-m-d'));
            $cliente = (new ClienteRepository())->buscarPorIdUsuario((int) $_SESSION['usuario_id']);
            if ($vigentes && $cliente && (new CarritoRepository())->agregar((int) $cliente['IdCliente'], $id)) {
                Auth::flash('ok', '«' . $vigentes[0]['Titulo'] . '» se agregó a tu carrito.');
            }
        }

        return 'cliente/catalogo';
    }

    public function logout(): void
    {
        Auditoria::registrar('logout');
        Auth::cerrarSesion();
        header('Location: index.php?ruta=inicio');
        exit;
    }

    /** Alta de nuevos usuarios (Admin, Mecanico, Recepcion). Solo un Admin puede hacerlo. */
    public function registrar(): void
    {
        Auth::requerirRol(['Admin']);

        $error = null;
        $ok = false;
        $rolesValidos = ['Admin', 'Mecanico', 'Recepcion'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Token de seguridad inválido. Actualice la página e intente de nuevo.';
            } else {
                $nombre = trim($_POST['nombre'] ?? '');
                $correo = trim($_POST['correo'] ?? '');
                $clave  = $_POST['password'] ?? '';
                $rol    = $_POST['rol'] ?? '';

                if ($nombre === '' || $correo === '' || strlen($clave) < 8) {
                    $error = 'Complete nombre y correo; la contraseña debe tener al menos 8 caracteres.';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $error = 'El correo no tiene un formato válido.';
                } elseif (!in_array($rol, $rolesValidos, true)) {
                    $error = 'Rol inválido.';
                } elseif ($this->usuarios->buscarPorCorreo($correo)) {
                    $error = 'Ya existe un usuario registrado con ese correo.';
                } else {
                    $hash = password_hash($clave, PASSWORD_DEFAULT);
                    // Cuenta de personal creada por el Admin: nace con el correo verificado.
                    $idNuevo = $this->usuarios->crear($nombre, $correo, $hash, $rol, true);
                    Auditoria::registrar('usuario_creado', 'Usuario #' . $idNuevo . ' (' . $rol . ') ' . $correo);
                    $ok = true;
                }
            }
        }

        $this->renderizar('auth/registrar', ['error' => $error, 'ok' => $ok]);
    }

    /**
     * Registro PÚBLICO de Clientes (sin login previo). A diferencia de
     * registrar() (solo Admin, crea Admin/Mecanico/Recepcion), esta ruta
     * está abierta a cualquier visitante pero SOLO puede crear cuentas
     * con Rol = 'Cliente' (el rol nunca viaja en el formulario, se fija
     * aquí en el servidor para que nadie pueda auto-asignarse Admin).
     *
     * Medidas anti-abuso básicas (suficientes para el alcance de este
     * proyecto; no reemplazan un rate-limiting real en producción):
     *  - Honeypot: campo oculto "sitio_web" que un humano nunca llena.
     *  - CSRF obligatorio, igual que en el resto de formularios.
     *  - Password mínimo 8 caracteres + confirmación.
     */
    public function registrarCliente(): void
    {
        if (Auth::estaAutenticado()) {
            header('Location: index.php?ruta=inicio');
            exit;
        }

        $error = null;
        $existente = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!empty($_POST['sitio_web'])) {
                // Honeypot disparado: probablemente un bot. No damos pistas.
                http_response_code(400);
                die('Solicitud inválida.');
            }

            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Actualice la página e intente de nuevo.';
            } elseif (($espera = LimiteIntentos::registroBloqueado()) > 0) {
                Auditoria::registrar('registro_bloqueado', 'Demasiados registros desde esta IP', null, 'anonimo');
                $error = 'Se hicieron demasiados registros desde esta conexión. Inténtalo de nuevo en ' . LimiteIntentos::formatoEspera($espera) . '.';
            } else {
                $correo          = trim($_POST['correo'] ?? '');
                $clave           = $_POST['password'] ?? '';
                $confirmar       = $_POST['password_confirmar'] ?? '';
                [$datos, $errorDatos] = ClienteController::validarDatos($_POST, null);

                if ($errorDatos !== null) {
                    $error = $errorDatos;
                } elseif ($correo === '' || strlen($clave) < 8) {
                    $error = 'Escribe tu correo; la contraseña debe tener al menos 8 caracteres.';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $error = 'El correo no tiene un formato válido.';
                } elseif ($clave !== $confirmar) {
                    $error = 'Las contraseñas no coinciden.';
                } elseif (($existente = $this->usuarios->buscarPorCorreo($correo))
                    && (!$this->esClientePendiente($existente) || $this->usuarios->tieneActividad((int) $existente['IdUsuario']))) {
                    $error = 'Ya existe una cuenta registrada con ese correo.';
                } else {
                    $db = Database::getConnection();
                    try {
                        $db->beginTransaction();

                        // Un registro anterior con este correo que nunca se confirmó no puede
                        // bloquear a su dueño real: se descarta y se crea de nuevo.
                        if ($existente) {
                            $this->usuarios->eliminar((int) $existente['IdUsuario']);
                        }

                        $hash = password_hash($clave, PASSWORD_DEFAULT);
                        $idUsuario = $this->usuarios->crear($datos['Nombre'], $correo, $hash, 'Cliente');

                        (new ClienteRepository())->crear(
                            $idUsuario, $datos['Telefono'], $datos['FechaNacimiento'], $datos['Ciudad'], $datos['Genero'],
                            $datos['Apellido'], $datos['Cedula']
                        );

                        $db->commit();
                        LimiteIntentos::registroAnotar();
                        Auditoria::registrar('registro_cliente', 'Registro público de cliente', $idUsuario, $correo);
                    } catch (\PDOException $e) {
                        $db->rollBack();
                        error_log('Error registrando cliente: ' . $e->getMessage());
                        $error = 'Ocurrió un error al registrar. Intente nuevamente.';
                    }

                    if ($error === null) {
                        // La cuenta queda sin verificar hasta ingresar el código (puede dejarlo para después e iniciar sesión).
                        $_SESSION['verif_correo'] = $correo;
                        $envio = $this->verificacion->enviar($correo, CodigoVerificacionRepository::PROPOSITO_VERIFICAR);
                        Auth::flash(
                            $envio === VerificacionService::ENVIADO ? 'info' : 'error',
                            $envio === VerificacionService::ENVIADO
                                ? 'Cuenta creada. Te enviamos un código de 6 dígitos para confirmar tu correo.'
                                : 'Cuenta creada, pero no pudimos enviar el correo. Pulsa «Reenviar código» en unos minutos.'
                        );
                        header('Location: index.php?ruta=auth/verificar-correo');
                        exit;
                    }
                }
            }
        }

        $this->renderizar('auth/registrar_cliente', ['error' => $error]);
    }

    /** Cliente que se registró pero nunca confirmó su correo. */
    /**
     * Cambiar la contraseña DESDE la cuenta (sesión iniciada), sin pasar por el
     * login ni por el correo. Sirve a todos los roles. Exige la contraseña
     * actual (por si alguien usa una sesión abierta ajena) y limita los
     * intentos fallidos por sesión.
     */
    public function cambiarPassword(): void
    {
        $sesion = Auth::usuario();
        $error  = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }

            $actual    = (string) ($_POST['password_actual'] ?? '');
            $nueva     = (string) ($_POST['password_nueva'] ?? '');
            $confirmar = (string) ($_POST['password_confirmar'] ?? '');

            $bloqueoHasta = (int) ($_SESSION['cambio_pass_bloqueo'] ?? 0);
            $usuario = (new UsuarioRepository())->buscarPorId((int) $sesion['id']);

            if ($bloqueoHasta > time()) {
                $error = 'Demasiados intentos fallidos. Espera unos minutos e intenta de nuevo.';
            } elseif ($usuario === null || !password_verify($actual, $usuario['Password'])) {
                $fallos = (int) ($_SESSION['cambio_pass_fallos'] ?? 0) + 1;
                $_SESSION['cambio_pass_fallos'] = $fallos;
                if ($fallos >= 5) {
                    $_SESSION['cambio_pass_bloqueo'] = time() + 300;
                    $_SESSION['cambio_pass_fallos']  = 0;
                    $error = 'Demasiados intentos fallidos. Espera 5 minutos e intenta de nuevo.';
                } else {
                    $error = 'La contraseña actual no es correcta.';
                }
            } elseif (strlen($nueva) < 8) {
                $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
            } elseif ($nueva !== $confirmar) {
                $error = 'La confirmación no coincide con la nueva contraseña.';
            } elseif (hash_equals($actual, $nueva)) {
                $error = 'La nueva contraseña debe ser distinta de la actual.';
            } else {
                (new UsuarioRepository())->actualizarPassword((int) $usuario['IdUsuario'], password_hash($nueva, PASSWORD_DEFAULT));
                Auditoria::registrar('password_cambiada', 'Cambiada desde la cuenta');
                unset($_SESSION['cambio_pass_fallos'], $_SESSION['cambio_pass_bloqueo']);
                session_regenerate_id(true);
                Csrf::regenerar();
                Auth::flash('ok', 'Tu contraseña se cambió correctamente.');
                header('Location: index.php?ruta=' . ($sesion['rol'] === 'Cliente' ? 'cliente/panel' : 'auth/cambiar-password'));
                exit;
            }
        }

        $this->renderizar('auth/cambiar_password', [
            'error'     => $error,
            'esCliente' => $sesion['rol'] === 'Cliente',
            'csrfToken' => Csrf::token(),
        ]);
    }

    private function esClientePendiente(array $usuario): bool
    {
        return $usuario['Rol'] === 'Cliente' && empty($usuario['CorreoVerificado']);
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
