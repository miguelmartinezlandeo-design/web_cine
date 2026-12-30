#!/usr/bin/env python3
# >>> Recorrer la web rediseñada con la integración real y cuentas anonimizadas
import argparse
import json
from pathlib import Path
import re
from urllib.parse import urlparse

from playwright.sync_api import sync_playwright

parser = argparse.ArgumentParser(
    description='Verifica la web en Chromium sobre un staging de la base integrada.'
)
parser.add_argument('acceso', type=Path, help='acceso.json de PrepararWebIntegrada.py')
parser.add_argument('--salida', type=Path, required=True, help='Carpeta de capturas y resultados')
parser.add_argument('--chromium', default='/snap/bin/chromium')
args = parser.parse_args()
info = json.loads(args.acceso.read_text())
url = info['url']
base = info['base']
direccion = urlparse(url)
carpeta = Path(info['carpeta']).resolve()
if (
    not re.fullmatch(r'Noticias_pruebas_[a-f0-9]{12}', base)
    or direccion.hostname not in ['localhost', '127.0.0.1']
    or direccion.path != '/ov1/'
    or not str(carpeta).startswith('/tmp/cinefilo-web-integrada-')
):
    raise RuntimeError('Usa una copia creada por PrepararWebIntegrada.py.')
args.salida.mkdir(parents=True, exist_ok=True)

