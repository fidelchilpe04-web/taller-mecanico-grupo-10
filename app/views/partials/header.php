<?php 
// Usuario en sesión (rol Seguridad y API REST): estas vistas ya solo se
// renderizan detrás de Auth::requerirLogin(), así que siempre hay usuario.
// Las declaraciones "use" deben ir antes de cualquier otro código del archivo.
use App\Core\Auth;
use App\Core\Csrf;

// Detecta la ruta actual o define 'vehiculos' por defecto
$r = $_GET['ruta'] ?? 'vehiculos';
$usuarioActual = Auth::usuario();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token()) ?>">
    <title>Control de Taller Mecánico</title>
    <?php
    $rutaCss = __DIR__ . '/../../../public/css/estilos.css';
    $versionCss = file_exists($rutaCss) ? filemtime($rutaCss) : time();
    ?>
    <link rel="stylesheet" href="css/estilos.css?v=<?= $versionCss ?>">
    <link rel="icon" type="image/png" href="img/favicon.png">
</head>
<body>

    <!-- Barra lateral de navegación -->
    <aside class="sidebar">
        <div class="logo-taller">⚙️ Taller Mecánico</div>
        <nav>
            <ul class="nav-menu">
                <li>
                    <a href="index.php?ruta=vehiculos" class="nav-link <?= str_contains($r, 'vehiculo') ? 'active' : '' ?>">
                        🚗 Vehículos
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=ordenes" class="nav-link <?= str_contains($r, 'orden') ? 'active' : '' ?>">
                        📋 Órdenes Activas
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=repuestos" class="nav-link <?= str_contains($r, 'repuesto') ? 'active' : '' ?>">
                        📦 Repuestos
                    </a>
                </li>
                <?php if ($usuarioActual && in_array($usuarioActual['rol'], ['Admin', 'Recepcion'], true)): ?>
                <li>
                    <a href="index.php?ruta=promociones" class="nav-link <?= str_contains($r, 'promocion') ? 'active' : '' ?>">
                        🏷️ Promociones
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($usuarioActual && $usuarioActual['rol'] === 'Admin'): ?>
                <li>
                    <a href="index.php?ruta=mecanicos" class="nav-link <?= str_contains($r, 'mecanico') ? 'active' : '' ?>">
                        🔧 Mecánicos
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($usuarioActual && $usuarioActual['rol'] === 'Admin'): ?>
                <li>
                    <a href="index.php?ruta=auth/registrar" class="nav-link <?= str_contains($r, 'auth/registrar') ? 'active' : '' ?>">
                        👤 Usuarios
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=clientes" class="nav-link <?= str_contains($r, 'cliente') ? 'active' : '' ?>">
                        👥 Clientes
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <?php if ($usuarioActual): ?>
        <div class="usuario-sesion" style="margin-top:auto; padding:16px; border-top:1px solid var(--border); font-size:.85rem;">
            <div style="font-weight:600;"><?= htmlspecialchars($usuarioActual['nombre']) ?></div>
            <div style="color:var(--text-muted); margin-bottom:10px;"><?= htmlspecialchars($usuarioActual['rol']) ?></div>
            <a href="index.php?ruta=auth/cambiar-password" class="btn btn-secondary" style="display:block; text-align:center; padding:8px; margin-bottom:8px;">Cambiar contraseña</a>
            <a href="index.php?ruta=auth/logout" class="btn btn-secondary" style="display:block; text-align:center; padding:8px;">Cerrar sesión</a>
        </div>
        <?php endif; ?>
    </aside>

    <!-- Inicio del contenido principal -->
    <main class="main-content">
<?php \App\Core\Mantenimiento::mostrarAvisoAdmin(); ?>
<?php \App\Core\Auth::mostrarFlash(); ?>
