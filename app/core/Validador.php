<?php

namespace App\Core;

/** Validaciones de datos compartidas por varios formularios. */
class Validador
{
    /**
     * Cédula ecuatoriana: 10 dígitos, provincia 01–24 (o 30), tercer dígito menor a 6 y
     * dígito verificador por el algoritmo módulo 10.
     */
    public static function cedulaEcuador(string $cedula): bool
    {
        if (!preg_match('/^\d{10}$/', $cedula)) {
            return false;
        }
        $provincia = (int) substr($cedula, 0, 2);
        if (($provincia < 1 || $provincia > 24) && $provincia !== 30) {
            return false;
        }
        if ((int) $cedula[2] >= 6) {
            return false;
        }

        $suma = 0;
        for ($i = 0; $i < 9; $i++) {
            $n = (int) $cedula[$i] * ($i % 2 === 0 ? 2 : 1);
            $suma += $n > 9 ? $n - 9 : $n;
        }
        $verificador = (10 - ($suma % 10)) % 10;
        return $verificador === (int) $cedula[9];
    }

    /** Teléfono ecuatoriano simple: 7 a 10 dígitos (la columna admite 10). */
    public static function telefono(string $t): bool
    {
        return (bool) preg_match('/^\d{7,10}$/', $t);
    }
}
