<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion"><h2 class="titulo-seccion"><?= $esEditar ? 'Editar cliente' : 'Nuevo cliente' ?></h2></div>

<div class="card" style="max-width:640px; margin:0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="index.php?ruta=<?= $esEditar ? 'clientes/editar&id=' . (int) $idCliente : 'clientes/crear' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-fila">
            <div class="form-group">
                <label class="form-label">Nombres</label>
                <input type="text" name="nombre" class="form-control" maxlength="80" required value="<?= htmlspecialchars((string) $datos['Nombre']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Apellidos</label>
                <input type="text" name="apellido" class="form-control" maxlength="80" required value="<?= htmlspecialchars((string) $datos['Apellido']) ?>">
            </div>
        </div>

        <div class="form-fila">
            <div class="form-group">
                <label class="form-label">Cédula (10 dígitos)</label>
                <input type="text" name="cedula" class="form-control" inputmode="numeric" pattern="\d{10}" maxlength="10" required value="<?= htmlspecialchars((string) $datos['Cedula']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" class="form-control" inputmode="numeric" maxlength="10" value="<?= htmlspecialchars((string) ($datos['Telefono'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Correo</label>
            <?php if ($esEditar): ?>
                <input type="email" class="form-control" value="<?= htmlspecialchars((string) $datos['Correo']) ?>" disabled>
                <small style="color:var(--text-muted); font-size:.8rem;">El cliente cambia su correo desde su propia cuenta.</small>
            <?php else: ?>
                <input type="email" name="correo" class="form-control" maxlength="100" required value="<?= htmlspecialchars((string) $datos['Correo']) ?>">
            <?php endif; ?>
        </div>

        <?php if (!$esEditar): ?>
        <div class="form-group">
            <label class="form-label">Contraseña temporal (mínimo 8 caracteres)</label>
            <input type="text" name="password" class="form-control" minlength="8" required autocomplete="off">
            <small style="color:var(--text-muted); font-size:.8rem;">Entrégasela al cliente; podrá cambiarla desde «Cambiar contraseña».</small>
        </div>
        <?php endif; ?>

        <div class="form-fila">
            <div class="form-group">
                <label class="form-label">Fecha de nacimiento</label>
                <input type="date" name="fechaNacimiento" class="form-control" value="<?= htmlspecialchars((string) ($datos['FechaNacimiento'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Ciudad</label>
                <input type="text" name="ciudad" class="form-control" maxlength="100" value="<?= htmlspecialchars((string) ($datos['Ciudad'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Género</label>
            <select name="genero" class="form-control">
                <?php foreach (['' => 'Prefiero no decir', 'Femenino' => 'Femenino', 'Masculino' => 'Masculino', 'Otro' => 'Otro'] as $v => $t): ?>
                    <option value="<?= $v ?>" <?= (string) ($datos['Genero'] ?? '') === $v ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-acciones">
            <a href="index.php?ruta=clientes" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cliente</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
