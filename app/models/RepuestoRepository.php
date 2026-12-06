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
    private const SELECT_CON_STOCK = 'SELECT r.*, cat.Nombre AS Categoria, %s AS Stock FROM Repuestos r LEFT JOIN Categorias cat ON r.IdCategoria = cat.IdCategoria';

    private function select(): string
    {
        return sprintf(self::SELECT_CON_STOCK, InventarioRepository::sqlStock('r'));
    }

    /** Búsqueda opcional por nombre y filtro por categoría (0 = sin categoría). */
    public function listarTodos(string $q = '', ?int $idCategoria = null): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = 'r.NombreRepuesto LIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        if ($idCategoria !== null) {
            if ($idCategoria === 0) {
                $where[] = 'r.IdCategoria IS NULL';
            } else {
                $where[] = 'r.IdCategoria = :cat';
                $params[':cat'] = $idCategoria;
            }
        }
        $stmt = $this->db->prepare($this->select() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.NombreRepuesto');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare($this->select() . ' WHERE r.IdRepuesto = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** El stock inicial no se guarda en el repuesto: queda como su primer movimiento. */
    public function crear(string $nombre, float $precioUnitario, int $stock = 0, ?int $idUsuario = null, ?int $idCategoria = null): int
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('INSERT INTO Repuestos (NombreRepuesto, PrecioUnitario, IdCategoria) VALUES (:nombre, :precio, :cat)');
            $stmt->execute([':nombre' => trim($nombre), ':precio' => $precioUnitario, ':cat' => $idCategoria]);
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

    public function asignarCategoria(int $id, ?int $idCategoria): void
    {
        $stmt = $this->db->prepare('UPDATE Repuestos SET IdCategoria = :c WHERE IdRepuesto = :id');
        $stmt->execute([':c' => $idCategoria, ':id' => $id]);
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