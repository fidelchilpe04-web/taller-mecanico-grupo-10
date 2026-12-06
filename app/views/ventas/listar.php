<?php
include __DIR__ . '/../partials/header.php';
$claseEstado = fn(string $e) => $e === 'Pagado (simulado)' ? 'est-reparado' : ($e === 'Pendiente de pago' ? 'est-ingresado' : 'est-vencida');
$qs = http_build_query(array_filter($filtros, fn($v) => $v !== ''));
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Ventas</h2>
    <a href="index.php?ruta=ventas/exportar<?= $qs ? '&' . $qs : '' ?>" class="btn btn-secondary">⬇️ Exportar CSV</a>
</div>

<div class="kpi-fila">
    <div class="kpi"><div class="kpi-etq">Cobrado hoy</div><div class="kpi-valor">$<?= number_format($resumenHoy['cobradoTotal'], 2) ?></div><div class="kpi-sub"><?= $resumenHoy['cobradoCantidad'] ?> venta(s) · <?= htmlspecialchars(date('d/m/Y', strtotime($hoy))) ?></div></div>
    <div class="kpi"><div class="kpi-etq">Pendiente de cobro</div><div class="kpi-valor">$<?= number_format($resumenHoy['pendienteTotal'], 2) ?></div><div class="kpi-sub"><?= $resumenHoy['pendienteCantidad'] ?> pedido(s) por pagar en el taller</div></div>
    <div class="kpi"><div class="kpi-etq">Anuladas hoy</div><div class="kpi-valor"><?= $resumenHoy['anuladasHoy'] ?></div><div class="kpi-sub">ventas anuladas</div></div>
</div>

<form method="GET" action="index.php" class="card filtros-barra">
    <input type="hidden" name="ruta" value="ventas">
    <input type="search" name="q" class="form-control" placeholder="Referencia, cliente, cédula o correo…" value="<?= htmlspecialchars($filtros['q']) ?>">
    <select name="estado" class="form-control">
        <option value="">Todos los estados</option>
        <?php foreach ($estados as $e): ?><option value="<?= htmlspecialchars($e) ?>" <?= $filtros['estado'] === $e ? 'selected' : '' ?>><?= htmlspecialchars($e) ?></option><?php endforeach; ?>
    </select>
    <label class="filtro-fecha">Desde <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($filtros['desde']) ?>"></label>
    <label class="filtro-fecha">Hasta <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($filtros['hasta']) ?>"></label>
    <button type="submit" class="btn btn-primary">Filtrar</button>
    <?php if ($qs): ?><a href="index.php?ruta=ventas" class="btn btn-secondary">Limpiar</a><?php endif; ?>
</form>

<div class="card">
    <?php if (empty($ventas)): ?>
        <p style="color:var(--text-muted);">No hay ventas con esos filtros.</p>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead><tr><th>Referencia</th><th>Fecha</th><th>Cliente</th><th>Método</th><th>Estado</th><th style="text-align:right;">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ventas as $v): ?>
                <tr>
                    <td style="font-weight:600;"><?= htmlspecialchars($v['CodigoReferencia']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($v['FechaPedido']))) ?></td>
                    <td><?= htmlspecialchars(trim($v['Nombre'] . ' ' . ($v['Apellido'] ?? ''))) ?><div style="color:var(--text-muted); font-size:.78rem;"><?= htmlspecialchars($v['Cedula'] ?? '') ?></div></td>
                    <td><?= htmlspecialchars($v['MetodoPago']) ?></td>
                    <td><span class="ficha-estado <?= $claseEstado($v['Estado']) ?>"><?= htmlspecialchars($v['Estado']) ?></span></td>
                    <td style="text-align:right; font-weight:600;">$<?= number_format((float) $v['Total'], 2) ?></td>
                    <td><a href="index.php?ruta=ventas/ver&id=<?= (int) $v['IdPedido'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Detalle</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p style="margin-top:12px; font-weight:600;">Cobrado en esta lista: $<?= number_format((float) $cobrado['Total'], 2) ?> <span style="color:var(--text-muted); font-weight:400;">(<?= (int) $cobrado['Cantidad'] ?> venta(s) pagadas; no suma pendientes, canceladas ni anuladas)</span></p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
