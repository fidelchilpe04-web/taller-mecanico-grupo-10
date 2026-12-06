<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Mailer;

/**
 * Emite la factura de un pedido pagado y la envía por correo al cliente.
 * Nunca interrumpe la compra: si algo falla (por ejemplo el correo), se anota en el log
 * y el cliente igual puede ver e imprimir su factura desde «Mis compras».
 */
class FacturaService
{
    /** @return array|null la factura (o null si el pedido no está pagado / hubo un error) */
    public static function emitirYEnviar(int $idPedido, bool $enviar = true): ?array
    {
        try {
            $repo = new FacturaRepository();
            $existia = $repo->buscarPorPedido($idPedido) !== null;
            $factura = $repo->emitir($idPedido);
            if (!$factura) {
                return null;
            }
            if (!$existia) {
                Auditoria::registrar('factura_emitida', 'Factura ' . $factura['Numero'] . ' del pedido #' . $idPedido);
                if ($enviar) {
                    self::enviar($factura);
                }
            }
            return $factura;
        } catch (\Throwable $e) {
            error_log('Error al emitir la factura del pedido ' . $idPedido . ': ' . $e->getMessage());
            return null;
        }
    }

    /** Envía (o reenvía) la factura por correo. */
    public static function enviar(array $factura): bool
    {
        $lineas = (new PedidoRepository())->detalles((int) $factura['IdPedido']);
        $pedido = (new VentaRepository())->buscarPorId((int) $factura['IdPedido']);

        ob_start();
        $paraCorreo = true;
        require __DIR__ . '/../views/factura/cuerpo.php';
        $html = (string) ob_get_clean();

        $texto = "Factura {$factura['Numero']}\n"
               . "Cliente: {$factura['ClienteNombre']}\n"
               . "Subtotal: $" . number_format((float) $factura['Subtotal'], 2) . "\n"
               . "IVA {$factura['PorcentajeIva']}%: $" . number_format((float) $factura['Iva'], 2) . "\n"
               . "Total: $" . number_format((float) $factura['Total'], 2) . "\n";

        $ok = Mailer::enviar($factura['ClienteCorreo'], 'Tu factura ' . $factura['Numero'] . ' — Taller Mecánico', $html, $texto);
        if ($ok) {
            (new FacturaRepository())->marcarEnviada((int) $factura['IdFactura']);
            Auditoria::registrar('factura_enviada', 'Factura ' . $factura['Numero'] . ' enviada a ' . $factura['ClienteCorreo']);
        }
        return $ok;
    }
}
