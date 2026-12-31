import { post } from './api.js?v=3';

// >>> Una petición por reacción y mensajes para duplicados o errores.
export function initReacciones() {
    document.addEventListener('click', async (event) => {
        const boton = event.target.closest('.reacciones button');
        if (!boton || boton.disabled) return;
        const contenedor = boton.closest('.reacciones');
        const botones = contenedor.querySelectorAll('button');
        botones.forEach(elemento => elemento.disabled = true);
        let conservarBloqueo = false;
        try {
            const data = await post('/ov1/app/procesar/reaccionar.php', {
                id: contenedor.dataset.comentario, tipo: boton.dataset.tipo
            });
            if (data.status === 'ok') {
                Object.keys(data.contador).forEach(tipo => {
                    const elemento = contenedor.querySelector(`button[data-tipo='${tipo}'] span`);
                    if (elemento) elemento.textContent = data.contador[tipo];
                });
                conservarBloqueo = true;
            } else if (data.status === 'ya_reacciono') {
                conservarBloqueo = true;
                alert(data.msg || 'Ya has reaccionado a este comentario.');
            } else alert(data.msg || 'No se pudo guardar la reacción.');
        } catch (error) {
            alert('No se pudo guardar la reacción. Inténtalo de nuevo.');
        } finally {
            if (!conservarBloqueo) botones.forEach(elemento => elemento.disabled = false);
        }
    });
}
