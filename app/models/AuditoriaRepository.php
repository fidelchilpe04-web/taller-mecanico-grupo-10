<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class AuditoriaRepository
{
    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /** @param array{accion?:string,q?:string,desde?:string,hasta?:string} $f */
    public function listar(array $f, int $limite = 300): array
    {
        $where = [];
        $params = [];
        if (!empty($f['accion'])) {
            $where[] = 'a.Accion = :accion';
            $params[':accion'] = $f['accion'];
        }
        if (!empty($f['q'])) {
            $where[] = '(a.Correo LIKE :q1 OR a.Detalle LIKE :q2 OR a.Ip LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['desde'])) {
            $where[] = 'a.CreatedAt >= :desde';
            $params[':desde'] = $f['desde'] . ' 00:00:00';
        }
        if (!empty($f['hasta'])) {
            $where[] = 'a.CreatedAt <= :hasta';
            $params[':hasta'] = $f['hasta'] . ' 23:59:59';
        }
        $limite = max(1, min(1000, $limite));
        $sql = 'SELECT a.* FROM Auditoria a' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY a.IdAuditoria DESC LIMIT $limite";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
