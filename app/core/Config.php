<?php

namespace App\Core;

/**
 * Lectura de configuración (config/.env + variables de entorno reales).
 * Las variables de entorno tienen prioridad (así funciona en Railway/Docker,
 * donde el archivo .env no existe). Se usa para los datos del correo y la
 * zona horaria; Database.php mantiene su propio lector para las credenciales de BD.
 */
class Config
{
    private static ?array $archivo = null;

    public static function get(string $clave, ?string $porDefecto = null): ?string
    {
        $entorno = getenv($clave);
        if ($entorno !== false && $entorno !== '') {
            return $entorno;
        }

        if (self::$archivo === null) {
            self::$archivo = [];
            $ruta = __DIR__ . '/../../config/.env';
            if (is_file($ruta)) {
                foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                    $linea = trim($linea);
                    if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                        continue;
                    }
                    [$k, $v] = explode('=', $linea, 2);
                    $v = trim($v);
                    // Quita comillas envolventes: MAIL_PASS="abc def"
                    if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[-1] === $v[0]) {
                        $v = substr($v, 1, -1);
                    }
                    self::$archivo[trim($k)] = $v;
                }
            }
        }

        $valor = self::$archivo[$clave] ?? '';
        return $valor !== '' ? $valor : $porDefecto;
    }
}
