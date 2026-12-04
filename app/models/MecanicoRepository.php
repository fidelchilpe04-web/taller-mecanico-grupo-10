<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Repository de Mecanicos: usado para poblar el dropdown de "asignar
 * mecanico" en Ordenes, y para que el Admin gestione el personal del taller.
 */
class MecanicoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function listarTodos(): array
    {
        // LEFT JOIN: el Admin ve el correo de la cuenta vinculada sin tocar la base de datos.
        $stmt = $this->db->query(
            'SELECT m.*, u.Correo AS CorreoCuenta
             FROM Mecanicos m
             LEFT JOIN Usuarios u ON u.IdUsuario = m.IdUsuario
             ORDER BY m.Nombre'
        );
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.Correo AS CorreoCuenta
             FROM Mecanicos m
             LEFT JOIN Usuarios u ON u.IdUsuario = m.IdUsuario
             WHERE m.IdMecanico = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Resuelve "¿qué mecánico es este usuario logueado?" a partir del
     * IdUsuario guardado en sesión (Usuarios.IdUsuario -> Mecanicos.IdUsuario).
     */
    public function buscarPorIdUsuario(int $idUsuario): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Mecanicos WHERE IdUsuario = :idUsuario');
        $stmt->execute([':idUsuario' => $idUsuario]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** $idUsuario es opcional: solo se llena si el mecánico también tiene login propio */
    public function crear(string $nombre, string $telefono, ?string $especialidad, ?int $idUsuario = null): int
    {
        $sql = 'INSERT INTO Mecanicos (Nombre, Telefono, Especialidad, IdUsuario)
                VALUES (:nombre, :telefono, :especialidad, :idUsuario)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre'      => trim($nombre),
            ':telefono'    => trim($telefono),
            ':especialidad'=> $especialidad,
            ':idUsuario'   => $idUsuario,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $telefono, ?string $especialidad, ?int $idUsuario = null): bool
    {
        $sql = 'UPDATE Mecanicos
                SET Nombre = :nombre, Telefono = :telefono,
                    Especialidad = :especialidad, IdUsuario = :idUsuario
                WHERE IdMecanico = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nombre'      => trim($nombre),
            ':telefono'    => trim($telefono),
            ':especialidad'=> $especialidad,
            ':idUsuario'   => $idUsuario,
            ':id'          => $id,
        ]);
    }

    public function eliminar(int $id): bool
    {
        // OrdenesTrabajo.IdMecanico tiene ON DELETE SET NULL:
        // si el mecánico tenía órdenes asignadas, quedan sin asignar (no se bloquea el borrado).
        $stmt = $this->db->prepare('DELETE FROM Mecanicos WHERE IdMecanico = :id');
        return $stmt->execute([':id' => $id]);
    }
}
