// Envía el formulario como JSON; Laravel sigue validando y autorizando en el servidor.
(() => {
    'use strict';
    const form = document.getElementById('formUsuario');
    if (!form) return;
    const boton = form.querySelector('button[type="submit"]');
    const cajaErrores = document.getElementById('erroresApiUsuario');

    const mostrarError = (mensajes) => {
        cajaErrores.replaceChildren();
        const lista = document.createElement('ul');
        lista.className = 'mb-0';
        for (const mensaje of mensajes) {
            const item = document.createElement('li');
            item.textContent = mensaje;
            lista.appendChild(item);
        }
        cajaErrores.appendChild(lista);
        cajaErrores.classList.remove('d-none');
        cajaErrores.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (boton.disabled) return;
        cajaErrores.classList.add('d-none');
        form.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        const datos = new FormData(form);
        const token = datos.get('_token');
        const cuerpo = {};
        for (const nombre of ['nombres', 'correo', 'rol_id', 'activo', 'password', 'password_confirmation']) {
            cuerpo[nombre] = datos.get(nombre) ?? '';
        }
        boton.disabled = true;
        boton.textContent = 'Guardando…';
        try {
            const respuesta = await fetch(form.dataset.api, {
                method: form.dataset.metodo,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(cuerpo),
            });
            if (respuesta.ok) {
                window.location.assign(form.dataset.volver);
                return;
            }
            if (respuesta.status === 422) {
                const resultado = await respuesta.json();
                const errores = resultado.errors || {};
                for (const nombre of Object.keys(errores)) {
                    form.elements.namedItem(nombre)?.classList.add('is-invalid');
                }
                mostrarError(Object.values(errores).flat());
            } else if (respuesta.status === 401 || respuesta.status === 419) {
                mostrarError(['Tu sesión venció. Recarga la página e inicia sesión nuevamente.']);
            } else if (respuesta.status === 403) {
                mostrarError(['Tu cuenta no tiene permiso para guardar usuarios.']);
            } else {
                mostrarError(['No se pudo guardar el usuario. Intenta nuevamente.']);
            }
        } catch {
            mostrarError(['No se pudo conectar con el servidor. Intenta nuevamente.']);
        } finally {
            boton.disabled = false;
            boton.textContent = 'Guardar usuario';
        }
    });
})();
