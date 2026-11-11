<?php 
use App\Core\Auth;
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php'; 

$csrfToken = Csrf::token();

// Registrar un vehículo nuevo: Admin o Recepción (quien recibe el auto).
// Editar/eliminar un vehículo ya existente: solo Admin.
$rolActual = Auth::usuario()['rol'] ?? '';
$puedeCrear = in_array($rolActual, ['Admin', 'Recepcion'], true);
$puedeGestionar = $rolActual === 'Admin';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Gestión de Vehículos</h2>
    <?php if ($puedeCrear): ?>
        <a href="index.php?ruta=vehiculos/crear" class="btn btn-primary">+ Registrar Vehículo</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Placa</th>
                    <th>Marca / Modelo</th>
                    <th>Año</th>
                    <th>Dueño</th>
                    <th>Teléfono</th>
                    <?php if ($puedeGestionar): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vehiculos)): ?>
                    <tr>
                        <td colspan="<?= $puedeGestionar ? 6 : 5 ?>" style="text-align: center; color: var(--text-muted)">
                            No hay vehículos registrados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($vehiculos as $v): ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--accent)">
                                <?= htmlspecialchars($v->getPlaca()) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($v->getMarca() . ' ' . $v->getModelo()) ?>
                            </td>
                            <td>
                                <?= $v->getAnio() !== null ? htmlspecialchars((string) $v->getAnio()) : '—' ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($v->getDueno()) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($v->getTelefonoDueno()) ?>
                            </td>
                            <?php if ($puedeGestionar): ?>
                            <td>
                                <div style="display: flex; gap: 8px">
                                    <!-- Botón Editar (GET) -->
                                    <!-- IMPORTANTE: el controlador hace (int) $_GET['id'], por eso aquí
                                         va el IdVehiculo (numérico) y NO la Placa (string). Usar la Placa
                                         convierte a 0 el id y rompe la edición. -->
                                    <a href="index.php?ruta=vehiculos/editar&id=<?= (int) $v->getIdVehiculo() ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 6px 12px; font-size: .8rem">
                                        Editar
                                    </a>
                                    
                                    <!-- Formulario Eliminar (POST Seguro con Token CSRF) -->
                                    <form method="POST" action="index.php?ruta=vehiculos/eliminar" 
                                          onsubmit="return confirm('¿Eliminar el vehículo <?= htmlspecialchars(addslashes($v->getPlaca())) ?>?')" 
                                          style="display: inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $v->getIdVehiculo() ?>">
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