// >>> Datos de ejemplo y estado local de la vista previa
const films = [
  { id: 'inception', title: 'Inception', year: 2010, minutes: 148, genre: 'Ciencia ficción', area: 'Mente & intriga', tag: 'Sueños', hook: 'Un ladrón se adentra en los sueños para implantar una idea imposible.', poster: '1789891652_inception.webp' },
  { id: 'alien', title: 'Alien', year: 1979, minutes: 117, genre: 'Terror', area: 'Terror & tensión', tag: 'Supervivencia', hook: 'Una tripulación aislada afronta una amenaza desconocida en el espacio.', poster: '1789890221_alien.webp' },
  { id: 'interstellar', title: 'Interstellar', year: 2014, minutes: 169, genre: 'Ciencia ficción', area: 'Mente & intriga', tag: 'Viaje temporal', hook: 'Una misión imposible une el destino de una familia con el futuro humano.', poster: '1789980129_Interstellar.jpg' },
  { id: 'thing', title: 'The Thing', year: 1982, minutes: 109, genre: 'Terror', area: 'Terror & tensión', tag: 'Paranoia', hook: 'En una base remota, nadie sabe quién sigue siendo humano.', poster: '1789980872_the-thing.jpg' },
  { id: 'arrival', title: 'Arrival', year: 2016, minutes: 116, genre: 'Ciencia ficción', area: 'Mente & intriga', tag: 'Misterio', hook: 'Un mensaje extraterrestre cambia la forma de entender el tiempo.', poster: '1790334467_arrival.jpg' },
  { id: 'babadook', title: 'The Babadook', year: 2014, minutes: 94, genre: 'Terror', area: 'Terror & tensión', tag: 'Psicológico', hook: 'Un cuento inquietante empieza a mezclarse con la vida de una madre.', poster: '1790087465_babadook.jpg' },
  { id: 'matrix', title: 'The Matrix', year: 1999, minutes: 136, genre: 'Ciencia ficción', area: 'Mente & intriga', tag: 'Culto', hook: 'Un programador empieza a sospechar que el mundo no es lo que parece.', poster: '1790317943_matrix.jpeg' },
  { id: 'dune', title: 'Dune', year: 2021, minutes: 155, genre: 'Ciencia ficción', area: 'Mente & intriga', tag: 'Mundos', hook: 'Un heredero llega a un planeta que guarda un recurso codiciado.', poster: '1789980020_dune.avif' }
];
const stories = [
  { id: 'inception', type: 'Análisis', title: 'Inception y el arte de perderse en los sueños', text: 'Una mirada a las preguntas que deja una historia construida entre sueños y recuerdos.' },
  { id: 'alien', type: 'Retrospectiva', title: 'Alien: el terror también habita en el silencio', text: 'Atmósfera, aislamiento y una amenaza que convirtió el espacio en un lugar inquietante.' },
  { id: 'arrival', type: 'Selección', title: 'Historias que cambian nuestra forma de mirar el tiempo', text: 'Películas que nos invitan a explorar la memoria, el lenguaje y lo desconocido.' }
];
const image = film => `../imagen/fotoserieypelis/${film.poster}`;
const storageKey = 'saintcine-web-demo-v1';
function initialState() { return { seen: {}, saved: [], passed: [], duelVotes: {}, preferences: true }; }
function loadState() {
  try { return { ...initialState(), ...JSON.parse(localStorage.getItem(storageKey) || '{}') }; }
  catch { return initialState(); }
}
let state = loadState();
let discoverTab = 'feed';
let discoverMode = 'feed';
let selectedArea = 'Todas';
let selectedType = 'Todas';
let query = '';
let lastState = null;
let currentSwipe = null;
const app = document.getElementById('app');
const modal = document.getElementById('modal');
const modalBody = document.getElementById('modal-body');
const toastNode = document.getElementById('toast');
let toastTimer;
function save() { localStorage.setItem(storageKey, JSON.stringify(state)); }
function flash(message) { toastNode.textContent = message; toastNode.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toastNode.classList.remove('show'), 2400); }
function snapshot() { lastState = JSON.parse(JSON.stringify(state)); }
function poster(film) {
  return `<article class="poster-item"><a href="#obra/${film.id}"><img class="poster-image" src="${image(film)}" alt="Póster de ${film.title}" loading="lazy"><h3>${film.title}</h3></a><p>${film.year} · ${film.genre}</p></article>`;
}
function storyCard(story) {
  const film = films.find(item => item.id === story.id);
  return `<article class="story"><a href="#articulo/${story.id}"><img src="${image(film)}" alt="" loading="lazy"></a><div class="story-copy"><small>${story.type} · Saint Cine</small><h3><a href="#articulo/${story.id}">${story.title}</a></h3><p>${story.text}</p><a class="section-link" href="#articulo/${story.id}">Leer artículo <span>↗</span></a></div></article>`;
}
function areaCard(label, id, film) {
  return `<a class="area" href="#catalogo/${id}" style="--img:url('${image(film)}')"><small>EXPLORAR</small><strong>${label} ↗</strong></a>`;
}
function home() {
  return `<section class="hero"><div class="wrap hero-inner"><div class="hero-art" aria-hidden="true"></div><div class="hero-copy"><span class="eyebrow">Saint Cine presenta</span><h1>Cine que te atrapa la mente.</h1><p>Historias que inquietan, sorprenden y siguen contigo después de los créditos. Descubre tu próxima película.</p><div class="hero-actions"><a class="button primary" href="#descubrir">✦ Empezar a descubrir</a><a class="button outline" href="#obra/inception">Ver ficha <span>↗</span></a></div><div class="hero-meta">EN PORTADA &nbsp; / &nbsp; INCEPTION · 2010 · CIENCIA FICCIÓN</div></div></div></section>
  <section class="section wrap" id="areas"><div class="section-head"><div><div class="eyebrow">Encuentra tu próxima historia</div><h2>Explora por universo</h2><p>Cuatro maneras de entrar en Saint Cine.</p></div><a class="section-link" href="#catalogo">Ver catálogo <span>↗</span></a></div><div class="areas-grid">${areaCard('Terror & tensión','terror',films[1])}${areaCard('Mente & intriga','mente',films[0])}${areaCard('Series','series',films[6])}${areaCard('Cortos','cortos',films[4])}</div></section>
  <section class="section tight wrap"><div class="section-head"><div><div class="eyebrow">Una selección para ti</div><h2>Historias que dejan huella</h2><p>Obras para mirar dos veces y seguir pensando.</p></div><a class="section-link" href="#catalogo">Ver todas <span>↗</span></a></div><div class="poster-grid">${films.slice(0,6).map(poster).join('')}</div></section>
  <section class="section editorial"><div class="wrap"><div class="section-head"><div><div class="eyebrow">Desde la redacción</div><h2>Historias detrás del cine</h2><p>Noticias, análisis y miradas que invitan a seguir explorando.</p></div><a class="section-link" href="#noticias">Todas las noticias <span>↗</span></a></div><div class="story-grid">${stories.map(storyCard).join('')}</div></div></section>
  <section class="section wrap"><div class="cta"><div><div class="eyebrow">¿YA LA VISTE?</div><h2>Tu gusto tiene una historia.</h2><p>Desliza películas y descubre tu perfil de cinéfilo.</p></div><a class="button primary" href="#swipe">Probar el modo Swipe →</a></div></section>`;
}
function catalog(areaKey) {
  if (areaKey) selectedArea = ({ terror: 'Terror & tensión', mente: 'Mente & intriga', series: 'Series', cortos: 'Cortos' })[areaKey] || 'Todas';
  const visible = films.filter(film => (selectedArea === 'Todas' || film.area === selectedArea) && (selectedType === 'Todas' || film.genre === selectedType) && film.title.toLowerCase().includes(query.toLowerCase()));
  const options = ['Todas','Terror & tensión','Mente & intriga','Series','Cortos'].map(item => `<option ${selectedArea === item ? 'selected' : ''}>${item}</option>`).join('');
  const genres = ['Todas','Terror','Ciencia ficción'].map(item => `<option ${selectedType === item ? 'selected' : ''}>${item}</option>`).join('');
  return `<section class="wrap section"><div class="page-head"><div class="eyebrow">Encuentra tu próxima historia</div><h1>El catálogo</h1><p class="subtle">Películas, series y cortos para explorar a tu ritmo.</p></div><div class="filters"><input id="search" type="search" placeholder="Buscar una película" aria-label="Buscar una película" value="${query.replace(/[&<>"]/g,'')}"><select id="area-filter" aria-label="Filtrar por área">${options}</select><select id="genre-filter" aria-label="Filtrar por género">${genres}</select></div><p class="subtle">${visible.length} ${visible.length === 1 ? 'obra encontrada' : 'obras encontradas'} · selección de ejemplo</p><div class="poster-grid" style="margin-top:20px">${visible.map(poster).join('')}</div>${visible.length ? '' : '<div class="empty">Todavía no hay obras de ejemplo con esos filtros. Prueba otra selección.</div>'}</section>`;
}
function feature(film, swipe = false) {
  return `<article class="feature-card ${swipe ? 'swipe-card' : ''}" data-swipe-card="${film.id}"><img src="${image(film)}" alt="Póster de ${film.title}"><div class="feature-copy"><span class="tag">${film.area}</span><p>${film.year} · ${film.minutes} min · ${film.tag}</p><h2>${film.title}</h2><p>${film.hook}</p>${swipe ? `<a class="button outline" href="#obra/${film.id}">Ver ficha ↗</a>` : `<div class="feature-actions"><button class="button primary" data-save="${film.id}">${state.saved.includes(film.id) ? '✓ Guardada' : '♡ Guardar'}</button><button class="button outline" data-seen="${film.id}">✓ Ya la vi</button><a class="button outline" href="#obra/${film.id}">Ver ficha ↗</a></div>`}</div></article>`;
}
function renderDiscover() {
  const tabs = [['feed','Descubrir'],['seen','Vistas'],['saved','Por ver'],['profile','Mis gustos']];
  let content = '';
  if (discoverTab === 'feed') {
    const candidates = films.filter(film => !state.seen[film.id] && !state.saved.includes(film.id));
    const swipeCandidates = candidates.filter(film => !state.passed.includes(film.id));
    currentSwipe = swipeCandidates[0] || null;
    if (discoverMode === 'swipe') {
      content = currentSwipe ? `<div class="swipe-wrap">${feature(currentSwipe,true)}<div class="swipe-actions"><button class="button light" data-pass="${currentSwipe.id}">← Todavía no</button><button class="button light" data-save="${currentSwipe.id}">♡ Guardar</button><button class="button primary" data-seen="${currentSwipe.id}">Ya la vi →</button></div><button class="small-link" data-undo>↶ Deshacer última acción</button><p class="subtle">Desliza a la izquierda si aún no la has visto y a la derecha si ya la viste.</p></div>` : `<div class="empty">Has terminado las tarjetas de ejemplo. <button class="small-link" data-reset-passed>Volver a mostrar las no vistas</button></div>`;
    } else {
      content = candidates.length ? `<div class="discover-layout"><div class="feed">${candidates.map(film => feature(film)).join('')}</div><aside class="side-panel"><div class="eyebrow">Para ti</div><h3>Tu próxima favorita te espera.</h3><p>Guarda lo que te llame la atención y clasifica lo que ya conoces con Swipe.</p><button class="button primary" data-mode="swipe">Probar Swipe →</button></aside></div>` : '<div class="empty">Has revisado todas las obras de ejemplo. Visita Vistas y Por ver para encontrarlas.</div>';
    }
    content = `<div class="mode-switch"><button class="${discoverMode === 'feed' ? 'active' : ''}" data-mode="feed">Feed</button><button class="${discoverMode === 'swipe' ? 'active' : ''}" data-mode="swipe">✦ Modo Swipe</button></div>${content}`;
  } else if (discoverTab === 'profile') {
    const count = Object.keys(state.seen).filter(id => state.seen[id] !== 'sin opinion').length;
    const display = 10 + count;
    content = `<div class="profile-grid"><div class="profile-hero"><div class="eyebrow">✦ Tu arquetipo de ejemplo</div><h2>Exploradora de enigmas</h2><p>Te atraen los relatos psicológicos, los misterios y las historias que siguen rondando después de los créditos.</p><span class="tag">🔒 Privado · solo tú lo ves</span><p style="margin-top:20px">${display} valoraciones de ejemplo · El perfil completo aparecería tras 10 valoraciones reales.</p><button class="button primary" data-share>Compartir resumen</button></div><div class="side-panel" style="display:block"><h3>Lo que te atrae</h3><p>Ejemplo visual de cómo se mostrarían tus afinidades.</p><div class="bar-title"><span>Mente & intriga</span><b>90%</b></div><div class="bar"><span style="width:90%"></span></div><div class="bar-title"><span>Misterio</span><b>74%</b></div><div class="bar"><span style="width:74%"></span></div><div class="bar-title"><span>Terror & tensión</span><b>42%</b></div><div class="bar"><span style="width:42%"></span></div><button class="button outline" data-preference>${state.preferences ? 'Desactivar personalización' : 'Activar personalización'}</button></div></div>`;
  } else {
    const selected = films.filter(film => discoverTab === 'seen' ? state.seen[film.id] : state.saved.includes(film.id));
    content = `<div class="list-grid">${selected.map(poster).join('')}</div>${selected.length ? '' : `<div class="empty">${discoverTab === 'seen' ? 'Aún no has marcado ninguna obra como vista.' : 'Guarda una película para encontrarla aquí.'} <button class="small-link" data-tab="feed">Ir a Descubrir →</button></div>`}`;
  }
  return `<section class="dark-section"><div class="wrap section"><div class="eyebrow">Tu espacio de cine</div><div class="page-head" style="padding-top:0"><h1>Descubre a tu manera.</h1><p class="subtle">Encuentra historias y construye tu propia biblioteca.</p></div><div class="tabs" role="tablist" aria-label="Secciones de descubrimiento">${tabs.map(([id,label]) => `<button role="tab" aria-selected="${discoverTab === id}" class="tab ${discoverTab === id ? 'active' : ''}" data-tab="${id}">${label}${id === 'seen' ? ` ${Object.keys(state.seen).length}` : id === 'saved' ? ` ${state.saved.length}` : ''}</button>`).join('')}</div>${content}</div></section>`;
}
function detail(id) {
  const film = films.find(item => item.id === id);
  if (!film) return notFound();
  return `<section class="wrap section"><a class="back" href="#catalogo">← Volver al catálogo</a><div class="detail-grid"><img class="poster-image" src="${image(film)}" alt="Póster de ${film.title}"><div><div class="eyebrow">${film.area} · ${film.tag}</div><h1>${film.title}</h1><p>${film.year} · ${film.minutes} min · ${film.genre}</p><p>${film.hook}</p><div class="actions"><button class="button primary" data-save="${film.id}">${state.saved.includes(id) ? '✓ Guardada' : '♡ Guardar'}</button><button class="button light" data-seen="${film.id}">${state.seen[id] ? '✓ Vista' : 'Ya la vi'}</button><button class="button light" data-trailer>▷ Ver tráiler</button></div></div></div><div class="detail-box"><h2>Sobre la película</h2><p>${film.hook} Esta ficha de muestra enseña cómo se integrarán los datos del catálogo, el tráiler y los contenidos de Saint Cine.</p><h3>Críticas del público</h3><p class="subtle">Todavía no hay críticas de ejemplo en esta ficha.</p></div><div class="section-head" style="margin-top:38px"><div><div class="eyebrow">Desde la redacción</div><h2>Para seguir leyendo</h2></div></div><div class="story-grid">${stories.filter(s => s.id === id).map(storyCard).join('') || storyCard(stories[0])}</div></section>`;
}
function news() { return `<section class="wrap section"><div class="page-head"><div class="eyebrow">La redacción de Saint Cine</div><h1>Noticias e historias</h1><p class="subtle">Análisis, retrospectivas y selecciones para seguir explorando.</p></div><div class="story-grid">${stories.map(storyCard).join('')}</div></section>`; }
function article(id) {
  const story = stories.find(item => item.id === id);
  if (!story) return notFound();
  const film = films.find(item => item.id === id);
  return `<section class="wrap section"><article class="article"><a href="#noticias" class="back">← Todas las noticias</a><div class="eyebrow">${story.type} · Saint Cine</div><h1>${story.title}</h1><p>${story.text}</p><img src="${image(film)}" alt="Póster de ${film.title}"><p>Las grandes historias nos hacen volver sobre sus imágenes, descubrir nuevos detalles y compartir lo que sentimos al verlas. Este artículo de ejemplo muestra la convivencia entre nuestras publicaciones y las nuevas fichas.</p><a class="button dark" href="#obra/${film.id}">Ver ficha de ${film.title} →</a></article></section>`;
}
function duels() {
  const first = films[0], second = films[1];
  const voted = state.duelVotes[`${first.id}-${second.id}`];
  return `<section class="wrap section"><div class="page-head" style="text-align:center"><div class="eyebrow">La comunidad decide</div><h1 style="margin-left:auto;margin-right:auto">El duelo de hoy</h1><p class="subtle">Dos historias, una elección. ¿Con cuál te quedas?</p></div><div class="duel"><div class="duel-pair">${[first,second].map((film,index) => `${index ? '<div class="vs">VS</div>' : ''}<div class="duel-film"><img src="${image(film)}" alt="Póster de ${film.title}"><h3>${film.title}</h3><button class="button ${index ? 'dark' : 'primary'}" data-vote="${film.id}" ${voted ? 'disabled' : ''}>${voted === film.id ? 'Tu elección ✓' : 'Elegir película'}</button></div>`).join('')}</div>${voted ? '<div class="result">Tu voto de ejemplo está registrado. Resultado ilustrativo · 60 % frente a 40 %.</div>' : '<p class="subtle" style="text-align:center;margin-top:16px">Una votación de ejemplo en este navegador.</p>'}<div class="detail-box"><h3>Ranking de la comunidad</h3><p class="subtle">1 &nbsp; Inception &nbsp; · &nbsp; 1.540 pts<br>2 &nbsp; Alien &nbsp; · &nbsp; 1.510 pts<br>3 &nbsp; Arrival &nbsp; · &nbsp; 1.486 pts</p><p class="subtle">Posiciones ficticias para visualizar el diseño.</p></div></div></section>`;
}
function account() {
  return `<section class="wrap section"><div class="page-head"><div class="eyebrow">Tu espacio en Saint Cine</div><h1>Hola, cinéfilo.</h1><p class="subtle">Una vista de ejemplo de tu cuenta y tu actividad.</p></div><div class="dashboard"><aside class="sidebar"><h3>Mi cuenta</h3><a href="#cuenta">Resumen</a><a href="#vistas">Vistas</a><a href="#por-ver">Por ver</a><a href="#gustos">Mis gustos</a><a href="#administracion">Administración</a><a href="#acceso">Acceso</a></aside><div class="dashboard-content"><h2>Tu cine, a tu manera</h2><p class="subtle">Vuelve a tus historias y descubre lo que te espera.</p><div class="dashboard-cards" style="margin-top:22px"><a class="dashboard-card" href="#vistas"><strong>${Object.keys(state.seen).length}</strong><span>películas vistas →</span></a><a class="dashboard-card" href="#por-ver"><strong>${state.saved.length}</strong><span>por ver →</span></a><a class="dashboard-card" href="#gustos"><strong>✦</strong><span>tu perfil de gustos →</span></a></div><div class="detail-box"><h3>Tus listas</h3><p class="subtle">Organiza tus películas favoritas en listas personales. Vista conceptual de una función futura.</p><a href="#por-ver" class="section-link">Ver mis guardadas ↗</a></div></div></div></section>`;
}
function admin() {
  return `<section class="wrap section"><div class="page-head"><div class="eyebrow">Herramientas editoriales</div><h1>Administración</h1><p class="subtle">Vista de ejemplo para organizar el contenido de Saint Cine.</p></div><div class="dashboard"><aside class="sidebar"><h3>Saint Cine</h3><a href="#administracion">Resumen</a><a href="#catalogo">Catálogo</a><a href="#noticias">Publicaciones</a><a href="#cuenta">Mi cuenta</a></aside><div class="dashboard-content"><h2>Gestiona tus historias</h2><p class="subtle">Las herramientas aparecen según los permisos de cada cuenta.</p><div class="dashboard-cards" style="margin-top:22px"><a class="dashboard-card" href="#catalogo"><strong>▦</strong><span>Obras y etiquetas →</span></a><a class="dashboard-card" href="#noticias"><strong>▤</strong><span>Noticias y reseñas →</span></a><a class="dashboard-card" href="#duelos"><strong>⚔</strong><span>Duelos y torneos →</span></a></div></div></div></section>`;
}
function access(register = false) {
  return `<section class="wrap section"><div class="dashboard"><div class="profile-hero" style="min-height:350px;color:white;display:flex;flex-direction:column;justify-content:end"><div class="eyebrow">Saint Cine</div><h2>Tu próxima historia empieza aquí.</h2><p>Un espacio para descubrir cine, guardar tus favoritas y compartir tu pasión.</p></div><div class="dashboard-content"><div class="eyebrow">Tu cuenta</div><h1 style="font-size:38px">${register ? 'Crear cuenta' : 'Iniciar sesión'}</h1><p class="subtle">Vista previa del acceso a Saint Cine.</p><form id="demo-access" class="access-form">${register ? '<label>Correo electrónico<input type="email" autocomplete="email" required></label>' : ''}<label>Usuario<input autocomplete="username" required></label><label>Contraseña<input type="password" autocomplete="current-password" required></label><button class="button primary">${register ? 'Crear cuenta' : 'Entrar'}</button></form><p class="subtle" style="margin-top:20px">${register ? '¿Ya tienes cuenta? <a href="#acceso"><b>Iniciar sesión →</b></a>' : '¿Quieres unirte? <a href="#registro"><b>Crear cuenta →</b></a>'}</p></div></div></section>`;
}
function notFound() { return '<section class="wrap section"><h1>Contenido no encontrado</h1><a class="button dark" href="#inicio">Volver al inicio</a></section>'; }
// >>> Navegación entre vistas y acciones compartidas
function route() {
  const [page, value] = (location.hash.slice(1) || 'inicio').split('/');
  if (page === 'vistas') discoverTab = 'seen';
  if (page === 'por-ver') discoverTab = 'saved';
  if (page === 'gustos') discoverTab = 'profile';
  if (page === 'swipe') { discoverTab = 'feed'; discoverMode = 'swipe'; }
  if (page === 'descubrir') discoverTab = 'feed';
  const views = { inicio: home, areas: home, catalogo: () => catalog(value), descubrir: renderDiscover, swipe: renderDiscover, vistas: renderDiscover, 'por-ver': renderDiscover, gustos: renderDiscover, obra: () => detail(value), noticias: news, articulo: () => article(value), duelos: duels, cuenta: account, administracion: admin, acceso: () => access(), registro: () => access(true) };
  app.innerHTML = (views[page] || notFound)();
  const active = ['swipe','vistas','por-ver','gustos'].includes(page) ? 'descubrir' : ['obra'].includes(page) ? 'catalogo' : page;
  document.querySelectorAll('.navigation a,.bottom-nav a').forEach(link => link.classList.toggle('active', link.getAttribute('href') === `#${active}`));
  closeMenu();
  bindPage();
  if (page === 'areas') document.getElementById('areas')?.scrollIntoView();
  else window.scrollTo(0,0);
}
function renderCurrent() { app.innerHTML = renderDiscover(); bindPage(); }
function openReaction(id) {
  const film = films.find(item => item.id === id);
  if (!film) return;
  snapshot(); state.seen[id] = 'sin opinion'; state.saved = state.saved.filter(item => item !== id); save();
  modalBody.innerHTML = `<div class="eyebrow">Marcada como vista</div><h2>¿Qué te pareció ${film.title}?</h2><p class="subtle">Elige una reacción o continúa sin valorar.</p><div class="reaction-buttons"><button data-reaction="encanto" data-film="${id}">😍 Me encantó</button><button data-reaction="gusto" data-film="${id}">🙂 Me gustó</button><button data-reaction="indiferente" data-film="${id}">😐 Indiferente</button><button data-reaction="no gusto" data-film="${id}">🙁 No me gustó</button></div><button class="button light" data-skip-reaction>Saltar por ahora</button>`;
  modal.showModal(); bindModal();
}
function bindModal() {
  modalBody.querySelectorAll('[data-reaction]').forEach(button => button.onclick = () => { state.seen[button.dataset.film] = button.dataset.reaction; save(); modal.close(); refresh(); flash('Reacción guardada en esta demo'); });
  const skip = modalBody.querySelector('[data-skip-reaction]');
  if (skip) skip.onclick = () => { modal.close(); refresh(); flash('Película marcada como vista'); };
}
modal.addEventListener('close', () => refresh());
function refresh() { const page = location.hash.slice(1).split('/')[0]; if (['descubrir','swipe','vistas','por-ver','gustos'].includes(page)) renderCurrent(); else { app.innerHTML = page === 'obra' ? detail(location.hash.slice(1).split('/')[1]) : page === 'cuenta' ? account() : app.innerHTML; bindPage(); } }
function bindPage() {
  app.querySelectorAll('[data-save]').forEach(button => button.onclick = () => { const id = button.dataset.save; snapshot(); if (state.saved.includes(id)) { state.saved = state.saved.filter(item => item !== id); flash('Eliminada de Por ver'); } else { state.saved.push(id); flash('Guardada en Por ver'); } save(); refresh(); });
  app.querySelectorAll('[data-seen]').forEach(button => button.onclick = () => openReaction(button.dataset.seen));
  app.querySelectorAll('[data-pass]').forEach(button => button.onclick = () => { snapshot(); if (!state.passed.includes(button.dataset.pass)) state.passed.push(button.dataset.pass); save(); refresh(); flash('Marcada como todavía no vista'); });
  app.querySelectorAll('[data-tab]').forEach(button => button.onclick = () => { discoverTab = button.dataset.tab; renderCurrent(); });
  app.querySelectorAll('[data-mode]').forEach(button => button.onclick = () => { discoverMode = button.dataset.mode; renderCurrent(); });
  const undo = app.querySelector('[data-undo]'); if (undo) undo.onclick = () => { if (!lastState) return flash('Todavía no hay acciones para deshacer'); state = lastState; lastState = null; save(); renderCurrent(); flash('Última acción deshecha'); };
  const reset = app.querySelector('[data-reset-passed]'); if (reset) reset.onclick = () => { state.passed = []; save(); renderCurrent(); };
  const pref = app.querySelector('[data-preference]'); if (pref) pref.onclick = () => { state.preferences = !state.preferences; save(); renderCurrent(); flash(state.preferences ? 'Personalización activada' : 'Personalización desactivada'); };
  const share = app.querySelector('[data-share]'); if (share) share.onclick = async () => { try { await navigator.clipboard.writeText('Mi perfil de ejemplo en Saint Cine: Exploradora de enigmas.'); flash('Resumen de ejemplo copiado'); } catch { flash('Compartir el perfil estará disponible en la versión final'); } };
  const trailer = app.querySelector('[data-trailer]'); if (trailer) trailer.onclick = () => flash('Vista previa del tráiler en la versión futura');
  app.querySelectorAll('[data-vote]').forEach(button => button.onclick = () => { state.duelVotes['inception-alien'] = button.dataset.vote; save(); app.innerHTML = duels(); bindPage(); });
  const accessForm = app.querySelector('#demo-access'); if (accessForm) accessForm.onsubmit = event => { event.preventDefault(); location.hash = 'cuenta'; flash('Has entrado en la cuenta de ejemplo'); };
  const search = app.querySelector('#search'); if (search) search.oninput = () => { query = search.value; const pos = search.selectionStart; app.innerHTML = catalog(); bindPage(); const next = app.querySelector('#search'); next.focus(); next.setSelectionRange(pos,pos); };
  const area = app.querySelector('#area-filter'); if (area) area.onchange = () => { selectedArea = area.value; app.innerHTML = catalog(); bindPage(); };
  const genre = app.querySelector('#genre-filter'); if (genre) genre.onchange = () => { selectedType = genre.value; app.innerHTML = catalog(); bindPage(); };
  const swipe = app.querySelector('.swipe-card');
  if (swipe) { let start = null; swipe.addEventListener('pointerdown', event => { if (!event.target.closest('a,button')) start = {x:event.clientX,y:event.clientY}; }); swipe.addEventListener('pointerup', event => { if (!start) return; const dx = event.clientX - start.x, dy = event.clientY - start.y; start = null; if (Math.abs(dx) > 75 && Math.abs(dx) > Math.abs(dy) * 1.25) { if (dx > 0) openReaction(swipe.dataset.swipeCard); else app.querySelector('[data-pass]').click(); } }); swipe.addEventListener('pointercancel', () => { start = null; }); }
}
const toggle = document.getElementById('menu-toggle');
const nav = document.getElementById('navigation');
const overlay = document.getElementById('menu-overlay');
function closeMenu() { nav.classList.remove('open'); toggle.setAttribute('aria-expanded','false'); toggle.setAttribute('aria-label','Abrir menú'); toggle.textContent = '☰'; overlay.hidden = true; }
toggle.onclick = () => { const open = !nav.classList.contains('open'); nav.classList.toggle('open',open); toggle.setAttribute('aria-expanded',String(open)); toggle.setAttribute('aria-label',open ? 'Cerrar menú' : 'Abrir menú'); toggle.textContent = open ? '×' : '☰'; overlay.hidden = !open; };
overlay.onclick = closeMenu;
document.addEventListener('keydown', event => { if (event.key === 'Escape' && nav.classList.contains('open')) { closeMenu(); toggle.focus(); } });
document.getElementById('close-modal').onclick = () => modal.close();
window.addEventListener('hashchange', route);
route();
