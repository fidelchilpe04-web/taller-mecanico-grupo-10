<?php

namespace App\Core;

/**
 * Registro de auditoría: quién hizo qué y cuándo (inicios de sesión, bloqueos, anulaciones de
 * ventas, cambios de inventario, etc.). Solo el Admin lo consulta (menú «Auditoría»).
 *
 * Nunca debe romper la operación que se está auditando: si no se puede escribir, se anota
 * en el log del servidor y la aplicación sigue. Tampoco se guardan contraseñas ni datos de pago.
 */
class Auditoria
{
    /** Acciones conocidas (también sirven de filtro en la pantalla). */
    public const ACCIONES = [
        'login_ok', 'login_fallido', 'login_bloqueado', 'logout',
        'registro_cliente', 'registro_bloqueado',
        'password_cambiada', 'correo_cambiado',
        'cliente_creado', 'cliente_editado', 'cliente_desactivado', 'cliente_activado',
        'venta_pagada', 'venta_anulada', 'factura_emitida', 'factura_enviada',
        'compra_recibida', 'ajuste_inventario', 'categoria', 'usuario_creado',
    ];

    public static function registrar(string $accion, string $detalle = '', ?int $idUsuario = null, ?string $correo = null): void
    {
        try {
            if ($idUsuario === null && $correo === null) {
                $u = Auth::usuario();
                $idUsuario = $u['id'] ?? null;
                $correo    = $u['correo'] ?? null;
            }

            $stmt = Database::getConnection()->prepare(
                'INSERT INTO Auditoria (IdUsuario, Correo, Accion, Detalle, Ip) VALUES (:u, :c, :a, :d, :ip)'
            );
            $stmt->execute([
                ':u'  => $idUsuario,
                ':c'  => $correo !== null ? mb_substr($correo, 0, 100) : null,
                ':a'  => mb_substr($accion, 0, 40),
                ':d'  => $detalle !== '' ? mb_substr($detalle, 0, 255) : null,
                ':ip' => self::ip(),
            ]);
        } catch (\Throwable $e) {
            error_log('Auditoría: no se pudo registrar «' . $accion . '»: ' . $e->getMessage());
        }
    }

    /**
     * IP del visitante. Detrás de Railway llega por la cabecera X-Forwarded-For; esa cabecera la
     * puede escribir cualquiera, así que sirve para el registro y para limitar abusos, no como
     * prueba fuerte de identidad.
     */
    public static function ip(): string
    {
        $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($xff !== '') {
            $primera = trim(explode(',', $xff)[0]);
            if (filter_var($primera, FILTER_VALIDATE_IP)) {
                return $primera;
            }
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
