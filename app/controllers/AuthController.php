<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\ClienteRepository;
use App\Models\UsuarioRepository;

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

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
    }

    public function login(): void
    {
        if (Auth::estaAutenticado()) {
            header('Location: index.php?ruta=inicio');
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Vuelva a intentarlo.';
            } else {
                $correo = trim($_POST['correo'] ?? '');
                $clave  = $_POST['password'] ?? '';
                $usuario = $correo !== '' ? $this->usuarios->buscarPorCorreo($correo) : null;

                if ($usuario && password_verify($clave, $usuario['Password'])) {
                    Auth::iniciarSesionUsuario($usuario);
                    header('Location: index.php?ruta=inicio');
                    exit;
                }

                $error = 'Correo o contraseña incorrectos.';
            }
        }

        $this->renderizar('auth/login', ['error' => $error]);
    }

    public function logout(): void
    {
        Auth::cerrarSesion();
        header('Location: index.php?ruta=auth/login');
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
                    $this->usuarios->crear($nombre, $correo, $hash, $rol);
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!empty($_POST['sitio_web'])) {
                // Honeypot disparado: probablemente un bot. No damos pistas.
                http_response_code(400);
                die('Solicitud inválida.');
            }

            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                $error = 'Su sesión expiró. Actualice la página e intente de nuevo.';
            } else {
                $nombre          = trim($_POST['nombre'] ?? '');
                $correo          = trim($_POST['correo'] ?? '');
                $clave           = $_POST['password'] ?? '';
                $confirmar       = $_POST['password_confirmar'] ?? '';
                $telefono        = trim($_POST['telefono'] ?? '');
                $fechaNacimiento = trim($_POST['fechaNacimiento'] ?? '');
                $ciudad          = trim($_POST['ciudad'] ?? '');
                $genero          = $_POST['genero'] ?? '';
                $generosValidos  = ['', 'Femenino', 'Masculino', 'Otro', 'Prefiero no decir'];

                if ($nombre === '' || $correo === '' || strlen($clave) < 8) {
                    $error = 'Complete nombre y correo; la contraseña debe tener al menos 8 caracteres.';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $error = 'El correo no tiene un formato válido.';
                } elseif ($clave !== $confirmar) {
                    $error = 'Las contraseñas no coinciden.';
                } elseif (!in_array($genero, $generosValidos, true)) {
                    $error = 'Valor de género inválido.';
                } elseif ($this->usuarios->buscarPorCorreo($correo)) {
                    $error = 'Ya existe una cuenta registrada con ese correo.';
                } else {
                    $db = Database::getConnection();
                    try {
                        $db->beginTransaction();

                        $hash = password_hash($clave, PASSWORD_DEFAULT);
                        $idUsuario = $this->usuarios->crear($nombre, $correo, $hash, 'Cliente');

                        (new ClienteRepository())->crear(
                            $idUsuario,
                            $telefono !== '' ? $telefono : null,
                            $fechaNacimiento !== '' ? $fechaNacimiento : null,
                            $ciudad !== '' ? $ciudad : null,
                            $genero !== '' ? $genero : null
                        );

                        $db->commit();
                    } catch (\PDOException $e) {
                        $db->rollBack();
                        error_log('Error registrando cliente: ' . $e->getMessage());
                        $error = 'Ocurrió un error al registrar. Intente nuevamente.';
                    }

                    if ($error === null) {
                        // Login automático tras registrarse, para que quede
                        // demostrado que el flujo público funciona de punta a punta.
                        $usuarioNuevo = $this->usuarios->buscarPorCorreo($correo);
                        Auth::iniciarSesionUsuario($usuarioNuevo);
                        header('Location: index.php?ruta=inicio');
                        exit;
                    }
                }
            }
        }

        $this->renderizar('auth/registrar_cliente', ['error' => $error]);
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
