<?php
$tituloPagina = 'Cambiar contraseña';
include __DIR__ . '/../partials/header_auth.php';
?>
            <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:18px;">
                Escribe el correo vinculado a tu cuenta. Te enviaremos un código de 6 dígitos para que
                puedas elegir una contraseña nueva.
            </p>

            <p style="color:var(--text-muted); font-size:.85rem; margin-bottom:14px;">Solo funciona con cuentas cuyo correo ya fue confirmado.</p>

            <form method="POST" action="index.php?ruta=auth/olvide-password">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="form-group">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" class="form-control" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Enviarme el código</button>
            </form>

            <p style="text-align:center; margin-top:16px; font-size:.9rem;">
                <a href="index.php?ruta=auth/login">Volver a iniciar sesión</a>
            </p>
<?php include __DIR__ . '/../partials/footer_auth.php'; ?>
