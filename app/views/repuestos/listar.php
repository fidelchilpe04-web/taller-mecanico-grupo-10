<?php 
use App\Core\Auth;
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php'; 

// Umbral mínimo configurable para alertas de existencias
$umbralMinimo = 5; 

$csrfToken = Csrf::token();

// Registrar y editar repuestos: Admin y Recepción. Eliminar y ajustar el stock a mano: solo Admin.
// El stock NO se edita con botones: se calcula con los movimientos (compras recibidas,
// uso en órdenes, ajustes con motivo). Cada repuesto tiene su historial en «Movimientos».
$rol = Auth::usuario()['rol'] ?? '';
$esAdmin = $rol === 'Admin';
$puedeGestionar = in_array($rol, ['Admin', 'Recepcion'], true);
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Inventario de Repuestos</h2>
    <?php if ($puedeGestionar): ?>
        <div style="display:flex; gap:8px;">
            <a href="index.php?ruta=repuestos/exportar" class="btn btn-secondary">⬇️ CSV</a>
            <a href="index.php?ruta=categorias" class="btn btn-secondary">Categorías</a>
            <a href="index.php?ruta=compras" class="btn btn-secondary">Compras a proveedores</a>
            <a href="index.php?ruta=repuestos/crear" class="btn btn-primary">+ Agregar Repuesto</a>
        </div>
    <?php endif; ?>
</div>

<form method="GET" action="index.php" class="card filtros-barra">
    <input type="hidden" name="ruta" value="repuestos">
    <input type="search" name="q" class="form-control" placeholder="Buscar repuesto…" value="<?= htmlspecialchars($q ?? '') ?>">
    <select name="categoria" class="form-control">
        <option value="">Todas las categorías</option>
        <option value="0" <?= ($filtroCat ?? null) === 0 ? 'selected' : '' ?>>Sin categoría</option>
        <?php foreach ($categorias as $c): ?>
            <option value="<?= (int) $c['IdCategoria'] ?>" <?= ($filtroCat ?? null) === (int) $c['IdCategoria'] ? 'selected' : '' ?>><?= htmlspecialchars($c['Nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Buscar</button>
    <?php if (($q ?? '') !== '' || ($filtroCat ?? null) !== null): ?><a href="index.php?ruta=repuestos" class="btn btn-secondary">Limpiar</a><?php endif; ?>
</form>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Repuesto</th>
                    <th>Categoría</th>
                    <th>Precio Unitario</th>
                    <th>Stock Disponible</th>
                    <th>Estado Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($repuestos)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted)">
                            No hay repuestos registrados en almacén.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($repuestos as $r): ?>
                        <?php
                        // Regla condicional de valor agregado: 3 niveles de urgencia
                        $stockActual = (int) $r['Stock'];
                        if ($stockActual === 0) {
                            $nivelStock = 'sin-stock';
                        } elseif ($stockActual <= $umbralMinimo) {
                            $nivelStock = 'critico';
                        } else {
                            $nivelStock = 'ok';
                        }
                        $coloresStock = [
                            'sin-stock' => ['var(--danger)', 'rgba(239, 83, 80, 0.15)'],
                            'critico'   => ['var(--warn)', 'rgba(240, 180, 41, 0.15)'],
                            'ok'        => ['var(--ok)', 'rgba(62, 207, 142, 0.15)'],
                        ];
                        $etiquetasStock = [
                            'sin-stock' => 'Sin Stock',
                            'critico'   => 'Pedido Crítico',
                            'ok'        => 'Abastecido',
                        ];
                        [$colorTexto, $colorFondo] = $coloresStock[$nivelStock];
                        ?>
                        <tr>
                            <td>#<?= htmlspecialchars($r['IdRepuesto']) ?></td>
                            <td style="font-weight: 600;"><?= htmlspecialchars($r['NombreRepuesto']) ?></td>
                            <td style="color: var(--text-muted);"><?= htmlspecialchars($r['Categoria'] ?? 'Sin categoría') ?></td>
                            <td style="color: var(--ok); font-weight: 600;">
                                $<?= htmlspecialchars(number_format($r['PrecioUnitario'], 2)) ?>
                            </td>
                            <!-- Celda dinámica con color según el nivel de urgencia -->
                            <td style="font-weight: 700; color: <?= $colorTexto ?>;">
                                <?= (int) $r['Stock'] ?> unidades
                            </td>
                            <td>
                                <!-- Etiqueta semántica con background alfa adaptativo -->
                                <span class="ficha-estado badge-stock" style="background: <?= $colorFondo ?>; color: <?= $colorTexto ?>">
                                    <?= $etiquetasStock[$nivelStock] ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <a href="index.php?ruta=repuestos/movimientos&id=<?= (int) $r['IdRepuesto'] ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: .8rem">Movimientos</a>
                                    <?php if ($puedeGestionar): ?>
                                    <a href="index.php?ruta=repuestos/editar&id=<?= (int) $r['IdRepuesto'] ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: .8rem">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($esAdmin): ?>
                                    <form method="POST" action="index.php?ruta=repuestos/eliminar"
                                          onsubmit="return confirm('¿Eliminar el repuesto \'<?= htmlspecialchars(addslashes($r['NombreRepuesto'])) ?>\'?');" style="display: inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $r['IdRepuesto'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: .8rem">Eliminar</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
