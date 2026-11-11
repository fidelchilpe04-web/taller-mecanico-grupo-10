<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Clientes registrados (público)</h2>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="index.php?ruta=clientes/exportar-powerbi" class="btn btn-primary">⬇️ CSV anónimo (Power BI)</a>
        <a href="index.php?ruta=clientes/exportar" class="btn btn-secondary">⬇️ CSV completo (uso interno)</a>
    </div>
</div>
<p style="color:var(--text-muted); font-size:.85rem; margin-top:-12px; margin-bottom:16px;">
    El CSV "Power BI" no incluye nombre, correo ni teléfono — solo edad, ciudad, género e ID
    (para cruzar con las solicitudes de servicio). Es el que corresponde entregar en la tarea de SIA.
</p>

<div class="card">
    <?php if (empty($clientes)): ?>
        <p style="color:var(--text-muted);">Todavía no hay clientes registrados.</p>
    <?php else: ?>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Ciudad</th>
                <th>Fecha de nacimiento</th>
                <th>Género</th>
                <th>Registrado el</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clientes as $c): ?>
            <tr>
                <td><?= htmlspecialchars($c['Nombre']) ?></td>
                <td><?= htmlspecialchars($c['Correo']) ?></td>
                <td><?= htmlspecialchars($c['Telefono'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['Ciudad'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['FechaNacimiento'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['Genero'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['CreatedAt']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
