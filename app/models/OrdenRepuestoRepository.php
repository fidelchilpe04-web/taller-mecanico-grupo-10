<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Repuestos usados en cada orden (tabla DetallesRepuestosOrden).
 *
 * Cada alta/baja es una TRANSACCIÓN que mueve el inventario a la vez:
 *   agregar -> guarda la línea (con el precio de ese momento) y DESCUENTA el stock
 *   quitar  -> borra la línea y DEVUELVE el stock
 * Se bloquean primero la orden y luego el repuesto (FOR UPDATE), siempre en ese orden,
 * para que dos personas a la vez no se lleven el mismo último repuesto ni choquen con
 * el pago de la orden por parte del cliente.
 *
 * No se pueden cambiar los repuestos de una orden ya Entregada ni de una que el cliente
 * ya pagó (el monto quedó fijado). En una orden de PROMOCIÓN sí se registran (el inventario
 * debe bajar), pero su costo va incluido en la promo y no se cobra aparte.
 */
class OrdenRepuestoRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    public function listarPorOrden(int $idOrden): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.IdDetalle, d.IdRepuesto, d.Cantidad, d.PrecioAplicado,
                    (d.Cantidad * d.PrecioAplicado) AS Subtotal, r.NombreRepuesto
             FROM DetallesRepuestosOrden d
             INNER JOIN Repuestos r ON d.IdRepuesto = r.IdRepuesto
             WHERE d.IdOrden = :id
             ORDER BY d.IdDetalle'
        );
        $stmt->execute([':id' => $idOrden]);
        return $stmt->fetchAll();
    }

    public function totalRepuestos(int $idOrden): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(Cantidad * PrecioAplicado), 0) FROM DetallesRepuestosOrden WHERE IdOrden = :id'
        );
        $stmt->execute([':id' => $idOrden]);
        return (float) $stmt->fetchColumn();
    }

    /** @throws \RuntimeException con mensaje apto para mostrar */
    public function agregar(int $idOrden, int $idRepuesto, int $cantidad): string
    {
        if ($cantidad < 1 || $cantidad > 1000) {
            throw new \RuntimeException('La cantidad debe ser un número entero entre 1 y 1000.');
        }

        try {
            $this->db->beginTransaction();
            $this->exigirEditable($idOrden);

            $stmt = $this->db->prepare('SELECT * FROM Repuestos WHERE IdRepuesto = :id FOR UPDATE');
            $stmt->execute([':id' => $idRepuesto]);
            $repuesto = $stmt->fetch();
            if (!$repuesto) {
                throw new \RuntimeException('El repuesto no existe.');
            }
            if ((int) $repuesto['Stock'] < $cantidad) {
                throw new \RuntimeException(
                    'Stock insuficiente de «' . $repuesto['NombreRepuesto'] . '»: quedan ' . (int) $repuesto['Stock'] . '.'
                );
            }

            $stmt = $this->db->prepare('UPDATE Repuestos SET Stock = Stock - :c WHERE IdRepuesto = :id AND Stock >= :c2');
            $stmt->execute([':c' => $cantidad, ':id' => $idRepuesto, ':c2' => $cantidad]);
            if ($stmt->rowCount() === 0) {
                throw new \RuntimeException('Stock insuficiente de «' . $repuesto['NombreRepuesto'] . '».');
            }

            // Si ya hay una línea del mismo repuesto al MISMO precio, se suma; si el precio cambió, línea nueva.
            $precio = number_format((float) $repuesto['PrecioUnitario'], 2, '.', '');
            $stmt = $this->db->prepare(
                'SELECT IdDetalle FROM DetallesRepuestosOrden
                 WHERE IdOrden = :o AND IdRepuesto = :r AND PrecioAplicado = :p LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([':o' => $idOrden, ':r' => $idRepuesto, ':p' => $precio]);
            $existente = $stmt->fetchColumn();

            if ($existente) {
                $stmt = $this->db->prepare('UPDATE DetallesRepuestosOrden SET Cantidad = Cantidad + :c WHERE IdDetalle = :d');
                $stmt->execute([':c' => $cantidad, ':d' => $existente]);
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO DetallesRepuestosOrden (IdOrden, IdRepuesto, Cantidad, PrecioAplicado)
                     VALUES (:o, :r, :c, :p)'
                );
                $stmt->execute([':o' => $idOrden, ':r' => $idRepuesto, ':c' => $cantidad, ':p' => $precio]);
            }

            $this->db->commit();
            return $repuesto['NombreRepuesto'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Quita una línea completa y devuelve su cantidad al inventario. */
    public function quitar(int $idOrden, int $idDetalle): string
    {
        try {
            $this->db->beginTransaction();
            $this->exigirEditable($idOrden);

            $stmt = $this->db->prepare(
                'SELECT d.IdRepuesto, d.Cantidad, r.NombreRepuesto
                 FROM DetallesRepuestosOrden d INNER JOIN Repuestos r ON d.IdRepuesto = r.IdRepuesto
                 WHERE d.IdDetalle = :d AND d.IdOrden = :o FOR UPDATE'
            );
            $stmt->execute([':d' => $idDetalle, ':o' => $idOrden]);
            $linea = $stmt->fetch();
            if (!$linea) {
                throw new \RuntimeException('Ese repuesto no está en la orden.');
            }

            $stmt = $this->db->prepare('UPDATE Repuestos SET Stock = Stock + :c WHERE IdRepuesto = :r');
            $stmt->execute([':c' => (int) $linea['Cantidad'], ':r' => (int) $linea['IdRepuesto']]);

            $stmt = $this->db->prepare('DELETE FROM DetallesRepuestosOrden WHERE IdDetalle = :d');
            $stmt->execute([':d' => $idDetalle]);

            $this->db->commit();
            return $linea['NombreRepuesto'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Motivo por el que los repuestos de la orden NO se pueden cambiar (o null si sí).
     * Pensado para llamarlo también desde la pantalla, sin bloquear filas.
     */
    public function motivoBloqueo(string $estado, ?array $pago): ?string
    {
        if ($estado === 'Entregado') {
            return 'La orden ya fue entregada: sus repuestos no se pueden cambiar.';
        }
        if ($pago !== null && $pago['Concepto'] === 'orden') {
            return 'El cliente ya pagó esta orden: sus repuestos no se pueden cambiar.';
        }
        return null;
    }

    /** Dentro de la transacción: bloquea la orden y comprueba que se pueda modificar. */
    private function exigirEditable(int $idOrden): void
    {
        $stmt = $this->db->prepare('SELECT Estado FROM OrdenesTrabajo WHERE IdOrden = :id FOR UPDATE');
        $stmt->execute([':id' => $idOrden]);
        $estado = $stmt->fetchColumn();
        if ($estado === false) {
            throw new \RuntimeException('La orden no existe.');
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM PedidoDetalles WHERE IdOrden = :id AND Concepto = 'orden'");
        $stmt->execute([':id' => $idOrden]);
        $pagoDirecto = (int) $stmt->fetchColumn() > 0 ? ['Concepto' => 'orden'] : null;

        $motivo = $this->motivoBloqueo((string) $estado, $pagoDirecto);
        if ($motivo !== null) {
            throw new \RuntimeException($motivo);
        }
    }
}
