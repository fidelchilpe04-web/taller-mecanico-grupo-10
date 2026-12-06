<?php

/**
 * API REST — Repuestos (inventario del taller)
 * Rol: Seguridad y API REST.
 *
 * Endpoints (todos responden JSON con códigos HTTP apropiados):
 *   GET    api/repuestos.php            -> lista todos los repuestos
 *   GET    api/repuestos.php?id=1       -> un repuesto puntual
 *   POST   api/repuestos.php            -> crea un repuesto
 *   PUT    api/repuestos.php?id=1       -> actualiza nombre y/o precio (el stock se calcula por movimientos)
 *   DELETE api/repuestos.php?id=1       -> elimina un repuesto
 *
 * Seguridad:
 *   - Requiere sesión iniciada (misma autenticación que el resto del sitio).
 *   - POST/PUT/DELETE exigen un token CSRF válido en el header X-CSRF-Token
 *     (el mismo token de sesión que ya usan los formularios HTML).
 *   - Todo el acceso a datos pasa por RepuestoRepository (PDO + prepared
 *     statements); este archivo no contiene una sola línea de SQL.
 */

require_once __DIR__ . '/../../app/core/Database.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/core/Csrf.php';
require_once __DIR__ . '/../../app/core/Config.php';
require_once __DIR__ . '/../../app/core/Mantenimiento.php';
require_once __DIR__ . '/../../app/models/InventarioRepository.php';
require_once __DIR__ . '/../../app/models/RepuestoRepository.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Mantenimiento;
use App\Models\RepuestoRepository;

Auth::iniciar();
header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, array $cuerpo): never
{
    http_response_code($codigo);
    echo json_encode($cuerpo);
    exit;
}

// 1) Autenticación: sin sesión, no hay acceso a la API.
if (!Auth::estaAutenticado()) {
    responder(401, ['error' => 'No autenticado. Inicie sesión para usar la API.']);
}

// 1b) Modo mantenimiento: la API tampoco responde a nadie que no sea Admin.
if (Mantenimiento::activo() && !Mantenimiento::esAdmin()) {
    responder(503, ['error' => 'Sitio en mantenimiento. Intente más tarde.']);
}

// 2) CSRF: obligatorio para cualquier verbo que modifique datos.
$metodo = $_SERVER['REQUEST_METHOD'];
if (in_array($metodo, ['POST', 'PUT', 'DELETE'], true)) {
    $tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!Csrf::validar($tokenRecibido)) {
        responder(403, ['error' => 'Token CSRF inválido o ausente.']);
    }
}

// 3) Autorización: igual que en la página normal. Crear y editar repuestos: Admin o
// Recepción. Eliminar: solo Admin. Consultar (GET): cualquier usuario del taller.
if (in_array($metodo, ['POST', 'PUT', 'DELETE'], true)) {
    $rolActual = Auth::usuario()['rol'] ?? '';
    $permitidos = $metodo === 'DELETE' ? ['Admin'] : ['Admin', 'Recepcion'];
    if (!in_array($rolActual, $permitidos, true)) {
        responder(403, ['error' => 'No tienes permiso para esta operación sobre repuestos.']);
    }
}
if (($_SERVER['REQUEST_METHOD'] === 'GET') && (Auth::usuario()['rol'] ?? '') === 'Cliente') {
    responder(403, ['error' => 'No tienes permiso para consultar el inventario.']);
}

$repositorio = new RepuestoRepository();
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

switch ($metodo) {
    case 'GET':
        if ($id !== null) {
            $repuesto = $repositorio->buscarPorId($id);
            if (!$repuesto) {
                responder(404, ['error' => 'Repuesto no encontrado.']);
            }
            responder(200, ['data' => $repuesto]);
        }
        responder(200, ['data' => $repositorio->listarTodos()]);
        break;

    case 'POST':
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $nombre  = trim($body['nombre'] ?? '');
        $precio  = isset($body['precioUnitario']) ? (float) $body['precioUnitario'] : null;
        $stock   = isset($body['stock']) ? (int) $body['stock'] : 0;

        if ($nombre === '' || $precio === null || $precio < 0) {
            responder(400, ['error' => 'Datos incompletos: nombre y precioUnitario son obligatorios.']);
        }

        $nuevoId = $repositorio->crear($nombre, $precio, max(0, $stock), Auth::usuario()['id'] ?? null);
        responder(201, ['data' => $repositorio->buscarPorId($nuevoId)]);
        break;

    case 'PUT':
        if ($id === null) {
            responder(400, ['error' => 'Falta el parámetro id.']);
        }
        $existente = $repositorio->buscarPorId($id);
        if (!$existente) {
            responder(404, ['error' => 'Repuesto no encontrado.']);
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        // Solo nombre y precio. El stock ya NO se edita a mano por la API: se calcula con los
        // movimientos de inventario (compras recibidas, uso en órdenes, ajustes con motivo).
        if (array_key_exists('stock', $body)) {
            responder(400, ['error' => 'El stock no se puede editar directamente: registra una compra o un ajuste de inventario.']);
        }
        $nombre = array_key_exists('nombre', $body) ? trim($body['nombre']) : $existente['NombreRepuesto'];
        $precio = array_key_exists('precioUnitario', $body) ? (float) $body['precioUnitario'] : (float) $existente['PrecioUnitario'];

        if ($nombre === '' || $precio < 0) {
            responder(400, ['error' => 'Datos inválidos.']);
        }

        $repositorio->actualizar($id, $nombre, $precio);
        responder(200, ['data' => $repositorio->buscarPorId($id)]);
        break;

    case 'DELETE':
        if ($id === null) {
            responder(400, ['error' => 'Falta el parámetro id.']);
        }
        if (!$repositorio->buscarPorId($id)) {
            responder(404, ['error' => 'Repuesto no encontrado.']);
        }

        try {
            $repositorio->eliminar($id);
        } catch (\PDOException $e) {
            // FK ON DELETE RESTRICT: el repuesto ya fue usado en alguna orden.
            responder(409, ['error' => 'No se puede eliminar: el repuesto ya está usado en órdenes de trabajo.']);
        }
        responder(200, ['data' => ['eliminado' => true]]);
        break;

    default:
        responder(405, ['error' => 'Método no permitido.']);
}
