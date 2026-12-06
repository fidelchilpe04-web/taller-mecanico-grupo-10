<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Cifras del panel del Admin. Solo lectura. */
class DashboardRepository
{
    /** Un repuesto con este stock o menos se considera «stock bajo». */
    public const STOCK_BAJO = 5;

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** Ventas cobradas entre dos fechas (inclusive), por fecha de pago. */
    public function ventas(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS Cantidad, COALESCE(SUM(Total), 0) AS Total
             FROM Pedidos WHERE Estado = 'Pagado (simulado)' AND DATE(FechaPago) BETWEEN :d AND :h"
        );
        $stmt->execute([':d' => $desde, ':h' => $hasta]);
        $r = $stmt->fetch();
        return ['cantidad' => (int) $r['Cantidad'], 'total' => (float) $r['Total']];
    }

    /** @return array<string,float> día (Y-m-d) => total, para los últimos $dias días (con ceros). */
    public function ventasPorDia(string $hoy, int $dias = 7): array
    {
        $desde = date('Y-m-d', strtotime($hoy . ' -' . ($dias - 1) . ' days'));
        $stmt = $this->db->prepare(
            "SELECT DATE(FechaPago) AS Dia, SUM(Total) AS Total FROM Pedidos
             WHERE Estado = 'Pagado (simulado)' AND DATE(FechaPago) BETWEEN :d AND :h GROUP BY DATE(FechaPago)"
        );
        $stmt->execute([':d' => $desde, ':h' => $hoy]);
        $reales = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $salida = [];
        for ($i = 0; $i < $dias; $i++) {
            $dia = date('Y-m-d', strtotime($desde . " +$i days"));
            $salida[$dia] = (float) ($reales[$dia] ?? 0);
        }
        return $salida;
    }

    /** @return array<string,int> estado => cantidad */
    public function pedidosPorEstado(): array
    {
        $filas = $this->db->query('SELECT Estado, COUNT(*) FROM Pedidos GROUP BY Estado')->fetchAll(PDO::FETCH_KEY_PAIR);
        $salida = [];
        foreach (VentaRepository::ESTADOS as $e) {
            $salida[$e] = (int) ($filas[$e] ?? 0);
        }
        return $salida;
    }

    /** @return array<string,int> estado de la orden de trabajo => cantidad */
    public function ordenesPorEstado(): array
    {
        $filas = $this->db->query('SELECT Estado, COUNT(*) FROM OrdenesTrabajo GROUP BY Estado')->fetchAll(PDO::FETCH_KEY_PAIR);
        $salida = [];
        foreach (['Ingresado', 'En revision', 'En reparacion', 'Reparado', 'Entregado'] as $e) {
            $salida[$e] = (int) ($filas[$e] ?? 0);
        }
        return $salida;
    }

    /** Repuestos con stock igual o menor al umbral, los más escasos primero. */
    public function stockBajo(int $umbral = self::STOCK_BAJO): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM (SELECT r.IdRepuesto, r.NombreRepuesto, ' . InventarioRepository::sqlStock('r') . ' AS Stock
                            FROM Repuestos r) t
             WHERE Stock <= :u ORDER BY Stock ASC, NombreRepuesto LIMIT 50'
        );
        $stmt->execute([':u' => $umbral]);
        return $stmt->fetchAll();
    }

    public function conteos(): array
    {
        return [
            'clientesActivos' => (int) $this->db->query('SELECT COUNT(*) FROM Clientes WHERE Activo = 1')->fetchColumn(),
            'ordenesAbiertas' => (int) $this->db->query("SELECT COUNT(*) FROM OrdenesTrabajo WHERE Estado <> 'Entregado'")->fetchColumn(),
            'comprasPendientes' => (int) $this->db->query("SELECT COUNT(*) FROM OrdenesCompra WHERE Estado = 'Pendiente'")->fetchColumn(),
        ];
    }
}
