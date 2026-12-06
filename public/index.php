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
require_once __DIR__ . '/../app/core/Config.php';
require_once __DIR__ . '/../app/core/Mailer.php';
require_once __DIR__ . '/../app/core/Mantenimiento.php';
require_once __DIR__ . '/../app/core/PagoSimulado.php';
require_once __DIR__ . '/../app/core/Auditoria.php';
require_once __DIR__ . '/../app/core/LimiteIntentos.php';
require_once __DIR__ . '/../app/core/Validador.php';
require_once __DIR__ . '/../app/core/Csv.php';
require_once __DIR__ . '/../app/models/Vehiculo.php';
require_once __DIR__ . '/../app/models/VehiculoRepository.php';
require_once __DIR__ . '/../app/models/OrdenTrabajoRepository.php';
require_once __DIR__ . '/../app/models/MecanicoRepository.php';
require_once __DIR__ . '/../app/models/InventarioRepository.php';
require_once __DIR__ . '/../app/models/RepuestoRepository.php';
require_once __DIR__ . '/../app/models/ProveedorRepository.php';
require_once __DIR__ . '/../app/models/OrdenCompraRepository.php';
require_once __DIR__ . '/../app/models/UsuarioRepository.php';
require_once __DIR__ . '/../app/models/ClienteRepository.php';
require_once __DIR__ . '/../app/models/CodigoVerificacionRepository.php';
require_once __DIR__ . '/../app/models/VerificacionService.php';
require_once __DIR__ . '/../app/models/PromocionRepository.php';
require_once __DIR__ . '/../app/models/PedidoRepository.php';
require_once __DIR__ . '/../app/models/OrdenRepuestoRepository.php';
require_once __DIR__ . '/../app/models/CategoriaRepository.php';
require_once __DIR__ . '/../app/models/CarritoRepository.php';
require_once __DIR__ . '/../app/models/FacturaRepository.php';
require_once __DIR__ . '/../app/models/FacturaService.php';
require_once __DIR__ . '/../app/models/VentaRepository.php';
require_once __DIR__ . '/../app/models/DashboardRepository.php';
require_once __DIR__ . '/../app/models/AuditoriaRepository.php';
require_once __DIR__ . '/../app/controllers/VehiculoController.php';
require_once __DIR__ . '/../app/controllers/OrdenTrabajoController.php';
require_once __DIR__ . '/../app/controllers/RepuestoController.php';
require_once __DIR__ . '/../app/controllers/ProveedorController.php';
require_once __DIR__ . '/../app/controllers/OrdenCompraController.php';
require_once __DIR__ . '/../app/controllers/MecanicoController.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/ClienteController.php';
require_once __DIR__ . '/../app/controllers/VerificacionController.php';
require_once __DIR__ . '/../app/controllers/PromocionController.php';
require_once __DIR__ . '/../app/controllers/CatalogoController.php';
require_once __DIR__ . '/../app/controllers/CuentaController.php';
require_once __DIR__ . '/../app/controllers/OrdenRepuestoController.php';
require_once __DIR__ . '/../app/controllers/OrdenClienteController.php';
require_once __DIR__ . '/../app/controllers/CategoriaController.php';
require_once __DIR__ . '/../app/controllers/VentaController.php';
require_once __DIR__ . '/../app/controllers/FacturaController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/AuditoriaController.php';

use App\Core\Auth;
use App\Core\Config;
use App\Core\Mantenimiento;
use App\Controllers\VehiculoController;
use App\Controllers\OrdenTrabajoController;
use App\Controllers\RepuestoController;
use App\Controllers\MecanicoController;
use App\Controllers\AuthController;
use App\Controllers\ClienteController;
use App\Controllers\VerificacionController;
use App\Controllers\PromocionController;
use App\Controllers\CatalogoController;
use App\Controllers\CuentaController;
use App\Controllers\ProveedorController;
use App\Controllers\OrdenCompraController;
use App\Controllers\OrdenRepuestoController;
use App\Controllers\OrdenClienteController;
use App\Controllers\CategoriaController;
use App\Controllers\VentaController;
use App\Controllers\FacturaController;
use App\Controllers\DashboardController;
use App\Controllers\AuditoriaController;

// Zona horaria de la app: las fechas de promociones/órdenes usan date() de PHP.
// En la nube el servidor suele estar en UTC; así "hoy" es el día de Ecuador.
date_default_timezone_set(Config::get('APP_TIMEZONE', 'America/Guayaquil'));

// Arranca la sesión y asegura el token CSRF de la request actual.
// (rol Seguridad y API REST)
Auth::iniciar();

// Ruta solicitada, ej: index.php?ruta=vehiculos/crear
$ruta = $_GET['ruta'] ?? 'inicio';

