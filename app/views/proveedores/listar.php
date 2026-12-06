<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Proveedores</h2>
    <a href="index.php?ruta=proveedores/crear" class="btn btn-primary">+ Nuevo proveedor</a>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>Proveedor</th><th>Teléfono</th><th>Correo</th><th>Compras</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if (empty($proveedores)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted)">Aún no hay proveedores. Registra al distribuidor al que le compras repuestos.</td></tr>
            <?php else: foreach ($proveedores as $p): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($p['Nombre']) ?></td>
                    <td><?= htmlspecialchars($p['Telefono'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($p['Correo'] ?? '—') ?></td>
                    <td><?= (int) $p['Compras'] ?></td>
                    <td><span class="ficha-estado <?= $p['Activo'] ? 'est-reparado' : 'est-vencida' ?>"><?= $p['Activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <a href="index.php?ruta=proveedores/editar&id=<?= (int) $p['IdProveedor'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Editar</a>
                            <form method="POST" action="index.php?ruta=proveedores/estado">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $p['IdProveedor'] ?>">
                                <button type="submit" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;"><?= $p['Activo'] ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
