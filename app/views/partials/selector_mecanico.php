<?php
/**
 * Selector de mecánico en TARJETAS (radio buttons con aspecto de tarjeta).
 * Variables que espera:
 *   $mecanicos            -> MecanicoRepository::listarConCarga()
 *   $mecanicoSeleccionado -> IdMecanico actual (int) o 0 / null = sin asignar
 * Envía el campo "idMecanico" (vacío = sin asignar), igual que el <select> anterior.
 */
use App\Models\MecanicoRepository;

$sel = !empty($mecanicoSeleccionado) ? (int) $mecanicoSeleccionado : 0;
?>
<div class="mec-grid">
    <label class="mec-opcion">
        <input type="radio" name="idMecanico" value="" <?= $sel === 0 ? 'checked' : '' ?>>
        <div class="mec-card">
            <div class="mec-nombre">Sin asignar todavía</div>
            <div class="mec-esp">Se podrá asignar más tarde</div>
        </div>
    </label>

    <?php foreach ($mecanicos as $m): ?>
        <?php
        $activas = (int) $m['OrdenesActivas'];
        $estado  = MecanicoRepository::estadoDeCarga($activas);
        ?>
        <label class="mec-opcion">
            <input type="radio" name="idMecanico" value="<?= (int) $m['IdMecanico'] ?>"
                   <?= $sel === (int) $m['IdMecanico'] ? 'checked' : '' ?>>
            <div class="mec-card">
                <div class="mec-nombre"><?= htmlspecialchars($m['Nombre']) ?></div>
                <div class="mec-esp"><?= htmlspecialchars(!empty($m['Especialidad']) ? $m['Especialidad'] : 'Sin especialidad') ?></div>
                <div class="mec-pie">
                    <span class="mec-estado mec-<?= $estado['clase'] ?>">Estado: <?= $estado['texto'] ?></span>
                    <span class="mec-carga"><?= $activas ?> <?= $activas === 1 ? 'orden activa' : 'órdenes activas' ?></span>
                </div>
            </div>
        </label>
    <?php endforeach; ?>
</div>

<?php if (empty($mecanicos)): ?>
    <p style="color: var(--text-muted); font-size: .85rem; margin-top: 8px;">
        Aún no hay mecánicos registrados.
    </p>
<?php endif; ?>