// Quien entra al sitio sin sesión ve primero el catálogo público de promociones (no el login).
if ($ruta === 'inicio' && !Auth::estaAutenticado()) {
    $ruta = 'tienda';
}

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
    'auth/cambiar-password'   => [AuthController::class, 'cambiarPassword'],
    'cuenta/correo'             => [CuentaController::class, 'cambiarCorreo'],
    'cuenta/correo/confirmar'   => [CuentaController::class, 'confirmarCorreoNuevo'],
    'cuenta/verificar-correo'   => [CuentaController::class, 'verificarMiCorreo'],
    'repuestos/movimientos'     => [RepuestoController::class, 'movimientos'],
    'proveedores'               => [ProveedorController::class, 'listar'],
    'proveedores/crear'         => [ProveedorController::class, 'crear'],
    'proveedores/editar'        => [ProveedorController::class, 'editar'],
    'proveedores/estado'        => [ProveedorController::class, 'estado'],
    'compras'                   => [OrdenCompraController::class, 'listar'],
    'compras/crear'             => [OrdenCompraController::class, 'crear'],
    'compras/ver'               => [OrdenCompraController::class, 'ver'],
    'compras/recibir'           => [OrdenCompraController::class, 'recibir'],
    'compras/cancelar'          => [OrdenCompraController::class, 'cancelar'],
    'tienda'                    => [CatalogoController::class, 'publico'], // inicio público: catálogo de promociones
    'auth/verificar-correo'      => [VerificacionController::class, 'verificarCorreo'],
    'auth/reenviar-codigo'       => [VerificacionController::class, 'reenviar'],
    'auth/olvide-password'       => [VerificacionController::class, 'olvidePassword'],
    'auth/restablecer-password'  => [VerificacionController::class, 'restablecerPassword'],

    'cliente/panel'            => [ClienteController::class, 'panel'],
    'cliente/vehiculos'        => [ClienteController::class, 'misVehiculos'],
    'cliente/vehiculos/crear'  => [ClienteController::class, 'agregarVehiculo'],
    'cliente/ordenes'          => [ClienteController::class, 'misOrdenes'],
    'cliente/ordenes/crear'    => [ClienteController::class, 'solicitarServicio'],
    'cliente/catalogo'          => [CatalogoController::class, 'catalogo'],
    'cliente/carrito'           => [CatalogoController::class, 'carrito'],
    'cliente/carrito/agregar'   => [CatalogoController::class, 'agregar'],
    'cliente/carrito/quitar'    => [CatalogoController::class, 'quitar'],
    'cliente/pedido/cancelar'   => [CatalogoController::class, 'cancelarPedido'],
    'cliente/checkout'          => [CatalogoController::class, 'checkout'],
    'cliente/pedidos'           => [CatalogoController::class, 'pedidos'],
    'cliente/pedido'            => [CatalogoController::class, 'pedido'],
    'cliente/pedido/cancelar'   => [CatalogoController::class, 'cancelarPedido'],
    'cliente/orden'             => [OrdenClienteController::class, 'detalle'], // costos de una solicitud
    'cliente/orden/pagar'       => [OrdenClienteController::class, 'pagar'],   // pago simulado fuera de promociones
    'clientes'                   => [ClienteController::class, 'listarAdmin'],
    'clientes/crear'             => [ClienteController::class, 'crearPersonal'],
    'clientes/editar'            => [ClienteController::class, 'editarPersonal'],
    'clientes/estado'            => [ClienteController::class, 'cambiarEstado'],
    'categorias'                 => [CategoriaController::class, 'listar'],
    'categorias/crear'           => [CategoriaController::class, 'crear'],
    'categorias/editar'          => [CategoriaController::class, 'editar'],
    'categorias/estado'          => [CategoriaController::class, 'estado'],
    'categorias/eliminar'        => [CategoriaController::class, 'eliminar'],
    'ventas'                     => [VentaController::class, 'listar'],
    'ventas/ver'                 => [VentaController::class, 'ver'],
    'ventas/cobrar'              => [VentaController::class, 'cobrar'],
    'ventas/anular'              => [VentaController::class, 'anular'],
    'ventas/exportar'            => [VentaController::class, 'exportar'],
    'factura'                    => [FacturaController::class, 'ver'],     // cliente dueño o personal
    'factura/enviar'             => [FacturaController::class, 'enviar'],
    'dashboard'                  => [DashboardController::class, 'ver'],
    'auditoria'                  => [AuditoriaController::class, 'listar'],
    'repuestos/exportar'         => [RepuestoController::class, 'exportar'],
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
    'ordenes/asignar'   => [OrdenTrabajoController::class, 'asignar'], // Admin y Recepción: solo asigna mecánico
    'ordenes/repuestos'         => [OrdenRepuestoController::class, 'ver'],     // Admin/Recepción editan; Mecánico solo ve
    'ordenes/repuestos/agregar' => [OrdenRepuestoController::class, 'agregar'], // descuenta stock
    'ordenes/repuestos/quitar'  => [OrdenRepuestoController::class, 'quitar'],  // devuelve stock

    'repuestos'          => [RepuestoController::class, 'listar'],
    'repuestos/crear'    => [RepuestoController::class, 'crear'],
    'repuestos/editar'   => [RepuestoController::class, 'editar'],
    'repuestos/eliminar' => [RepuestoController::class, 'eliminar'],

    'promociones'          => [PromocionController::class, 'listar'],
    'promociones/crear'    => [PromocionController::class, 'crear'],
    'promociones/editar'   => [PromocionController::class, 'editar'],
    'promociones/estado'   => [PromocionController::class, 'estado'],
    'promociones/eliminar' => [PromocionController::class, 'eliminar'],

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

