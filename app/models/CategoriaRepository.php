<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Categorías compartidas por Repuestos y Promociones.
 * «Ambito» dice dónde se puede usar: 'Repuestos', 'Promociones' o 'Ambos'.
 * Una categoría en uso no se borra a ciegas: al eliminarla, los repuestos/promociones quedan «sin categoría».
 */
class CategoriaRepository
{
    public const AMBITOS = ['Ambos', 'Repuestos', 'Promociones'];

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** @param string|null $ambito 'Repuestos' | 'Promociones' para los selectores de cada formulario */
    public function listar(?string $ambito = null, bool $soloActivas = false): array
    {
        $where = [];
        $params = [];
        if ($ambito !== null) {
            $where[] = "(c.Ambito = :ambito OR c.Ambito = 'Ambos')";
            $params[':ambito'] = $ambito;
        }
        if ($soloActivas) {
            $where[] = 'c.Activa = 1';
        }
        $sql = 'SELECT c.*,
                       (SELECT COUNT(*) FROM Repuestos r WHERE r.IdCategoria = c.IdCategoria)    AS UsosRepuestos,
                       (SELECT COUNT(*) FROM Promociones p WHERE p.IdCategoria = c.IdCategoria)  AS UsosPromociones
                FROM Categorias c'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY c.Nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM Categorias WHERE IdCategoria = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function nombreExiste(string $nombre, ?int $exceptoId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM Categorias WHERE Nombre = :n AND IdCategoria <> :id');
        $stmt->execute([':n' => $nombre, ':id' => $exceptoId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function crear(string $nombre, string $ambito): int
    {
        $stmt = $this->db->prepare('INSERT INTO Categorias (Nombre, Ambito) VALUES (:n, :a)');
        $stmt->execute([':n' => $nombre, ':a' => $ambito]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $ambito): void
    {
        $stmt = $this->db->prepare('UPDATE Categorias SET Nombre = :n, Ambito = :a WHERE IdCategoria = :id');
        $stmt->execute([':n' => $nombre, ':a' => $ambito, ':id' => $id]);
    }

    public function cambiarEstado(int $id, bool $activa): void
    {
        $stmt = $this->db->prepare('UPDATE Categorias SET Activa = :a WHERE IdCategoria = :id');
        $stmt->execute([':a' => $activa ? 1 : 0, ':id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM Categorias WHERE IdCategoria = :id');
        $stmt->execute([':id' => $id]);
    }

    /** ¿Existe y se puede usar en ese ámbito? (valida lo que llega del formulario) */
    public function usable(?int $id, string $ambito): ?int
    {
        if (!$id) {
            return null;
        }
        $c = $this->buscarPorId($id);
        if (!$c || (int) $c['Activa'] !== 1 || !in_array($c['Ambito'], ['Ambos', $ambito], true)) {
            return null;
        }
        return (int) $c['IdCategoria'];
    }
}
