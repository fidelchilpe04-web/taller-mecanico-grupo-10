<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Mis solicitudes de servicio</h2>
    <a href="index.php?ruta=cliente/ordenes/crear" class="btn btn-primary">+ Solicitar servicio</a>
</div>

<div class="card">
    <?php if (empty($ordenes)): ?>
        <p style="color:var(--text-muted);">Todavía no has hecho ninguna solicitud.</p>
    <?php else: ?>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Vehículo</th>
                <th>Motivo</th>
                <th>Mecánico</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ordenes as $o): ?>
            <tr>
                <td><?= htmlspecialchars($o['FechaIngreso']) ?></td>
                <td><?= htmlspecialchars($o['Placa'] . ' — ' . $o['Marca'] . ' ' . $o['Modelo']) ?></td>
                <td><?= htmlspecialchars($o['DescripcionFalla']) ?></td>
                <td><?= htmlspecialchars($o['NombreMecanico'] ?? 'Sin asignar') ?></td>
                <td><?= htmlspecialchars($o['Estado']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
