<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Códigos de 6 dígitos enviados por correo, para dos propósitos:
 *   - 'verificar_correo'    (confirmar el correo al registrarse)
 *   - 'recuperar_password'  (cambiar la contraseña olvidada)
 *
 * Seguridad:
 *   - El código se guarda HASHEADO (password_hash), nunca en claro.
 *   - Caduca a los 10 minutos y se bloquea tras 5 intentos fallidos.
 *   - Solo el último código emitido es válido (al emitir uno nuevo, los anteriores se anulan).
 *   - Límite de envíos: 1 cada 60 s por correo+propósito y máximo 5 por hora.
 *   - Todas las comparaciones de tiempo usan NOW() de MySQL (sin desfases de zona horaria con PHP).
 */
class CodigoVerificacionRepository
{
    public const PROPOSITO_VERIFICAR = 'verificar_correo';
    public const PROPOSITO_RECUPERAR = 'recuperar_password';
    public const PROPOSITO_CAMBIAR_CORREO = 'cambiar_correo';   // el código se envía al correo NUEVO
    public const MINUTOS_VIGENCIA    = 10;
    public const MAX_INTENTOS        = 5;
    public const SEGUNDOS_ENTRE_ENVIOS = 60;
    public const MAX_ENVIOS_POR_HORA = 5;

    public const OK       = 'ok';
    public const INVALIDO = 'invalido';   // código incorrecto (aún quedan intentos)
    public const AGOTADO  = 'agotado';    // no hay código vigente, expiró o se acabaron los intentos

    private PDO $db;

    public function __construct() { $this->db = Database::getConnection(); }

    /**
     * Genera y guarda un código nuevo. Devuelve el código EN CLARO (para enviarlo
     * por correo) o null si se superó el límite de envíos.
     */
    public function emitir(string $correo, string $proposito): ?string
    {
        if ($this->segundosParaReenviar($correo, $proposito) > 0 || $this->enviosUltimaHora($correo, $proposito) >= self::MAX_ENVIOS_POR_HORA) {
            return null;
        }

        // Limpieza oportunista de códigos viejos.
        $this->db->exec('DELETE FROM CodigosVerificacion WHERE CreatedAt < (NOW() - INTERVAL 1 DAY)');

        // Anula los anteriores: solo el último código sirve.
        $stmt = $this->db->prepare('UPDATE CodigosVerificacion SET Usado = 1 WHERE Correo = :c AND Proposito = :p AND Usado = 0');
        $stmt->execute([':c' => $correo, ':p' => $proposito]);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $stmt = $this->db->prepare(
            'INSERT INTO CodigosVerificacion (Correo, Proposito, CodigoHash, ExpiraEn)
             VALUES (:c, :p, :h, NOW() + INTERVAL ' . self::MINUTOS_VIGENCIA . ' MINUTE)'
        );
        $stmt->execute([':c' => $correo, ':p' => $proposito, ':h' => password_hash($codigo, PASSWORD_DEFAULT)]);

        return $codigo;
    }

    /** Comprueba el código ingresado. Si es correcto lo consume (no se puede reutilizar). */
    public function validar(string $correo, string $proposito, string $codigoIngresado): string
    {
        $stmt = $this->db->prepare(
            'SELECT IdCodigo, CodigoHash, Intentos FROM CodigosVerificacion
             WHERE Correo = :c AND Proposito = :p AND Usado = 0 AND ExpiraEn > NOW()
             ORDER BY IdCodigo DESC LIMIT 1'
        );
        $stmt->execute([':c' => $correo, ':p' => $proposito]);
        $fila = $stmt->fetch();

        if (!$fila || (int) $fila['Intentos'] >= self::MAX_INTENTOS) {
            return self::AGOTADO;
        }

        if (preg_match('/^\d{6}$/', $codigoIngresado) && password_verify($codigoIngresado, $fila['CodigoHash'])) {
            // UPDATE condicional: si dos peticiones llegan a la vez, solo una consume el código.
            $upd = $this->db->prepare('UPDATE CodigosVerificacion SET Usado = 1 WHERE IdCodigo = :id AND Usado = 0');
            $upd->execute([':id' => $fila['IdCodigo']]);
            return $upd->rowCount() === 1 ? self::OK : self::AGOTADO;
        }

        $upd = $this->db->prepare('UPDATE CodigosVerificacion SET Intentos = Intentos + 1 WHERE IdCodigo = :id');
        $upd->execute([':id' => $fila['IdCodigo']]);

        return ((int) $fila['Intentos'] + 1) >= self::MAX_INTENTOS ? self::AGOTADO : self::INVALIDO;
    }

    /** Segundos que faltan para poder pedir otro código (0 = ya se puede). */
    public function segundosParaReenviar(string $correo, string $proposito): int
    {
        $stmt = $this->db->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(CreatedAt), NOW()) AS t
             FROM CodigosVerificacion WHERE Correo = :c AND Proposito = :p'
        );
        $stmt->execute([':c' => $correo, ':p' => $proposito]);
        $t = $stmt->fetchColumn();

        if ($t === null || $t === false) {
            return 0;
        }
        return max(0, self::SEGUNDOS_ENTRE_ENVIOS - (int) $t);
    }

    private function enviosUltimaHora(string $correo, string $proposito): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM CodigosVerificacion
             WHERE Correo = :c AND Proposito = :p AND CreatedAt > (NOW() - INTERVAL 1 HOUR)'
        );
        $stmt->execute([':c' => $correo, ':p' => $proposito]);
        return (int) $stmt->fetchColumn();
    }
}
