<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Consultas del módulo de Ventas (Admin y Recepción). Una «venta» es un Pedido.
 * Los cambios (marcar pagado, anular) viven en PedidoRepository porque son transacciones.
 */
class VentaRepository
{
    public const ESTADOS = ['Pagado (simulado)', 'Pendiente de pago', 'Cancelado', 'Anulado'];

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /**
     * @param array{desde?:string,hasta?:string,estado?:string,q?:string} $f
     * @return array<int,array>
     */
    public function listar(array $f, int $limite = 500): array
    {
        [$where, $params] = $this->filtros($f);
        $limite = max(1, min(5000, $limite));
        $sql = 'SELECT p.*, u.Nombre, u.Correo, c.Apellido, c.Cedula, fa.Numero AS Factura,
                       (SELECT COUNT(*) FROM PedidoDetalles d WHERE d.IdPedido = p.IdPedido) AS Items
                FROM Pedidos p
                INNER JOIN Clientes c ON p.IdCliente = c.IdCliente
                INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
                LEFT JOIN Facturas fa ON fa.IdPedido = p.IdPedido'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY p.IdPedido DESC LIMIT $limite";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Suma de lo realmente cobrado entre las ventas filtradas (no cuenta pendientes, canceladas ni anuladas). */
    public function totalCobrado(array $f): array
    {
        [$where, $params] = $this->filtros($f);
        $where[] = "p.Estado = 'Pagado (simulado)'";
        $sql = 'SELECT COUNT(*) AS Cantidad, COALESCE(SUM(p.Total), 0) AS Total
                FROM Pedidos p
                INNER JOIN Clientes c ON p.IdCliente = c.IdCliente
                INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
                WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /** Total del día: lo cobrado hoy (por fecha de pago) y lo que sigue pendiente de cobro. */
    public function resumenDelDia(string $hoy): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS Cantidad, COALESCE(SUM(Total), 0) AS Total
             FROM Pedidos WHERE Estado = 'Pagado (simulado)' AND DATE(FechaPago) = :hoy"
        );
        $stmt->execute([':hoy' => $hoy]);
        $cobrado = $stmt->fetch();

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS Cantidad, COALESCE(SUM(Total), 0) AS Total FROM Pedidos WHERE Estado = 'Pendiente de pago'"
        );
        $stmt->execute();
        $pendiente = $stmt->fetch();

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM Pedidos WHERE Estado = 'Anulado' AND DATE(FechaAnulacion) = :hoy"
        );
        $stmt->execute([':hoy' => $hoy]);

        return [
            'cobradoTotal'    => (float) $cobrado['Total'],
            'cobradoCantidad' => (int) $cobrado['Cantidad'],
            'pendienteTotal'  => (float) $pendiente['Total'],
            'pendienteCantidad' => (int) $pendiente['Cantidad'],
            'anuladasHoy'     => (int) $stmt->fetchColumn(),
        ];
    }

    /** Pedido con los datos del cliente y de quien lo anuló. */
    public function buscarPorId(int $idPedido): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.Nombre, u.Correo, c.Apellido, c.Cedula, c.Telefono, c.IdUsuario AS IdUsuarioCliente,
                    ua.Nombre AS NombreAnula
             FROM Pedidos p
             INNER JOIN Clientes c ON p.IdCliente = c.IdCliente
             INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
             LEFT JOIN Usuarios ua ON p.IdUsuarioAnula = ua.IdUsuario
             WHERE p.IdPedido = :id'
        );
        $stmt->execute([':id' => $idPedido]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function filtros(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['desde'])) {
            $where[] = 'DATE(p.FechaPedido) >= :desde';
            $params[':desde'] = $f['desde'];
        }
        if (!empty($f['hasta'])) {
            $where[] = 'DATE(p.FechaPedido) <= :hasta';
            $params[':hasta'] = $f['hasta'];
        }
        if (!empty($f['estado']) && in_array($f['estado'], self::ESTADOS, true)) {
            $where[] = 'p.Estado = :estado';
            $params[':estado'] = $f['estado'];
        }
        if (!empty($f['q'])) {
            $where[] = '(p.CodigoReferencia LIKE :q1 OR u.Nombre LIKE :q2 OR c.Apellido LIKE :q3 OR c.Cedula LIKE :q4 OR u.Correo LIKE :q5)';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
                $params[':' . $k] = '%' . $f['q'] . '%';
            }
        }
        return [$where, $params];
    }
}
