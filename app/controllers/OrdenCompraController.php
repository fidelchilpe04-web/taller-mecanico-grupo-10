<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\OrdenCompraRepository;
use App\Models\ProveedorRepository;
use App\Models\RepuestoRepository;

/**
 * Compras de repuestos a distribuidores. Admin y Recepción: si el Admin no está,
 * Recepción puede registrar el pedido y, cuando llega la mercadería, recibirlo
 * (eso es lo que sube el stock).
 */
class OrdenCompraController
{
    private OrdenCompraRepository $repo;

    public function __construct() { $this->repo = new OrdenCompraRepository(); }

    public function listar(): void
    {
        $estado = $_GET['estado'] ?? '';
        $estado = in_array($estado, ['Pendiente', 'Recibida', 'Cancelada'], true) ? $estado : null;
        $this->renderizar('compras/listar', ['ordenes' => $this->repo->listar($estado), 'estado' => $estado]);
    }

    public function crear(): void
    {
        $error = null;
        $previo = ['IdProveedor' => (int) ($_POST['idProveedor'] ?? 0), 'Observaciones' => trim($_POST['observaciones'] ?? ''), 'Lineas' => []];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();

            $ids = $_POST['repuesto'] ?? [];
            $cants = $_POST['cantidad'] ?? [];
            $costos = $_POST['costo'] ?? [];
            $lineas = [];
            foreach ((array) $ids as $i => $id) {
                $lineas[] = [
                    'IdRepuesto' => (int) $id,
                    'Cantidad'   => (int) ($cants[$i] ?? 0),
                    'Costo'      => (float) str_replace(',', '.', (string) ($costos[$i] ?? 0)),
                ];
            }
            $previo['Lineas'] = $lineas;

            try {
                $idOrden = $this->repo->crear(
                    $previo['IdProveedor'], $lineas, mb_substr($previo['Observaciones'], 0, 255),
                    Auth::usuario()['id'] ?? null, date('Y-m-d')
                );
                Auth::flash('ok', 'Orden de compra #' . $idOrden . ' registrada. Cuando llegue la mercadería, ábrela y márcala como recibida.');
                header('Location: index.php?ruta=compras/ver&id=' . $idOrden);
                exit;
            } catch (\RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        $this->renderizar('compras/formulario', [
            'proveedores' => (new ProveedorRepository())->listar(true),
            'repuestos'   => (new RepuestoRepository())->listarTodos(),
            'previo'      => $previo,
            'error'       => $error,
            'csrfToken'   => Csrf::token(),
        ]);
    }

    public function ver(): void
    {
        $orden = $this->repo->buscarPorId((int) ($_GET['id'] ?? 0));
        if (!$orden) {
            header('Location: index.php?ruta=compras');
            exit;
        }
        $this->renderizar('compras/ver', ['orden' => $orden, 'csrfToken' => Csrf::token()]);
    }

    public function recibir(): void
    {
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $recibido = [];
        foreach ((array) ($_POST['recibido'] ?? []) as $idDetalle => $cant) {
            $recibido[(int) $idDetalle] = (int) $cant;
        }
        try {
            $this->repo->recibir($id, $recibido, Auth::usuario()['id'] ?? null);
            \App\Core\Auditoria::registrar('compra_recibida', 'Orden de compra #' . $id . ': ' . array_sum($recibido) . ' unidades recibidas');
            Auth::flash('ok', 'Recepción registrada: el stock se actualizó con lo que llegó.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        }
        header('Location: index.php?ruta=compras/ver&id=' . $id);
        exit;
    }

    public function cancelar(): void
    {
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $this->repo->cancelar($id);
            Auth::flash('ok', 'Orden de compra cancelada.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        }
        header('Location: index.php?ruta=compras/ver&id=' . $id);
        exit;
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
