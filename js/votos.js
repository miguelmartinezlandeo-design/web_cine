import { post } from './api.js?v=3';

// >>> Bloquear los botones durante la petición y comunicar el resultado.
export function initVotos() {
    document.addEventListener('click', async (event) => {
        const boton = event.target.closest('.votos-form button');
        if (!boton || boton.disabled) return;
        const botones = document.querySelectorAll('.votos-form button');
        botones.forEach(elemento => elemento.disabled = true);
        let conservarBloqueo = false;
        try {
            const data = await post('/ov1/app/procesar/votar.php', { id: boton.dataset.id, tipo: boton.dataset.tipo });
            if (data.status === 'ok') {
                document.getElementById('likes-count').textContent = data.likes;
                document.getElementById('dislikes-count').textContent = data.dislikes;
                conservarBloqueo = true;
            } else if (data.status === 'ya_voto') {
                conservarBloqueo = true;
                alert(data.msg || 'Ya has votado.');
            } else alert(data.msg || 'No se pudo registrar el voto.');
        } catch (error) {
            alert('No se pudo registrar el voto. Inténtalo de nuevo.');
        } finally {
            if (!conservarBloqueo) botones.forEach(elemento => elemento.disabled = false);
        }
    });
}
