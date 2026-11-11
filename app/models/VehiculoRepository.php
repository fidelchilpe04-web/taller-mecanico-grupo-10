<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class VehiculoRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    public function listarTodos(): array
    {
        $stmt = $this->db->query('SELECT * FROM Vehiculos ORDER BY Marca, Modelo');
        return array_map(fn(array $row) => Vehiculo::fromArray($row), $stmt->fetchAll());
    }

    public function buscarPorId(int $id): ?Vehiculo
    {
        $stmt = $this->db->prepare('SELECT * FROM Vehiculos WHERE IdVehiculo = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Vehiculo::fromArray($row) : null;
    }

    public function buscarPorPlaca(string $placa): ?Vehiculo
    {
        $stmt = $this->db->prepare('SELECT * FROM Vehiculos WHERE Placa = :placa');
        $stmt->execute([':placa' => strtoupper(trim($placa))]);
        $row = $stmt->fetch();
        return $row ? Vehiculo::fromArray($row) : null;
    }

    /** Vehículos registrados por un Cliente desde su propio panel (autoservicio). */
    public function listarPorCliente(int $idCliente): array
    {
        $stmt = $this->db->prepare('SELECT * FROM Vehiculos WHERE IdCliente = :idCliente ORDER BY Marca, Modelo');
        $stmt->execute([':idCliente' => $idCliente]);
        return array_map(fn(array $row) => Vehiculo::fromArray($row), $stmt->fetchAll());
    }

    public function crear(Vehiculo $v): int
    {
        $sql = 'INSERT INTO Vehiculos (Placa, Marca, Modelo, Anio, Dueno, TelefonoDueno, IdCliente)
                VALUES (:placa, :marca, :modelo, :anio, :dueno, :telefono, :idCliente)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':placa' => $v->getPlaca(), ':marca' => $v->getMarca(),
            ':modelo' => $v->getModelo(), ':anio' => $v->getAnio(),
            ':dueno' => $v->getDueno(), ':telefono' => $v->getTelefonoDueno(),
            ':idCliente' => $v->getIdCliente(),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(Vehiculo $v): bool
    {
        $sql = 'UPDATE Vehiculos
                SET Placa = :placa, Marca = :marca, Modelo = :modelo,
                    Anio = :anio, Dueno = :dueno, TelefonoDueno = :telefono
                WHERE IdVehiculo = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':placa' => $v->getPlaca(), ':marca' => $v->getMarca(),
            ':modelo' => $v->getModelo(), ':anio' => $v->getAnio(),
            ':dueno' => $v->getDueno(), ':telefono' => $v->getTelefonoDueno(),
            ':id' => $v->getIdVehiculo(),
        ]);
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM Vehiculos WHERE IdVehiculo = :id');
        return $stmt->execute([':id' => $id]);
    }
}