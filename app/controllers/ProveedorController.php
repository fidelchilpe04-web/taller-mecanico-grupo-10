<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\ProveedorRepository;

/** Proveedores (distribuidores de repuestos). Admin y Recepción (public/index.php filtra por rol). */
class ProveedorController
{
    private ProveedorRepository $repo;

    public function __construct() { $this->repo = new ProveedorRepository(); }

    public function listar(): void
    {
        $this->renderizar('proveedores/listar', ['proveedores' => $this->repo->listar(), 'csrfToken' => Csrf::token()]);
    }

    public function crear(): void { $this->guardar(null); }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$this->repo->buscarPorId($id)) {
            header('Location: index.php?ruta=proveedores');
            exit;
        }
        $this->guardar($id);
    }

    public function estado(): void
    {
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $prov = $this->repo->buscarPorId($id);
        if ($prov) {
            $nuevo = (int) $prov['Activo'] !== 1;
            $this->repo->cambiarActivo($id, $nuevo);
            Auth::flash('ok', 'Proveedor «' . $prov['Nombre'] . '» ' . ($nuevo ? 'activado.' : 'desactivado.'));
        }
        header('Location: index.php?ruta=proveedores');
        exit;
    }

    // ------------------------------------------------------------------

    private function guardar(?int $id): void
    {
        $datos = $id ? $this->repo->buscarPorId($id) : ['Nombre' => '', 'Telefono' => '', 'Correo' => ''];
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            $datos = [
                'Nombre'   => trim($_POST['nombre'] ?? ''),
                'Telefono' => trim($_POST['telefono'] ?? ''),
                'Correo'   => trim($_POST['correo'] ?? ''),
            ];
            if ($datos['Nombre'] === '' || mb_strlen($datos['Nombre']) > 100) {
                $error = 'El nombre del proveedor es obligatorio (máximo 100 caracteres).';
            } elseif ($datos['Telefono'] !== '' && !preg_match('/^[0-9]{7,15}$/', $datos['Telefono'])) {
                $error = 'El teléfono debe tener solo números (7 a 15 dígitos).';
            } elseif ($datos['Correo'] !== '' && (!filter_var($datos['Correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['Correo']) > 100)) {
                $error = 'El correo del proveedor no es válido.';
            } else {
                $tel = $datos['Telefono'] ?: null;
                $cor = $datos['Correo'] ?: null;
                if ($id) {
                    $this->repo->actualizar($id, $datos['Nombre'], $tel, $cor);
                } else {
                    $this->repo->crear($datos['Nombre'], $tel, $cor);
                }
                Auth::flash('ok', 'Proveedor guardado.');
                header('Location: index.php?ruta=proveedores');
                exit;
            }
            if ($id) {
                $datos['IdProveedor'] = $id;
            }
        }

        $this->renderizar('proveedores/formulario', [
            'proveedor' => $datos, 'esEditar' => $id !== null, 'error' => $error, 'csrfToken' => Csrf::token(),
        ]);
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
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
