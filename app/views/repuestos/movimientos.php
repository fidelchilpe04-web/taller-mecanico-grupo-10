<?php include __DIR__ . '/../partials/header.php'; ?>

<?php
use App\Core\Auth;
use App\Core\Csrf;
$esAdmin = (Auth::usuario()['rol'] ?? '') === 'Admin';
$etiquetas = ['Inicial' => 'Stock inicial', 'Compra' => 'Compra recibida', 'Consumo' => 'Usado en orden', 'Devolucion' => 'Devuelto de orden', 'Ajuste' => 'Ajuste manual'];
?>
<div class="header-seccion">
    <h2 class="titulo-seccion">Movimientos · <?= htmlspecialchars($repuesto['NombreRepuesto']) ?></h2>
    <a href="index.php?ruta=repuestos" class="btn btn-secondary">← Inventario</a>
</div>

<?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:20px;">
    <p style="font-size:1.1rem;">Stock actual: <strong style="color:var(--ok);"><?= (int) $repuesto['Stock'] ?> unidades</strong>
       <span style="color:var(--text-muted); font-size:.85rem;"> — es la suma de todos los movimientos de abajo.</span></p>
</div>

<?php if ($esAdmin): ?>
<div class="card" style="margin-bottom:20px;">
    <h3 style="font-size:1rem; margin-bottom:10px;">Ajuste manual (corrección de inventario)</h3>
    <form method="POST" action="index.php?ruta=repuestos/movimientos&id=<?= (int) $repuesto['IdRepuesto'] ?>" style="display:grid; grid-template-columns:140px 1fr auto; gap:10px; align-items:end;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
        <div><label class="form-label">Cantidad (+/−)</label><input type="number" name="cantidad" class="form-control" required placeholder="-2 o 5"></div>
        <div><label class="form-label">Motivo</label><input type="text" name="motivo" class="form-control" maxlength="200" required placeholder="Ej: conteo físico, pieza dañada"></div>
        <button type="submit" class="btn btn-primary">Registrar ajuste</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Detalle</th><th>Registró</th></tr></thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted)">Sin movimientos todavía.</td></tr>
            <?php else: foreach ($movimientos as $m): ?>
                <tr>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['CreatedAt']))) ?></td>
                    <td><?= htmlspecialchars($etiquetas[$m['Tipo']] ?? $m['Tipo']) ?></td>
                    <td style="font-weight:700; color:<?= $m['Cantidad'] > 0 ? 'var(--ok)' : 'var(--danger)' ?>;"><?= $m['Cantidad'] > 0 ? '+' : '' ?><?= (int) $m['Cantidad'] ?></td>
                    <td><?= htmlspecialchars((string) $m['Nota']) ?>
                        <?php if ($m['IdOrdenCompra']): ?> <a href="index.php?ruta=compras/ver&id=<?= (int) $m['IdOrdenCompra'] ?>">(compra #<?= (int) $m['IdOrdenCompra'] ?>)</a><?php endif; ?></td>
                    <td><?= htmlspecialchars((string) ($m['Usuario'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
