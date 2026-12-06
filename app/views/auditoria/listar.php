<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion"><h2 class="titulo-seccion">Registro de auditoría</h2></div>
<p style="color:var(--text-muted); font-size:.85rem; margin-top:-12px; margin-bottom:16px;">
    Quién hizo qué y cuándo: inicios de sesión (correctos, fallidos y bloqueados), cambios de contraseña y correo, ventas, inventario y clientes. Se muestran los 300 registros más recientes.
</p>

<form method="GET" action="index.php" class="card filtros-barra">
    <input type="hidden" name="ruta" value="auditoria">
    <select name="accion" class="form-control">
        <option value="">Todas las acciones</option>
        <?php foreach ($acciones as $a): ?><option value="<?= htmlspecialchars($a) ?>" <?= $filtros['accion'] === $a ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" class="form-control" placeholder="Correo, detalle o IP…" value="<?= htmlspecialchars($filtros['q']) ?>">
    <label class="filtro-fecha">Desde <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($filtros['desde']) ?>"></label>
    <label class="filtro-fecha">Hasta <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($filtros['hasta']) ?>"></label>
    <button type="submit" class="btn btn-primary">Filtrar</button>
    <a href="index.php?ruta=auditoria" class="btn btn-secondary">Limpiar</a>
</form>

<div class="card">
    <?php if (empty($registros)): ?>
        <p style="color:var(--text-muted);">No hay registros con esos filtros.</p>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($registros as $r):
                $malo = in_array($r['Accion'], ['login_fallido', 'login_bloqueado', 'registro_bloqueado', 'venta_anulada', 'cliente_desactivado'], true); ?>
                <tr>
                    <td style="white-space:nowrap;"><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($r['CreatedAt']))) ?></td>
                    <td><?= htmlspecialchars($r['Correo'] ?? '—') ?></td>
                    <td><span class="ficha-estado <?= $malo ? 'est-vencida' : 'est-reparado' ?>"><?= htmlspecialchars($r['Accion']) ?></span></td>
                    <td style="font-size:.88rem;"><?= htmlspecialchars($r['Detalle'] ?? '') ?></td>
                    <td style="font-size:.82rem; color:var(--text-muted);"><?= htmlspecialchars($r['Ip'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
