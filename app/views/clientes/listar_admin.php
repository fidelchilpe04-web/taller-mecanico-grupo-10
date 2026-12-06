<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Clientes</h2>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="index.php?ruta=clientes/crear" class="btn btn-primary">+ Nuevo cliente</a>
        <?php if ($esAdmin): ?>
            <a href="index.php?ruta=clientes/exportar-powerbi" class="btn btn-secondary">⬇️ CSV anónimo (Power BI)</a>
            <a href="index.php?ruta=clientes/exportar" class="btn btn-secondary">⬇️ CSV completo</a>
        <?php endif; ?>
    </div>
</div>

<form method="GET" action="index.php" class="card filtros-barra">
    <input type="hidden" name="ruta" value="clientes">
    <input type="search" name="q" class="form-control" placeholder="Buscar por nombre, apellido, cédula, correo o teléfono…" value="<?= htmlspecialchars($q) ?>">
    <select name="estado" class="form-control">
        <option value="">Activos e inactivos</option>
        <option value="activos" <?= $estado === 'activos' ? 'selected' : '' ?>>Solo activos</option>
        <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Solo inactivos</option>
    </select>
    <button type="submit" class="btn btn-primary">Buscar</button>
    <?php if ($q !== '' || $estado !== ''): ?><a href="index.php?ruta=clientes" class="btn btn-secondary">Limpiar</a><?php endif; ?>
</form>

<div class="card">
    <?php if (empty($clientes)): ?>
        <p style="color:var(--text-muted);"><?= ($q !== '' || $estado !== '') ? 'Ningún cliente coincide con la búsqueda.' : 'Todavía no hay clientes registrados.' ?></p>
    <?php else: ?>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Cédula</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Ciudad</th>
                <th>Registrado</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clientes as $c): ?>
            <tr style="<?= $c['Activo'] ? '' : 'opacity:.65;' ?>">
                <td style="font-weight:600;"><?= htmlspecialchars(trim($c['Nombre'] . ' ' . ($c['Apellido'] ?? ''))) ?></td>
                <td><?= htmlspecialchars($c['Cedula'] ?? '— (sin registrar)') ?></td>
                <td><?= htmlspecialchars($c['Correo']) ?></td>
                <td><?= htmlspecialchars($c['Telefono'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['Ciudad'] ?? '—') ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($c['CreatedAt']))) ?></td>
                <td><span class="ficha-estado <?= $c['Activo'] ? 'est-reparado' : 'est-vencida' ?>"><?= $c['Activo'] ? 'Activo' : 'Desactivado' ?></span></td>
                <td>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="index.php?ruta=clientes/editar&id=<?= (int) $c['IdCliente'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Editar</a>
                        <form method="POST" action="index.php?ruta=clientes/estado"
                              <?php if ($c['Activo']): ?>onsubmit="return confirm('¿Desactivar a este cliente? No podrá iniciar sesión, pero su historial se conserva.');"<?php endif; ?>>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $c['IdCliente'] ?>">
                            <button type="submit" class="btn <?= $c['Activo'] ? 'btn-danger' : 'btn-secondary' ?>" style="padding:6px 12px; font-size:.8rem;"><?= $c['Activo'] ? 'Desactivar' : 'Reactivar' ?></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p style="color:var(--text-muted); font-size:.8rem; margin-top:10px;"><?= count($clientes) ?> cliente(s). Los clientes no se borran: se desactivan para conservar sus vehículos, compras y facturas.</p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
