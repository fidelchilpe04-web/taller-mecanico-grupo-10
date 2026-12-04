<?php
use App\Core\Mantenimiento;
$mensaje = Mantenimiento::mensaje();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Sitio en mantenimiento — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
    <style>
        body { align-items: center; justify-content: center; padding: 20px; text-align: center; }
        .mant-wrap { max-width: 460px; }
        .mant-icono { font-size: 3.5rem; margin-bottom: 10px; }
        .mant-acceso { margin-top: 22px; font-size: .8rem; }
        .mant-acceso a { color: var(--text-muted); }
    </style>
</head>
<body>
    <div class="mant-wrap card">
        <div class="mant-icono">🚧</div>
        <h2 class="titulo-seccion" style="margin-bottom:10px;">Sitio en mantenimiento</h2>
        <p style="color:var(--text-muted); margin-bottom:8px;"><?= htmlspecialchars($mensaje) ?></p>
        <p style="color:var(--text-muted); font-size:.9rem;">
            Por favor, vuelve a intentarlo en unos minutos. Gracias por tu paciencia.
        </p>
        <p class="mant-acceso"><a href="index.php?ruta=auth/login">Acceso de administradores</a></p>
    </div>
</body>
</html>
