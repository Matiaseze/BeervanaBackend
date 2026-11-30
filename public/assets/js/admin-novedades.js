const novedades = document.querySelector('.admin-novedades');

if (novedades) {
    const campana = novedades.querySelector('.admin-novedades-campana');
    const contador = novedades.querySelector('.admin-novedades-contador');
    const panel = novedades.querySelector('.admin-novedades-panel');
    const lista = panel.querySelector('.admin-novedades-lista');
    const estado = panel.querySelector('.admin-novedades-estado');
    const toast = novedades.querySelector('.admin-novedades-toast');
    const anuncio = novedades.querySelector('.admin-novedades-anuncio');
    const cerrar = novedades.querySelector('.admin-novedades-cerrar');
    const revisar = novedades.querySelector('.admin-novedades-revisar');
    let temporizador;
    let consulta;
    let pedidosAnteriores;
    let listaAnterior;

    function cerrarToast() {
        temporizador?.cancel();
        toast.hidden = true;
        if (toast.contains(document.activeElement)) campana.focus();
    }

    function cerrarPanel() {
        panel.hidden = true;
        campana.setAttribute('aria-expanded', 'false');
    }

    function abrirPanel() {
        cerrarToast();
        panel.hidden = false;
        campana.setAttribute('aria-expanded', 'true');
        actualizarNovedades();
    }

    function mostrarResumenIngreso(datos) {
        const resumen = [
            datos.agotadas && (datos.agotadas === 1 ? '1 cerveza sin stock' : `${datos.agotadas} cervezas sin stock`),
            datos.bajas && `${datos.bajas} con stock bajo`,
            datos.sinLeer && (datos.sinLeer === 1 ? '1 notificación sin leer' : `${datos.sinLeer} notificaciones sin leer`),
        ].filter(Boolean).join(' · ');
        if (!resumen || !panel.hidden) return;

        mostrarToast('Tenés novedades para revisar', resumen);
    }

    function avisarPedidos(pedidos) {
        const nuevos = pedidos.filter(pedido => pedidosAnteriores?.has(pedido.codigo)
            ? pedidosAnteriores.get(pedido.codigo) !== pedido.estado
            : pedidosAnteriores !== undefined);
        pedidosAnteriores = new Map(pedidos.map(pedido => [pedido.codigo, pedido.estado]));

        if (nuevos.length === 1) {
            const [pedido] = nuevos;
            const titulo = pedido.estado === 'confirmado' ? 'Pedido confirmado' : 'Pago online iniciado';
            mostrarToast(titulo, pedido.codigo, true);
        } else if (nuevos.length > 1) {
            const confirmados = nuevos.filter(pedido => pedido.estado === 'confirmado').length;
            const pendientes = nuevos.length - confirmados;
            const resumen = [
                confirmados && (confirmados === 1 ? '1 confirmado' : `${confirmados} confirmados`),
                pendientes && `${pendientes} con pago online iniciado`,
            ].filter(Boolean).join(' · ');
            mostrarToast('Novedades de pedidos', resumen, true);
        }
    }

    function mostrarToast(titulo, resumen, avisoPedido = false) {
        temporizador?.cancel();
        toast.toggleAttribute('data-aviso-pedido', avisoPedido);
        toast.querySelector('#titulo-aviso-novedades').textContent = titulo;
        toast.querySelector('.admin-novedades-resumen').textContent = resumen;
        toast.hidden = false;
        anuncio.textContent = `${titulo}. ${resumen}.`;
        const progreso = toast.querySelector('.admin-novedades-tiempo');
        const movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        progreso.hidden = movimientoReducido;
        temporizador = progreso.animate(
            [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }],
            { duration: 12000, fill: 'forwards' },
        );
        temporizador.onfinish = cerrarToast;
        if (toast.matches(':hover, :focus-within')) temporizador.pause();
    }

    function reanudarToast() {
        if (!toast.matches(':hover, :focus-within')) temporizador?.play();
    }

    function renderizar(datos) {
        contador.hidden = datos.sinLeer === 0;
        contador.textContent = datos.sinLeer > 99 ? '99+' : datos.sinLeer;
        campana.setAttribute('aria-label', datos.sinLeer ? `Notificaciones, ${datos.sinLeer} sin leer` : 'Notificaciones');

        estado.textContent = datos.notificaciones.length ? '' : 'No hay notificaciones recientes.';
        const contenido = JSON.stringify(datos.notificaciones);
        if (contenido === listaAnterior) return;
        listaAnterior = contenido;
        const enlaceEnFoco = lista.contains(document.activeElement) ? document.activeElement.href : null;
        lista.replaceChildren();

        for (const aviso of datos.notificaciones) {
            const fila = document.createElement('li');
            const enlace = document.createElement('a');
            const titulo = document.createElement('strong');
            const codigo = document.createElement('small');

            enlace.href = aviso.url;
            titulo.textContent = aviso.titulo;
            codigo.textContent = aviso.leido ? aviso.codigo : `${aviso.codigo} · Sin leer`;
            enlace.toggleAttribute('data-sin-leer', !aviso.leido);
            const texto = document.createElement('span');
            const flecha = document.createElement('i');
            flecha.className = 'fas fa-chevron-right';
            flecha.setAttribute('aria-hidden', 'true');
            texto.append(titulo, codigo);
            enlace.append(texto, flecha);
            fila.append(enlace);
            lista.append(fila);
            if (enlace.href === enlaceEnFoco) enlace.focus({ preventScroll: true });

            if (!aviso.leido) {
                enlace.addEventListener('click', async (evento) => {
                    if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
                    evento.preventDefault();
                    try {
                        await fetch(aviso.lectura, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': novedades.dataset.csrf, Accept: 'application/json' },
                            signal: AbortSignal.timeout(2500),
                        });
                    } catch {
                        // El pedido sigue accesible si falla el registro de lectura.
                    } finally {
                        window.location.assign(enlace.href);
                    }
                });
            }
        }
    }

    async function actualizarNovedades() {
        if (consulta) return consulta;

        if (!lista.children.length) estado.textContent = 'Cargando notificaciones…';
        consulta = (async () => {
            try {
                const respuesta = await fetch(novedades.dataset.url, {
                    headers: { Accept: 'application/json' },
                    signal: AbortSignal.timeout(10000),
                });
                if (!respuesta.ok) throw new Error('Error al consultar novedades');
                const datos = await respuesta.json();
                renderizar(datos);
                if (novedades.dataset.toast === '1') {
                    novedades.dataset.toast = '0';
                    mostrarResumenIngreso(datos);
                }
                avisarPedidos(datos.pedidosActivos ?? []);
            } catch {
                estado.textContent = 'No se pudieron cargar las notificaciones. Abrí la campana para reintentar.';
            } finally {
                consulta = null;
            }
        })();

        return consulta;
    }

    campana.addEventListener('click', () => panel.hidden ? abrirPanel() : cerrarPanel());
    revisar.addEventListener('click', abrirPanel);
    cerrar.addEventListener('click', cerrarToast);
    toast.addEventListener('pointerenter', () => temporizador?.pause());
    toast.addEventListener('pointerleave', reanudarToast);
    toast.addEventListener('focusin', () => temporizador?.pause());
    toast.addEventListener('focusout', () => requestAnimationFrame(reanudarToast));
    document.addEventListener('click', (evento) => {
        if (!novedades.contains(evento.target)) cerrarPanel();
    });
    novedades.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (!toast.hidden && toast.contains(evento.target)) {
            cerrarToast();
        } else if (!panel.hidden) {
            cerrarPanel();
            campana.focus();
        } else if (!toast.hidden) {
            cerrarToast();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) actualizarNovedades();
    });
    window.setInterval(() => {
        if (!document.hidden) actualizarNovedades();
    }, 15000);
    actualizarNovedades();
}
