<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Inventario por MOVIMIENTOS. El stock de un repuesto no se guarda: se calcula sumando
 * sus movimientos (tabla MovimientosInventario). Cada movimiento queda con fecha, tipo,
 * quién lo hizo y a qué orden / compra pertenece, así el inventario se puede auditar.
 *
 * Tipos: Inicial (stock al dar de alta), Compra (llegó de un proveedor), Consumo (usado en
 * una orden, resta), Devolucion (se quitó de una orden, suma) y Ajuste (corrección manual).
 *
 * Concurrencia: quien va a restar stock debe llamar antes a bloquearRepuesto() dentro de su
 * transacción; así dos personas no se llevan a la vez la última unidad.
 */
class InventarioRepository
{
    public const TIPOS = ['Inicial', 'Compra', 'Consumo', 'Devolucion', 'Ajuste'];

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** Fragmento SQL que calcula el stock de la fila `r` (alias de Repuestos). */
    public static function sqlStock(string $alias = 'r'): string
    {
        return "(SELECT COALESCE(SUM(m.Cantidad), 0) FROM MovimientosInventario m WHERE m.IdRepuesto = {$alias}.IdRepuesto)";
    }

    public function stockActual(int $idRepuesto): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(Cantidad), 0) FROM MovimientosInventario WHERE IdRepuesto = :id');
        $stmt->execute([':id' => $idRepuesto]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Dentro de una transacción: bloquea la fila del repuesto y la devuelve con su Stock actual
     * (null si no existe).
     */
    public function bloquearRepuesto(int $idRepuesto): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Repuestos WHERE IdRepuesto = :id FOR UPDATE');
        $stmt->execute([':id' => $idRepuesto]);
        $repuesto = $stmt->fetch();
        if (!$repuesto) {
            return null;
        }
        $repuesto['Stock'] = $this->stockActual($idRepuesto);
        return $repuesto;
    }

    /** Inserta un movimiento (la transacción y el bloqueo los maneja quien llama). */
    public function registrar(
        int $idRepuesto, string $tipo, int $cantidad, ?string $nota = null,
        ?int $idUsuario = null, ?int $idOrden = null, ?int $idOrdenCompra = null
    ): void {
        if (!in_array($tipo, self::TIPOS, true) || $cantidad === 0) {
            throw new \InvalidArgumentException('Movimiento de inventario inválido.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO MovimientosInventario (IdRepuesto, Tipo, Cantidad, IdOrden, IdOrdenCompra, IdUsuario, Nota)
             VALUES (:r, :t, :c, :o, :oc, :u, :n)'
        );
        $stmt->execute([
            ':r' => $idRepuesto, ':t' => $tipo, ':c' => $cantidad,
            ':o' => $idOrden, ':oc' => $idOrdenCompra, ':u' => $idUsuario,
            ':n' => $nota !== null ? mb_substr($nota, 0, 255) : null,
        ]);
    }

    /**
     * Corrección manual (conteo físico, mercadería dañada, etc.). Exige un motivo y no deja
     * el stock en negativo.
     * @throws \RuntimeException con mensaje apto para mostrar
     */
    public function ajustar(int $idRepuesto, int $delta, string $motivo, ?int $idUsuario): void
    {
        $motivo = trim($motivo);
        if ($delta === 0 || abs($delta) > 100000) {
            throw new \RuntimeException('Indica cuántas unidades sumar (+) o restar (−).');
        }
        if ($motivo === '') {
            throw new \RuntimeException('Escribe el motivo del ajuste.');
        }

        try {
            $this->db->beginTransaction();
            $repuesto = $this->bloquearRepuesto($idRepuesto);
            if (!$repuesto) {
                throw new \RuntimeException('El repuesto no existe.');
            }
            if ($repuesto['Stock'] + $delta < 0) {
                throw new \RuntimeException('El ajuste dejaría el stock en negativo (hay ' . $repuesto['Stock'] . ').');
            }
            $this->registrar($idRepuesto, 'Ajuste', $delta, $motivo, $idUsuario);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function movimientosDe(int $idRepuesto, int $limite = 200): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.Nombre AS Usuario
             FROM MovimientosInventario m LEFT JOIN Usuarios u ON m.IdUsuario = u.IdUsuario
             WHERE m.IdRepuesto = :id ORDER BY m.IdMovimiento DESC LIMIT ' . (int) $limite
        );
        $stmt->execute([':id' => $idRepuesto]);
        return $stmt->fetchAll();
    }
}
