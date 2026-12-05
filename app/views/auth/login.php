<?php
use App\Core\Csrf;
// El token siempre existe porque Auth::iniciar() ya corrió en index.php.
$csrfToken = Csrf::token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
    <style>
        /* Página de login: no usa el layout de sidebar (aún no hay sesión) */
        body { align-items: center; justify-content: center; padding: 20px; }
        .login-wrap { width: 100%; max-width: 380px; }
        .login-logo { text-align: center; font-size: 1.4rem; font-weight: 700; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-logo">⚙️ Taller Mecánico</div>
        <div class="card">
            <h2 class="titulo-seccion" style="margin-bottom:20px;">Iniciar sesión</h2>

            <?php \App\Core\Auth::mostrarFlash(); ?>
            <?php if (\App\Core\Mantenimiento::activo()): ?>
                <div class="alert-info" style="font-size:.9rem;">
                    🚧 Sitio en mantenimiento: por ahora solo pueden entrar los administradores.
                </div>
            <?php endif; ?>
            <?php if (!empty($viniendoDeCompra)): ?>
                <div class="alert-info">Para comprar inicia sesión o crea tu cuenta. Te devolveremos al catálogo con tu promoción en el carrito.</div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?ruta=auth/login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="form-group">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-acciones" style="justify-content: stretch;">
                    <button type="submit" class="btn btn-primary" style="width:100%;">Entrar</button>
                </div>
            </form>

            <p style="text-align:center; margin-top:16px; font-size:.9rem;">
                <a href="index.php?ruta=auth/olvide-password">¿Olvidaste tu contraseña?</a>
            </p>
            <p style="text-align:center; margin-top:8px; font-size:.9rem;">
                <a href="index.php?ruta=tienda">← Ver promociones sin iniciar sesión</a>
            </p>
            <p style="text-align:center; margin-top:8px; font-size:.9rem;">
                ¿Eres cliente? <a href="index.php?ruta=auth/registrar-cliente">Regístrate aquí</a>
            </p>
        </div>
    </div>
    <script src="js/mostrar-password.js"></script>
</body>
</html>
