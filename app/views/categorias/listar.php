<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Categorías</h2>
    <a href="index.php?ruta=categorias/crear" class="btn btn-primary">+ Nueva categoría</a>
</div>
<p style="color:var(--text-muted); font-size:.85rem; margin-top:-12px; margin-bottom:16px;">
    Sirven para ordenar los repuestos y las promociones del catálogo. Una categoría desactivada deja de ofrecerse en los formularios, pero lo que ya la usa la conserva.
</p>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>Categoría</th><th>Se usa en</th><th>Repuestos</th><th>Promociones</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if (empty($categorias)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted)">Aún no hay categorías.</td></tr>
            <?php else: foreach ($categorias as $c): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($c['Nombre']) ?></td>
                    <td><?= $c['Ambito'] === 'Ambos' ? 'Repuestos y promociones' : htmlspecialchars($c['Ambito']) ?></td>
                    <td><?= (int) $c['UsosRepuestos'] ?></td>
                    <td><?= (int) $c['UsosPromociones'] ?></td>
                    <td><span class="ficha-estado <?= $c['Activa'] ? 'est-reparado' : 'est-vencida' ?>"><?= $c['Activa'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="index.php?ruta=categorias/editar&id=<?= (int) $c['IdCategoria'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Editar</a>
                            <form method="POST" action="index.php?ruta=categorias/estado">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $c['IdCategoria'] ?>">
                                <button type="submit" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;"><?= $c['Activa'] ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                            <?php if ($esAdmin): ?>
                            <form method="POST" action="index.php?ruta=categorias/eliminar"
                                  onsubmit="return confirm('¿Eliminar la categoría? Lo que la usa quedará sin categoría.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $c['IdCategoria'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding:6px 12px; font-size:.8rem;">Eliminar</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
