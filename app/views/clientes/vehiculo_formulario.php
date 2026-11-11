<?php
use App\Core\Csrf;
$csrfToken = Csrf::token();
include __DIR__ . '/../partials/header_cliente.php';
?>

<h2 class="titulo-seccion" style="margin-bottom:16px;">Registrar un vehículo</h2>

<div class="card">
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?ruta=cliente/vehiculos/crear">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Placa</label>
            <input type="text" name="placa" class="form-control" maxlength="7" required>
        </div>

        <div class="form-group">
            <label class="form-label">Marca</label>
            <input type="text" name="marca" class="form-control" required>
        </div>

        <div class="form-group">
            <label class="form-label">Modelo</label>
            <input type="text" name="modelo" class="form-control" required>
        </div>

        <div class="form-group">
            <label class="form-label">Año</label>
            <input type="number" name="anio" class="form-control" min="1980" max="<?= date('Y') + 1 ?>">
        </div>

        <div class="form-acciones" style="justify-content: stretch;">
            <button type="submit" class="btn btn-primary" style="width:100%;">Registrar vehículo</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
