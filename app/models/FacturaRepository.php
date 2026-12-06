<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Facturas de los pedidos pagados. Los precios del taller YA incluyen IVA (15 %), así que la
 * factura desglosa: Subtotal = Total / 1.15  e  IVA = Total − Subtotal.
 * Se emite una sola vez por pedido (IdPedido es único) y guarda copia de los datos del cliente.
 * Es un documento de práctica académica: no es un comprobante electrónico autorizado por el SRI.
 */
class FacturaRepository
{
    public const IVA = 15.00;

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** Desglose de un total con IVA incluido. @return array{0:float,1:float} [subtotal, iva] */
    public static function desglosar(float $total): array
    {
        $subtotal = round($total / (1 + self::IVA / 100), 2);
        return [$subtotal, round($total - $subtotal, 2)];
    }

    /** Emite la factura del pedido si está pagado y aún no tiene. Devuelve la factura (nueva o existente). */
    public function emitir(int $idPedido): ?array
    {
        $existente = $this->buscarPorPedido($idPedido);
        if ($existente) {
            return $existente;
        }

        $stmt = $this->db->prepare(
            'SELECT p.IdPedido, p.Total, p.Estado, p.FechaPago, u.Nombre, u.Correo, c.Apellido, c.Cedula, c.Telefono
             FROM Pedidos p
             INNER JOIN Clientes c ON p.IdCliente = c.IdCliente
             INNER JOIN Usuarios u ON c.IdUsuario = u.IdUsuario
             WHERE p.IdPedido = :id'
        );
        $stmt->execute([':id' => $idPedido]);
        $p = $stmt->fetch();
        if (!$p || $p['Estado'] !== 'Pagado (simulado)') {
            return null;
        }

        [$subtotal, $iva] = self::desglosar((float) $p['Total']);

        try {
            $ins = $this->db->prepare(
                'INSERT INTO Facturas (Numero, IdPedido, FechaEmision, ClienteNombre, ClienteCedula, ClienteCorreo,
                                       ClienteTelefono, PorcentajeIva, Subtotal, Iva, Total)
                 VALUES (:num, :ped, :fecha, :nombre, :ced, :correo, :tel, :pct, :sub, :iva, :total)'
            );
            $ins->execute([
                ':num'    => 'TMP-' . bin2hex(random_bytes(6)),
                ':ped'    => $idPedido,
                ':fecha'  => $p['FechaPago'] ?: date('Y-m-d H:i:s'),
                ':nombre' => trim($p['Nombre'] . ' ' . ($p['Apellido'] ?? '')),
                ':ced'    => $p['Cedula'],
                ':correo' => $p['Correo'],
                ':tel'    => $p['Telefono'],
                ':pct'    => self::IVA,
                ':sub'    => $subtotal,
                ':iva'    => $iva,
                ':total'  => number_format((float) $p['Total'], 2, '.', ''),
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->prepare('UPDATE Facturas SET Numero = :n WHERE IdFactura = :id')
                     ->execute([':n' => sprintf('001-001-%09d', $id), ':id' => $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {           // otra petición la emitió al mismo tiempo
                return $this->buscarPorPedido($idPedido);
            }
            throw $e;
        }

        return $this->buscarPorPedido($idPedido);
    }

    public function buscarPorPedido(int $idPedido): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Facturas WHERE IdPedido = :p');
        $stmt->execute([':p' => $idPedido]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function marcarEnviada(int $idFactura): void
    {
        $this->db->prepare('UPDATE Facturas SET EnviadaEn = :f WHERE IdFactura = :id')
                 ->execute([':f' => date('Y-m-d H:i:s'), ':id' => $idFactura]);
    }
}
