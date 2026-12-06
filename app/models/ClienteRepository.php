<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Repository de Clientes: perfil "comercial" ligado 1-a-1 a un login en
 * Usuarios (Rol = 'Cliente'). Se llena desde el formulario público de
 * registro (AuthController::registrarCliente) y sirve para que el Admin
 * exporte los registros (ej. para análisis en Power BI).
 */
class ClienteRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function crear(
        int $idUsuario,
        ?string $telefono,
        ?string $fechaNacimiento,
        ?string $ciudad,
        ?string $genero,
        ?string $apellido = null,
        ?string $cedula = null
    ): int {
        $sql = 'INSERT INTO Clientes (IdUsuario, Apellido, Cedula, Telefono, FechaNacimiento, Ciudad, Genero)
                VALUES (:idUsuario, :apellido, :cedula, :telefono, :fechaNacimiento, :ciudad, :genero)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':idUsuario'       => $idUsuario,
            ':apellido'        => $apellido,
            ':cedula'          => $cedula,
            ':telefono'        => $telefono,
            ':fechaNacimiento' => $fechaNacimiento,
            ':ciudad'          => $ciudad,
            ':genero'          => $genero,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Resuelve el perfil de Cliente a partir del IdUsuario guardado en sesión. */
    public function buscarPorIdUsuario(int $idUsuario): ?array
    {
        $sql = 'SELECT c.*, u.Nombre, u.Correo
                FROM Clientes c
                INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
                WHERE c.IdUsuario = :idUsuario';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idUsuario' => $idUsuario]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Listado para el personal (incluye datos de contacto). Búsqueda por nombre, apellido, cédula,
     * correo o teléfono; $estado: '' (todos) | 'activos' | 'inactivos'.
     */
    public function listarTodos(string $q = '', string $estado = ''): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = "(u.Nombre LIKE :q1 OR c.Apellido LIKE :q2 OR c.Cedula LIKE :q3 OR u.Correo LIKE :q4 OR c.Telefono LIKE :q5
                         OR CONCAT(u.Nombre, ' ', COALESCE(c.Apellido, '')) LIKE :q6)";
            foreach (['q1', 'q2', 'q3', 'q4', 'q5', 'q6'] as $k) {
                $params[':' . $k] = '%' . $q . '%';
            }
        }
        if ($estado === 'activos') {
            $where[] = 'c.Activo = 1';
        } elseif ($estado === 'inactivos') {
            $where[] = 'c.Activo = 0';
        }
        $sql = 'SELECT c.IdCliente, c.IdUsuario, u.Nombre, c.Apellido, c.Cedula, u.Correo, u.CorreoVerificado, c.Telefono,
                       c.FechaNacimiento, c.Ciudad, c.Genero, c.Activo, c.CreatedAt
                FROM Clientes c
                INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY c.CreatedAt DESC, c.IdCliente DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $idCliente): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, u.Nombre, u.Correo FROM Clientes c INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario WHERE c.IdCliente = :id'
        );
        $stmt->execute([':id' => $idCliente]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function cedulaExiste(string $cedula, ?int $exceptoIdCliente = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM Clientes WHERE Cedula = :c AND IdCliente <> :id');
        $stmt->execute([':c' => $cedula, ':id' => $exceptoIdCliente ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Actualiza los datos personales (el correo y la contraseña los cambia cada cliente desde su cuenta). */
    public function actualizar(int $idCliente, array $d): void
    {
        $this->db->prepare(
            'UPDATE Usuarios u INNER JOIN Clientes c ON c.IdUsuario = u.IdUsuario SET u.Nombre = :nombre WHERE c.IdCliente = :id'
        )->execute([':nombre' => $d['Nombre'], ':id' => $idCliente]);

        $this->db->prepare(
            'UPDATE Clientes SET Apellido = :apellido, Cedula = :cedula, Telefono = :tel, FechaNacimiento = :fn,
                                 Ciudad = :ciudad, Genero = :genero WHERE IdCliente = :id'
        )->execute([
            ':apellido' => $d['Apellido'], ':cedula' => $d['Cedula'], ':tel' => $d['Telefono'],
            ':fn' => $d['FechaNacimiento'], ':ciudad' => $d['Ciudad'], ':genero' => $d['Genero'], ':id' => $idCliente,
        ]);
    }

    /** Desactivar = no puede iniciar sesión, pero su historial (vehículos, compras, facturas) se conserva. */
    public function cambiarEstado(int $idCliente, bool $activo): void
    {
        $stmt = $this->db->prepare('UPDATE Clientes SET Activo = :a WHERE IdCliente = :id');
        $stmt->execute([':a' => $activo ? 1 : 0, ':id' => $idCliente]);
    }

    /** true también para usuarios que no son Clientes (no tienen fila en Clientes). */
    public function usuarioActivo(int $idUsuario): bool
    {
        $stmt = $this->db->prepare('SELECT Activo FROM Clientes WHERE IdUsuario = :u');
        $stmt->execute([':u' => $idUsuario]);
        $activo = $stmt->fetchColumn();
        return $activo === false || (int) $activo === 1;
    }

    /**
     * Para exportar a Power BI (tarea de Sistema de Información Avanzada):
     * tabla de "referencia", ANONIMIZADA a propósito — sin Nombre, Correo
     * ni Teléfono (la guía de la tarea prohíbe entregar esos datos). Solo
     * la Edad (calculada, nunca la fecha de nacimiento exacta), Ciudad y
     * Género, más IdCliente como clave para cruzar con el export de
     * solicitudes de servicio.
     */
    public function listarParaPowerBi(): array
    {
        $sql = 'SELECT IdCliente,
                       TIMESTAMPDIFF(YEAR, FechaNacimiento, CURDATE()) AS Edad,
                       Ciudad, Genero, CreatedAt AS FechaRegistro
                FROM Clientes
                ORDER BY CreatedAt';
        return $this->db->query($sql)->fetchAll();
    }
}
