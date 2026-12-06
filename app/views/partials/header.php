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
                    <a href="index.php?ruta=compras" class="nav-link <?= (str_contains($r, 'compra') || str_contains($r, 'proveedor')) ? 'active' : '' ?>">
                        🚚 Compras
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=promociones" class="nav-link <?= str_contains($r, 'promocion') ? 'active' : '' ?>">
                        🏷️ Promociones
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=categorias" class="nav-link <?= str_contains($r, 'categoria') ? 'active' : '' ?>">
                        🗂️ Categorías
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=ventas" class="nav-link <?= (str_contains($r, 'ventas') || str_contains($r, 'factura')) ? 'active' : '' ?>">
                        💵 Ventas
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=clientes" class="nav-link <?= str_contains($r, 'cliente') ? 'active' : '' ?>">
                        👥 Clientes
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
                    <a href="index.php?ruta=dashboard" class="nav-link <?= str_contains($r, 'dashboard') ? 'active' : '' ?>">
                        📊 Dashboard
                    </a>
                </li>
                <li>
                    <a href="index.php?ruta=auditoria" class="nav-link <?= str_contains($r, 'auditoria') ? 'active' : '' ?>">
                        🛡️ Auditoría
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

    </aside>

    <!-- Inicio del contenido principal -->
    <main class="main-content">
<?php \App\Core\Mantenimiento::mostrarAvisoAdmin(); ?>
<?php if ($usuarioActual): ?>
        <div class="barra-staff"><?php include __DIR__ . '/topbar_cuenta.php'; ?></div>
        <?php include __DIR__ . '/aviso_correo.php'; ?>
<?php endif; ?>
<?php \App\Core\Auth::mostrarFlash(); ?>
