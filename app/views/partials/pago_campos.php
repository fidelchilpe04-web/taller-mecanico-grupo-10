<?php
use App\Core\PagoSimulado;
// Campos del pago SIMULADO. Espera: $metodos (lista de métodos), $metodoElegido (opcional).
// Los datos de tarjeta/transferencia se validan en el servidor y NO se guardan.
$metodoElegido = $metodoElegido ?? ($_POST['metodo'] ?? $metodos[0]);
$cuenta = PagoSimulado::CUENTA_TALLER;
?>
<div class="alert-info" style="font-size:.9rem;">
    <strong>Pago simulado:</strong> no se hace ningún cobro real. Puedes escribir <strong>datos de prueba</strong> (inventados);
    el sistema solo revisa que tengan el formato correcto y <strong>no los guarda</strong>.
</div>

<div class="form-group">
    <label class="form-label">Método de pago</label>
    <?php foreach ($metodos as $m): ?>
        <label class="opcion-pago">
            <input type="radio" name="metodo" value="<?= htmlspecialchars($m) ?>" <?= $metodoElegido === $m ? 'checked' : '' ?> required>
            <span><?= htmlspecialchars($m === PagoSimulado::TARJETA ? '💳 Tarjeta de crédito / débito' : ($m === PagoSimulado::TRANSFERENCIA ? '🏦 Transferencia bancaria' : '🏪 Pago en el taller')) ?>
                <small><?= $m === PagoSimulado::TARJETA ? 'Se aprueba al instante.' : ($m === PagoSimulado::TRANSFERENCIA ? 'Transfiere y registra tu comprobante.' : 'Confirmas ahora, imprimes tu orden y pagas al llegar al taller.') ?></small></span>
        </label>
    <?php endforeach; ?>
</div>

<div class="panel-pago" data-metodo="<?= htmlspecialchars(PagoSimulado::TARJETA) ?>">
    <div class="form-group">
        <label class="form-label">Nombre del titular</label>
        <input type="text" name="tarjeta_titular" class="form-control" maxlength="60" autocomplete="off" placeholder="Como aparece en la tarjeta" value="<?= htmlspecialchars((string) ($_POST['tarjeta_titular'] ?? '')) ?>">
    </div>
    <div class="form-group">
        <label class="form-label">Número de tarjeta</label>
        <input type="text" name="tarjeta_numero" id="tarjeta_numero" class="form-control" inputmode="numeric" maxlength="23" autocomplete="off" placeholder="0000 0000 0000 0000">
    </div>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="form-group">
            <label class="form-label">Vence (MM/AA)</label>
            <input type="text" name="tarjeta_vence" id="tarjeta_vence" class="form-control" inputmode="numeric" maxlength="5" autocomplete="off" placeholder="08/29">
        </div>
        <div class="form-group">
            <label class="form-label">CVV</label>
            <input type="password" name="tarjeta_cvv" class="form-control" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="123">
        </div>
    </div>
</div>

<div class="panel-pago" data-metodo="<?= htmlspecialchars(PagoSimulado::TRANSFERENCIA) ?>">
    <div class="caja-cuenta">
        <strong>Datos para la transferencia (ficticios)</strong><br>
        <?= htmlspecialchars($cuenta['Banco']) ?> · <?= htmlspecialchars($cuenta['Tipo']) ?> <strong><?= htmlspecialchars($cuenta['Numero']) ?></strong><br>
        <?= htmlspecialchars($cuenta['Titular']) ?> · RUC <?= htmlspecialchars($cuenta['RUC']) ?>
    </div>
    <div class="form-group">
        <label class="form-label">Banco desde el que transferiste</label>
        <select name="transf_banco" class="form-control">
            <?php foreach (PagoSimulado::BANCOS as $b): ?><option><?= htmlspecialchars($b) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Nombre de quien transfirió</label>
        <input type="text" name="transf_titular" class="form-control" maxlength="60" autocomplete="off" value="<?= htmlspecialchars((string) ($_POST['transf_titular'] ?? '')) ?>">
    </div>
    <div class="form-group">
        <label class="form-label">N.º de comprobante (6 a 12 dígitos)</label>
        <input type="text" name="transf_comprobante" class="form-control" inputmode="numeric" maxlength="12" autocomplete="off" placeholder="Ej: 4821937" value="<?= htmlspecialchars((string) ($_POST['transf_comprobante'] ?? '')) ?>">
    </div>
</div>

<div class="panel-pago" data-metodo="<?= htmlspecialchars(PagoSimulado::TALLER) ?>">
    <div class="alert-info" style="font-size:.9rem;">
        Al confirmar verás tu <strong>orden de pago lista para imprimir</strong>. Llévala al taller para pagar y retirar tu servicio.
        Mientras no pagues puedes <strong>cancelar el pedido</strong> desde «Mis compras».
    </div>
</div>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="metodo"]');
    var paneles = document.querySelectorAll('.panel-pago');
    function actualizar() {
        var elegido = document.querySelector('input[name="metodo"]:checked');
        paneles.forEach(function (p) {
            var activo = elegido && p.getAttribute('data-metodo') === elegido.value;
            p.style.display = activo ? '' : 'none';
            // Los campos de los paneles ocultos no se envían ni se exigen.
            p.querySelectorAll('input, select').forEach(function (c) {
                c.disabled = !activo;
                c.required = activo && c.type !== 'hidden' && c.tagName !== 'SELECT';
            });
        });
    }
    radios.forEach(function (r) { r.addEventListener('change', actualizar); });
    var num = document.getElementById('tarjeta_numero');
    if (num) num.addEventListener('input', function () {
        var d = num.value.replace(/\D/g, '').slice(0, 19);
        num.value = d.replace(/(.{4})/g, '$1 ').trim();
    });
    var ven = document.getElementById('tarjeta_vence');
    if (ven) ven.addEventListener('input', function () {
        var d = ven.value.replace(/\D/g, '').slice(0, 4);
        ven.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });
    actualizar();
})();
</script>
