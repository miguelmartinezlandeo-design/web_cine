import { post } from './api.js?v=3';

// >>> Evitar envíos simultáneos y mostrar los errores del servidor.
export function initComentarios() {
    const form = document.getElementById('form-comentario');
    if (!form) return;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const boton = form.querySelector('button[type="submit"]');
        boton.disabled = true;
        try {
            const data = await post('/ov1/app/procesar/comentar.php', new FormData(form));
            if (data.status !== 'ok') { alert(data.msg || 'No se pudo guardar el comentario.'); return; }
            document.querySelector('.lista-comentarios').insertAdjacentHTML('afterbegin', data.html);
            form.reset();
        } catch (error) {
            alert('No se pudo guardar el comentario. Inténtalo de nuevo.');
        } finally { boton.disabled = false; }
    });
}
