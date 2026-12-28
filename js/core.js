import { initVotos } from './votos.js?v=3';
import { initComentarios } from './comentarios.js?v=3';
import { initRespuestas } from './respuestas.js?v=3';
import { initReacciones } from './reacciones.js?v=3';


document.addEventListener("DOMContentLoaded", ()=>{

    initVotos();
    initComentarios();
    initRespuestas();
    initReacciones();

});
