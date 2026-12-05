<?php

namespace App\Models;

use App\Core\Mailer;

/**
 * Orquesta "generar código + mandarlo por correo". Lo usan el registro, el login
 * (cuenta sin verificar) y la recuperación de contraseña.
 */
class VerificacionService
{
    public const ENVIADO = 'enviado';
    public const ESPERA  = 'espera';   // se pidió otro código demasiado pronto (límite de envíos)
    public const ERROR   = 'error';    // el servidor de correo rechazó el envío

    private UsuarioRepository $usuarios;
    private CodigoVerificacionRepository $codigos;

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
        $this->codigos  = new CodigoVerificacionRepository();
    }

    /**
     * Si el correo NO pertenece a ninguna cuenta devuelve ENVIADO sin hacer nada:
     * así la pantalla de "olvidé mi contraseña" no revela qué correos están registrados.
     */
    public function enviar(string $correo, string $proposito): string
    {
        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if (!$usuario) {
            return self::ENVIADO;
        }

        // Recuperar la contraseña exige un correo ya confirmado. Se responde igual que si todo
        // hubiera ido bien para no revelar qué cuentas existen ni cuáles están sin confirmar.
        if ($proposito === CodigoVerificacionRepository::PROPOSITO_RECUPERAR && empty($usuario['CorreoVerificado'])) {
            return self::ENVIADO;
        }

        $codigo = $this->codigos->emitir($usuario['Correo'], $proposito);
        if ($codigo === null) {
            return self::ESPERA;
        }

        $minutos = CodigoVerificacionRepository::MINUTOS_VIGENCIA;
        $nombre  = htmlspecialchars($usuario['Nombre']);

        if ($proposito === CodigoVerificacionRepository::PROPOSITO_RECUPERAR) {
            $asunto = 'Código para cambiar tu contraseña — Taller Mecánico';
            $frase  = 'Usa este código para cambiar tu contraseña';
        } else {
            $asunto = 'Confirma tu correo — Taller Mecánico';
            $frase  = 'Usa este código para confirmar tu correo electrónico';
        }

        $texto = "Hola {$usuario['Nombre']},\n\n{$frase}:\n\n    {$codigo}\n\n"
               . "Vence en {$minutos} minutos. Si no lo solicitaste tú, ignora este mensaje: nadie podrá entrar a tu cuenta sin este código.\n\n— Taller Mecánico";

        $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#222">'
              . "<h2 style=\"color:#ff6a2b\">⚙️ Taller Mecánico</h2>"
              . "<p>Hola {$nombre},</p><p>{$frase}:</p>"
              . "<p style=\"font-size:34px;letter-spacing:8px;font-weight:700;background:#f4f4f4;padding:14px;text-align:center;border-radius:8px\">{$codigo}</p>"
              . "<p>Vence en <b>{$minutos} minutos</b>.</p>"
              . '<p style="color:#777;font-size:13px">Si no lo solicitaste tú, ignora este mensaje: nadie podrá entrar a tu cuenta sin este código.</p></div>';

        return Mailer::enviar($usuario['Correo'], $asunto, $html, $texto) ? self::ENVIADO : self::ERROR;
    }

    /** Envía el código de "cambiar correo" al correo NUEVO (todavía no pertenece a ninguna cuenta). */
    public function enviarCambioCorreo(array $usuario, string $correoNuevo): string
    {
        $codigo = $this->codigos->emitir($correoNuevo, CodigoVerificacionRepository::PROPOSITO_CAMBIAR_CORREO);
        if ($codigo === null) {
            return self::ESPERA;
        }

        $minutos = CodigoVerificacionRepository::MINUTOS_VIGENCIA;
        $nombre  = htmlspecialchars($usuario['Nombre']);
        $asunto  = 'Confirma tu nuevo correo — Taller Mecánico';
        $frase   = 'Usa este código para confirmar que este será el nuevo correo de tu cuenta';

        $texto = "Hola {$usuario['Nombre']},\n\n{$frase}:\n\n    {$codigo}\n\n"
               . "Vence en {$minutos} minutos. Si no lo solicitaste tú, ignora este mensaje: el correo de la cuenta no cambiará.\n\n— Taller Mecánico";

        $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#222">'
              . '<h2 style="color:#ff6a2b">⚙️ Taller Mecánico</h2>'
              . "<p>Hola {$nombre},</p><p>{$frase}:</p>"
              . "<p style=\"font-size:34px;letter-spacing:8px;font-weight:700;background:#f4f4f4;padding:14px;text-align:center;border-radius:8px\">{$codigo}</p>"
              . "<p>Vence en <b>{$minutos} minutos</b>.</p>"
              . '<p style="color:#777;font-size:13px">Si no lo solicitaste tú, ignora este mensaje: el correo de la cuenta no cambiará.</p></div>';

        return Mailer::enviar($correoNuevo, $asunto, $html, $texto) ? self::ENVIADO : self::ERROR;
    }
}
