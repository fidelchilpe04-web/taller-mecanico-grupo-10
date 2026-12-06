<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Proveedores / distribuidores de repuestos. Se desactivan, no se borran (tienen historial de compras). */
class ProveedorRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT p.*, (SELECT COUNT(*) FROM OrdenesCompra o WHERE o.IdProveedor = p.IdProveedor) AS Compras
                FROM Proveedores p' . ($soloActivos ? ' WHERE p.Activo = 1' : '') . ' ORDER BY p.Activo DESC, p.Nombre';
        return $this->db->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Proveedores WHERE IdProveedor = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(string $nombre, ?string $telefono, ?string $correo): int
    {
        $stmt = $this->db->prepare('INSERT INTO Proveedores (Nombre, Telefono, Correo) VALUES (:n, :t, :c)');
        $stmt->execute([':n' => $nombre, ':t' => $telefono, ':c' => $correo]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $telefono, ?string $correo): void
    {
        $stmt = $this->db->prepare('UPDATE Proveedores SET Nombre = :n, Telefono = :t, Correo = :c WHERE IdProveedor = :id');
        $stmt->execute([':n' => $nombre, ':t' => $telefono, ':c' => $correo, ':id' => $id]);
    }

    public function cambiarActivo(int $id, bool $activo): void
    {
        $stmt = $this->db->prepare('UPDATE Proveedores SET Activo = :a WHERE IdProveedor = :id');
        $stmt->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
    }
}
