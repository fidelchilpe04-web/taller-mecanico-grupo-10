<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Csv;
use App\Models\FacturaRepository;
use App\Models\FacturaService;
use App\Models\PedidoRepository;
use App\Models\VentaRepository;

/**
 * Módulo de Ventas (Admin y Recepción): lista con filtros, total del día, detalle de cada venta,
 * cobro de las que quedaron «Pendiente de pago» (pago en el taller), anulación con motivo y
 * exportación CSV. Una venta es un Pedido del catálogo o el pago de una orden de trabajo.
 */
class VentaController
{
    private VentaRepository $ventas;
    private PedidoRepository $pedidos;

    public function __construct()
    {
        $this->ventas  = new VentaRepository();
        $this->pedidos = new PedidoRepository();
    }

    public function listar(): void
    {
        $f = $this->filtros();
        $hoy = date('Y-m-d');
        $this->renderizar('ventas/listar', [
            'ventas'    => $this->ventas->listar($f),
            'filtros'   => $f,
            'estados'   => VentaRepository::ESTADOS,
            'resumenHoy' => $this->ventas->resumenDelDia($hoy),
            'cobrado'   => $this->ventas->totalCobrado($f),
            'hoy'       => $hoy,
        ]);
    }

    public function ver(): void
    {
        $venta = $this->ventas->buscarPorId((int) ($_GET['id'] ?? 0));
        if (!$venta) {
            Auth::flash('error', 'La venta no existe.');
            header('Location: index.php?ruta=ventas');
            exit;
        }
        $this->renderizar('ventas/ver', [
            'venta'     => $venta,
            'detalles'  => $this->pedidos->detalles((int) $venta['IdPedido']),
            'factura'   => (new FacturaRepository())->buscarPorPedido((int) $venta['IdPedido']),
            'csrfToken' => Csrf::token(),
        ]);
    }

    /** Cobra un pedido «Pendiente de pago» (el cliente pagó en el mostrador) y emite su factura. */
    public function cobrar(): void
    {
        $this->exigirPost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $this->pedidos->marcarPagado($id);
            Auditoria::registrar('venta_pagada', 'Venta #' . $id . ' cobrada en el taller');
            $factura = FacturaService::emitirYEnviar($id);
            Auth::flash('ok', 'Pago registrado.' . ($factura ? ' Factura ' . $factura['Numero'] . ' emitida y enviada al cliente.' : ''));
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        }
        header('Location: index.php?ruta=ventas/ver&id=' . $id);
        exit;
    }

    public function anular(): void
    {
        $this->exigirPost();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $conservadas = $this->pedidos->anular($id, (int) Auth::usuario()['id'], (string) ($_POST['motivo'] ?? ''));
            Auditoria::registrar('venta_anulada', 'Venta #' . $id . ': ' . mb_substr(trim((string) ($_POST['motivo'] ?? '')), 0, 150));
            Auth::flash('ok', 'Venta anulada y cupos devueltos.' . ($conservadas > 0
                ? " Atención: {$conservadas} orden(es) de trabajo ya tenían trabajo hecho y se conservaron; revísalas en «Órdenes Activas»."
                : ''));
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Error al anular venta: ' . $e->getMessage());
            Auth::flash('error', 'No se pudo anular. Inténtalo de nuevo.');
        }
        header('Location: index.php?ruta=ventas/ver&id=' . $id);
        exit;
    }

    public function exportar(): void
    {
        $filas = $this->ventas->listar($this->filtros(), 5000);
        Csv::cabeceras('ventas_taller_' . date('Ymd') . '.csv');
        Csv::escribir(['IdVenta', 'Referencia', 'Fecha', 'Cliente', 'Cedula', 'Correo', 'MetodoPago', 'Estado', 'Total', 'FechaPago', 'Factura', 'MotivoAnulacion']);
        foreach ($filas as $v) {
            Csv::escribir([
                $v['IdPedido'], $v['CodigoReferencia'], $v['FechaPedido'], trim($v['Nombre'] . ' ' . ($v['Apellido'] ?? '')),
                $v['Cedula'], $v['Correo'], $v['MetodoPago'], $v['Estado'], number_format((float) $v['Total'], 2, '.', ''),
                $v['FechaPago'], $v['Factura'], $v['MotivoAnulacion'],
            ]);
        }
        exit;
    }

    // ------------------------------------------------------------------

    private function filtros(): array
    {
        $fecha = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        return [
            'desde'  => $fecha('desde'),
            'hasta'  => $fecha('hasta'),
            'estado' => in_array($_GET['estado'] ?? '', VentaRepository::ESTADOS, true) ? $_GET['estado'] : '',
            'q'      => trim((string) ($_GET['q'] ?? '')),
        ];
    }

    private function exigirPost(): void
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
