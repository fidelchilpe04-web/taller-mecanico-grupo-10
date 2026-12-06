<?php
// Menú de cuenta (avatar + panel desplegable), igual para Cliente, Mecánico, Recepción y Admin.
// Arriba en la barra queda solo lo más usado; lo demás vive aquí.
use App\Core\Auth;

$u = $usuarioActual ?? Auth::usuario();
$esClienteMenu = $u['rol'] === 'Cliente';
$partes = preg_split('/\s+/', trim($u['nombre'])) ?: [''];
$iniciales = mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : ''));
$nCarrito = 0;
if ($esClienteMenu) {
    try {
        $nCarrito = (new \App\Models\CarritoRepository())->contarPorUsuario((int) $u['id']);
    } catch (\Throwable $e) {
        $nCarrito = 0;
    }
}
$rutaActual = $_GET['ruta'] ?? '';
?>
<div class="cuenta-menu">
    <button type="button" class="cuenta-boton" id="cuenta-boton" aria-haspopup="true" aria-expanded="false" aria-controls="cuenta-panel">
        <span class="cuenta-avatar"><?= htmlspecialchars($iniciales) ?>
            <?php if ($nCarrito > 0): ?><span class="cuenta-badge"><?= $nCarrito ?></span><?php endif; ?>
            <?php if (empty($u['verificado'])): ?><span class="cuenta-alerta" title="Correo sin confirmar">!</span><?php endif; ?>
        </span>
        <span class="cuenta-flecha" aria-hidden="true">▾</span>
    </button>
    <div class="cuenta-panel" id="cuenta-panel" hidden>
        <div class="cuenta-cabecera">
            <strong><?= htmlspecialchars($u['nombre']) ?></strong>
            <small><?= htmlspecialchars($u['correo']) ?></small>
            <small class="cuenta-rol"><?= htmlspecialchars($u['rol'] === 'Recepcion' ? 'Recepción' : ($u['rol'] === 'Mecanico' ? 'Mecánico' : $u['rol'])) ?></small>
        </div>
        <?php if ($esClienteMenu): ?>
            <a href="index.php?ruta=cliente/carrito">🛒 Carrito<?= $nCarrito > 0 ? ' (' . $nCarrito . ')' : '' ?></a>
            <a href="index.php?ruta=cliente/pedidos">🧾 Mis compras</a>
            <hr>
        <?php endif; ?>
        <?php if (empty($u['verificado'])): ?>
            <a href="index.php?ruta=cuenta/verificar-correo" class="cuenta-aviso">⚠️ Confirmar mi correo</a>
        <?php endif; ?>
        <a href="index.php?ruta=cuenta/correo">✉️ Cambiar correo</a>
        <a href="index.php?ruta=auth/cambiar-password">🔑 Cambiar contraseña</a>
        <hr>
        <a href="index.php?ruta=auth/logout">⎋ Cerrar sesión</a>
    </div>
</div>
<script>
(function () {
    var boton = document.getElementById('cuenta-boton'), panel = document.getElementById('cuenta-panel');
    function abrir(si) { panel.hidden = !si; boton.setAttribute('aria-expanded', si ? 'true' : 'false'); }
    boton.addEventListener('click', function (e) { e.stopPropagation(); abrir(panel.hidden); });
    document.addEventListener('click', function (e) { if (!panel.contains(e.target)) abrir(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { abrir(false); boton.focus(); } });
})();
</script>
