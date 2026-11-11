<?php

/**
 * FRONT CONTROLLER
 * Punto de entrada único de la aplicación. Toda petición pasa por aquí
 * (configurar mod_rewrite/.htaccess para que redirija todo a este archivo).
 *
 * Responsabilidad: leer la ruta solicitada, decidir qué Controller la
 * atiende, y delegarle el trabajo. NO debe tener lógica de negocio ni SQL.
 */

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Csrf.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/models/Vehiculo.php';
require_once __DIR__ . '/../app/models/VehiculoRepository.php';
require_once __DIR__ . '/../app/models/OrdenTrabajoRepository.php';
require_once __DIR__ . '/../app/models/MecanicoRepository.php';
require_once __DIR__ . '/../app/models/RepuestoRepository.php';
require_once __DIR__ . '/../app/models/UsuarioRepository.php';
require_once __DIR__ . '/../app/models/ClienteRepository.php';
require_once __DIR__ . '/../app/controllers/VehiculoController.php';
require_once __DIR__ . '/../app/controllers/OrdenTrabajoController.php';
require_once __DIR__ . '/../app/controllers/RepuestoController.php';
require_once __DIR__ . '/../app/controllers/MecanicoController.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/ClienteController.php';

use App\Core\Auth;
use App\Controllers\VehiculoController;
use App\Controllers\OrdenTrabajoController;
use App\Controllers\RepuestoController;
use App\Controllers\MecanicoController;
use App\Controllers\AuthController;
use App\Controllers\ClienteController;

// Arranca la sesión y asegura el token CSRF de la request actual.
// (rol Seguridad y API REST)
Auth::iniciar();

// Ruta solicitada, ej: index.php?ruta=vehiculos/crear
$ruta = $_GET['ruta'] ?? 'inicio';

// Un Cliente no tiene "ordenes activas" que ver: su "inicio" es su propio panel.
$usuarioPrevio = Auth::usuario();
if ($usuarioPrevio && $usuarioPrevio['rol'] === 'Cliente' && $ruta === 'inicio') {
    $ruta = 'cliente/panel';
}

// Tabla de enrutamiento simple: 'ruta' => [Controller, metodo]
// Cada Líder de módulo (Seguridad/Frontend) puede sumar sus propias rutas aquí.
$rutas = [
    'auth/login'              => [AuthController::class, 'login'],
    'auth/logout'             => [AuthController::class, 'logout'],
    'auth/registrar'          => [AuthController::class, 'registrar'],
    'auth/registrar-cliente'  => [AuthController::class, 'registrarCliente'],

    'cliente/panel'            => [ClienteController::class, 'panel'],
    'cliente/vehiculos'        => [ClienteController::class, 'misVehiculos'],
    'cliente/vehiculos/crear'  => [ClienteController::class, 'agregarVehiculo'],
    'cliente/ordenes'          => [ClienteController::class, 'misOrdenes'],
    'cliente/ordenes/crear'    => [ClienteController::class, 'solicitarServicio'],
    'clientes'                   => [ClienteController::class, 'listarAdmin'],
    'clientes/exportar'          => [ClienteController::class, 'exportarCsv'],
    'clientes/exportar-powerbi'  => [ClienteController::class, 'exportarPowerBi'],
    'ordenes/exportar-powerbi'   => [OrdenTrabajoController::class, 'exportarPowerBi'],

    'inicio'            => [OrdenTrabajoController::class, 'listar'], // pantalla principal: ordenes activas + JOIN

    'vehiculos'         => [VehiculoController::class, 'listar'],
    'vehiculos/crear'   => [VehiculoController::class, 'crear'],
    'vehiculos/editar'  => [VehiculoController::class, 'editar'],
    'vehiculos/eliminar'=> [VehiculoController::class, 'eliminar'],

    'ordenes'           => [OrdenTrabajoController::class, 'listar'],
    'ordenes/crear'     => [OrdenTrabajoController::class, 'crear'],
    'ordenes/editar'    => [OrdenTrabajoController::class, 'editar'],
    'ordenes/eliminar'  => [OrdenTrabajoController::class, 'eliminar'],
    'ordenes/estado'    => [OrdenTrabajoController::class, 'cambiarEstado'],

    'repuestos'          => [RepuestoController::class, 'listar'],
    'repuestos/crear'    => [RepuestoController::class, 'crear'],
    'repuestos/editar'   => [RepuestoController::class, 'editar'],
    'repuestos/eliminar' => [RepuestoController::class, 'eliminar'],

    'mecanicos'          => [MecanicoController::class, 'listar'],
    'mecanicos/crear'    => [MecanicoController::class, 'crear'],
    'mecanicos/editar'   => [MecanicoController::class, 'editar'],
    'mecanicos/eliminar' => [MecanicoController::class, 'eliminar'],
];

