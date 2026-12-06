<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Carrito del Cliente guardado en la base de datos (tabla CarritoItems): sobrevive al cierre de
 * sesión y a cambiar de dispositivo. Guarda SOLO ids de promociones; los precios y la vigencia
 * se leen siempre de la tabla Promociones.
 */
class CarritoRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** @return int[] */
    public function ids(int $idCliente): array
    {
        $stmt = $this->db->prepare('SELECT IdPromocion FROM CarritoItems WHERE IdCliente = :c ORDER BY CreatedAt, IdPromocion');
        $stmt->execute([':c' => $idCliente]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return bool true si se agregó, false si ya estaba */
    public function agregar(int $idCliente, int $idPromocion): bool
    {
        $stmt = $this->db->prepare('INSERT IGNORE INTO CarritoItems (IdCliente, IdPromocion) VALUES (:c, :p)');
        $stmt->execute([':c' => $idCliente, ':p' => $idPromocion]);
        return $stmt->rowCount() > 0;
    }

    public function quitar(int $idCliente, int $idPromocion): void
    {
        $stmt = $this->db->prepare('DELETE FROM CarritoItems WHERE IdCliente = :c AND IdPromocion = :p');
        $stmt->execute([':c' => $idCliente, ':p' => $idPromocion]);
    }

    public function vaciar(int $idCliente): void
    {
        $stmt = $this->db->prepare('DELETE FROM CarritoItems WHERE IdCliente = :c');
        $stmt->execute([':c' => $idCliente]);
    }

    /** Deja en el carrito solo las promociones indicadas (las demás ya no están vigentes). */
    public function conservarSolo(int $idCliente, array $idsVigentes): void
    {
        $idsVigentes = array_values(array_map('intval', $idsVigentes));
        if (!$idsVigentes) {
            $this->vaciar($idCliente);
            return;
        }
        $marcas = implode(',', array_fill(0, count($idsVigentes), '?'));
        $stmt = $this->db->prepare("DELETE FROM CarritoItems WHERE IdCliente = ? AND IdPromocion NOT IN ($marcas)");
        $stmt->execute([$idCliente, ...$idsVigentes]);
    }

    /** Cantidad de artículos del carrito de un usuario (para el globito del menú). */
    public function contarPorUsuario(int $idUsuario): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM CarritoItems ci INNER JOIN Clientes c ON ci.IdCliente = c.IdCliente WHERE c.IdUsuario = :u'
        );
        $stmt->execute([':u' => $idUsuario]);
        return (int) $stmt->fetchColumn();
    }
}
