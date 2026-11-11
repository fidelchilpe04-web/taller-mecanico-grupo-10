<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\MecanicoRepository;

/**
 * Controller de Mecánicos. Uso previsto: solo Admin (Seguridad debe
 * restringir esta ruta por rol antes de llegar aquí).
 */
class MecanicoController
{
    private MecanicoRepository $repositorio;

    public function __construct()
    {
        $this->repositorio = new MecanicoRepository();
    }

    public function listar(): void
    {
        $mecanicos = $this->repositorio->listarTodos();
        $this->renderizar('mecanicos/listar', ['mecanicos' => $mecanicos]);
    }

    public function crear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }

            try {
                $this->repositorio->crear(
                    $_POST['nombre'] ?? '',
                    $_POST['telefono'] ?? '',
                    $_POST['especialidad'] ?? null,
                    !empty($_POST['idUsuario']) ? (int) $_POST['idUsuario'] : null
                );
            } catch (\PDOException $e) {
                // IdUsuario no existe en Usuarios, o ya está vinculado a otro mecánico (UNIQUE).
                http_response_code(409);
                die('No se pudo registrar: el ID de usuario no existe o ya está vinculado a otro mecánico.');
            }

            header('Location: index.php?ruta=mecanicos');
            exit;
        }

        $this->renderizar('mecanicos/formulario', ['mecanico' => null]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }

            try {
                $this->repositorio->actualizar(
                    $id,
                    $_POST['nombre'] ?? '',
                    $_POST['telefono'] ?? '',
                    $_POST['especialidad'] ?? null,
                    !empty($_POST['idUsuario']) ? (int) $_POST['idUsuario'] : null
                );
            } catch (\PDOException $e) {
                http_response_code(409);
                die('No se pudo actualizar: el ID de usuario no existe o ya está vinculado a otro mecánico.');
            }

            header('Location: index.php?ruta=mecanicos');
            exit;
        }

        $mecanico = $this->repositorio->buscarPorId($id);
        $this->renderizar('mecanicos/formulario', ['mecanico' => $mecanico]);
    }

    public function eliminar(): void
    {
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $this->repositorio->eliminar($id);
        header('Location: index.php?ruta=mecanicos');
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