if (!array_key_exists($ruta, $rutas)) {
    http_response_code(404);
    echo 'Página no encontrada: ' . htmlspecialchars($ruta);
    exit;
}

// Control de acceso (rol Seguridad y API REST):
// - 'auth/login' es la única ruta pública; todo lo demás exige sesión.
// - Gestión completa (editar/eliminar) de Vehículos y Órdenes, todo lo de
//   Repuestos y Mecánicos, y alta de Usuarios: solo Admin.
// - CREAR Vehículos y Órdenes: Admin o Recepción (la persona que recibe
//   el auto y abre la orden cuando el dueño/Admin no está en el taller).
// - Un Mecánico solo puede LISTAR sus órdenes ('ordenes') y cambiar el
//   estado ('ordenes/estado'), fuera de ambas listas a propósito.
// 'auth/registrar-cliente' es pública: es el registro de autoservicio para
// cualquier visitante (a diferencia de 'auth/registrar', que crea cuentas
// de personal del taller y exige estar logueado como Admin).
$rutasPublicas = ['auth/login', 'auth/registrar-cliente'];

$rutasSoloAdmin = [
    'auth/registrar',

    'vehiculos/editar', 'vehiculos/eliminar',

    'ordenes/editar', 'ordenes/eliminar',

    'repuestos/crear', 'repuestos/editar', 'repuestos/eliminar',

    'mecanicos', 'mecanicos/crear', 'mecanicos/editar', 'mecanicos/eliminar',

    'clientes', 'clientes/exportar', 'clientes/exportar-powerbi',
    'ordenes/exportar-powerbi',
];

$rutasAdminYRecepcion = [
    'vehiculos/crear',
    'ordenes/crear',
];

if (!in_array($ruta, $rutasPublicas, true)) {
    if (in_array($ruta, $rutasSoloAdmin, true)) {
        Auth::requerirRol(['Admin']);
    } elseif (in_array($ruta, $rutasAdminYRecepcion, true)) {
        Auth::requerirRol(['Admin', 'Recepcion']);
    } else {
        Auth::requerirLogin();
    }
}

// Un Cliente (registro público) NO es personal del taller: solo puede ver
// su propio panel y cerrar sesión. Todo lo demás (incluso rutas que
// "cualquier usuario logueado" podría tocar, como Vehículos/Órdenes) le
// queda bloqueado aquí, aunque ya haya pasado el chequeo de arriba.
$usuarioActual = Auth::usuario();
if ($usuarioActual && $usuarioActual['rol'] === 'Cliente') {
    $rutasPermitidasCliente = [
        'cliente/panel',
        'cliente/vehiculos', 'cliente/vehiculos/crear',
        'cliente/ordenes', 'cliente/ordenes/crear',
        'auth/logout',
    ];
    if (!in_array($ruta, $rutasPermitidasCliente, true)) {
        Auth::denegarAcceso();
    }
}

[$controllerClass, $metodo] = $rutas[$ruta];
$controller = new $controllerClass();
$controller->$metodo();
