// Agrega un botón "ojo" a cada campo de contraseña para poder ver lo que se
// escribe y comprobar que no hay errores de tipeo. Es solo visual: no cambia
// lo que se envía al servidor.
(function () {
    var ATRIBUTOS = 'width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
        'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';

    // Ojo abierto: la contraseña está oculta (pulsar para mostrarla).
    var ICONO_OJO = '<svg ' + ATRIBUTOS + '>' +
        '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>' +
        '<circle cx="12" cy="12" r="3"/></svg>';

    // Ojo tachado con una raya diagonal: la contraseña se ve (pulsar para ocultarla).
    var ICONO_OJO_TACHADO = '<svg ' + ATRIBUTOS + '>' +
        '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>' +
        '<circle cx="12" cy="12" r="3"/>' +
        '<line x1="3" y1="3" x2="21" y2="21"/></svg>';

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
        boton.innerHTML = ICONO_OJO;
        envoltura.appendChild(boton);

        boton.addEventListener('click', function () {
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            boton.innerHTML = visible ? ICONO_OJO : ICONO_OJO_TACHADO;
            boton.setAttribute('aria-pressed', visible ? 'false' : 'true');
            boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            input.focus();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[type="password"]').forEach(mejorar);
    });
})();
