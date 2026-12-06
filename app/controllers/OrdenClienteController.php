<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\PagoSimulado;
use App\Models\ClienteRepository;
use App\Models\OrdenRepuestoRepository;
use App\Models\OrdenTrabajoRepository;
use App\Models\PedidoRepository;

/**
 * Detalle de costos y pago SIMULADO de una orden del Cliente fuera de promociones.
 *   Total = mano de obra (CostoEstimado de la orden) + repuestos usados.
 * El pago se habilita cuando la orden está «Reparado» (ya no cambian los repuestos).
 * Las órdenes que nacieron de una promoción ya están pagadas con la promo.
 */
class OrdenClienteController
{
    private OrdenTrabajoRepository $ordenes;
    private OrdenRepuestoRepository $repuestos;
    private PedidoRepository $pedidos;
    private ClienteRepository $clientes;

    public function __construct()
    {
        $this->ordenes   = new OrdenTrabajoRepository();
        $this->repuestos = new OrdenRepuestoRepository();
        $this->pedidos   = new PedidoRepository();
        $this->clientes  = new ClienteRepository();
    }

    public function detalle(): void
    {
        $cliente = $this->clienteActual();
        $orden = $this->ordenes->buscarDeCliente((int) ($_GET['id'] ?? 0), (int) $cliente['IdCliente']);
        if (!$orden) {
            Auth::denegarAcceso(); // no existe o es de otro cliente: misma respuesta
        }

        $id = (int) $orden['IdOrden'];
        $pago = $this->pedidos->pagoDeOrden($id);
        $manoDeObra = $orden['CostoEstimado'] !== null ? (float) $orden['CostoEstimado'] : null;
        $totalRepuestos = $this->repuestos->totalRepuestos($id);

        $this->renderizar('clientes/orden_detalle', [
            'orden'          => $orden,
            'lineas'         => $this->repuestos->listarPorOrden($id),
            'pago'           => $pago,
            'manoDeObra'     => $manoDeObra,
            'totalRepuestos' => $totalRepuestos,
            'total'          => (float) ($manoDeObra ?? 0) + $totalRepuestos,
            'puedePagar'     => $pago === null && in_array($orden['Estado'], PedidoRepository::ESTADOS_PAGABLES, true),
            'metodos'        => PedidoRepository::METODOS_ORDEN,
            'csrfToken'      => Csrf::token(),
        ]);
    }

    public function pagar(): void
    {
        $cliente = $this->clienteActual();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
            Auth::denegarAcceso();
        }

        $idOrden = (int) ($_POST['idOrden'] ?? 0);

        $metodo = (string) ($_POST['metodo'] ?? '');
        // Solo se revisa el FORMATO de los datos de pago (simulado); no se guardan.
        [$errorPago, $comprobante] = in_array($metodo, PedidoRepository::METODOS_ORDEN, true)
            ? PagoSimulado::validar($metodo, $_POST)
            : ['Elige un método de pago.', null];
        if ($errorPago !== null) {
            Auth::flash('error', $errorPago);
            header('Location: index.php?ruta=cliente/orden&id=' . $idOrden);
            exit;
        }

        try {
            $idPedido = $this->pedidos->pagarOrden((int) $cliente['IdCliente'], $idOrden, $metodo, $comprobante);
            \App\Models\FacturaService::emitirYEnviar($idPedido);
            Auth::flash('ok', '¡Pago aprobado! (simulación: no se hizo ningún cobro real)');
            header('Location: index.php?ruta=cliente/pedido&id=' . $idPedido);
            exit;
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Error al pagar orden: ' . $e->getMessage());
            Auth::flash('error', 'No pudimos completar el pago. Inténtalo de nuevo.');
        }

        header('Location: index.php?ruta=cliente/orden&id=' . $idOrden);
        exit;
    }

    private function clienteActual(): array
    {
        $cliente = $this->clientes->buscarPorIdUsuario(Auth::usuario()['id']);
        if (!$cliente) {
            Auth::denegarAcceso();
        }
        return $cliente;
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
