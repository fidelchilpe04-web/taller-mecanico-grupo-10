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
    <title>Regístrate — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
    <style>
        body { align-items: center; justify-content: center; padding: 20px; }
        .registro-wrap { width: 100%; max-width: 480px; }
        .registro-logo { text-align: center; font-size: 1.4rem; font-weight: 700; margin-bottom: 20px; }
        /* Honeypot: oculto para humanos, visible para bots que rellenan todo el formulario */
        .campo-trampa { position: absolute; left: -9999px; top: -9999px; }
    </style>
</head>
<body>
    <div class="registro-wrap">
        <div class="registro-logo">⚙️ Taller Mecánico</div>
        <div class="card">
            <h2 class="titulo-seccion" style="margin-bottom:20px;">Regístrate como cliente</h2>
            <p style="color:var(--text-muted); margin-top:-10px; margin-bottom:20px; font-size:.9rem;">
                Crea tu cuenta para dejar tus datos de contacto con el taller. Te enviaremos un código de 6 dígitos para confirmar tu correo.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?ruta=auth/registrar-cliente">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <!-- Honeypot anti-bots: un humano nunca debe ver ni llenar este campo -->
                <div class="campo-trampa" aria-hidden="true">
                    <label for="sitio_web">No llenar este campo</label>
                    <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label class="form-label">Nombres</label>
                    <input type="text" name="nombre" class="form-control" maxlength="80" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Apellidos</label>
                    <input type="text" name="apellido" class="form-control" maxlength="80" required value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Cédula (10 dígitos)</label>
                    <input type="text" name="cedula" class="form-control" inputmode="numeric" pattern="\d{10}" maxlength="10" required value="<?= htmlspecialchars($_POST['cedula'] ?? '') ?>">
                    <small style="color:var(--text-muted); font-size:.8rem;">La usamos para tu factura.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" class="form-control" required value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Contraseña (mínimo 8 caracteres)</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirmar contraseña</label>
                    <input type="password" name="password_confirmar" class="form-control" minlength="8" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Teléfono</label>
                    <input type="tel" name="telefono" class="form-control" maxlength="10" inputmode="numeric" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Fecha de nacimiento</label>
                    <input type="date" name="fechaNacimiento" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Ciudad</label>
                    <input type="text" name="ciudad" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Género</label>
                    <select name="genero" class="form-control">
                        <option value="">Prefiero no decir</option>
                        <option value="Femenino">Femenino</option>
                        <option value="Masculino">Masculino</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>

                <div class="form-acciones" style="justify-content: stretch;">
                    <button type="submit" class="btn btn-primary" style="width:100%;">Crear mi cuenta</button>
                </div>
            </form>

            <p style="text-align:center; margin-top:16px; font-size:.9rem;">
                <a href="index.php?ruta=auth/login">¿Ya tienes cuenta? Inicia sesión</a>
            </p>
        </div>
    </div>
    <script src="js/mostrar-password.js"></script>
</body>
</html>
