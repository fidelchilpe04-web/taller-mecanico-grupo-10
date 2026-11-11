<?php 
use App\Core\Auth;
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php'; 

// Umbral mínimo configurable para alertas de existencias
$umbralMinimo = 5; 

$csrfToken = Csrf::token();

// Registrar/Editar/Eliminar repuestos completos: solo Admin.
// Ajustar el stock con los botones +/- (vía API REST): cualquier usuario
// autenticado, porque un Mecánico sí necesita descontar lo que usa.
$esAdmin = (Auth::usuario()['rol'] ?? '') === 'Admin';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Inventario de Repuestos</h2>
    <?php if ($esAdmin): ?>
        <a href="index.php?ruta=repuestos/crear" class="btn btn-primary">+ Agregar Repuesto</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Repuesto</th>
                    <th>Precio Unitario</th>
                    <th>Stock Disponible</th>
                    <th>Estado Stock</th>
                    <?php if ($esAdmin): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($repuestos)): ?>
                    <tr>
                        <td colspan="<?= $esAdmin ? 6 : 5 ?>" style="text-align: center; color: var(--text-muted)">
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
                            <td style="color: var(--ok); font-weight: 600;">
                                $<?= htmlspecialchars(number_format($r['PrecioUnitario'], 2)) ?>
                            </td>
                            <!-- Celda dinámica con color según el nivel de urgencia -->
                            <td style="font-weight: 700; color: <?= $colorTexto ?>;">
                                <!-- Ajuste rápido de stock: consume la API REST (api/repuestos.php)
                                     desde JavaScript con Fetch, sin recargar la página. Visible para
                                     cualquier usuario autenticado (Admin o Mecánico). -->
                                <div class="ajuste-stock" data-id="<?= (int) $r['IdRepuesto'] ?>" data-umbral="<?= (int) $umbralMinimo ?>" style="display:flex; align-items:center; gap:8px;">
                                    <button type="button" class="btn btn-secondary btn-stock-menos" style="padding: 2px 10px; font-size:.9rem;">−</button>
                                    <span class="valor-stock"><?= htmlspecialchars($r['Stock']) ?></span> unidades
                                    <button type="button" class="btn btn-secondary btn-stock-mas" style="padding: 2px 10px; font-size:.9rem;">+</button>
                                </div>
                            </td>
                            <td>
                                <!-- Etiqueta semántica con background alfa adaptativo -->
                                <span id="badge-stock-<?= (int) $r['IdRepuesto'] ?>" class="ficha-estado badge-stock" style="background: <?= $colorFondo ?>; color: <?= $colorTexto ?>">
                                    <?= $etiquetasStock[$nivelStock] ?>
                                </span>
                            </td>
                            <?php if ($esAdmin): ?>
                            <td>
                                <div style="display: flex; gap: 8px">
                                    <a href="index.php?ruta=repuestos/editar&id=<?= (int) $r['IdRepuesto'] ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 6px 12px; font-size: .8rem">
                                        Editar
                                    </a>
                                    <form method="POST" action="index.php?ruta=repuestos/eliminar"
                                          onsubmit="return confirm('¿Eliminar el repuesto \'<?= htmlspecialchars(addslashes($r['NombreRepuesto'])) ?>\'?');"
                                          style="display: inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $r['IdRepuesto'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: .8rem">
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
