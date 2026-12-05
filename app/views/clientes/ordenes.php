<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Mis solicitudes de servicio</h2>
    <a href="index.php?ruta=cliente/ordenes/crear" class="btn btn-primary">+ Solicitar servicio</a>
</div>

<div class="card">
    <?php if (empty($ordenes)): ?>
        <p style="color:var(--text-muted);">Todavía no has hecho ninguna solicitud.</p>
    <?php else: ?>
    <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Vehículo</th>
                <th>Motivo</th>
                <th>Mecánico</th>
                <th>Estado</th>
                <th style="text-align:right;">Total</th>
                <th>Pago</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ordenes as $o): ?>
            <tr>
                <td><?= htmlspecialchars($o['FechaIngreso']) ?></td>
                <td><?= htmlspecialchars($o['Placa'] . ' — ' . $o['Marca'] . ' ' . $o['Modelo']) ?></td>
                <td><?= htmlspecialchars($o['DescripcionFalla']) ?></td>
                <td><?= htmlspecialchars($o['NombreMecanico'] ?? 'Sin asignar') ?></td>
                <td><?= htmlspecialchars($o['Estado']) ?></td>
                <?php
                $esPromo = ($o['ConceptoPago'] ?? null) === 'promocion';
                $pagada  = ($o['ConceptoPago'] ?? null) !== null;
                $total   = (float) ($o['CostoEstimado'] ?? 0) + (float) $o['TotalRepuestos'];
                ?>
                <td style="text-align:right;">
                    <?php if ($o['CostoEstimado'] === null && !$pagada): ?>
                        <span style="color:var(--text-muted);">Por cotizar</span>
                    <?php else: ?>
                        $<?= number_format($esPromo ? (float) $o['CostoEstimado'] : $total, 2) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($esPromo): ?>Promoción
                    <?php elseif ($pagada): ?><span style="color:var(--ok);">Pagada</span>
                    <?php elseif (in_array($o['Estado'], ['Reparado', 'Entregado'], true) && $total > 0): ?><span style="color:var(--warn); font-weight:600;">Por pagar</span>
                    <?php else: ?><span style="color:var(--text-muted);">—</span>
                    <?php endif; ?>
                </td>
                <td><a href="index.php?ruta=cliente/orden&id=<?= (int) $o['IdOrden'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Ver detalle</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
