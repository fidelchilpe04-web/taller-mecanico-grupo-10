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
        ?string $genero
    ): int {
        $sql = 'INSERT INTO Clientes (IdUsuario, Telefono, FechaNacimiento, Ciudad, Genero)
                VALUES (:idUsuario, :telefono, :fechaNacimiento, :ciudad, :genero)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':idUsuario'       => $idUsuario,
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

    /** Listado completo para el panel de Admin (uso interno del taller: sí incluye datos de contacto). */
    public function listarTodos(): array
    {
        $sql = 'SELECT c.IdCliente, u.Nombre, u.Correo, c.Telefono, c.FechaNacimiento,
                       c.Ciudad, c.Genero, c.CreatedAt
                FROM Clientes c
                INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
                ORDER BY c.CreatedAt DESC';
        return $this->db->query($sql)->fetchAll();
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
