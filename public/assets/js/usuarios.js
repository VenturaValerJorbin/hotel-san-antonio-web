// Busca personal sin recargar la página. La ruta conserva la autenticación y permisos del servidor.
(() => {
    'use strict';
    const form = document.getElementById('buscarUsuarios');
    if (!form) return;
    const input = form.elements.namedItem('buscar');
    const tabla = document.getElementById('tablaUsuarios');
    const paginacion = document.getElementById('paginacionUsuarios');
    const estado = document.getElementById('estadoBusquedaUsuarios');
    let temporizador;
    let controlador;
    let solicitudActual = 0;

    const celda = (fila, valor) => {
        const td = document.createElement('td');
        td.textContent = valor;
        fila.appendChild(td);
        return td;
    };
    const dibujar = ({ data, meta }) => {
        tabla.replaceChildren();
        if (!data.length) {
            const fila = tabla.insertRow();
            const vacia = celda(fila, 'No se encontraron usuarios.');
            vacia.colSpan = 5;
            vacia.className = 'text-center text-muted py-4';
        }
        for (const usuario of data) {
            const fila = tabla.insertRow();
            const nombre = celda(fila, usuario.nombres);
            if (Number(usuario.id) === Number(form.dataset.actual)) {
                const marca = document.createElement('span');
                marca.className = 'badge text-bg-light ms-1';
                marca.textContent = 'Tú';
                nombre.appendChild(marca);
            }
            celda(fila, usuario.correo);
            celda(fila, usuario.rol.charAt(0).toUpperCase() + usuario.rol.slice(1));
            const estadoCelda = fila.insertCell();
            const badge = document.createElement('span');
            badge.className = 'badge ' + (usuario.activo ? 'text-bg-success' : 'text-bg-secondary');
            badge.textContent = usuario.activo ? 'Activo' : 'Inactivo';
            estadoCelda.appendChild(badge);
            const acciones = fila.insertCell();
            const enlace = document.createElement('a');
            enlace.className = 'btn btn-sm btn-outline-secondary';
            enlace.href = form.dataset.editar + '/' + encodeURIComponent(usuario.id) + '/edit';
            enlace.textContent = 'Editar';
            enlace.setAttribute('aria-label', 'Editar a ' + usuario.nombres);
            acciones.appendChild(enlace);
        }
        paginacion.replaceChildren();
        if (meta.ultima_pagina > 1) {
            for (const [etiqueta, pagina] of [['Anterior', meta.pagina - 1], ['Siguiente', meta.pagina + 1]]) {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'btn btn-sm btn-outline-secondary me-2';
                boton.textContent = etiqueta;
                boton.disabled = pagina < 1 || pagina > meta.ultima_pagina;
                boton.addEventListener('click', () => buscar(pagina));
                paginacion.appendChild(boton);
            }
            const contador = document.createElement('span');
            contador.textContent = `Página ${meta.pagina} de ${meta.ultima_pagina}`;
            paginacion.appendChild(contador);
        }
        estado.textContent = `${meta.total} usuario(s) encontrado(s).`;
    };
    const buscar = async (pagina = 1) => {
        controlador?.abort();
        controlador = new AbortController();
        const numero = ++solicitudActual;
        const url = new URL(form.dataset.api, location.href);
        const texto = input.value.trim();
        if (texto) url.searchParams.set('q', texto);
        url.searchParams.set('page', String(pagina));
        estado.textContent = 'Buscando usuarios…';
        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controlador.signal,
            });
            if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
            const datos = await respuesta.json();
            if (numero === solicitudActual) dibujar(datos);
        } catch (error) {
            if (error.name !== 'AbortError' && numero === solicitudActual) {
                estado.textContent = 'No se pudieron cargar los usuarios. Intenta nuevamente.';
            }
        }
    };
    input.addEventListener('input', () => {
        clearTimeout(temporizador);
        controlador?.abort();
        temporizador = setTimeout(() => buscar(), 400);
    });
    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        clearTimeout(temporizador);
        buscar();
    });
})();
