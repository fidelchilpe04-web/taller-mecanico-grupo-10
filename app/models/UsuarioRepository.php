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

    public function buscarPorId(int $idUsuario): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Usuarios WHERE IdUsuario = :id');
        $stmt->execute([':id' => $idUsuario]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // $passwordHash ya debe venir generado con password_hash() (eso lo hace Seguridad, no aquí)
    // $correoVerificado: las cuentas de personal creadas por el Admin nacen verificadas;
    // las de Cliente (registro público) nacen sin verificar hasta que ingresen el código.
    public function crear(string $nombre, string $correo, string $passwordHash, string $rol, bool $correoVerificado = false): int
    {
        $sql = 'INSERT INTO Usuarios (Nombre, Correo, Password, Rol, CorreoVerificado)
                VALUES (:nombre, :correo, :password, :rol, :verificado)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => trim($nombre), ':correo' => trim($correo),
            ':password' => $passwordHash, ':rol' => $rol,
            ':verificado' => $correoVerificado ? 1 : 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function marcarCorreoVerificado(int $idUsuario): void
    {
        $stmt = $this->db->prepare('UPDATE Usuarios SET CorreoVerificado = 1 WHERE IdUsuario = :id');
        $stmt->execute([':id' => $idUsuario]);
    }

    /** $passwordHash ya generado con password_hash(). */
    public function actualizarPassword(int $idUsuario, string $passwordHash): void
    {
        $stmt = $this->db->prepare('UPDATE Usuarios SET Password = :p WHERE IdUsuario = :id');
        $stmt->execute([':p' => $passwordHash, ':id' => $idUsuario]);
    }

    /** Solo se usa para limpiar cuentas de Cliente que nunca confirmaron su correo (ver AuthController). */
    public function eliminar(int $idUsuario): void
    {
        $stmt = $this->db->prepare('DELETE FROM Usuarios WHERE IdUsuario = :id');
        $stmt->execute([':id' => $idUsuario]);
    }

    /** Cambia el correo de acceso. Quien llama ya comprobó con un código que controla el correo nuevo. */
    public function actualizarCorreo(int $idUsuario, string $correoNuevo): void
    {
        $stmt = $this->db->prepare('UPDATE Usuarios SET Correo = :c, CorreoVerificado = 1 WHERE IdUsuario = :id');
        $stmt->execute([':c' => $correoNuevo, ':id' => $idUsuario]);
    }

    /**
     * ¿La cuenta de Cliente ya se usó (tiene vehículos o compras)? Sirve para no borrar,
     * al registrarse otra persona con el mismo correo, una cuenta sin confirmar que ya tiene datos.
     */
    public function tieneActividad(int $idUsuario): bool
    {
        $stmt = $this->db->prepare(
            'SELECT EXISTS(SELECT 1 FROM Clientes c JOIN Vehiculos v ON v.IdCliente = c.IdCliente WHERE c.IdUsuario = :a)
                 OR EXISTS(SELECT 1 FROM Clientes c JOIN Pedidos p ON p.IdCliente = c.IdCliente WHERE c.IdUsuario = :b)'
        );
        $stmt->execute([':a' => $idUsuario, ':b' => $idUsuario]);
        return (bool) $stmt->fetchColumn();
    }
}
