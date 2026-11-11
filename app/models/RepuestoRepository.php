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

    public function listarTodos(): array
    {
        $stmt = $this->db->query('SELECT * FROM Repuestos ORDER BY NombreRepuesto');
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Repuestos WHERE IdRepuesto = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function crear(string $nombre, float $precioUnitario, int $stock = 0): int
    {
        $sql = 'INSERT INTO Repuestos (NombreRepuesto, PrecioUnitario, Stock)
                VALUES (:nombre, :precio, :stock)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => trim($nombre),
            ':precio' => $precioUnitario,
            ':stock'  => $stock,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, float $precioUnitario, int $stock): bool
    {
        $sql = 'UPDATE Repuestos
                SET NombreRepuesto = :nombre, PrecioUnitario = :precio, Stock = :stock
                WHERE IdRepuesto = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nombre' => trim($nombre),
            ':precio' => $precioUnitario,
            ':stock'  => $stock,
            ':id'     => $id,
        ]);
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