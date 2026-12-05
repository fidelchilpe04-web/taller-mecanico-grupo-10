<?php 
use App\Core\Auth;
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php'; 

// Función para transformar el string de estado de la BD en clase CSS válida
if (!function_exists('formatearClaseEstado')) { 
    function formatearClaseEstado($est) {
        return 'est-' . strtolower(str_replace(' ', '-', $est));
    } 
} 

$csrfToken = Csrf::token();

// $soloMisOrdenes lo envía OrdenTrabajoController::listar() cuando el
// usuario en sesión tiene rol Mecánico (filtra los datos a sus órdenes).
// Para la interfaz se revisan dos permisos distintos según el ROL REAL:
// - $puedeCrear: Admin o Recepción (quien recibe el auto y abre la orden).
// - $esAdmin: editar/eliminar una orden ya existente es solo-Admin.
$rolActual = Auth::usuario()['rol'] ?? '';
$puedeCrear = in_array($rolActual, ['Admin', 'Recepcion'], true);
$esAdmin = $rolActual === 'Admin';
// Columna Acciones: Admin y Recepción (repuestos, asignar, editar...) y el Mecánico (solo ver repuestos).
$verAcciones = $puedeCrear || $rolActual === 'Mecanico';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">
        <?= ($soloMisOrdenes ?? false) ? 'Mis Órdenes Asignadas' : 'Órdenes de Trabajo Activas' ?>
    </h2>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <?php if ($esAdmin): ?>
            <a href="index.php?ruta=ordenes/exportar-powerbi" class="btn btn-secondary">⬇️ CSV anónimo (Power BI)</a>
        <?php endif; ?>
        <?php if ($puedeCrear): ?>
            <a href="index.php?ruta=ordenes/crear" class="btn btn-primary">+ Nueva Órden</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Órden #</th>
                    <th>Fecha Ingreso</th>
                    <th>Vehículo (Placa)</th>
                    <th>Mecánico Asignado</th>
                    <th>Costo Est.</th>
                    <th>Estado del Trabajo</th>
                    <th>Falla Reportada</th>
                    <?php if ($verAcciones): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ordenes)): ?>
                    <tr>
                        <td colspan="<?= $verAcciones ? 8 : 7 ?>" style="text-align: center; color: var(--text-muted)">
                            No hay órdenes <?= $esAdmin ? 'de trabajo activas' : 'asignadas a ti' ?> en este momento.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ordenes as $o): ?>
                        <tr id="fila-orden-<?= htmlspecialchars($o['IdOrden']) ?>">
                            <td style="font-weight: 700;">#<?= htmlspecialchars($o['IdOrden']) ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y', strtotime($o['FechaIngreso']))) ?></td>
                            <td>
                                <div style="font-weight: 600;">
                                    <?= htmlspecialchars($o['Marca'] . ' ' . $o['Modelo']) ?>
                                </div>
                                <small style="color: var(--accent); font-weight: 700;">
                                    <?= htmlspecialchars($o['Placa']) ?>
                                </small>
                            </td>
                            <td>
                                <?php if (!empty($o['NombreMecanico'])): ?>
                                    <?= htmlspecialchars($o['NombreMecanico']) ?>
                                <?php else: ?>
                                    <span style="color: var(--warn); font-weight: 600;">Sin Asignar</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 600; color: var(--ok);">
                                <?= $o['CostoEstimado'] !== null ? '$' . htmlspecialchars(number_format((float) $o['CostoEstimado'], 2)) : '<span style="color: var(--text-muted)">Sin definir</span>' ?>
                            </td>
                            <td>
                                <!-- Insignia de estado dinámica -->
                                <span id="badge-<?= htmlspecialchars($o['IdOrden']) ?>" 
                                      class="ficha-estado <?= formatearClaseEstado($o['Estado']) ?>" 
                                      style="margin-bottom: 6px; display: inline-block;">
                                    <?= htmlspecialchars($o['Estado']) ?>
                                </span>
                                
                                <!-- Selector asíncrono para JavaScript Fetch API -->
                                <select class="form-control selector-cambio-estado" 
                                        data-id="<?= htmlspecialchars($o['IdOrden']) ?>" 
                                        style="padding: 4px 8px; font-size: .85rem; margin-top: 2px;">
                                    <?php foreach (['Ingresado', 'En revision', 'En reparacion', 'Reparado', 'Entregado'] as $est): ?>
                                        <option value="<?= $est ?>" <?= $o['Estado'] === $est ? 'selected' : '' ?>>
                                            <?= $est ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td style="max-width: 200px; font-size: .85rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" 
                                title="<?= htmlspecialchars($o['DescripcionFalla']) ?>">
                                <?= htmlspecialchars($o['DescripcionFalla']) ?>
                            </td>
                            <?php if ($verAcciones): ?>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap">
                                    <!-- Repuestos usados en la orden: Admin/Recepción los registran; el Mecánico solo los ve. -->
                                    <a href="index.php?ruta=ordenes/repuestos&id=<?= (int) $o['IdOrden'] ?>"
                                       class="btn btn-secondary"
                                       style="padding: 6px 12px; font-size: .8rem">
                                        <?= $puedeCrear ? 'Repuestos' : 'Ver repuestos' ?>
                                    </a>

                                    <?php if (!$esAdmin): ?>
                                    <!-- Recepción: asignar / reasignar mecánico. Solo cambia el mecánico.
                                         El Admin no lo necesita: ya lo hace desde "Editar". -->
                                    <a href="index.php?ruta=ordenes/asignar&id=<?= (int) $o['IdOrden'] ?>"
                                       class="btn btn-secondary"
                                       style="padding: 6px 12px; font-size: .8rem">
                                        <?= empty($o['NombreMecanico']) ? 'Asignar mecánico' : 'Reasignar' ?>
                                    </a>
                                    <?php endif; ?>

                                    <?php if ($esAdmin): ?>
                                    <!-- Botón Editar (GET) -->
                                    <a href="index.php?ruta=ordenes/editar&id=<?= (int) $o['IdOrden'] ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 6px 12px; font-size: .8rem">
                                        Editar
                                    </a>

                                    <!-- Formulario Eliminar (POST seguro con token CSRF) -->
                                    <form method="POST" action="index.php?ruta=ordenes/eliminar" 
                                          onsubmit="return confirm('¿Eliminar la orden #<?= (int) $o['IdOrden'] ?>?')" 
                                          style="display: inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $o['IdOrden'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: .8rem">
                                            Eliminar
                                        </button>
                                    </form>
                                    <?php endif; ?>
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
