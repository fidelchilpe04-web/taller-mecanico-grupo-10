    </main> <!-- Cierre de .main-content -->

    <!-- Contenedor dinámico para alertas asíncronas -->
    <div id="toast" class="toast-notif"></div>

    <!-- Scripts del sistema -->
    <?php
    // Cache-busting: el "?v=" cambia automáticamente cada vez que se
    // modifica javascripapp.js, para que el navegador SIEMPRE cargue la
    // versión más reciente en vez de quedarse con una copia en caché.
    $rutaJs = __DIR__ . '/../../../public/js/javascripapp.js';
    $versionJs = file_exists($rutaJs) ? filemtime($rutaJs) : time();
    ?>
    <script src="js/javascripapp.js?v=<?= $versionJs ?>"></script>
<script src="js/mostrar-password.js"></script>
</body>
</html>
