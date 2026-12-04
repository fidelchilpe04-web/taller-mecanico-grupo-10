<?php
// Cabecera compartida de las pantallas públicas de código (verificar correo / cambiar contraseña).
// Espera $tituloPagina. El token CSRF siempre existe porque Auth::iniciar() ya corrió en index.php.
use App\Core\Auth;
use App\Core\Csrf;

$csrfToken = Csrf::token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina) ?> — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
    <style>
        body { align-items: center; justify-content: center; padding: 20px; }
        .auth-wrap { width: 100%; max-width: 420px; }
        .auth-logo { text-align: center; font-size: 1.4rem; font-weight: 700; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="auth-wrap">
        <div class="auth-logo">⚙️ Taller Mecánico</div>
        <div class="card">
            <h2 class="titulo-seccion" style="margin-bottom:16px;"><?= htmlspecialchars($tituloPagina) ?></h2>
            <?php Auth::mostrarFlash(); ?>
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
