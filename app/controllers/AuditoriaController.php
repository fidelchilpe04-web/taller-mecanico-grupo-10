<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Models\AuditoriaRepository;

/** Consulta del registro de auditoría (solo Admin; la ruta está protegida en public/index.php). */
class AuditoriaController
{
    public function listar(): void
    {
        $fecha = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        $filtros = [
            'accion' => in_array($_GET['accion'] ?? '', Auditoria::ACCIONES, true) ? $_GET['accion'] : '',
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'desde'  => $fecha('desde'),
            'hasta'  => $fecha('hasta'),
        ];
        $registros = (new AuditoriaRepository())->listar($filtros);
        $acciones = Auditoria::ACCIONES;
        require __DIR__ . '/../views/auditoria/listar.php';
    }
}
