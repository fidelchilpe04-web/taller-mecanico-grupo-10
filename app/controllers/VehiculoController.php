<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\Vehiculo;
use App\Models\VehiculoRepository;

/**
 * Controller = procesa la petición, llama al Model (Repository),
 * y entrega la vista con los datos ya listos.
 *
 * IMPORTANTE: aquí NO va SQL (eso vive en VehiculoRepository) ni HTML
 * (eso vive en app/views/*.php, responsabilidad de Frontend/Vistas).
 */
class VehiculoController
{
    private VehiculoRepository $repositorio;

    public function __construct()
    {
        $this->repositorio = new VehiculoRepository();
    }

    public function listar(): void
    {
        $vehiculos = $this->repositorio->listarTodos();
        $this->renderizar('vehiculos/listar', ['vehiculos' => $vehiculos]);
    }

    public function crear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $vehiculo = new Vehiculo(
                $_POST['placa'] ?? '',
                $_POST['marca'] ?? '',
                $_POST['modelo'] ?? '',
                isset($_POST['anio']) ? (int) $_POST['anio'] : null,
                $_POST['dueno'] ?? '',
                $_POST['telefonoDueno'] ?? ''
            );
            $this->repositorio->crear($vehiculo);
            header('Location: index.php?ruta=vehiculos');
            exit;
        }

        $this->renderizar('vehiculos/formulario', ['vehiculo' => null]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $vehiculo = new Vehiculo(
                $_POST['placa'] ?? '',
                $_POST['marca'] ?? '',
                $_POST['modelo'] ?? '',
                isset($_POST['anio']) ? (int) $_POST['anio'] : null,
                $_POST['dueno'] ?? '',
                $_POST['telefonoDueno'] ?? '',
                $id
            );
            $this->repositorio->actualizar($vehiculo);
            header('Location: index.php?ruta=vehiculos');
            exit;
        }

        $vehiculo = $this->repositorio->buscarPorId($id);
        $this->renderizar('vehiculos/formulario', ['vehiculo' => $vehiculo]);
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
            // FK ON DELETE RESTRICT: el vehículo ya tiene órdenes de trabajo asociadas.
            http_response_code(409);
            die('No se puede eliminar: este vehículo ya tiene órdenes de trabajo registradas.');
        }

        header('Location: index.php?ruta=vehiculos');
        exit;
    }

    /**
     * Entrega los datos a la vista correspondiente.
     * Si la vista todavía no existe (la crea Frontend/Vistas),
     * muestra los datos en crudo para poder probar el Controller ya mismo.
     */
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
                'datos' => array_map(
                    fn($v) => is_object($v) && method_exists($v, 'toArray') ? $v->toArray() : $v,
                    $datos
                ),
            ]);
        }
    }
}