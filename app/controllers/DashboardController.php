<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Models\DashboardRepository;

/** Panel del Admin: ventas del día y del mes, órdenes por estado y repuestos con stock bajo. */
class DashboardController
{
    public function ver(): void
    {
        $repo = new DashboardRepository();
        $hoy = date('Y-m-d');
        $inicioMes = date('Y-m-01');

        $datos = [
            'ventasHoy'      => $repo->ventas($hoy, $hoy),
            'ventasMes'      => $repo->ventas($inicioMes, $hoy),
            'ventas7dias'    => $repo->ventasPorDia($hoy, 7),
            'pedidosEstado'  => $repo->pedidosPorEstado(),
            'ordenesEstado'  => $repo->ordenesPorEstado(),
            'stockBajo'      => $repo->stockBajo(),
            'umbral'         => DashboardRepository::STOCK_BAJO,
            'conteos'        => $repo->conteos(),
            'hoy'            => $hoy,
        ];
        extract($datos);
        require __DIR__ . '/../views/dashboard/ver.php';
    }
}
