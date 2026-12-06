<?php

namespace App\Core;

/**
 * Ayudas para exportar CSV: cabeceras de descarga, BOM UTF-8 (para que Excel muestre bien las tildes)
 * y protección contra «inyección de fórmulas»: una celda que empiece con = + - @ se escribe con un
 * apóstrofo delante para que Excel no la ejecute como fórmula.
 */
class Csv
{
    /** @var resource|null */
    private static $salida = null;

    public static function cabeceras(string $archivo): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        self::$salida = fopen('php://output', 'w');
        fwrite(self::$salida, "\xEF\xBB\xBF");
    }

    public static function escribir(array $fila): void
    {
        $limpia = array_map(function ($v) {
            if (is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric($v)) {
                return "'" . $v;
            }
            return $v;
        }, $fila);
        fputcsv(self::$salida, $limpia);
    }
}
