<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class RepuestoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Todas las consultas traen «Stock», calculado con los movimientos (no es una columna). */
    private const SELECT_CON_STOCK = 'SELECT r.*, %s AS Stock FROM Repuestos r';

    private function select(): string
    {
        return sprintf(self::SELECT_CON_STOCK, InventarioRepository::sqlStock('r'));
    }

    public function listarTodos(): array
    {
        return $this->db->query($this->select() . ' ORDER BY r.NombreRepuesto')->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare($this->select() . ' WHERE r.IdRepuesto = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** El stock inicial no se guarda en el repuesto: queda como su primer movimiento. */
    public function crear(string $nombre, float $precioUnitario, int $stock = 0, ?int $idUsuario = null): int
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('INSERT INTO Repuestos (NombreRepuesto, PrecioUnitario) VALUES (:nombre, :precio)');
            $stmt->execute([':nombre' => trim($nombre), ':precio' => $precioUnitario]);
            $id = (int) $this->db->lastInsertId();

            if ($stock > 0) {
                (new InventarioRepository())->registrar($id, 'Inicial', $stock, 'Stock inicial al registrar el repuesto', $idUsuario);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Solo datos del repuesto; para cambiar el stock se usan compras o ajustes (movimientos). */
    public function actualizar(int $id, string $nombre, float $precioUnitario): bool
    {
        $stmt = $this->db->prepare('UPDATE Repuestos SET NombreRepuesto = :nombre, PrecioUnitario = :precio WHERE IdRepuesto = :id');
        return $stmt->execute([':nombre' => trim($nombre), ':precio' => $precioUnitario, ':id' => $id]);
    }

    public function eliminar(int $id): bool
    {
        // DetallesRepuestosOrden.IdRepuesto tiene ON DELETE RESTRICT:
        // si el repuesto ya fue usado en alguna orden, esto lanzará PDOException.
        $stmt = $this->db->prepare('DELETE FROM Repuestos WHERE IdRepuesto = :id');
        return $stmt->execute([':id' => $id]);
    }

    /** Util para el formulario de "usar repuestos" al crear una orden */
    public function tieneStockSuficiente(int $id, int $cantidad): bool
    {
        $repuesto = $this->buscarPorId($id);
        return $repuesto !== null && (int) $repuesto['Stock'] >= $cantidad;
    }
}