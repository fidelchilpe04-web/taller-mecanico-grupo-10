<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class UsuarioRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    public function buscarPorCorreo(string $correo): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Usuarios WHERE Correo = :correo');
        $stmt->execute([':correo' => trim($correo)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // $passwordHash ya debe venir generado con password_hash() (eso lo hace Seguridad, no aquí)
    public function crear(string $nombre, string $correo, string $passwordHash, string $rol): int
    {
        $sql = 'INSERT INTO Usuarios (Nombre, Correo, Password, Rol) VALUES (:nombre, :correo, :password, :rol)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => trim($nombre), ':correo' => trim($correo),
            ':password' => $passwordHash, ':rol' => $rol,
        ]);
        return (int)$this->db->lastInsertId();
    }
}