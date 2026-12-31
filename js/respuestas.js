import { post } from './api.js?v=3';

// >>> Respuestas de un nivel con los mismos límites del comentario.
export function initRespuestas() {
    document.addEventListener('click', (event) => {
        const boton = event.target.closest('.btn-responder');
        if (!boton) return;
        const comentario = boton.closest('.comentario-item');
        const respuestas = comentario.querySelector('.respuestas');
        if (respuestas.querySelector('.form-respuesta')) return;
        const form = document.createElement('form');
        form.classList.add('form-respuesta');
        form.innerHTML = `
            <input type="hidden" name="parent_id" value="${comentario.dataset.id}">
            <input type="text" name="nombre" placeholder="Tu nombre" maxlength="80" required>
            <textarea name="comentario" placeholder="Responder..." maxlength="200" required></textarea>
            <button type="submit">Enviar</button>`;
        respuestas.appendChild(form);
    });
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.classList.contains('form-respuesta')) return;
        event.preventDefault();
        const boton = form.querySelector('button[type="submit"]');
        boton.disabled = true;
        const datos = new FormData(form);
        datos.set('id', document.getElementById('id-noticia').value);
        try {
            const data = await post('/ov1/app/procesar/comentar.php', datos);
            if (data.status !== 'ok') { alert(data.msg || 'No se pudo guardar la respuesta.'); return; }
            form.closest('.respuestas').insertAdjacentHTML('beforeend', data.html);
            form.remove();
        } catch (error) {
            alert('No se pudo guardar la respuesta. Inténtalo de nuevo.');
        } finally { boton.disabled = false; }
    });
}
