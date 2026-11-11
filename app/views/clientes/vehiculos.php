<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Mis vehículos</h2>
    <a href="index.php?ruta=cliente/vehiculos/crear" class="btn btn-primary">+ Registrar vehículo</a>
</div>

<div class="card">
    <?php if (empty($vehiculos)): ?>
        <p style="color:var(--text-muted);">Todavía no has registrado ningún vehículo.</p>
    <?php else: ?>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Placa</th>
                <th>Marca / Modelo</th>
                <th>Año</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vehiculos as $v): ?>
            <tr>
                <td><?= htmlspecialchars($v->getPlaca()) ?></td>
                <td><?= htmlspecialchars($v->getMarca() . ' / ' . $v->getModelo()) ?></td>
                <td><?= htmlspecialchars((string) ($v->getAnio() ?? '—')) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
