<?php
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php';
$csrfToken = Csrf::token();
$mecanicoSeleccionado = !empty($orden['IdMecanico']) ? (int) $orden['IdMecanico'] : 0;
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Asignar mecánico · Orden #<?= (int) $orden['IdOrden'] ?></h2>
</div>

<div class="card" style="max-width: 720px; margin: 0 auto;">
    <!-- Resumen SOLO de lectura: desde aquí únicamente se cambia el mecánico -->
    <div style="display:flex; gap:28px; flex-wrap:wrap; margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid var(--border);">
        <div>
            <div style="color:var(--text-muted); font-size:.8rem;">Vehículo</div>
            <strong><?= htmlspecialchars($orden['Marca'] . ' ' . $orden['Modelo']) ?></strong>
            <span style="color:var(--accent); font-weight:700;"><?= htmlspecialchars($orden['Placa']) ?></span>
        </div>
        <div>
            <div style="color:var(--text-muted); font-size:.8rem;">Estado del trabajo</div>
            <?= htmlspecialchars($orden['Estado']) ?>
        </div>
        <div>
            <div style="color:var(--text-muted); font-size:.8rem;">Mecánico actual</div>
            <?= htmlspecialchars($orden['NombreMecanico'] ?? 'Sin asignar') ?>
        </div>
    </div>
    <div style="margin-bottom:20px;">
        <div style="color:var(--text-muted); font-size:.8rem;">Falla / trabajo a realizar</div>
        <div style="font-size:.9rem;"><?= nl2br(htmlspecialchars($orden['DescripcionFalla'])) ?></div>
    </div>

    <form method="POST" action="index.php?ruta=ordenes/asignar&id=<?= (int) $orden['IdOrden'] ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Elige el mecánico responsable</label>
            <?php include __DIR__ . '/../partials/selector_mecanico.php'; ?>
        </div>

        <div class="form-acciones">
            <a href="index.php?ruta=ordenes" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar asignación</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
