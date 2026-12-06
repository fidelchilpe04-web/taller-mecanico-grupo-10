<?php
include __DIR__ . '/../partials/header.php';
$max7 = max(1, max($ventas7dias));
$maxOrd = max(1, max($ordenesEstado));
$maxPed = max(1, max($pedidosEstado));
$dias = ['Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mié', 'Thu' => 'Jue', 'Fri' => 'Vie', 'Sat' => 'Sáb', 'Sun' => 'Dom'];
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Dashboard</h2>
    <span style="color:var(--text-muted);"><?= htmlspecialchars(date('d/m/Y', strtotime($hoy))) ?></span>
</div>

<div class="kpi-fila">
    <div class="kpi"><div class="kpi-etq">Ventas de hoy</div><div class="kpi-valor">$<?= number_format($ventasHoy['total'], 2) ?></div><div class="kpi-sub"><?= $ventasHoy['cantidad'] ?> venta(s)</div></div>
    <div class="kpi"><div class="kpi-etq">Ventas del mes</div><div class="kpi-valor">$<?= number_format($ventasMes['total'], 2) ?></div><div class="kpi-sub"><?= $ventasMes['cantidad'] ?> venta(s)</div></div>
    <div class="kpi"><div class="kpi-etq">Órdenes abiertas</div><div class="kpi-valor"><?= $conteos['ordenesAbiertas'] ?></div><div class="kpi-sub">sin entregar</div></div>
    <div class="kpi"><div class="kpi-etq">Clientes activos</div><div class="kpi-valor"><?= $conteos['clientesActivos'] ?></div><div class="kpi-sub"><?= $conteos['comprasPendientes'] ?> compra(s) a proveedores pendientes</div></div>
</div>

<div class="dash-grid">
    <div class="card">
        <h3>Ventas de los últimos 7 días</h3>
        <div class="barras-v">
            <?php foreach ($ventas7dias as $dia => $total): ?>
                <div class="barra-v">
                    <div class="barra-v-valor">$<?= number_format($total, 0) ?></div>
                    <div class="barra-v-col"><div class="barra-v-fill" style="height:<?= round($total / $max7 * 100) ?>%"></div></div>
                    <div class="barra-v-etq"><?= $dias[date('D', strtotime($dia))] ?? '' ?> <?= date('d', strtotime($dia)) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3>Órdenes de trabajo por estado</h3>
        <?php foreach ($ordenesEstado as $est => $n): ?>
            <div class="barra-h"><span class="barra-h-etq"><?= htmlspecialchars($est) ?></span>
                <span class="barra-h-pista"><span class="barra-h-fill" style="width:<?= round($n / $maxOrd * 100) ?>%"></span></span>
                <span class="barra-h-n"><?= $n ?></span></div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>Pedidos por estado</h3>
        <?php foreach ($pedidosEstado as $est => $n): ?>
            <div class="barra-h"><span class="barra-h-etq"><?= htmlspecialchars($est) ?></span>
                <span class="barra-h-pista"><span class="barra-h-fill" style="width:<?= round($n / $maxPed * 100) ?>%"></span></span>
                <span class="barra-h-n"><?= $n ?></span></div>
        <?php endforeach; ?>
        <a href="index.php?ruta=ventas" class="btn btn-secondary" style="margin-top:12px;">Ir a Ventas</a>
    </div>

    <div class="card">
        <h3>Repuestos con stock bajo <span style="color:var(--text-muted); font-weight:400; font-size:.8rem;">(<?= $umbral ?> o menos)</span></h3>
        <?php if (empty($stockBajo)): ?>
            <p style="color:var(--ok);">Todo el inventario está por encima del mínimo.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Repuesto</th><th style="text-align:right;">Stock</th></tr></thead>
                <tbody>
                <?php foreach ($stockBajo as $r): ?>
                    <tr><td><a href="index.php?ruta=repuestos/movimientos&id=<?= (int) $r['IdRepuesto'] ?>"><?= htmlspecialchars($r['NombreRepuesto']) ?></a></td>
                        <td style="text-align:right; font-weight:700; color:<?= (int) $r['Stock'] === 0 ? 'var(--danger)' : 'var(--warn)' ?>;"><?= (int) $r['Stock'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <a href="index.php?ruta=compras/crear" class="btn btn-primary" style="margin-top:12px;">Hacer un pedido al proveedor</a>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
