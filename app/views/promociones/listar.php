<?php
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php';
$csrfToken = Csrf::token();
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Promociones del catálogo</h2>
    <a href="index.php?ruta=promociones/crear" class="btn btn-primary">+ Nueva promoción</a>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Promoción</th>
                    <th>Precio</th>
                    <th>Vigencia</th>
                    <th>Cupos</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($promociones)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:var(--text-muted)">
                            Aún no hay promociones. Crea la primera con «+ Nueva promoción».
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($promociones as $p): ?>
                        <?php
                        $cupos = $p['Cupos'] === null ? null : (int) $p['Cupos'];
                        if ($p['FechaFin'] < $hoy)                       { $estado = 'Vencida';    $clase = 'est-vencida'; }
                        elseif (!(int) $p['Activa'])                     { $estado = 'Pausada';    $clase = 'est-en-revision'; }
                        elseif ($cupos !== null && $cupos <= 0)          { $estado = 'Agotada';    $clase = 'est-en-revision'; }
                        elseif ($p['FechaInicio'] > $hoy)                { $estado = 'Programada'; $clase = 'est-ingresado'; }
                        else                                             { $estado = 'Vigente';    $clase = 'est-reparado'; }
                        $descuento = (float) $p['PrecioRegular'] > 0
                            ? (int) round((1 - (float) $p['PrecioPromo'] / (float) $p['PrecioRegular']) * 100) : 0;
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;"><?= htmlspecialchars($p['Icono']) ?> <?= htmlspecialchars($p['Titulo']) ?></div>
                                <div style="color:var(--text-muted); font-size:.8rem;">
                                    <?= htmlspecialchars($p['Categoria'] ?? 'Sin categoría') ?> · Creada por <?= htmlspecialchars($p['NombreCreador'] ?? '—') ?>
                                </div>
                            </td>
                            <td>
                                <span style="color:var(--ok); font-weight:700;">$<?= number_format((float) $p['PrecioPromo'], 2) ?></span>
                                <span style="color:var(--text-muted); text-decoration:line-through; font-size:.85rem;">$<?= number_format((float) $p['PrecioRegular'], 2) ?></span>
                                <?php if ($descuento > 0): ?><span style="color:var(--warn); font-size:.8rem;">−<?= $descuento ?>%</span><?php endif; ?>
                            </td>
                            <td style="font-size:.9rem;">
                                <?= htmlspecialchars($p['FechaInicio']) ?>
                                <?php if ($p['FechaFin'] !== $p['FechaInicio']): ?> → <?= htmlspecialchars($p['FechaFin']) ?><?php endif; ?>
                            </td>
                            <td><?= $cupos === null ? 'Ilimitados' : $cupos ?></td>
                            <td><span class="ficha-estado <?= $clase ?>"><?= $estado ?></span></td>
                            <td>
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <a href="index.php?ruta=promociones/editar&id=<?= (int) $p['IdPromocion'] ?>"
                                       class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem">Editar</a>

                                    <form method="POST" action="index.php?ruta=promociones/estado" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $p['IdPromocion'] ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem">
                                            <?= (int) $p['Activa'] ? 'Pausar' : 'Activar' ?>
                                        </button>
                                    </form>

                                    <?php if ($esAdmin): ?>
                                    <form method="POST" action="index.php?ruta=promociones/eliminar" style="display:inline"
                                          onsubmit="return confirm('¿Eliminar esta promoción? Las compras ya hechas conservan su historial.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $p['IdPromocion'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding:6px 12px; font-size:.8rem">Eliminar</button>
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
