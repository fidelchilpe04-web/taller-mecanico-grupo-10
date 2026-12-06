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
    public const ESTADO_PENDIENTE = 'Pendiente de pago';
    public const ESTADO_CANCELADO = 'Cancelado';   // lo cancela el cliente (antes de pagar)
    public const ESTADO_PAGADO = 'Pagado (simulado)';
    public const ESTADO_ANULADO = 'Anulado';       // lo anula el taller (Admin / Recepción)

    /** Para pagar una ORDEN (fuera de promociones) solo hay pagos inmediatos simulados. */
    public const METODOS_ORDEN = ['Tarjeta (simulado)', 'Transferencia (simulado)'];

    /** Estados de la orden en los que el cliente puede pagarla (el costo ya es el final). */
    public const ESTADOS_PAGABLES = ['Reparado', 'Entregado'];

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /**
     * @param int[] $idsPromo
     * @return int IdPedido
     * @throws \RuntimeException con mensaje apto para mostrar al cliente
     */
    public function crearDesdeCarrito(int $idCliente, int $idVehiculo, array $idsPromo, string $metodo, string $hoy, ?string $comprobante = null): int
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
                'INSERT INTO Pedidos (IdCliente, Total, MetodoPago, Estado, CodigoReferencia, Comprobante, FechaPago)
                 VALUES (:cli, :total, :metodo, :estado, :ref, :comp, :pago)'
            );
            $stmt->execute([
                ':cli' => $idCliente, ':total' => number_format($total, 2, '.', ''),
                ':metodo' => $metodo, ':estado' => $estado, ':ref' => $referencia, ':comp' => $comprobante,
                ':pago' => $estado === self::ESTADO_PAGADO ? date('Y-m-d H:i:s') : null,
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

    /**
     * Pago de una orden de trabajo normal (NO promoción): mano de obra (CostoEstimado) + repuestos.
     * El monto se calcula aquí, con datos de la BD, nunca desde el navegador.
     * @throws \RuntimeException con mensaje apto para el cliente
     */
    public function pagarOrden(int $idCliente, int $idOrden, string $metodo, ?string $comprobante = null): int
    {
        if (!in_array($metodo, self::METODOS_ORDEN, true)) {
            throw new \RuntimeException('Elige un método de pago.');
        }

        try {
            $this->db->beginTransaction();

            // Bloquea la orden (y solo si es de un vehículo de ESTE cliente).
            $stmt = $this->db->prepare(
                'SELECT o.Estado, o.CostoEstimado
                 FROM OrdenesTrabajo o INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
                 WHERE o.IdOrden = :o AND v.IdCliente = :c FOR UPDATE'
            );
            $stmt->execute([':o' => $idOrden, ':c' => $idCliente]);
            $orden = $stmt->fetch();
            if (!$orden) {
                throw new \RuntimeException('La orden no existe.');
            }
            if (!in_array($orden['Estado'], self::ESTADOS_PAGABLES, true)) {
                throw new \RuntimeException('Podrás pagar cuando el taller marque tu vehículo como «Reparado».');
            }

            // Un pedido cancelado/anulado suelta la orden (IdOrden = NULL), así que aquí solo cuentan pagos vigentes.
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM PedidoDetalles WHERE IdOrden = :o');
            $stmt->execute([':o' => $idOrden]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new \RuntimeException('Esta orden ya está pagada.');
            }

            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(Cantidad * PrecioAplicado), 0) FROM DetallesRepuestosOrden WHERE IdOrden = :o'
            );
            $stmt->execute([':o' => $idOrden]);
            $total = round((float) ($orden['CostoEstimado'] ?? 0) + (float) $stmt->fetchColumn(), 2);
            if ($total <= 0) {
                throw new \RuntimeException('Esta orden aún no tiene un costo definido: el taller debe cotizarla primero.');
            }

            $referencia = 'PED-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $this->db->prepare(
                "INSERT INTO Pedidos (IdCliente, Total, MetodoPago, Estado, CodigoReferencia, Comprobante, FechaPago)
                 VALUES (:cli, :total, :metodo, 'Pagado (simulado)', :ref, :comp, :pago)"
            );
            $stmt->execute([
                ':cli' => $idCliente, ':total' => number_format($total, 2, '.', ''),
                ':metodo' => $metodo, ':ref' => $referencia, ':comp' => $comprobante,
                ':pago' => date('Y-m-d H:i:s'),
            ]);
            $idPedido = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                "INSERT INTO PedidoDetalles (IdPedido, IdPromocion, TituloPromo, PrecioPagado, IdOrden, Concepto)
                 VALUES (:p, NULL, :titulo, :precio, :orden, 'orden')"
            );
            $stmt->execute([
                ':p' => $idPedido, ':titulo' => 'Servicio · orden #' . $idOrden . ' (mano de obra + repuestos)',
                ':precio' => number_format($total, 2, '.', ''), ':orden' => $idOrden,
            ]);

            $this->db->commit();
            return $idPedido;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * El cliente cancela un pedido que todavía NO pagó (eligió «Pago en el taller»).
     * Se devuelven los cupos de las promociones y se retiran las órdenes de trabajo que el
     * taller aún no empezó (estado «Ingresado», sin repuestos). Si el taller ya trabajó en
     * alguna, el pedido no se puede cancelar desde aquí.
     * @throws \RuntimeException con mensaje apto para el cliente
     */
    public function cancelar(int $idPedido, int $idCliente): void
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('SELECT Estado FROM Pedidos WHERE IdPedido = :p AND IdCliente = :c FOR UPDATE');
            $stmt->execute([':p' => $idPedido, ':c' => $idCliente]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) {
                throw new \RuntimeException('El pedido no existe.');
            }
            if ($estado !== self::ESTADO_PENDIENTE) {
                throw new \RuntimeException($estado === self::ESTADO_CANCELADO
                    ? 'Este pedido ya estaba cancelado.'
                    : 'Solo se puede cancelar un pedido antes de pagarlo.');
            }

            $stmt = $this->db->prepare(
                'SELECT d.IdDetalle, d.IdPromocion, d.IdOrden, o.Estado AS EstadoOrden,
                        (SELECT COUNT(*) FROM DetallesRepuestosOrden r WHERE r.IdOrden = d.IdOrden) AS Repuestos
                 FROM PedidoDetalles d LEFT JOIN OrdenesTrabajo o ON d.IdOrden = o.IdOrden
                 WHERE d.IdPedido = :p FOR UPDATE'
            );
            $stmt->execute([':p' => $idPedido]);
            $detalles = $stmt->fetchAll();

            foreach ($detalles as $d) {
                if ($d['IdOrden'] !== null && ($d['EstadoOrden'] !== 'Ingresado' || (int) $d['Repuestos'] > 0)) {
                    throw new \RuntimeException('El taller ya comenzó a trabajar en este servicio, así que no se puede cancelar desde aquí. Comunícate con el taller.');
                }
            }

            $cupo = $this->db->prepare('UPDATE Promociones SET Cupos = Cupos + 1 WHERE IdPromocion = :id AND Cupos IS NOT NULL');
            $borrar = $this->db->prepare('DELETE FROM OrdenesTrabajo WHERE IdOrden = :id');
            foreach ($detalles as $d) {
                if ($d['IdPromocion'] !== null) {
                    $cupo->execute([':id' => $d['IdPromocion']]);
                }
                if ($d['IdOrden'] !== null) {
                    $borrar->execute([':id' => $d['IdOrden']]);
                }
            }

            $stmt = $this->db->prepare('UPDATE Pedidos SET Estado = :e WHERE IdPedido = :p');
            $stmt->execute([':e' => self::ESTADO_CANCELADO, ':p' => $idPedido]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * El taller registra el cobro de un pedido «Pendiente de pago» (el cliente pagó en el mostrador).
     * @throws \RuntimeException con mensaje apto para el personal
     */
    public function marcarPagado(int $idPedido): void
    {
        $stmt = $this->db->prepare(
            "UPDATE Pedidos SET Estado = 'Pagado (simulado)', FechaPago = :f
             WHERE IdPedido = :id AND Estado = 'Pendiente de pago'"
        );
        $stmt->execute([':f' => date('Y-m-d H:i:s'), ':id' => $idPedido]);
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException('Solo se puede cobrar un pedido que esté «Pendiente de pago».');
        }
    }

    /**
     * El taller ANULA una venta (Admin / Recepción), con motivo obligatorio. Devuelve los cupos de
     * las promociones y retira las órdenes que el taller aún no empezó. Las órdenes en las que el
     * taller ya trabajó se conservan (el personal decide qué hacer con ellas).
     * @return int cuántas órdenes de trabajo se conservaron por tener trabajo hecho
     * @throws \RuntimeException con mensaje apto para el personal
     */
    public function anular(int $idPedido, int $idUsuario, string $motivo): int
    {
        $motivo = trim($motivo);
        if ($motivo === '' || mb_strlen($motivo) < 5) {
            throw new \RuntimeException('Escribe el motivo de la anulación (mínimo 5 caracteres).');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('SELECT Estado FROM Pedidos WHERE IdPedido = :p FOR UPDATE');
            $stmt->execute([':p' => $idPedido]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) {
                throw new \RuntimeException('La venta no existe.');
            }
            if (in_array($estado, [self::ESTADO_ANULADO, self::ESTADO_CANCELADO], true)) {
                throw new \RuntimeException('Esta venta ya estaba ' . strtolower($estado === self::ESTADO_ANULADO ? 'anulada' : 'cancelada') . '.');
            }

            $stmt = $this->db->prepare(
                'SELECT d.IdDetalle, d.IdPromocion, d.IdOrden, d.Concepto, o.Estado AS EstadoOrden,
                        (SELECT COUNT(*) FROM DetallesRepuestosOrden r WHERE r.IdOrden = d.IdOrden) AS Repuestos
                 FROM PedidoDetalles d LEFT JOIN OrdenesTrabajo o ON d.IdOrden = o.IdOrden
                 WHERE d.IdPedido = :p FOR UPDATE'
            );
            $stmt->execute([':p' => $idPedido]);

            $cupo   = $this->db->prepare('UPDATE Promociones SET Cupos = Cupos + 1 WHERE IdPromocion = :id AND Cupos IS NOT NULL');
            $borrar = $this->db->prepare('DELETE FROM OrdenesTrabajo WHERE IdOrden = :id');
            $soltar = $this->db->prepare('UPDATE PedidoDetalles SET IdOrden = NULL WHERE IdDetalle = :id');
            $conservadas = 0;

            foreach ($stmt->fetchAll() as $d) {
                if ($d['IdPromocion'] !== null) {
                    $cupo->execute([':id' => $d['IdPromocion']]);
                }
                if ($d['IdOrden'] === null) {
                    continue;
                }
                if ($d['Concepto'] === 'orden') {
                    $soltar->execute([':id' => $d['IdDetalle']]);   // la orden queda libre para volver a pagarse
                } elseif ($d['EstadoOrden'] === 'Ingresado' && (int) $d['Repuestos'] === 0) {
                    $borrar->execute([':id' => $d['IdOrden']]);     // el taller no había empezado
                } else {
                    $conservadas++;
                }
            }

            $stmt = $this->db->prepare(
                'UPDATE Pedidos SET Estado = :e, MotivoAnulacion = :m, FechaAnulacion = :f, IdUsuarioAnula = :u WHERE IdPedido = :p'
            );
            $stmt->execute([
                ':e' => self::ESTADO_ANULADO, ':m' => mb_substr($motivo, 0, 255),
                ':f' => date('Y-m-d H:i:s'), ':u' => $idUsuario, ':p' => $idPedido,
            ]);

            $this->db->commit();
            return $conservadas;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Pago asociado a una orden: de promoción o directo (null = sin pagar). */
    public function pagoDeOrden(int $idOrden): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.Concepto, d.IdPedido, p.Estado, p.MetodoPago, p.CodigoReferencia, p.FechaPedido
             FROM PedidoDetalles d INNER JOIN Pedidos p ON d.IdPedido = p.IdPedido
             WHERE d.IdOrden = :o LIMIT 1'
        );
        $stmt->execute([':o' => $idOrden]);
        $row = $stmt->fetch();
        return $row ?: null;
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
