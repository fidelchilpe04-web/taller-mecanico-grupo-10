<?php
// Aviso permanente (no es un error) para quien entró sin confirmar su correo.
use App\Core\Auth;
$uAviso = $usuarioActual ?? Auth::usuario();
if ($uAviso && empty($uAviso['verificado']) && ($_GET['ruta'] ?? '') !== 'cuenta/verificar-correo'): ?>
<div class="alert-warn aviso-correo">
    <span>⚠️ <strong>Tu correo aún no está confirmado.</strong> Puedes usar tu cuenta con normalidad, pero si olvidas tu contraseña
    no podremos enviarte el código para recuperarla y podrías perder el acceso a tu cuenta.</span>
    <a href="index.php?ruta=cuenta/verificar-correo" class="btn btn-primary" style="padding:6px 12px; white-space:nowrap;">Confirmar ahora</a>
</div>
<?php endif; ?>
