// Agrega un botón "ojo" a cada campo de contraseña para poder ver lo que se
// escribe y comprobar que no hay errores de tipeo. Es solo visual: no cambia
// lo que se envía al servidor.
(function () {
    function mejorar(input) {
        if (input.dataset.ojo === '1') return;
        input.dataset.ojo = '1';

        var envoltura = document.createElement('div');
        envoltura.className = 'password-envoltura';
        input.parentNode.insertBefore(envoltura, input);
        envoltura.appendChild(input);

        var boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'password-ojo';
        boton.setAttribute('aria-label', 'Mostrar contraseña');
        boton.setAttribute('aria-pressed', 'false');
        boton.textContent = '👁';
        envoltura.appendChild(boton);

        boton.addEventListener('click', function () {
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            boton.textContent = visible ? '👁' : '🙈';
            boton.setAttribute('aria-pressed', visible ? 'false' : 'true');
            boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            input.focus();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[type="password"]').forEach(mejorar);
    });
})();
