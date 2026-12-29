#!/usr/bin/env python3
# >>> Recorrer fotos y vídeos integrados en Chromium visible
import argparse
import json
from pathlib import Path
import socket
import subprocess
import tempfile
import time
import urllib.parse
import urllib.request

from playwright.sync_api import sync_playwright

parser = argparse.ArgumentParser(description="Comprueba los medios de la base integrada.")
parser.add_argument("url", help="URL de la copia web integrada, por ejemplo http://localhost:46655/ov1/")
parser.add_argument("--salida", type=Path, required=True, help="Carpeta para capturas y resultados")
parser.add_argument("--chromium", default="/snap/bin/chromium")
args = parser.parse_args()

direccion = urllib.parse.urlparse(args.url)
if direccion.hostname not in ["localhost", "127.0.0.1"] or direccion.path != "/ov1/":
    raise RuntimeError("Usa la URL local /ov1/ de la copia de pruebas.")
args.salida.mkdir(parents=True, exist_ok=True)

with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    puerto = sock.getsockname()[1]
perfil = tempfile.mkdtemp(prefix="ov1-medios-chromium-")
with (args.salida / "chromium.log").open("ab") as log:
    subprocess.Popen(
        [
            args.chromium,
            "--no-sandbox",
            "--ozone-platform=x11",
            f"--remote-debugging-port={puerto}",
            f"--user-data-dir={perfil}",
            "--no-first-run",
            args.url + "index.php",
        ],
        stdout=log,
        stderr=log,
        start_new_session=True,
    )

for _ in range(60):
    try:
        urllib.request.urlopen(f"http://127.0.0.1:{puerto}/json/version", timeout=1).close()
        break
    except OSError:
        time.sleep(0.2)
else:
    raise RuntimeError("Chromium no respondió.")

resultados = []
errores_imagen = []
respuestas_youtube = []

with sync_playwright() as playwright:
    browser = playwright.chromium.connect_over_cdp(f"http://127.0.0.1:{puerto}", slow_mo=125)
    pagina = browser.contexts[0].pages[0]
    pagina.set_default_timeout(12000)
    pagina.on(
        "response",
        lambda respuesta: errores_imagen.append(respuesta.url)
        if respuesta.request.resource_type == "image" and respuesta.status >= 400
        else None,
    )
    pagina.on(
        "response",
        lambda respuesta: respuestas_youtube.append(respuesta.status)
        if "youtube-nocookie.com/embed/" in respuesta.url
        else None,
    )

    # >>> Comprobar que la portada muestra noticias reales con fotos cargadas.
    pagina.goto(args.url + "index.php", wait_until="networkidle")
    titular = pagina.locator(".noticia-principal-v2 h2").inner_text()
    if "[PRUEBA]" in titular or "Evaluación integrada paso 7" in titular:
        raise AssertionError("Una publicación ficticia aparece antes que las noticias reales.")
    imagenes_portada = pagina.locator(".noticia-principal-v2 img, .grilla-noticias .tarjeta-noticia img")
    if imagenes_portada.count() < 7:
        raise AssertionError("La portada no muestra todas las fotos principales.")
    for indice in range(imagenes_portada.count()):
        imagen = imagenes_portada.nth(indice)
        imagen.scroll_into_view_if_needed()
        pagina.wait_for_function("img => img.complete && img.naturalWidth > 0", arg=imagen.element_handle())
    pagina.evaluate("window.scrollTo(0, 0)")
    pagina.screenshot(path=str(args.salida / "portada.png"), full_page=True)
    resultados.append("Portada: noticias reales primero y siete fotos cargadas.")
    print("OK: portada con noticias reales y fotos cargadas", flush=True)

    # >>> Abrir una ficha DEMO desde el catálogo y comprobar su póster y YouTube.
    pagina.goto(args.url + "catalogo.php", wait_until="networkidle")
    ficha_demo = pagina.locator(".catalogo-obra").filter(has_text="DEMO ·").first
    id_obra = ficha_demo.get_attribute("data-idobra")
    if not id_obra:
        raise AssertionError("No se encontró una ficha DEMO en el catálogo.")
    pagina.goto(args.url + f"obra.php?id={id_obra}", wait_until="networkidle")
    poster = pagina.locator("img.ficha-poster")
    pagina.wait_for_function("img => img.complete && img.naturalWidth > 0", arg=poster.element_handle())
    iframe_obra = pagina.locator(".ficha-trailer iframe")
    iframe_obra.wait_for(state="visible")
    url_trailer = iframe_obra.get_attribute("src") or ""
    if not url_trailer.startswith("https://www.youtube-nocookie.com/embed/"):
        raise AssertionError("La ficha DEMO no usa el tráiler de YouTube asociado.")
    iframe_obra.scroll_into_view_if_needed()
    pagina.wait_for_timeout(2500)
    if not any(200 <= estado < 400 for estado in respuestas_youtube):
        raise AssertionError("Chromium no pudo cargar el reproductor de YouTube.")
    pagina.screenshot(path=str(args.salida / "ficha-demo.png"), full_page=True)
    resultados.append("Ficha DEMO: póster cargado y tráiler YouTube enlazado.")
    print("OK: ficha DEMO con póster y vídeo YouTube", flush=True)

    # >>> Revisar que el detalle editorial conserve el vídeo original.
    respuestas_antes = len(respuestas_youtube)
    pagina.goto(args.url + "mostrarnoticia.php?id=ODg=", wait_until="networkidle")
    iframe_noticia = pagina.locator(".subnoticias-contenedor .video-responsive iframe").first
    iframe_noticia.wait_for(state="visible")
    url_noticia = iframe_noticia.get_attribute("src") or ""
    if not url_noticia.startswith("https://www.youtube-nocookie.com/embed/"):
        raise AssertionError("El detalle de la noticia no muestra el vídeo original de YouTube.")
    iframe_noticia.scroll_into_view_if_needed()
    pagina.wait_for_timeout(2500)
    if not any(200 <= estado < 400 for estado in respuestas_youtube[respuestas_antes:]):
        raise AssertionError("Chromium no pudo cargar el vídeo de la noticia.")
    pagina.screenshot(path=str(args.salida / "detalle-noticia.png"), full_page=True)
    resultados.append("Detalle de noticia: vídeo original de YouTube enlazado.")
    print("OK: detalle de noticia con vídeo YouTube", flush=True)

    if errores_imagen:
        raise AssertionError("Hay imágenes que respondieron con error: " + ", ".join(errores_imagen))

    (args.salida / "resultados.json").write_text(
        json.dumps({"pruebas": resultados, "url_final": pagina.url}, ensure_ascii=False, indent=2)
    )
