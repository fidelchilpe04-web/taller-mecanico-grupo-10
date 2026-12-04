<?php 
include __DIR__ . '/../partials/header.php'; 

$csrfToken = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['csrf_token']))
    ? $_SESSION['csrf_token']
    : '';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Personal del Taller</h2>
    <a href="index.php?ruta=mecanicos/crear" class="btn btn-primary">+ Registrar Mecánico</a>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Especialidad</th>
                    <th>Acceso al sistema</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mecanicos)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted)">
                            No hay mecánicos registrados todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mecanicos as $m): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= htmlspecialchars($m['Nombre']) ?></td>
                            <td><?= htmlspecialchars($m['Telefono']) ?></td>
                            <td>
                                <?= !empty($m['Especialidad'])
                                    ? htmlspecialchars($m['Especialidad'])
                                    : '<span style="color: var(--text-muted)">Sin especificar</span>' ?>
                            </td>
                            <td>
                                <?php if (!empty($m['IdUsuario'])): ?>
                                    <span class="ficha-estado est-reparado">Tiene cuenta</span>
                                    <?php if (!empty($m['CorreoCuenta'])): ?>
                                        <div style="color: var(--text-muted); font-size: .8rem; margin-top: 4px;"><?= htmlspecialchars($m['CorreoCuenta']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="ficha-estado" style="background: rgba(154,161,168,.15); color: var(--text-muted)">Sin cuenta</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px">
                                    <a href="index.php?ruta=mecanicos/editar&id=<?= (int) $m['IdMecanico'] ?>" 
                                       class="btn btn-secondary" 
                                       style="padding: 6px 12px; font-size: .8rem">
                                        Editar
                                    </a>
                                    <form method="POST" action="index.php?ruta=mecanicos/eliminar" 
                                          onsubmit="return confirm('¿Eliminar a <?= htmlspecialchars(addslashes($m['Nombre'])) ?>? Sus órdenes de trabajo quedarán sin mecánico asignado.');" 
                                          style="display: inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $m['IdMecanico'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: .8rem">
                                            Eliminar
                                        </button>
                                    </form>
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
