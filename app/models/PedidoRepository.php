<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Pedidos del catálogo (compra SIMULADA). No se procesa ni guarda ningún dato
 * de tarjeta: el "pago" solo registra el método elegido.
 *
 * Al confirmar, en UNA transacción: se validan las promociones contra la BD
 * (precio, vigencia, cupos), se descuentan cupos, se crea el pedido y se abre
 * una Orden de Trabajo por cada promoción comprada para el vehículo elegido,
 * de modo que Recepción/Mecánicos la ven en "Órdenes Activas" sin hacer nada más.
 */
class PedidoRepository
{
    public const METODOS = ['Tarjeta (simulado)', 'Transferencia (simulado)', 'Pago en el taller'];

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /**
     * @param int[] $idsPromo
     * @return int IdPedido
     * @throws \RuntimeException con mensaje apto para mostrar al cliente
     */
    public function crearDesdeCarrito(int $idCliente, int $idVehiculo, array $idsPromo, string $metodo, string $hoy): int
    {
        $idsPromo = array_values(array_unique(array_map('intval', $idsPromo)));
        if (!$idsPromo) {
            throw new \RuntimeException('Tu carrito está vacío.');
        }
        if (!in_array($metodo, self::METODOS, true)) {
            throw new \RuntimeException('Método de pago inválido.');
        }

        $ordenes = new OrdenTrabajoRepository();

        try {
            $this->db->beginTransaction();

            // Bloquea las filas para que dos compras simultáneas no se lleven el mismo último cupo.
            $marcas = implode(',', array_fill(0, count($idsPromo), '?'));
            $stmt = $this->db->prepare("SELECT * FROM Promociones WHERE IdPromocion IN ($marcas) FOR UPDATE");
            $stmt->execute($idsPromo);
            $promos = [];
            foreach ($stmt->fetchAll() as $p) {
                $promos[(int) $p['IdPromocion']] = $p;
            }

            $total = 0.0;
            $stmtCupo = $this->db->prepare('UPDATE Promociones SET Cupos = Cupos - 1 WHERE IdPromocion = :id AND Cupos > 0');

            foreach ($idsPromo as $id) {
                $p = $promos[$id] ?? null;
                $vigente = $p
                    && (int) $p['Activa'] === 1
                    && $p['FechaInicio'] <= $hoy && $hoy <= $p['FechaFin']
                    && ($p['Cupos'] === null || (int) $p['Cupos'] > 0);
                if (!$vigente) {
                    $nombre = $p['Titulo'] ?? 'Una promoción de tu carrito';
                    throw new \RuntimeException("«{$nombre}» ya no está disponible. Revisa tu carrito.");
                }
                if ($p['Cupos'] !== null) {
                    $stmtCupo->execute([':id' => $id]);
                    if ($stmtCupo->rowCount() === 0) {
                        throw new \RuntimeException("«{$p['Titulo']}» se agotó. Revisa tu carrito.");
                    }
                }
                $total += (float) $p['PrecioPromo'];
            }

            $estado     = $metodo === 'Pago en el taller' ? 'Pendiente de pago' : 'Pagado (simulado)';
            $referencia = 'PED-' . strtoupper(bin2hex(random_bytes(4)));

            $stmt = $this->db->prepare(
                'INSERT INTO Pedidos (IdCliente, Total, MetodoPago, Estado, CodigoReferencia)
                 VALUES (:cli, :total, :metodo, :estado, :ref)'
            );
            $stmt->execute([
                ':cli' => $idCliente, ':total' => number_format($total, 2, '.', ''),
                ':metodo' => $metodo, ':estado' => $estado, ':ref' => $referencia,
            ]);
            $idPedido = (int) $this->db->lastInsertId();

            $stmtDetalle = $this->db->prepare(
                'INSERT INTO PedidoDetalles (IdPedido, IdPromocion, TituloPromo, PrecioPagado, IdOrden)
                 VALUES (:pedido, :promo, :titulo, :precio, :orden)'
            );

            foreach ($idsPromo as $id) {
                $p = $promos[$id];
                $incluye = trim((string) $p['Incluye']);
                $descripcion = 'Promoción comprada en el catálogo: ' . $p['Titulo']
                    . ($incluye !== '' ? ' — Incluye: ' . str_replace(["\r\n", "\n"], '; ', $incluye) : '')
                    . ' (Pedido ' . $referencia . ')';

                $idOrden = $ordenes->crear([
                    'FechaIngreso'     => $hoy,
                    'DescripcionFalla' => $descripcion,
                    'CostoEstimado'    => $p['PrecioPromo'],
                    'Estado'           => 'Ingresado',
                    'IdVehiculo'       => $idVehiculo,
                    'IdMecanico'       => null,
                ]);

                $stmtDetalle->execute([
                    ':pedido' => $idPedido, ':promo' => $id, ':titulo' => $p['Titulo'],
                    ':precio' => $p['PrecioPromo'], ':orden' => $idOrden,
                ]);
            }

            $this->db->commit();
            return $idPedido;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function listarPorCliente(int $idCliente): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, (SELECT COUNT(*) FROM PedidoDetalles d WHERE d.IdPedido = p.IdPedido) AS Items
             FROM Pedidos p WHERE p.IdCliente = :c ORDER BY p.IdPedido DESC'
        );
        $stmt->execute([':c' => $idCliente]);
        return $stmt->fetchAll();
    }

    /** Solo devuelve el pedido si pertenece a ese cliente (evita ver pedidos ajenos cambiando el id en la URL). */
    public function buscarDeCliente(int $idPedido, int $idCliente): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Pedidos WHERE IdPedido = :id AND IdCliente = :c');
        $stmt->execute([':id' => $idPedido, ':c' => $idCliente]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function detalles(int $idPedido): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, o.Estado AS EstadoOrden, v.Placa, v.Marca, v.Modelo
             FROM PedidoDetalles d
             LEFT JOIN OrdenesTrabajo o ON d.IdOrden = o.IdOrden
             LEFT JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
             WHERE d.IdPedido = :id ORDER BY d.IdDetalle'
        );
        $stmt->execute([':id' => $idPedido]);
        return $stmt->fetchAll();
    }
}
