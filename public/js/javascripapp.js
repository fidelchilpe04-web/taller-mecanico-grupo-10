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
    // 2.1 FETCH A LA API REST DE REPUESTOS (api/repuestos.php)
    // Botones +/- de "Inventario de Repuestos": ajustan el stock llamando
    // directamente al endpoint REST (PUT) sin recargar la página.
    // ==========================================
    document.querySelectorAll('.ajuste-stock').forEach(contenedor => {
        const idRepuesto = contenedor.getAttribute('data-id');
        const umbral = parseInt(contenedor.getAttribute('data-umbral'), 10) || 0;
        const spanValor = contenedor.querySelector('.valor-stock');
        const badge = document.getElementById(`badge-stock-${idRepuesto}`);

        const ajustar = (delta) => {
            const actual = parseInt(spanValor.textContent, 10) || 0;
            const nuevoStock = Math.max(0, actual + delta);

            fetch(`api/repuestos.php?id=${idRepuesto}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ stock: nuevoStock }),
            })
                .then(res => {
                    if (!res.ok) throw new Error();
                    return res.json();
                })
                .then(respuesta => {
                    const stockActualizado = respuesta.data.Stock;
                    spanValor.textContent = stockActualizado;

                    if (badge) {
                        // Mismo esquema de 3 niveles que el PHP al cargar la página:
                        // 0 unidades = Sin Stock, <= umbral = Pedido Crítico, resto = Abastecido.
                        let etiqueta, colorTexto, colorFondo;
                        if (stockActualizado === 0) {
                            etiqueta = 'Sin Stock';
                            colorTexto = 'var(--danger)';
                            colorFondo = 'rgba(239, 83, 80, 0.15)';
                        } else if (stockActualizado <= umbral) {
                            etiqueta = 'Pedido Crítico';
                            colorTexto = 'var(--warn)';
                            colorFondo = 'rgba(240, 180, 41, 0.15)';
                        } else {
                            etiqueta = 'Abastecido';
                            colorTexto = 'var(--ok)';
                            colorFondo = 'rgba(62, 207, 142, 0.15)';
                        }
                        badge.textContent = etiqueta;
                        badge.style.background = colorFondo;
                        badge.style.color = colorTexto;

                        // La celda de cantidad usa el mismo color que la insignia
                        spanValor.closest('.ajuste-stock').style.color = colorTexto;
                    }

                    mostrarToast(`Stock actualizado: ${stockActualizado} unidades`);
                })
                .catch(() => mostrarToast('Error al actualizar el stock en el servidor'));
        };

        const btnMas = contenedor.querySelector('.btn-stock-mas');
        const btnMenos = contenedor.querySelector('.btn-stock-menos');
        if (btnMas) btnMas.addEventListener('click', () => ajustar(1));
        if (btnMenos) btnMenos.addEventListener('click', () => ajustar(-1));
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
