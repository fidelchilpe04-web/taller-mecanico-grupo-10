document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // 0. TOKEN CSRF (rol Seguridad y API REST)
    // Se lee del <meta name="csrf-token"> que imprime app/views/partials/header.php
    // y se reutiliza en todas las llamadas Fetch que modifican datos.
    // ==========================================
    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = metaCsrf ? metaCsrf.getAttribute('content') : '';

    // ==========================================
    // 1. GESTIÓN DE NOTIFICACIONES TOAST
    // ==========================================
    const toast = document.getElementById('toast');
    
    const mostrarToast = (msg) => {
        toast.textContent = msg;
        toast.style.display = 'block';
        
        // Oculta la alerta automáticamente después de 3 segundos
        setTimeout(() => {
            toast.style.display = 'none';
        }, 3000);
    };

    // ==========================================
    // 2. FETCH API PARA CAMBIO DE ESTADO ASÍNCRONO
    // ==========================================
    document.querySelectorAll('.selector-cambio-estado').forEach(select => {
        select.addEventListener('change', function() {
            const idOrden = this.getAttribute('data-id');
            const nuevoEstado = this.value;
            const badge = document.getElementById(`badge-${idOrden}`);
            
            // Empaqueta los datos en formato x-www-form-urlencoded
            const datos = new URLSearchParams();
            datos.append('idOrden', idOrden);
            datos.append('estado', nuevoEstado);
            datos.append('csrf_token', csrfToken);
            
            // Petición asíncrona al backend de PHP
            fetch('index.php?ruta=ordenes/estado', {
                method: 'POST',
                body: datos,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error();
                return res.text();
            })
            .then(() => {
                // Actualiza dinámicamente el badge de estado y su clase CSS
                badge.className = 'ficha-estado est-' + nuevoEstado.toLowerCase().replace(/ /g, '-');
                badge.textContent = nuevoEstado;
                
                mostrarToast(`Orden #${idOrden} actualizada a ${nuevoEstado}`);
                
                // Efecto visual: Desvanece y remueve la orden si ya fue entregada
                if (nuevoEstado === 'Entregado') {
                    const fila = document.getElementById(`fila-orden-${idOrden}`);
                    if (fila) {
                        fila.style.transition = 'opacity 1s ease'; // Suaviza la transición
                        fila.style.opacity = '0.3';
                        setTimeout(() => {
                            fila.remove();
                        }, 1000);
                    }
                }
            })
            .catch(() => {
                mostrarToast('Error al cambiar el estado en el servidor');
            });
        });
    });

    // ==========================================
    // 3. VALIDACIÓN DE FORMULARIOS NATIVOS
    // ==========================================
    const forms = document.querySelectorAll('.form-validar');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const tel = form.querySelector('input[type="tel"]');
            
            // Validación complementaria para números telefónicos
            if (tel && tel.value.length < 9) {
                e.preventDefault();
                alert('Por favor ingrese un número telefónico válido.');
            }
        });
    });
    
});
