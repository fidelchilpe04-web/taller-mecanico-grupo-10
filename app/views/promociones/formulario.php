<?php
use App\Core\Csrf;
use App\Controllers\PromocionController;

include __DIR__ . '/../partials/header.php';
$csrfToken = Csrf::token();
$action = $esEditar
    ? 'index.php?ruta=promociones/editar&id=' . (int) $idPromocion
    : 'index.php?ruta=promociones/crear';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion"><?= $esEditar ? 'Editar promoción' : 'Nueva promoción' ?></h2>
</div>

<div class="card" style="max-width: 680px; margin: 0 auto">
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Título</label>
            <input type="text" name="titulo" class="form-control" maxlength="120" required
                   placeholder="Ej: Promo del día: Revisión ABC de tu vehículo"
                   value="<?= htmlspecialchars($promo['Titulo']) ?>">
        </div>

        <div class="form-group">
            <label class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="3" maxlength="1000"
                      placeholder="Texto corto que verá el cliente en el catálogo"><?= htmlspecialchars((string) $promo['Descripcion']) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Qué incluye (un ítem por línea)</label>
            <textarea name="incluye" class="form-control" rows="4"
                      placeholder="Cambio de aceite&#10;Cambio de líquido de frenos"><?= htmlspecialchars((string) $promo['Incluye']) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Categoría</label>
            <select name="idCategoria" class="form-control">
                <option value="">Sin categoría</option>
                <?php foreach (($categorias ?? []) as $c): ?>
                    <option value="<?= (int) $c['IdCategoria'] ?>" <?= (int) ($promo['IdCategoria'] ?? 0) === (int) $c['IdCategoria'] ? 'selected' : '' ?>><?= htmlspecialchars($c['Nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Ícono</label>
            <select name="icono" class="form-control">
                <?php foreach (PromocionController::ICONOS as $ico): ?>
                    <option value="<?= htmlspecialchars($ico) ?>" <?= $promo['Icono'] === $ico ? 'selected' : '' ?>><?= htmlspecialchars($ico) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-fila">
            <div class="form-group">
                <label class="form-label">Precio regular ($)</label>
                <input type="number" name="precioRegular" class="form-control" step="0.01" min="0.01" required
                       value="<?= htmlspecialchars((string) $promo['PrecioRegular']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Precio promocional ($)</label>
                <input type="number" name="precioPromo" class="form-control" step="0.01" min="0" required
                       value="<?= htmlspecialchars((string) $promo['PrecioPromo']) ?>">
            </div>
        </div>

        <div class="form-fila">
            <div class="form-group">
                <label class="form-label">Válida desde</label>
                <input type="date" name="fechaInicio" class="form-control" required
                       value="<?= htmlspecialchars($promo['FechaInicio']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Válida hasta (inclusive)</label>
                <input type="date" name="fechaFin" class="form-control" required
                       value="<?= htmlspecialchars($promo['FechaFin']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Cupos disponibles (vacío = ilimitados)</label>
            <input type="number" name="cupos" class="form-control" min="0" step="1" placeholder="Ej: 10"
                   value="<?= htmlspecialchars((string) $promo['Cupos']) ?>">
        </div>

        <div class="form-group">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                <input type="checkbox" name="activa" value="1" <?= !empty($promo['Activa']) ? 'checked' : '' ?>>
                Publicada (visible en el catálogo mientras esté vigente)
            </label>
        </div>

        <div class="form-acciones">
            <a href="index.php?ruta=promociones" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary"><?= $esEditar ? 'Guardar cambios' : 'Publicar promoción' ?></button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
