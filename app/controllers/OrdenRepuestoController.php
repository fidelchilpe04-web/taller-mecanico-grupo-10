<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\MecanicoRepository;
use App\Models\OrdenRepuestoRepository;
use App\Models\OrdenTrabajoRepository;
use App\Models\PedidoRepository;
use App\Models\RepuestoRepository;

/**
 * Repuestos usados en una orden de trabajo.
 *
 * Quién puede qué:
 *   - Admin y Recepción: agregar y quitar repuestos (ellos reciben los paquetes de los
 *     distribuidores y llevan el inventario).
 *   - Mecánico: solo VER (lectura) los repuestos de las órdenes que tiene asignadas.
 *   - Cliente: no entra aquí; ve el resumen en su propia pantalla (cliente/orden).
 */
class OrdenRepuestoController
{
    private OrdenTrabajoRepository $ordenes;
    private OrdenRepuestoRepository $detalle;
    private PedidoRepository $pedidos;

    public function __construct()
    {
        $this->ordenes = new OrdenTrabajoRepository();
        $this->detalle = new OrdenRepuestoRepository();
        $this->pedidos = new PedidoRepository();
    }

    public function ver(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion', 'Mecanico']);

        $id = (int) ($_GET['id'] ?? 0);
        $orden = $this->ordenes->buscarConVehiculo($id);
        if (!$orden) {
            Auth::flash('error', 'La orden no existe.');
            header('Location: index.php?ruta=ordenes');
            exit;
        }

        $usuario = Auth::usuario();
        $puedeEditar = in_array($usuario['rol'], ['Admin', 'Recepcion'], true);

        // Un Mecánico solo ve las órdenes que tiene asignadas.
        if (!$puedeEditar) {
            $perfil = (new MecanicoRepository())->buscarPorIdUsuario((int) $usuario['id']);
            if (!$perfil || (int) $orden['IdMecanico'] !== (int) $perfil['IdMecanico']) {
                Auth::denegarAcceso();
            }
        }

        $pago = $this->pedidos->pagoDeOrden($id);
        $manoDeObra = (float) ($orden['CostoEstimado'] ?? 0);
        $totalRepuestos = $this->detalle->totalRepuestos($id);

        $this->renderizar('ordenes/repuestos', [
            'orden'          => $orden,
            'lineas'         => $this->detalle->listarPorOrden($id),
            'catalogo'       => $puedeEditar ? (new RepuestoRepository())->listarTodos() : [],
            'puedeEditar'    => $puedeEditar,
            'bloqueo'        => $this->detalle->motivoBloqueo($orden['Estado'], $pago),
            'pago'           => $pago,
            'manoDeObra'     => $manoDeObra,
            'totalRepuestos' => $totalRepuestos,
            'totalGeneral'   => $manoDeObra + $totalRepuestos,
        ]);
    }

    public function agregar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $idOrden = $this->exigirPost();

        try {
            $nombre = $this->detalle->agregar($idOrden, (int) ($_POST['idRepuesto'] ?? 0), (int) ($_POST['cantidad'] ?? 0));
            Auth::flash('ok', 'Se agregó «' . $nombre . '» a la orden #' . $idOrden . ' y se descontó del inventario.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        }

        header('Location: index.php?ruta=ordenes/repuestos&id=' . $idOrden);
        exit;
    }

    public function quitar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $idOrden = $this->exigirPost();

        try {
            $nombre = $this->detalle->quitar($idOrden, (int) ($_POST['idDetalle'] ?? 0));
            Auth::flash('ok', 'Se quitó «' . $nombre . '» de la orden #' . $idOrden . ' y volvió al inventario.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        }

        header('Location: index.php?ruta=ordenes/repuestos&id=' . $idOrden);
        exit;
    }

    /** Exige POST + token CSRF y devuelve el id de la orden enviado en el formulario. */
    private function exigirPost(): int
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
        return (int) ($_POST['idOrden'] ?? 0);
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
