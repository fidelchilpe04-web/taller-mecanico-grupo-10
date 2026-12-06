<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\CategoriaRepository;

/**
 * CRUD de categorías (compartidas por repuestos y promociones).
 * Admin y Recepción crean, editan y activan/desactivan; eliminar es solo del Admin.
 */
class CategoriaController
{
    private CategoriaRepository $repo;

    public function __construct() { $this->repo = new CategoriaRepository(); }

    public function listar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $this->renderizar('categorias/listar', [
            'categorias' => $this->repo->listar(),
            'esAdmin'    => (Auth::usuario()['rol'] ?? '') === 'Admin',
            'csrfToken'  => Csrf::token(),
        ]);
    }

    public function crear(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $error = null;
        $datos = ['Nombre' => '', 'Ambito' => 'Ambos'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            [$datos, $error] = $this->leer(null);
            if ($error === null) {
                $id = $this->repo->crear($datos['Nombre'], $datos['Ambito']);
                Auditoria::registrar('categoria', 'Creada #' . $id . ' «' . $datos['Nombre'] . '»');
                Auth::flash('ok', 'Categoría creada.');
                header('Location: index.php?ruta=categorias');
                exit;
            }
        }
        $this->renderizar('categorias/formulario', ['datos' => $datos, 'esEditar' => false, 'id' => 0, 'error' => $error, 'csrfToken' => Csrf::token()]);
    }

    public function editar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $id = (int) ($_GET['id'] ?? 0);
        $cat = $this->repo->buscarPorId($id);
        if (!$cat) {
            Auth::flash('error', 'La categoría no existe.');
            header('Location: index.php?ruta=categorias');
            exit;
        }
        $error = null;
        $datos = ['Nombre' => $cat['Nombre'], 'Ambito' => $cat['Ambito']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            [$datos, $error] = $this->leer($id);
            if ($error === null) {
                $this->repo->actualizar($id, $datos['Nombre'], $datos['Ambito']);
                Auditoria::registrar('categoria', 'Editada #' . $id . ' «' . $datos['Nombre'] . '»');
                Auth::flash('ok', 'Categoría actualizada.');
                header('Location: index.php?ruta=categorias');
                exit;
            }
        }
        $this->renderizar('categorias/formulario', ['datos' => $datos, 'esEditar' => true, 'id' => $id, 'error' => $error, 'csrfToken' => Csrf::token()]);
    }

    public function estado(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $cat = $this->repo->buscarPorId($id);
        if ($cat) {
            $nueva = (int) $cat['Activa'] !== 1;
            $this->repo->cambiarEstado($id, $nueva);
            Auditoria::registrar('categoria', ($nueva ? 'Activada' : 'Desactivada') . ' #' . $id . ' «' . $cat['Nombre'] . '»');
            Auth::flash('ok', $nueva ? 'Categoría activada.' : 'Categoría desactivada: ya no aparece en los formularios, pero lo que ya la usa la conserva.');
        }
        header('Location: index.php?ruta=categorias');
        exit;
    }

    public function eliminar(): void
    {
        Auth::requerirRol(['Admin']);
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $cat = $this->repo->buscarPorId($id);
        if ($cat) {
            $this->repo->eliminar($id);
            Auditoria::registrar('categoria', 'Eliminada #' . $id . ' «' . $cat['Nombre'] . '»');
            Auth::flash('ok', 'Categoría eliminada. Los repuestos y promociones que la usaban quedaron «sin categoría».');
        }
        header('Location: index.php?ruta=categorias');
        exit;
    }

    private function leer(?int $exceptoId): array
    {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $ambito = $_POST['ambito'] ?? 'Ambos';
        $datos = ['Nombre' => $nombre, 'Ambito' => in_array($ambito, CategoriaRepository::AMBITOS, true) ? $ambito : 'Ambos'];

        $error = null;
        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 60) {
            $error = 'El nombre debe tener entre 3 y 60 caracteres.';
        } elseif ($this->repo->nombreExiste($nombre, $exceptoId)) {
            $error = 'Ya existe una categoría con ese nombre.';
        }
        return [$datos, $error];
    }

    private function exigirCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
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
