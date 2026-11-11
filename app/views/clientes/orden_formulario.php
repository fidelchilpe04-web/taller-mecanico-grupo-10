<?php
use App\Core\Csrf;
$csrfToken = Csrf::token();
include __DIR__ . '/../partials/header_cliente.php';
?>

<h2 class="titulo-seccion" style="margin-bottom:16px;">Solicitar un servicio</h2>

<div class="card">
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($vehiculos)): ?>
        <p style="color:var(--text-muted);">
            Primero necesitas registrar un vehículo antes de poder solicitar un servicio.
        </p>
        <a href="index.php?ruta=cliente/vehiculos/crear" class="btn btn-primary">+ Registrar un vehículo</a>
    <?php else: ?>
    <form method="POST" action="index.php?ruta=cliente/ordenes/crear">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Vehículo</label>
            <select name="idVehiculo" class="form-control" required>
                <?php foreach ($vehiculos as $v): ?>
                    <option value="<?= $v->getIdVehiculo() ?>">
                        <?= htmlspecialchars($v->getPlaca() . ' — ' . $v->getMarca() . ' ' . $v->getModelo()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">¿Qué le pasa al vehículo?</label>
            <textarea name="descripcionFalla" class="form-control" rows="4" required
                      placeholder="Ej: ruido al frenar, cambio de aceite, revisión general..."></textarea>
        </div>

        <div class="form-acciones" style="justify-content: stretch;">
            <button type="submit" class="btn btn-primary" style="width:100%;">Enviar solicitud</button>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
