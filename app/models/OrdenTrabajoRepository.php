<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class OrdenTrabajoRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /**
     * Para cuando un Mecánico inicia sesión: solo sus órdenes asignadas,
     * no todas las del taller.
     */
    public function listarPorMecanico(int $idMecanico): array
    {
        $sql = 'SELECT o.IdOrden, o.FechaIngreso, o.DescripcionFalla, o.CostoEstimado, o.Estado,
                       v.Placa, v.Marca, v.Modelo, v.Dueno,
                       m.Nombre AS NombreMecanico
                FROM OrdenesTrabajo o
                INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
                LEFT JOIN Mecanicos m ON o.IdMecanico = m.IdMecanico
                WHERE o.IdMecanico = :idMecanico
                  AND o.Estado <> :estadoFinal
                ORDER BY o.FechaIngreso DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idMecanico' => $idMecanico, ':estadoFinal' => 'Entregado']);
        return $stmt->fetchAll();
    }

    /**
     * Para el panel del Cliente: solo las órdenes abiertas sobre vehículos
     * que él mismo registró (Vehiculos.IdCliente), sin importar el estado.
     */
    public function listarPorCliente(int $idCliente): array
    {
        $sql = 'SELECT o.IdOrden, o.FechaIngreso, o.DescripcionFalla, o.CostoEstimado, o.Estado,
                       v.Placa, v.Marca, v.Modelo,
                       m.Nombre AS NombreMecanico,
                       (SELECT COALESCE(SUM(d.Cantidad * d.PrecioAplicado), 0)
                          FROM DetallesRepuestosOrden d WHERE d.IdOrden = o.IdOrden) AS TotalRepuestos,
                       (SELECT pd.Concepto FROM PedidoDetalles pd WHERE pd.IdOrden = o.IdOrden LIMIT 1) AS ConceptoPago
                FROM OrdenesTrabajo o
                INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
                LEFT JOIN Mecanicos m ON o.IdMecanico = m.IdMecanico
                WHERE v.IdCliente = :idCliente
                ORDER BY o.FechaIngreso DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idCliente' => $idCliente]);
        return $stmt->fetchAll();
    }

    public function listarActivasConVehiculo(): array
    {
        $sql = 'SELECT o.IdOrden, o.FechaIngreso, o.DescripcionFalla, o.CostoEstimado, o.Estado,
                       v.IdVehiculo, v.Placa, v.Marca, v.Modelo, v.Dueno,
                       m.Nombre AS NombreMecanico
                FROM OrdenesTrabajo o
                INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
                LEFT JOIN Mecanicos m ON o.IdMecanico = m.IdMecanico
                WHERE o.Estado <> :estadoFinal
                ORDER BY o.FechaIngreso DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':estadoFinal' => 'Entregado']);
        return $stmt->fetchAll();
    }

    public function listarTodas(): array
    {
        $stmt = $this->db->query('SELECT * FROM OrdenesTrabajo ORDER BY FechaIngreso DESC');
        return $stmt->fetchAll();
    }

    /**
     * Para exportar a Power BI (tarea de Sistema de Información Avanzada):
     * tabla de "eventos/transacciones" (una fila = una solicitud de
     * servicio). A propósito NO incluye Dueno ni TelefonoDueno (dato
     * personal identificable de Vehiculos) — solo datos del vehículo y
     * de la orden, más el IdCliente como clave para cruzar con el
     * export anonimizado de Clientes (ClienteRepository::listarParaPowerBi).
     */
    public function listarParaExportar(): array
    {
        $sql = 'SELECT o.IdOrden, o.FechaIngreso, o.Estado, o.CostoEstimado,
                       v.Marca, v.Modelo, v.Anio,
                       v.IdCliente,
                       CASE WHEN v.IdCliente IS NULL THEN "Taller" ELSE "Cliente" END AS Origen
                FROM OrdenesTrabajo o
                INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
                ORDER BY o.FechaIngreso';
        return $this->db->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM OrdenesTrabajo WHERE IdOrden = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Orden con los datos del vehículo, para la pantalla de asignación de mecánico. */
    public function buscarConVehiculo(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, v.Placa, v.Marca, v.Modelo, v.Dueno, m.Nombre AS NombreMecanico
             FROM OrdenesTrabajo o
             INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
             LEFT JOIN Mecanicos m ON o.IdMecanico = m.IdMecanico
             WHERE o.IdOrden = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Una orden, solo si el vehículo es de ese cliente (evita ver órdenes ajenas cambiando el id). */
    public function buscarDeCliente(int $idOrden, int $idCliente): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, v.Placa, v.Marca, v.Modelo, m.Nombre AS NombreMecanico
             FROM OrdenesTrabajo o
             INNER JOIN Vehiculos v ON o.IdVehiculo = v.IdVehiculo
             LEFT JOIN Mecanicos m ON o.IdMecanico = m.IdMecanico
             WHERE o.IdOrden = :o AND v.IdCliente = :c'
        );
        $stmt->execute([':o' => $idOrden, ':c' => $idCliente]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Cambia ÚNICAMENTE el mecánico (null = dejar sin asignar). No toca ningún otro campo. */
    public function asignarMecanico(int $idOrden, ?int $idMecanico): bool
    {
        $stmt = $this->db->prepare('UPDATE OrdenesTrabajo SET IdMecanico = :mec WHERE IdOrden = :id');
        return $stmt->execute([':mec' => $idMecanico, ':id' => $idOrden]);
    }

    public function crear(array $datos): int
    {
        $sql = 'INSERT INTO OrdenesTrabajo (FechaIngreso, DescripcionFalla, CostoEstimado, Estado, IdVehiculo, IdMecanico)
                VALUES (:fecha, :descripcion, :costo, :estado, :idVehiculo, :idMecanico)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':fecha' => $datos['FechaIngreso'], ':descripcion' => $datos['DescripcionFalla'],
            ':costo' => $datos['CostoEstimado'] ?? null, ':estado' => $datos['Estado'] ?? 'Ingresado',
            ':idVehiculo' => $datos['IdVehiculo'], ':idMecanico' => $datos['IdMecanico'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(array $datos): bool
    {
        $sql = 'UPDATE OrdenesTrabajo
                SET FechaIngreso = :fecha, DescripcionFalla = :descripcion,
                    CostoEstimado = :costo, Estado = :estado,
                    IdVehiculo = :idVehiculo, IdMecanico = :idMecanico
                WHERE IdOrden = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':fecha' => $datos['FechaIngreso'], ':descripcion' => $datos['DescripcionFalla'],
            ':costo' => $datos['CostoEstimado'] ?? null, ':estado' => $datos['Estado'],
            ':idVehiculo' => $datos['IdVehiculo'], ':idMecanico' => $datos['IdMecanico'] ?? null,
            ':id' => $datos['IdOrden'],
        ]);
    }

    public function actualizarEstado(int $idOrden, string $nuevoEstado): bool
    {
        $stmt = $this->db->prepare('UPDATE OrdenesTrabajo SET Estado = :estado WHERE IdOrden = :id');
        return $stmt->execute([':estado' => $nuevoEstado, ':id' => $idOrden]);
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM OrdenesTrabajo WHERE IdOrden = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function crearConRepuestos(array $datosOrden, array $repuestosUsados): int
    {
        try {
            $this->db->beginTransaction();

            $idOrden = $this->crear($datosOrden);

            $stmtDetalle = $this->db->prepare(
                'INSERT INTO DetallesRepuestosOrden (IdOrden, IdRepuesto, Cantidad, PrecioAplicado)
                 VALUES (:idOrden, :idRepuesto, :cantidad, :precio)'
            );
            $inventario = new InventarioRepository();

            foreach ($repuestosUsados as $r) {
                $stmtDetalle->execute([
                    ':idOrden' => $idOrden, ':idRepuesto' => $r['IdRepuesto'],
                    ':cantidad' => $r['Cantidad'], ':precio' => $r['PrecioAplicado'],
                ]);
                $repuesto = $inventario->bloquearRepuesto((int) $r['IdRepuesto']);
                if (!$repuesto || $repuesto['Stock'] < (int) $r['Cantidad']) {
                    throw new \RuntimeException('Stock insuficiente para el repuesto ID ' . $r['IdRepuesto']);
                }
                $inventario->registrar(
                    (int) $r['IdRepuesto'], 'Consumo', -(int) $r['Cantidad'], 'Usado en la orden #' . $idOrden,
                    \App\Core\Auth::usuario()['id'] ?? null, $idOrden
                );
            }

            $this->db->commit();
            return $idOrden;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}