anchos = (320, 390, 768, 1440)
errores = []
desbordamientos = []
cabeceras = []
pies = []
respuestas = []
with sync_playwright() as p:
    navegador = p.chromium.launch(
        executable_path=args.chromium,
        headless=True,
        args=['--no-sandbox', '--disable-dev-shm-usage'],
    )
    pagina = navegador.new_page(viewport={'width': 390, 'height': 844}, has_touch=True)
    pagina.set_default_timeout(12000)
    pagina.on('pageerror', lambda error: errores.append(str(error)))
    rutas_publicas = [
        '', 'catalogo.php', 'catalogo.php?tipo=pelicula',
        'catalogo.php?tipo=serie', 'obra.php?id=9',
        'mostrarnoticia.php?id=ODc=', 'usuario/usuario.php', 'usuario/registro.php',
    ]
    for ancho in anchos:
        pagina.set_viewport_size({'width': ancho, 'height': 844})
        for ruta in rutas_publicas:
            respuesta = pagina.goto(url + ruta, wait_until='domcontentloaded')
            assert respuesta.status == 200, (ancho, ruta, respuesta.status)
            estado = pagina.evaluate(
                '({ancho:innerWidth, documento:document.documentElement.scrollWidth, '
                'cabecera:getComputedStyle(document.querySelector(".cabecera-app")).backgroundColor, '
                'pie:!!document.querySelector("footer.pie")})'
            )
            respuestas.append(respuesta.status)
            if estado['documento'] > ancho:
                desbordamientos.append((ancho, ruta, estado['documento']))
            if estado['cabecera'] != 'rgb(23, 23, 21)':
                cabeceras.append((ancho, ruta, estado['cabecera']))
            if not estado['pie']:
                pies.append((ancho, ruta))
    assert not desbordamientos, desbordamientos
    assert not cabeceras, cabeceras
    assert not pies, pies

    # >>> Comprobar menú móvil y controles accesibles del carrusel
    pagina.set_viewport_size({'width': 320, 'height': 844})
    pagina.goto(url, wait_until='domcontentloaded')
    boton = pagina.locator('#hamburger')
    boton.click()
    assert boton.get_attribute('aria-expanded') == 'true'
    assert pagina.locator('#menuMovil').evaluate(
        '(e) => e.classList.contains("activo") && getComputedStyle(e).visibility === "visible"'
    )
    pagina.keyboard.press('Escape')
    assert boton.get_attribute('aria-expanded') == 'false'
    assert pagina.evaluate('document.activeElement.id') == 'hamburger'
    diapositivas = pagina.locator('.carrusel-destacada').count()
    assert diapositivas >= 2, diapositivas
    pagina.get_by_role('button', name='Noticia siguiente').click()
    pagina.wait_for_function(
        "document.querySelector('#estado-carrusel-destacadas').textContent.startsWith('Noticia 2 de')"
    )
    assert pagina.locator('#estado-carrusel-destacadas').inner_text().startswith('Noticia 2 de')

    # >>> Validar 50 fichas asociadas, fotos locales y medios de noticia
    pagina.set_viewport_size({'width': 390, 'height': 844})
    pagina.goto(url + 'catalogo.php', wait_until='domcontentloaded')
    tarjetas = pagina.locator('.catalogo-obra')
    total_obras = tarjetas.count()
    assert total_obras == 50, total_obras
    assert pagina.locator('.catalogo-generos').count() == 50
    assert pagina.get_by_text('Sin valoraciones', exact=True).count() == 50
    pagina.evaluate("document.querySelectorAll('.catalogo-obra img').forEach(img => img.loading = 'eager')")
    pagina.wait_for_function(
        "[...document.querySelectorAll('.catalogo-obra img')].every(img => img.complete)",
        timeout=20000,
    )
    imagenes = pagina.locator('.catalogo-obra img').evaluate_all(
        '(imgs) => imgs.map(img => img.complete && img.naturalWidth > 0)'
    )
    assert len(imagenes) == 50 and all(imagenes), (len(imagenes), sum(imagenes))
    pagina.screenshot(path=str(args.salida / 'catalogo-50-obras-390.png'))

    pagina.goto(url + 'obra.php?id=9', wait_until='domcontentloaded')
    assert pagina.locator('.ficha-contenido h1').count() == 1
    assert pagina.locator('img.ficha-poster').count() == 1
    assert pagina.locator('img.ficha-poster').evaluate('(img) => img.complete && img.naturalWidth > 0')
    trailer = pagina.locator('iframe[src*="youtube"]').count()
    assert trailer == 1, trailer
    pagina.screenshot(path=str(args.salida / 'ficha-con-video-390.png'), full_page=True)

    pagina.goto(url + 'mostrarnoticia.php?id=ODc=', wait_until='domcontentloaded')
    assert pagina.locator('.contenido-noticia').count() == 1
    assert pagina.locator('.foto-noticia-principal img').count() == 1
    pagina.screenshot(path=str(args.salida / 'noticia-original-390.png'), full_page=True)

    # >>> Comprobar login real de staging y navegación privada
    pagina.goto(url + 'usuario/usuario.php', wait_until='domcontentloaded')
    pagina.locator('[name=usuario]').fill(info['usuario'])
    pagina.locator('[name=contrasena]').fill(info['clave'])
    pagina.locator('.acceso-formulario input[type=submit]').click()
    pagina.wait_for_url('**/usuario/usuarioadmin.php')
    assert pagina.locator('.admin-dashboard').count() == 1
    pagina.screenshot(path=str(args.salida / 'panel-usuario-390.png'), full_page=True)
    privadas = []
    for ancho in anchos:
        pagina.set_viewport_size({'width': ancho, 'height': 844})
        for ruta in ('usuario/usuarioadmin.php', 'admin/obras.php', 'admin/criticas.php'):
            respuesta = pagina.goto(url + ruta, wait_until='domcontentloaded')
            assert respuesta.status == 200, (ancho, ruta, respuesta.status)
            assert pagina.locator('.admin-sidebar').count() == 1, ruta
            documento = pagina.evaluate('document.documentElement.scrollWidth')
            if documento > ancho:
                privadas.append((ancho, ruta, documento))
    assert not privadas, privadas
    assert not errores, errores
    resumen = {
        'vistas_publicas': len(respuestas),
        'http_200': sum(respuesta == 200 for respuesta in respuestas),
        'vistas_privadas': len(anchos) * 3,
        'anchos': anchos,
        'obras_integradas': total_obras,
        'imagenes_locales_cargadas': sum(imagenes),
        'trailer_youtube_en_ficha': trailer,
        'menu_y_teclado': 'OK',
        'desbordamientos_publicos': desbordamientos,
        'pies_ausentes': pies,
        'desbordamientos_privados': privadas,
        'errores_javascript': errores,
    }
    (args.salida / 'resultados.json').write_text(
        json.dumps(resumen, indent=2, ensure_ascii=False)
    )
    print(json.dumps(resumen, ensure_ascii=False))
    navegador.close()
