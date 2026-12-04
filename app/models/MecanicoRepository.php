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
    /** Con este número de órdenes activas (o más) un mecánico se muestra como "Ocupado". */
    public const ORDENES_PARA_OCUPADO = 2;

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

    /**
     * Mecánicos con su carga actual, para las tarjetas de "asignar mecánico".
     * "Orden activa" = la misma definición que la pantalla de Órdenes Activas:
     * cualquier estado distinto de 'Entregado'.
     */
    public function listarConCarga(): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.IdMecanico, m.Nombre, m.Especialidad, COUNT(o.IdOrden) AS OrdenesActivas
             FROM Mecanicos m
             LEFT JOIN OrdenesTrabajo o ON o.IdMecanico = m.IdMecanico AND o.Estado <> :final
             GROUP BY m.IdMecanico, m.Nombre, m.Especialidad
             ORDER BY m.Nombre'
        );
        $stmt->execute([':final' => 'Entregado']);
        return $stmt->fetchAll();
    }

    /**
     * Etiqueta de estado según cuántas órdenes activas tiene:
     *   0                      -> Libre
     *   1                      -> Disponible (ya trabaja en una, pero aún puede recibir otra)
     *   ORDENES_PARA_OCUPADO+  -> Ocupado
     * @return array{texto:string, clase:string}
     */
    public static function estadoDeCarga(int $ordenesActivas): array
    {
        if ($ordenesActivas <= 0) {
            return ['texto' => 'Libre', 'clase' => 'libre'];
        }
        if ($ordenesActivas >= self::ORDENES_PARA_OCUPADO) {
            return ['texto' => 'Ocupado', 'clase' => 'ocupado'];
        }
        return ['texto' => 'Disponible', 'clase' => 'parcial'];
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
