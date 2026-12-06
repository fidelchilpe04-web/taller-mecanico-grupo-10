<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Promociones del catálogo. Las crean/editan Admin y Recepción; los Clientes
 * solo ven las "vigentes": activas, dentro de su rango de fechas y con cupos.
 * La fecha de "hoy" se recibe desde PHP (zona horaria de la app), no de MySQL.
 */
class PromocionRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** Panel del personal: todas, con la vigencia calculada. */
    public function listarTodas(string $hoy): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.Nombre AS NombreCreador, cat.Nombre AS Categoria,
                    (p.Activa = 1 AND :hoy1 BETWEEN p.FechaInicio AND p.FechaFin
                        AND (p.Cupos IS NULL OR p.Cupos > 0)) AS Vigente,
                    (p.FechaFin < :hoy2) AS Vencida
             FROM Promociones p
             LEFT JOIN Usuarios u ON p.IdCreador = u.IdUsuario
             LEFT JOIN Categorias cat ON p.IdCategoria = cat.IdCategoria
             ORDER BY Vigente DESC, p.FechaFin DESC, p.IdPromocion DESC'
        );
        $stmt->execute([':hoy1' => $hoy, ':hoy2' => $hoy]);
        return $stmt->fetchAll();
    }

    /** Catálogo del cliente: solo lo que realmente se puede comprar hoy. */
    public function listarVigentes(string $hoy): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, cat.Nombre AS Categoria FROM Promociones p
             LEFT JOIN Categorias cat ON p.IdCategoria = cat.IdCategoria
             WHERE p.Activa = 1 AND :hoy BETWEEN p.FechaInicio AND p.FechaFin
               AND (p.Cupos IS NULL OR p.Cupos > 0)
             ORDER BY p.FechaFin ASC, p.IdPromocion DESC'
        );
        $stmt->execute([':hoy' => $hoy]);
        return $stmt->fetchAll();
    }

    /** Vigentes entre los ids dados (para pintar el carrito con precios actuales de la BD). */
    public function listarVigentesPorIds(array $ids, string $hoy): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT * FROM Promociones
             WHERE IdPromocion IN ($marcas) AND Activa = 1 AND ? BETWEEN FechaInicio AND FechaFin
               AND (Cupos IS NULL OR Cupos > 0)
             ORDER BY IdPromocion DESC"
        );
        $stmt->execute([...$ids, $hoy]);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Promociones WHERE IdPromocion = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function crear(array $d, int $idCreador): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO Promociones (Titulo, Descripcion, Incluye, Icono, PrecioRegular, PrecioPromo,
                                      FechaInicio, FechaFin, Cupos, Activa, IdCreador, IdCategoria)
             VALUES (:titulo, :descripcion, :incluye, :icono, :regular, :promo,
                     :inicio, :fin, :cupos, :activa, :creador, :categoria)'
        );
        $stmt->execute($this->parametros($d) + [':creador' => $idCreador]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE Promociones
             SET Titulo = :titulo, Descripcion = :descripcion, Incluye = :incluye, Icono = :icono,
                 PrecioRegular = :regular, PrecioPromo = :promo, FechaInicio = :inicio,
                 FechaFin = :fin, Cupos = :cupos, Activa = :activa, IdCategoria = :categoria
             WHERE IdPromocion = :id'
        );
        $stmt->execute($this->parametros($d) + [':id' => $id]);
    }

    public function cambiarEstado(int $id, bool $activa): void
    {
        $stmt = $this->db->prepare('UPDATE Promociones SET Activa = :a WHERE IdPromocion = :id');
        $stmt->execute([':a' => $activa ? 1 : 0, ':id' => $id]);
    }

    /** El historial de compras no se pierde: PedidoDetalles guarda copia del título y precio. */
    public function eliminar(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM Promociones WHERE IdPromocion = :id');
        $stmt->execute([':id' => $id]);
    }

    private function parametros(array $d): array
    {
        return [
            ':titulo'      => $d['Titulo'],
            ':descripcion' => $d['Descripcion'] !== '' ? $d['Descripcion'] : null,
            ':incluye'     => $d['Incluye'] !== '' ? $d['Incluye'] : null,
            ':icono'       => $d['Icono'],
            ':regular'     => $d['PrecioRegular'],
            ':promo'       => $d['PrecioPromo'],
            ':inicio'      => $d['FechaInicio'],
            ':fin'         => $d['FechaFin'],
            ':cupos'       => $d['Cupos'],
            ':activa'      => $d['Activa'] ? 1 : 0,
            ':categoria'   => $d['IdCategoria'] ?? null,
        ];
    }
}
