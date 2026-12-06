<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\ClienteRepository;
use App\Models\FacturaRepository;
use App\Models\FacturaService;
use App\Models\PedidoRepository;
use App\Models\VentaRepository;

/**
 * Factura imprimible de un pedido pagado. La ve el cliente dueño del pedido o el personal
 * (Admin / Recepción); cualquier otro recibe «acceso no disponible».
 */
class FacturaController
{
    public function ver(): void
    {
        [$pedido, $factura] = $this->cargar((int) ($_GET['id'] ?? 0));
        $esCliente = (Auth::usuario()['rol'] ?? '') === 'Cliente';
        $lineas = (new PedidoRepository())->detalles((int) $pedido['IdPedido']);
        $paraCorreo = false;
        $csrfToken = Csrf::token();
        require __DIR__ . '/../views/factura/ver.php';
    }

    /** Envía (o reenvía) la factura al correo del cliente. */
    public function enviar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
            Auth::denegarAcceso();
        }
        [$pedido, $factura] = $this->cargar((int) ($_POST['id'] ?? 0));

        // Evita usar el botón como disparador de correos: máximo un envío por minuto y factura.
        $ultimo = $factura['EnviadaEn'] ? strtotime($factura['EnviadaEn']) : 0;
        if ($ultimo && time() - $ultimo < 60) {
            Auth::flash('info', 'La factura se envió hace un momento. Espera un minuto para reenviarla.');
        } elseif (FacturaService::enviar($factura)) {
            Auth::flash('ok', 'Factura enviada a ' . $factura['ClienteCorreo'] . '.');
        } else {
            Auth::flash('error', 'No pudimos enviar el correo. Inténtalo más tarde; igual puedes imprimirla.');
        }
        header('Location: index.php?ruta=factura&id=' . (int) $pedido['IdPedido']);
        exit;
    }

    /** @return array{0:array,1:array} [pedido, factura]; corta con 403/404 si no corresponde. */
    private function cargar(int $idPedido): array
    {
        $usuario = Auth::usuario();
        $pedido = (new VentaRepository())->buscarPorId($idPedido);
        if (!$pedido) {
            Auth::denegarAcceso();
        }
        $esPersonal = in_array($usuario['rol'], ['Admin', 'Recepcion'], true);
        if (!$esPersonal) {
            $cliente = $usuario['rol'] === 'Cliente' ? (new ClienteRepository())->buscarPorIdUsuario($usuario['id']) : null;
            if (!$cliente || (int) $cliente['IdCliente'] !== (int) $pedido['IdCliente']) {
                Auth::denegarAcceso();   // pedido ajeno o rol sin acceso: misma respuesta
            }
        }
        // Si el pedido ya está pagado y aún no tiene factura (pedidos anteriores a este módulo), se emite ahora.
        $factura = (new FacturaRepository())->buscarPorPedido($idPedido)
            ?? ($pedido['Estado'] === PedidoRepository::ESTADO_PAGADO ? FacturaService::emitirYEnviar($idPedido, false) : null);
        if (!$factura) {
            Auth::flash('info', 'Este pedido todavía no tiene factura: se emite cuando está pagado.');
            header('Location: index.php?ruta=' . ($esPersonal ? 'ventas/ver&id=' . $idPedido : 'cliente/pedido&id=' . $idPedido));
            exit;
        }
        return [$pedido, $factura];
    }
}