// Modo mantenimiento (MAINTENANCE_MODE=true): solo el Admin pasa. Va ANTES del control de
// acceso y es "bloquear todo por defecto": cualquier ruta que no esté en
// Mantenimiento::RUTAS_ABIERTAS queda cerrada para el público, así que las rutas nuevas
// (catálogo público, pantalla de inicio, etc.) quedan protegidas sin tocar nada aquí.
if (Mantenimiento::bloqueaA($ruta)) {
    Mantenimiento::mostrar();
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
// Las 4 rutas de código (verificar correo / olvidé mi contraseña) son públicas a propósito:
// quien las usa justamente todavía no puede iniciar sesión.
$rutasPublicas = [
    'tienda', 'auth/login', 'auth/registrar-cliente',
    'auth/verificar-correo', 'auth/reenviar-codigo',
    'auth/olvide-password', 'auth/restablecer-password',
];

$rutasSoloAdmin = [
    'auth/registrar',

    'vehiculos/editar', 'vehiculos/eliminar',

    'ordenes/editar', 'ordenes/eliminar',

    'repuestos/eliminar',

    'mecanicos', 'mecanicos/crear', 'mecanicos/editar', 'mecanicos/eliminar',

    'clientes/exportar', 'clientes/exportar-powerbi',
    'ordenes/exportar-powerbi',

    'promociones/eliminar',
    'categorias/eliminar',
    'dashboard', 'auditoria',
];

$rutasAdminYRecepcion = [
    'vehiculos/crear',
    'ordenes/crear',
    'ordenes/asignar',
    'ordenes/repuestos/agregar', 'ordenes/repuestos/quitar',

    // Inventario: Recepción puede dar de alta repuestos y, si el Admin no está, pedir a un
    // proveedor y RECIBIR la mercadería (eso sube el stock). Borrar repuestos sigue siendo solo Admin.
    'repuestos/crear', 'repuestos/editar',
    'proveedores', 'proveedores/crear', 'proveedores/editar', 'proveedores/estado',
    'compras', 'compras/crear', 'compras/ver', 'compras/recibir', 'compras/cancelar',

    // Clientes (cédula, búsqueda, desactivar), categorías y ventas: Admin y Recepción.
    'clientes', 'clientes/crear', 'clientes/editar', 'clientes/estado',
    'categorias', 'categorias/crear', 'categorias/editar', 'categorias/estado',
    'ventas', 'ventas/ver', 'ventas/cobrar', 'ventas/anular', 'ventas/exportar',
    'repuestos/exportar',

    // Catálogo de promociones: crear, editar y pausar/activar (eliminar es solo Admin).
    'promociones', 'promociones/crear', 'promociones/editar', 'promociones/estado',
];

// Catálogo, carrito y compras: exclusivos del rol Cliente.
$rutasSoloCliente = [
    'cliente/catalogo', 'cliente/carrito', 'cliente/carrito/agregar', 'cliente/carrito/quitar',
    'cliente/checkout', 'cliente/pedidos', 'cliente/pedido', 'cliente/pedido/cancelar',
    'cliente/orden', 'cliente/orden/pagar',
];

if (!in_array($ruta, $rutasPublicas, true)) {
    if (in_array($ruta, $rutasSoloAdmin, true)) {
        Auth::requerirRol(['Admin']);
    } elseif (in_array($ruta, $rutasAdminYRecepcion, true)) {
        Auth::requerirRol(['Admin', 'Recepcion']);
    } elseif (in_array($ruta, $rutasSoloCliente, true)) {
        Auth::requerirRol(['Cliente']);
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
        'cliente/catalogo', 'cliente/carrito', 'cliente/carrito/agregar', 'cliente/carrito/quitar',
        'cliente/checkout', 'cliente/pedidos', 'cliente/pedido', 'cliente/pedido/cancelar',
        'cliente/orden', 'cliente/orden/pagar',
        'factura', 'factura/enviar',
        'tienda', 'auth/logout', 'auth/cambiar-password',
        'cuenta/correo', 'cuenta/correo/confirmar', 'cuenta/verificar-correo',
    ];
    if (!in_array($ruta, $rutasPermitidasCliente, true)) {
        Auth::denegarAcceso();
    }

    // Un cliente que el taller desactivó pierde también la sesión que ya tenía abierta.
    if (!(new \App\Models\ClienteRepository())->usuarioActivo($usuarioActual['id'])) {
        \App\Core\Auditoria::registrar('logout', 'Sesión cerrada: cuenta desactivada');
        Auth::cerrarSesion();
        session_id(bin2hex(random_bytes(16)));   // sesión nueva (la anterior se destruyó) para poder mostrar el aviso
        Auth::iniciar();
        Auth::flash('error', 'Tu cuenta fue desactivada. Comunícate con el taller.');
        header('Location: index.php?ruta=auth/login');
        exit;
    }
}

[$controllerClass, $metodo] = $rutas[$ruta];
$controller = new $controllerClass();
$controller->$metodo();
