<?php

namespace App\Core;

/**
 * Validación del PAGO SIMULADO. Aquí se revisa solo que los datos tengan el FORMATO
 * correcto (como haría un formulario de pago real), pero:
 *
 *   - NO se comprueba que la tarjeta o la transferencia sean reales (se usan datos falsos);
 *   - NO se guarda ni se registra en ningún log el número de tarjeta, el vencimiento ni el CVV:
 *     se validan en memoria y se descartan. De una transferencia solo se guarda el n.º de
 *     comprobante (un dato inventado) para mostrarlo en el recibo.
 */
class PagoSimulado
{
    public const TARJETA       = 'Tarjeta (simulado)';
    public const TRANSFERENCIA = 'Transferencia (simulado)';
    public const TALLER        = 'Pago en el taller';

    public const BANCOS = ['Banco Pichincha', 'Banco del Pacífico', 'Banco de Guayaquil', 'Produbanco', 'Banco Bolivariano', 'Otro banco'];

    /** Datos (ficticios) de la cuenta del taller que se muestran al elegir transferencia. */
    public const CUENTA_TALLER = [
        'Banco'   => 'Banco Pichincha',
        'Tipo'    => 'Cuenta corriente',
        'Numero'  => '2100123456',
        'Titular' => 'Taller Mecánico Grupo 10',
        'RUC'     => '0999999999001',
    ];

    /**
     * Revisa los datos del formulario de pago según el método elegido.
     * @return array{0:?string,1:?string} [mensaje de error o null, n.º de comprobante o null]
     */
    public static function validar(string $metodo, array $post, ?\DateTimeImmutable $hoy = null): array
    {
        $hoy ??= new \DateTimeImmutable('now');

        if ($metodo === self::TALLER) {
            return [null, null];
        }

        if ($metodo === self::TARJETA) {
            $titular = trim((string) ($post['tarjeta_titular'] ?? ''));
            $numero  = preg_replace('/[\s-]/', '', (string) ($post['tarjeta_numero'] ?? ''));
            $vence   = trim((string) ($post['tarjeta_vence'] ?? ''));
            $cvv     = trim((string) ($post['tarjeta_cvv'] ?? ''));

            if (!preg_match('/^[\p{L}][\p{L} .\'-]{2,59}$/u', $titular)) {
                return ['Escribe el nombre del titular tal como aparece en la tarjeta (solo letras).', null];
            }
            if (!preg_match('/^\d{13,19}$/', $numero)) {
                return ['El número de tarjeta debe tener entre 13 y 19 dígitos.', null];
            }
            if (!preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', $vence, $m)) {
                return ['La fecha de vencimiento debe tener el formato MM/AA (por ejemplo 08/29).', null];
            }
            // La tarjeta vale hasta el último día del mes de vencimiento.
            $finMes = new \DateTimeImmutable('20' . $m[2] . '-' . $m[1] . '-01');
            $finMes = $finMes->modify('last day of this month')->setTime(23, 59, 59);
            if ($finMes < $hoy) {
                return ['La tarjeta está vencida. Usa una fecha de vencimiento futura.', null];
            }
            if ($finMes > $hoy->modify('+15 years')) {
                return ['La fecha de vencimiento no es válida.', null];
            }
            if (!preg_match('/^\d{3,4}$/', $cvv)) {
                return ['El código de seguridad (CVV) debe tener 3 o 4 dígitos.', null];
            }
            return [null, null];
        }

        if ($metodo === self::TRANSFERENCIA) {
            $banco = (string) ($post['transf_banco'] ?? '');
            $comprobante = preg_replace('/\s+/', '', (string) ($post['transf_comprobante'] ?? ''));
            $titular = trim((string) ($post['transf_titular'] ?? ''));

            if (!in_array($banco, self::BANCOS, true)) {
                return ['Elige el banco desde el que hiciste la transferencia.', null];
            }
            if (!preg_match('/^[\p{L}][\p{L} .\'-]{2,59}$/u', $titular)) {
                return ['Escribe el nombre de quien hizo la transferencia (solo letras).', null];
            }
            if (!preg_match('/^\d{6,12}$/', $comprobante)) {
                return ['El número de comprobante debe tener entre 6 y 12 dígitos.', null];
            }
            return [null, $comprobante];
        }

        return ['Elige un método de pago.', null];
    }
}
