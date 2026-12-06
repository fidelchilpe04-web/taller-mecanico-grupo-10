<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Auditoria;
use App\Models\CategoriaRepository;
use App\Models\InventarioRepository;
use App\Models\RepuestoRepository;

/**
 * Controller de Repuestos (inventario del taller).
 * No es una de las 2 entidades mínimas exigidas por la rúbrica,
 * pero como ya existe RepuestoRepository con CRUD completo, se expone
 * aquí para que el taller pueda dar de alta/editar repuestos desde la app.
 */
class RepuestoController
{
    private RepuestoRepository $repositorio;

    public function __construct()
    {
        $this->repositorio = new RepuestoRepository();
    }

    public function listar(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $cat = isset($_GET['categoria']) && $_GET['categoria'] !== '' ? (int) $_GET['categoria'] : null;
        $this->renderizar('repuestos/listar', [
            'repuestos'  => $this->repositorio->listarTodos($q, $cat),
            'q'          => $q,
            'filtroCat'  => $cat,
            'categorias' => (new CategoriaRepository())->listar('Repuestos'),
        ]);
    }

    /** Descarga CSV del inventario con el stock calculado (Admin y Recepción). */
    public function exportar(): void
    {
        $filas = $this->repositorio->listarTodos();
        \App\Core\Csv::cabeceras('repuestos_taller.csv');
        \App\Core\Csv::escribir(['IdRepuesto', 'Repuesto', 'Categoria', 'PrecioUnitario', 'Stock', 'Estado']);
        foreach ($filas as $r) {
            \App\Core\Csv::escribir([
                $r['IdRepuesto'], $r['NombreRepuesto'], $r['Categoria'] ?? 'Sin categoría',
                number_format((float) $r['PrecioUnitario'], 2, '.', ''), (int) $r['Stock'],
                (int) $r['Stock'] <= \App\Models\DashboardRepository::STOCK_BAJO ? 'Stock bajo' : 'Normal',
            ]);
        }
        exit;
    }

    public function crear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $this->repositorio->crear(
                $_POST['nombre'] ?? '',
                (float) ($_POST['precioUnitario'] ?? 0),
                max(0, (int) ($_POST['stock'] ?? 0)),
                Auth::usuario()['id'] ?? null,
                (new CategoriaRepository())->usable((int) ($_POST['idCategoria'] ?? 0), 'Repuestos')
            );
            header('Location: index.php?ruta=repuestos');
            exit;
        }

        $this->renderizar('repuestos/formulario', ['repuesto' => null, 'categorias' => (new CategoriaRepository())->listar('Repuestos', true)]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $this->repositorio->actualizar(
                $id,
                $_POST['nombre'] ?? '',
                (float) ($_POST['precioUnitario'] ?? 0)
            );
            $this->repositorio->asignarCategoria($id, (new CategoriaRepository())->usable((int) ($_POST['idCategoria'] ?? 0), 'Repuestos'));
            header('Location: index.php?ruta=repuestos');
            exit;
        }

        $repuesto = $this->repositorio->buscarPorId($id);
        $this->renderizar('repuestos/formulario', ['repuesto' => $repuesto, 'categorias' => (new CategoriaRepository())->listar('Repuestos', true)]);
    }

    public function eliminar(): void
    {
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        try {
            $this->repositorio->eliminar($id);
        } catch (\PDOException $e) {
            // FK ON DELETE RESTRICT: el repuesto ya fue usado en alguna orden.
            http_response_code(409);
            die('No se puede eliminar: el repuesto ya está usado en alguna orden de trabajo.');
        }
        header('Location: index.php?ruta=repuestos');
        exit;
    }

    /** Historial de movimientos de un repuesto + formulario de ajuste manual (solo Admin). */
    public function movimientos(): void
    {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $repuesto = $this->repositorio->buscarPorId($id);
        if (!$repuesto) {
            header('Location: index.php?ruta=repuestos');
            exit;
        }

        $inventario = new InventarioRepository();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            if ((Auth::usuario()['rol'] ?? '') !== 'Admin') {
                Auth::denegarAcceso();
            }
            try {
                $inventario->ajustar($id, (int) ($_POST['cantidad'] ?? 0), $_POST['motivo'] ?? '', Auth::usuario()['id'] ?? null);
                Auditoria::registrar('ajuste_inventario', 'Repuesto #' . $id . ' (' . $repuesto['NombreRepuesto'] . '): ' . (int) ($_POST['cantidad'] ?? 0) . ' — ' . mb_substr((string) ($_POST['motivo'] ?? ''), 0, 120));
                Auth::flash('ok', 'Ajuste registrado.');
                header('Location: index.php?ruta=repuestos/movimientos&id=' . $id);
                exit;
            } catch (\RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        $this->renderizar('repuestos/movimientos', [
            'repuesto'    => $repuesto,
            'movimientos' => $inventario->movimientosDe($id),
            'error'       => $error,
        ]);
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        $rutaVista = __DIR__ . '/../views/' . $vista . '.php';

        if (file_exists($rutaVista)) {
            require $rutaVista;
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'aviso' => "Vista pendiente: {$vista}.php (rol Frontend/Vistas)",
                'datos' => $datos,
            ]);
        }
    }
}
