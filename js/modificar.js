document.addEventListener("DOMContentLoaded", function(){

                                                                    setTimeout(()=>{
                                                                        const msg = document.querySelector('.mensaje-ok');
                                                                        if(msg) msg.style.display='none';
                                                                    },3000);
                                        
                                document.querySelectorAll('.admin-tab').forEach(tab=>{

                                    tab.addEventListener('click',()=>{

                                        document.querySelectorAll('.admin-tab')
                                        .forEach(t=>t.classList.remove('active'));

                                        document.querySelectorAll('.tab-content')
                                        .forEach(c=>c.classList.remove('active'));

                                        tab.classList.add('active');

                                        const idTab = 'tab-'+tab.dataset.tab;

                                        document.getElementById(idTab)
                                        .classList.add('active');

                                        // guardar tab en memoria del navegador
                                        localStorage.setItem("adminTab", tab.dataset.tab);

                                    });

                                });


                                        const tabGuardado = localStorage.getItem("adminTab");

                                        if(tabGuardado){

                                            const tab = document.querySelector(`[data-tab="${tabGuardado}"]`);

                                            if(tab){
                                                tab.click();
                                            }

                                        }



// >>> Guardar el orden con arrastre o botones, incluso sin la biblioteca externa.
const lista = document.getElementById("sortable-subnoticias");
const resultado = document.getElementById("resultado-orden");
if (lista) {
    let guardando = false;
    let anterior = Array.from(lista.children);
    async function guardarOrden() {
        if (guardando) return;
        guardando = true;
        const orden = Array.from(lista.querySelectorAll('.sub-box')).map((el, i) => ({id: el.dataset.id, orden: i + 1}));
        try {
            const respuesta = await fetch(APP.baseUrl + 'admin/adminmodificar/ordenar_sub.php', {
                method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': APP.csrf}, body: JSON.stringify(orden)
            });
            const datos = await respuesta.json();
            if (!respuesta.ok || datos.status !== 'ok') throw new Error(datos.msg || 'No se pudo guardar el orden.');
            anterior = Array.from(lista.children);
            resultado.textContent = 'Orden guardado correctamente.';
        } catch (error) {
            anterior.forEach(el => lista.appendChild(el));
            resultado.textContent = error.message;
        } finally {
            guardando = false;
        }
    }
    lista.addEventListener('click', event => {
        const boton = event.target.closest('.subir-sub, .bajar-sub');
        if (!boton || guardando) return;
        const tarjeta = boton.closest('.sub-box');
        const vecina = boton.classList.contains('subir-sub') ? tarjeta.previousElementSibling : tarjeta.nextElementSibling;
        if (!vecina) return;
        if (boton.classList.contains('subir-sub')) lista.insertBefore(tarjeta, vecina);
        else lista.insertBefore(vecina, tarjeta);
        guardarOrden();
    });
    if (typeof Sortable !== 'undefined') {
        new Sortable(lista, {animation: 150, onMove: () => !guardando, onEnd: guardarOrden});
    }
}

document.querySelectorAll("input[name='youtube_sub']").forEach(input=>{

                                                                input.addEventListener("input",function(){

                                                                    const valor = this.value.trim();
                                                                    const errorId = this.dataset.error;

                                                                    let errorBox = document.getElementById(errorId);

                                                                    if(!errorBox){
                                                                        errorBox = document.createElement("div");
                                                                        errorBox.id = errorId;
                                                                        errorBox.style.color="red";
                                                                        errorBox.style.fontSize="12px";
                                                                        this.after(errorBox);
                                                                    }

                                                                    if(valor === ""){
                                                                        errorBox.innerHTML="";
                                                                        return;
                                                                    }

                                                                    const regex = /^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\/.+$/;

                                                                    if(!regex.test(valor)){
                                                                        errorBox.innerHTML="⚠️ Enlace YouTube inválido";
                                                                    }else{
                                                                        errorBox.innerHTML="";
                                                                    }

                                                                });

                                                            });
                               
                                                        });