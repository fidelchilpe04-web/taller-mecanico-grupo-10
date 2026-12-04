<?php
use App\Core\Auth;
$usuarioActual = Auth::usuario();
if ($usuarioActual && $usuarioActual['rol'] === 'Cliente') {
    $urlVolver = 'index.php?ruta=cliente/panel';
} elseif ($usuarioActual) {
    $urlVolver = 'index.php?ruta=inicio';
} else {
    $urlVolver = 'index.php?ruta=auth/login';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso no disponible — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
    <style>
        body { align-items: center; justify-content: center; padding: 20px; text-align: center; }
        .bloqueo-wrap { max-width: 420px; }
        .bloqueo-icono { font-size: 3rem; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="bloqueo-wrap card">
        <div class="bloqueo-icono">🔒</div>
        <h2 class="titulo-seccion" style="margin-bottom:10px;">No tienes acceso a esta área</h2>
        <p style="color:var(--text-muted); margin-bottom:20px;">
            Esta sección no está disponible para tu tipo de cuenta.
        </p>
        <a href="<?= htmlspecialchars($urlVolver) ?>" class="btn btn-primary">Volver</a>
    </div>
</body>
</html>
