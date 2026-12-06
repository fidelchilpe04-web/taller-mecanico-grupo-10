<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Órdenes de compra a proveedores (pedidos de repuestos a un distribuidor).
 *
 *   Pendiente → (llegó la mercadería) → Recibida   |   Pendiente → Cancelada
 *
 * Recibir una orden es lo único que SUBE el stock por compra: en UNA transacción se
 * marca la orden y se crea un movimiento «Compra» por cada línea. Así Recepción puede
 * registrar lo que llegó aunque el Admin no esté.
 */
class OrdenCompraRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    public function listar(?string $estado = null): array
    {
        $sql = 'SELECT o.*, p.Nombre AS Proveedor, u.Nombre AS Creador,
                       (SELECT COUNT(*) FROM OrdenCompraDetalle d WHERE d.IdOrdenCompra = o.IdOrdenCompra) AS Lineas,
                       (SELECT COALESCE(SUM(d.CantidadPedida * d.CostoUnitario), 0) FROM OrdenCompraDetalle d WHERE d.IdOrdenCompra = o.IdOrdenCompra) AS Total
                FROM OrdenesCompra o
                INNER JOIN Proveedores p ON o.IdProveedor = p.IdProveedor
                LEFT JOIN Usuarios u ON o.IdUsuarioCrea = u.IdUsuario'
             . ($estado ? ' WHERE o.Estado = :e' : '') . ' ORDER BY o.IdOrdenCompra DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($estado ? [':e' => $estado] : []);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, p.Nombre AS Proveedor, p.Telefono AS TelefonoProveedor, p.Correo AS CorreoProveedor,
                    uc.Nombre AS Creador, ur.Nombre AS Receptor
             FROM OrdenesCompra o
             INNER JOIN Proveedores p ON o.IdProveedor = p.IdProveedor
             LEFT JOIN Usuarios uc ON o.IdUsuarioCrea = uc.IdUsuario
             LEFT JOIN Usuarios ur ON o.IdUsuarioRecibe = ur.IdUsuario
             WHERE o.IdOrdenCompra = :id'
        );
        $stmt->execute([':id' => $id]);
        $orden = $stmt->fetch();
        if (!$orden) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT d.*, r.NombreRepuesto, (d.CantidadPedida * d.CostoUnitario) AS Subtotal
             FROM OrdenCompraDetalle d INNER JOIN Repuestos r ON d.IdRepuesto = r.IdRepuesto
             WHERE d.IdOrdenCompra = :id ORDER BY d.IdDetalle'
        );
        $stmt->execute([':id' => $id]);
        $orden['Detalles'] = $stmt->fetchAll();
        $orden['Total'] = array_sum(array_map(fn($d) => (float) $d['Subtotal'], $orden['Detalles']));
        return $orden;
    }

    /**
     * @param array<int,array{IdRepuesto:int,Cantidad:int,Costo:float}> $lineas
     * @throws \RuntimeException con mensaje apto para mostrar
     */
    public function crear(int $idProveedor, array $lineas, ?string $observaciones, ?int $idUsuario, string $hoy): int
    {
        $proveedor = (new ProveedorRepository())->buscarPorId($idProveedor);
        if (!$proveedor || (int) $proveedor['Activo'] !== 1) {
            throw new \RuntimeException('Elige un proveedor activo.');
        }

        // Une las líneas repetidas del mismo repuesto y valida cada una.
        $unidas = [];
        foreach ($lineas as $l) {
            $id = (int) $l['IdRepuesto'];
            $cant = (int) $l['Cantidad'];
            $costo = round((float) $l['Costo'], 2);
            if ($id <= 0 && $cant === 0) {
                continue; // fila vacía del formulario
            }
            if ($id <= 0 || $cant < 1 || $cant > 100000 || $costo < 0 || $costo > 1000000) {
                throw new \RuntimeException('Revisa las líneas: elige el repuesto, una cantidad entera positiva y un costo válido.');
            }
            if (isset($unidas[$id])) {
                $unidas[$id]['Cantidad'] += $cant;
                $unidas[$id]['Costo'] = $costo;
            } else {
                $unidas[$id] = ['IdRepuesto' => $id, 'Cantidad' => $cant, 'Costo' => $costo];
            }
        }
        if (!$unidas) {
            throw new \RuntimeException('Agrega al menos un repuesto al pedido.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO OrdenesCompra (IdProveedor, Estado, FechaPedido, IdUsuarioCrea, Observaciones)
                 VALUES (:p, \'Pendiente\', :f, :u, :o)'
            );
            $stmt->execute([':p' => $idProveedor, ':f' => $hoy, ':u' => $idUsuario, ':o' => $observaciones ?: null]);
            $idOrden = (int) $this->db->lastInsertId();

            $existe = $this->db->prepare('SELECT COUNT(*) FROM Repuestos WHERE IdRepuesto = :id');
            $ins = $this->db->prepare(
                'INSERT INTO OrdenCompraDetalle (IdOrdenCompra, IdRepuesto, CantidadPedida, CostoUnitario)
                 VALUES (:o, :r, :c, :k)'
            );
            foreach ($unidas as $l) {
                $existe->execute([':id' => $l['IdRepuesto']]);
                if ((int) $existe->fetchColumn() === 0) {
                    throw new \RuntimeException('Uno de los repuestos elegidos ya no existe.');
                }
                $ins->execute([':o' => $idOrden, ':r' => $l['IdRepuesto'], ':c' => $l['Cantidad'], ':k' => $l['Costo']]);
            }

            $this->db->commit();
            return $idOrden;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Marca la orden como recibida y suma al stock lo que llegó de cada línea.
     * @param array<int,int> $recibido IdDetalle => cantidad que llegó (0 si no llegó)
     * @throws \RuntimeException con mensaje apto para mostrar
     */
    public function recibir(int $idOrden, array $recibido, ?int $idUsuario): void
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('SELECT Estado FROM OrdenesCompra WHERE IdOrdenCompra = :id FOR UPDATE');
            $stmt->execute([':id' => $idOrden]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) {
                throw new \RuntimeException('La orden de compra no existe.');
            }
            if ($estado !== 'Pendiente') {
                throw new \RuntimeException('Esta orden de compra ya está «' . $estado . '».');
            }

            $stmt = $this->db->prepare('SELECT * FROM OrdenCompraDetalle WHERE IdOrdenCompra = :id FOR UPDATE');
            $stmt->execute([':id' => $idOrden]);
            $detalles = $stmt->fetchAll();

            $inventario = new InventarioRepository();
            $upd = $this->db->prepare('UPDATE OrdenCompraDetalle SET CantidadRecibida = :c WHERE IdDetalle = :d');
            $totalRecibido = 0;

            foreach ($detalles as $d) {
                $cant = (int) ($recibido[(int) $d['IdDetalle']] ?? 0);
                if ($cant < 0 || $cant > (int) $d['CantidadPedida']) {
                    throw new \RuntimeException('Lo recibido no puede ser negativo ni mayor a lo pedido.');
                }
                $upd->execute([':c' => $cant, ':d' => $d['IdDetalle']]);
                if ($cant > 0) {
                    $inventario->bloquearRepuesto((int) $d['IdRepuesto']);
                    $inventario->registrar(
                        (int) $d['IdRepuesto'], 'Compra', $cant, 'Recibido de la orden de compra #' . $idOrden,
                        $idUsuario, null, $idOrden
                    );
                    $totalRecibido += $cant;
                }
            }
            if ($totalRecibido === 0) {
                throw new \RuntimeException('No marcaste ninguna unidad como recibida. Si no llegó nada, cancela la orden.');
            }

            $stmt = $this->db->prepare(
                "UPDATE OrdenesCompra SET Estado = 'Recibida', FechaRecepcion = NOW(), IdUsuarioRecibe = :u WHERE IdOrdenCompra = :id"
            );
            $stmt->execute([':u' => $idUsuario, ':id' => $idOrden]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelar(int $idOrden): void
    {
        $stmt = $this->db->prepare("UPDATE OrdenesCompra SET Estado = 'Cancelada' WHERE IdOrdenCompra = :id AND Estado = 'Pendiente'");
        $stmt->execute([':id' => $idOrden]);
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException('Solo se pueden cancelar las órdenes de compra pendientes.');
        }
    }
}
