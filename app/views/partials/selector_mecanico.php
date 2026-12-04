<?php
/**
 * Selector de mecánico (radio buttons con aspecto de tarjeta o de fila).
 * Variables que espera:
 *   $mecanicos            -> MecanicoRepository::listarConCarga()
 *   $mecanicoSeleccionado -> IdMecanico actual (int) o 0 / null = sin asignar
 *   $selectorCompacto     -> (opcional) true = una fila por mecánico (formulario de nueva
 *                            orden, para que no se estire); false/omitido = tarjetas
 *                            (pantalla de asignar). Ambas versiones tienen altura máxima con scroll.
 * Envía el campo "idMecanico" (vacío = sin asignar), igual que el <select> original.
 */
use App\Models\MecanicoRepository;

$sel = !empty($mecanicoSeleccionado) ? (int) $mecanicoSeleccionado : 0;
$compacto = !empty($selectorCompacto);
?>
<div class="<?= $compacto ? 'mec-lista' : 'mec-grid' ?>">
    <label class="mec-opcion">
        <input type="radio" name="idMecanico" value="" <?= $sel === 0 ? 'checked' : '' ?>>
        <?php if ($compacto): ?>
            <div class="mec-fila">
                <span class="mec-punto"></span>
                <span class="mec-nombre">Sin asignar todavía</span>
                <span class="mec-esp">Se podrá asignar más tarde</span>
            </div>
        <?php else: ?>
            <div class="mec-card">
                <div class="mec-nombre">Sin asignar todavía</div>
                <div class="mec-esp">Se podrá asignar más tarde</div>
            </div>
        <?php endif; ?>
    </label>

    <?php foreach ($mecanicos as $m): ?>
        <?php
        $activas   = (int) $m['OrdenesActivas'];
        $estado    = MecanicoRepository::estadoDeCarga($activas);
        $textoCarga = $activas . ' ' . ($activas === 1 ? 'orden activa' : 'órdenes activas');
        $esp       = !empty($m['Especialidad']) ? $m['Especialidad'] : 'Sin especialidad';
        ?>
        <label class="mec-opcion">
            <input type="radio" name="idMecanico" value="<?= (int) $m['IdMecanico'] ?>"
                   <?= $sel === (int) $m['IdMecanico'] ? 'checked' : '' ?>>
            <?php if ($compacto): ?>
                <div class="mec-fila">
                    <span class="mec-punto"></span>
                    <span class="mec-nombre"><?= htmlspecialchars($m['Nombre']) ?></span>
                    <span class="mec-esp"><?= htmlspecialchars($esp) ?></span>
                    <span class="mec-estado mec-<?= $estado['clase'] ?>">Estado: <?= $estado['texto'] ?></span>
                    <span class="mec-carga"><?= $textoCarga ?></span>
                </div>
            <?php else: ?>
                <div class="mec-card">
                    <div class="mec-nombre"><?= htmlspecialchars($m['Nombre']) ?></div>
                    <div class="mec-esp"><?= htmlspecialchars($esp) ?></div>
                    <div class="mec-pie">
                        <span class="mec-estado mec-<?= $estado['clase'] ?>">Estado: <?= $estado['texto'] ?></span>
                        <span class="mec-carga"><?= $textoCarga ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </label>
    <?php endforeach; ?>
</div>

<?php if (empty($mecanicos)): ?>
    <p style="color: var(--text-muted); font-size: .85rem; margin-top: 8px;">
        Aún no hay mecánicos registrados.
    </p>
<?php endif; ?>
