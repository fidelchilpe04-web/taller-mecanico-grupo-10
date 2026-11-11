<?php

namespace App\Controllers;

use App\Core\Csrf;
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
        $repuestos = $this->repositorio->listarTodos();
        $this->renderizar('repuestos/listar', ['repuestos' => $repuestos]);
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
                (int) ($_POST['stock'] ?? 0)
            );
            header('Location: index.php?ruta=repuestos');
            exit;
        }

        $this->renderizar('repuestos/formulario', ['repuesto' => null]);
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
                (float) ($_POST['precioUnitario'] ?? 0),
                (int) ($_POST['stock'] ?? 0)
            );
            header('Location: index.php?ruta=repuestos');
            exit;
        }

        $repuesto = $this->repositorio->buscarPorId($id);
        $this->renderizar('repuestos/formulario', ['repuesto' => $repuesto]);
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
