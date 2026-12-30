#!/usr/bin/env python3
# >>> Recorrido conjunto del catálogo en Chromium visible sobre una copia aislada.
import argparse
import base64
import json
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.parse
import urllib.request

from playwright.sync_api import sync_playwright

PROYECTO = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(
    description="Verificar el paso 7 con una copia web nueva de pruebas."
)
parser.add_argument("acceso", type=Path, help="Archivo acceso.json del preparador web")
parser.add_argument(
    "--salida", type=Path, required=True, help="Carpeta para las capturas"
)
parser.add_argument("--chromium", default="/snap/bin/chromium")
args = parser.parse_args()
info = json.loads(args.acceso.read_text())
url = info["url"]
base = info["base"]
carpeta = Path(info["carpeta"]).resolve()
direccion = urllib.parse.urlparse(url)
if (
    not re.fullmatch(r"Noticias_pruebas_[a-f0-9]{12}", base)
    or direccion.hostname not in ["localhost", "127.0.0.1"]
    or direccion.path != "/ov1/"
    or not str(carpeta).startswith("/tmp/cinefilo-web-")
):
    raise RuntimeError("Usa una copia creada por PrepararWebPruebas.py.")
args.salida.mkdir(parents=True, exist_ok=True)


def php(codigo):
    # Conexión exclusiva a la copia, comprobada antes de ejecutar SQL.
    inicial = """require $argv[1];
    if ($database !== $argv[2]) throw new RuntimeException('Base no aislada');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $c = new mysqli($servername,$username,$password,$database);
    $c->set_charset('utf8mb4');
    """
    return subprocess.check_output(
        [
            "php",
            "-r",
            inicial + codigo,
            str(carpeta / "ov1/php/db_credentials.php"),
            base,
        ],
        text=True,
    )


def huella_original():
    # Leer exclusivamente la estructura y los datos de las tablas originales.
    codigo = """require $argv[1];
    $c=new mysqli($servername,$username,$password,$database);
    $datos=[];
    foreach ($c->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all() as $fila) {
        $tabla=str_replace('`','``',$fila[0]);
        $estructura=$c->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
        $filas=$c->query("SELECT * FROM `$tabla`")->fetch_all(MYSQLI_ASSOC);
        $filas=array_map(fn($fila)=>json_encode($fila,JSON_THROW_ON_ERROR),$filas); sort($filas);
        $datos[$tabla]=[$estructura,$filas];
    }
    ksort($datos); echo hash('sha256',json_encode($datos,JSON_THROW_ON_ERROR));"""
    return subprocess.check_output(
        ["php", "-r", codigo, str(PROYECTO / "php/db_credentials.php")], text=True
    )


# >>> Preparar el caso de género sin obras y arrancar Chromium visible.
antes = huella_original()
php(
    "$c->query(\"INSERT INTO Categoriaprincipal (Idcategoriap,nombre) VALUES (90,'Género sin obras')\");"
)
with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    puerto = sock.getsockname()[1]
perfil = tempfile.mkdtemp(prefix="ov1-paso7-chromium-")
with (args.salida / "chromium.log").open("ab") as log:
    subprocess.Popen(
        [
            args.chromium,
            "--no-sandbox",
            "--ozone-platform=x11",
            f"--remote-debugging-port={puerto}",
            f"--user-data-dir={perfil}",
            "--no-first-run",
            url + "index.php",
        ],
        stdout=log,
        stderr=log,
        start_new_session=True,
    )
for intento in range(60):
    try:
        urllib.request.urlopen(
            f"http://127.0.0.1:{puerto}/json/version", timeout=1
        ).close()
        break
    except OSError:
        time.sleep(0.2)
else:
    raise RuntimeError("Chromium no respondió.")

resultados = []
try:
    with sync_playwright() as p:
        browser = p.chromium.connect_over_cdp(f"http://127.0.0.1:{puerto}", slow_mo=125)
        contexto = browser.contexts[0]
        pagina = contexto.pages[0]
        pagina.bring_to_front()
        pagina.set_default_timeout(12000)
        errores = []
        pagina.on("pageerror", lambda e: errores.append(str(e)))

        def ok(mensaje):
            resultados.append(mensaje)
            print("OK:", mensaje, flush=True)

        def captura(nombre):
            pagina.screenshot(path=str(args.salida / (nombre + ".png")), full_page=True)

        def ir(ruta):
            return pagina.goto(url + ruta)

        def login(usuario, desde_ficha=False):
            if not desde_ficha:
                ir("usuario/usuario.php")
            pagina.locator("[name=usuario]").fill(usuario)
            pagina.locator("[name=contrasena]").fill(info["clave"])
            pagina.locator("input[type=submit]").click()
            pagina.wait_for_load_state()

        def logout():
            # >>> Cerrar sesión por POST con el token CSRF vigente
            ir("usuario/usuarioadmin.php")
            formulario_logout = pagina.locator('form[action$="logout/logout.php"]').first
            formulario_logout.evaluate("form => form.requestSubmit()")
            pagina.wait_for_url("**/index.php")

        def post(ruta, datos):
            return pagina.request.post(
                url + ruta,
                data=urllib.parse.urlencode(datos, doseq=True),
                headers={"Content-Type": "application/x-www-form-urlencoded"},
                max_redirects=0,
            )

        def filtro(tipo, genero, esperados):
            pagina.locator("#tipo").select_option(tipo)
            pagina.locator("#genero").select_option(genero)
            pagina.get_by_role("button", name="Filtrar").click()
            pagina.wait_for_load_state()
            ids = sorted(
                int(v)
                for v in pagina.locator(".catalogo-obra").evaluate_all(
                    "(obras)=>obras.map(o=>o.dataset.idobra)"
                )
            )
            assert ids == esperados, (tipo, genero, ids, esperados)
            assert (
                pagina.locator("#tipo").input_value() == tipo
                and pagina.locator("#genero").input_value() == genero
            )

        def seleccionar(nombre, ids):
            for caja in pagina.locator(f'input[name="{nombre}[]"]').all():
                caja.set_checked(int(caja.get_attribute("value")) in ids)

        def obra(titulo, tipo, generos, noticias, temporadas=None):
            pagina.locator("#titulo").fill(titulo)
            pagina.locator("#tipo").select_option(tipo)
            pagina.locator("#sinopsis").fill(
                "Sinopsis ficticia de la verificación conjunta."
            )
            pagina.locator("#fecha").fill("2026-03-16")
            pagina.locator("#director").fill("Dirección ficticia")
            pagina.locator("#duracion").fill("90" if tipo == "pelicula" else "42")
            if temporadas:
                pagina.locator("#temporadas").fill(str(temporadas))
            seleccionar("generos", generos)
            seleccionar("publicaciones", noticias)

        def guardar_obra(nueva):
            pagina.get_by_role(
                "button", name="Crear obra" if nueva else "Guardar cambios", exact=True
            ).click()
            pagina.wait_for_load_state()
            assert pagina.get_by_role("status").is_visible(), pagina.locator(
                "body"
            ).inner_text()[:1000]
            return int(
                urllib.parse.parse_qs(urllib.parse.urlparse(pagina.url).query)["id"][0]
            )

        def ficha(idobra):
            ir(f"obra.php?id={idobra}")

        def vinculadas(ids):
            assert (
                sorted(
                    int(v)
                    for v in pagina.locator(".ficha-publicaciones li").evaluate_all(
                        "(a)=>a.map(x=>x.dataset.idnoticia)"
                    )
                )
                == ids
            )

        def media(texto):
            assert texto in pagina.locator("#puntuacion-obra").inner_text()

        def critica(titulo, nota):
            pagina.locator("#titulo-critica").fill(titulo)
            pagina.locator("#puntuacion-critica").select_option(str(nota))
            pagina.locator("#opinion-critica").fill(
                "Opinión ficticia de verificación conjunta."
            )
            pagina.locator("#form-critica button").click()
            pagina.wait_for_load_state()
            assert pagina.locator("#estado-critica").inner_text() == "pendiente"

        def tarjeta(titulo):
            return pagina.locator(".critica-moderable").filter(
                has=pagina.get_by_role("heading", name=titulo, exact=True)
            )

        def moderar(titulo, accion, estado="pendiente"):
            ir("admin/criticas.php?estado=" + estado)
            tarjeta(titulo).get_by_role("button", name=accion, exact=True).click()
            pagina.wait_for_load_state()
            assert pagina.get_by_role("status").is_visible()

        # >>> Catálogo inicial, los filtros y sus casos límite
        ir("index.php")
        pagina.get_by_role("navigation", name="Navegación principal").get_by_role(
            "link", name="Catálogo", exact=True
        ).click()
        pagina.wait_for_url("**/catalogo.php")
        for tipo, genero, ids in [
            ("", "", [1, 2, 3, 4, 5, 6]),
            ("pelicula", "", [1, 2, 3]),
            ("serie", "", [4, 5, 6]),
            ("", "3", [1, 3, 5, 6]),
            ("serie", "1", [4]),
            ("serie", "2", [5]),
            ("serie", "3", [5, 6]),
            ("pelicula", "1", [1]),
            ("pelicula", "2", [2]),
            ("pelicula", "3", [1, 3]),
            ("serie", "90", []),
        ]:
            filtro(tipo, genero, ids)
        assert pagina.get_by_text(
            "No hay obras para los filtros seleccionados."
        ).is_visible()
        captura("01-sin-resultados")
        pagina.get_by_role("link", name="Limpiar filtros").click()
        assert pagina.locator(".catalogo-obra").count() == 6
        for ruta in [
            "catalogo.php?tipo=noticia",
            "catalogo.php?genero=999",
            "obra.php?id=-1",
            "obra.php?id[]=1",
        ]:
            assert ir(ruta).status == 400
        assert ir("obra.php?id=999999").status == 404
        ok("Catálogo: once combinaciones, caso vacío, limpieza y entradas inválidas")
        ficha(1)
        media("8,5/10")
        assert pagina.locator(".critica-publica").count() == 2
        assert pagina.locator("#form-critica").count() == 0
        assert pagina.locator(".ficha-poster").evaluate(
            "(i)=>i.complete && i.naturalWidth>0"
        )
        video = pagina.locator(".ficha-trailer video")
        pagina.wait_for_function("document.querySelector('video').readyState>=2")
        video.evaluate("(v)=>v.play()")
        pagina.wait_for_function("document.querySelector('video').currentTime>0.3")
        video.evaluate("(v)=>v.pause()")
        vinculadas([1, 2])
        captura("02-ficha-inicial")
        ok("Ficha: datos, póster, tráiler reproducido y críticas aprobadas")
        assert "usuario/usuario.php" in ir("admin/obras.php").url
        login("pruebas")
        assert pagina.get_by_text("Sin código activo", exact=True).is_visible()
        # >>> Crear una noticia real con el flujo anterior y enlazarla al catálogo nuevo
        ir("admin/grabar.php?categoria=1")
        pagina.locator("[name=tipo_contenido][value=evaluacion]").check()
        pagina.locator("[name=titulo]").fill("Evaluación integrada paso 7")
        pagina.locator("[name=subtitulo]").fill("Publicación ficticia")
        pagina.locator("[name=textoarea]").fill(
            "Texto de prueba para relacionar con una obra."
        )
        imagen = (PROYECTO / "tests/recursos/poster-prueba.png").read_bytes()
        pagina.locator("[name=imagen]").set_input_files(
            {"name": "prueba.png", "mimeType": "image/png", "buffer": imagen}
        )
        pagina.locator("input[type=submit]").click()
        pagina.wait_for_load_state()
        assert "subnoticiagregar.php" in pagina.url
        noticia = int(
            base64.b64decode(
                urllib.parse.parse_qs(urllib.parse.urlparse(pagina.url).query)["id"][0]
            )
        )
        ok("Alta editorial existente y redirección a subnoticias")
        ir("admin/obras.php")
        obra("Película integrada paso 7", "pelicula", [1, 3], [noticia])
        pagina.locator("#poster").fill("/ov1/imagen/pruebas/poster-prueba.png")
        pagina.locator("#trailer").fill("imagen/pruebas/trailer-prueba.webm")
        pelicula = guardar_obra(True)
        ir("catalogo.php")
        filtro("pelicula", "1", [1, pelicula])
        tarjeta_obra = pagina.locator(f'[data-idobra="{pelicula}"]')
        assert tarjeta_obra.locator("img").evaluate(
            "(i)=>i.complete && i.naturalWidth>0"
        )
        tarjeta_obra.get_by_role("link").click()
        assert pagina.locator(".ficha-poster").evaluate(
            "(i)=>i.complete && i.naturalWidth>0"
        )
        vinculadas([noticia])
        pagina.get_by_role("link", name="Evaluación integrada paso 7").click()
        assert pagina.get_by_role(
            "heading", name="Evaluación integrada paso 7"
        ).is_visible()
        ok(
            "Película nueva: filtro, póster con prefijo /ov1, ficha y apertura de noticia nueva"
        )
        ir(f"admin/obras.php?id={pelicula}")
        obra("Película integrada editada", "pelicula", [2, 3], [3, noticia])
        assert guardar_obra(False) == pelicula
        ir("admin/obras.php")
        obra("Serie integrada paso 7", "serie", [1, 2], [3], 2)
        serie = guardar_obra(True)
        ir(f"admin/obras.php?id={serie}")
        obra("Serie integrada editada", "serie", [2], [3, noticia], 3)
        assert guardar_obra(False) == serie
        captura("03-edicion-obra")
        ir("catalogo.php")
        filtro("pelicula", "2", [2, pelicula])
        ir("catalogo.php")
        filtro("serie", "2", [5, serie])
        ficha(serie)
        assert (
            pagina.locator(".ficha-datos dd").get_by_text("3", exact=True).is_visible()
        )
        vinculadas(sorted([3, noticia]))
        ok(
            "Edición de ambas obras, filtros actualizados, temporadas y noticia compartida"
        )
        ir(f"admin/obras.php?id={serie}")
        token = pagina.locator(".admin-obra-form [name=csrf]").input_value()
        datos = {
            "id": str(serie),
            "csrf": token,
            "titulo": "No persistir",
            "tipo": "serie",
            "sinopsis": "Prueba",
            "generos[]": ["2"],
            "publicaciones[]": ["999999"],
        }
        assert post("admin/obras.php", datos).status == 400
        pagina.reload()
        assert pagina.locator("#titulo").input_value() == "Serie integrada editada"
        assert post("admin/obras.php", {**datos, "csrf": "incorrecto"}).status == 403
        ok("Rollback de obra y protección CSRF")

        # >>> Participación del público, permisos y promedio de la obra nueva
        logout()
        ficha(pelicula)
        pagina.get_by_role(
            "link", name="Inicia sesión para escribir una crítica"
        ).click()
        login("lector_ficticio", True)
        assert f"obra.php?id={pelicula}" in pagina.url
        critica("Crítica integrada pendiente", 8)
        media("Sin puntuación del público")
        assert pagina.locator(".critica-publica").count() == 0
        token = pagina.locator("#form-critica [name=csrf]").input_value()
        datos = {
            "id_obra": str(pelicula),
            "csrf": token,
            "titulo": "Prueba inválida",
            "opinion": "Prueba",
            "puntuacion": "11",
        }
        assert post("app/procesar/guardarcritica.php", datos).status == 400
        assert (
            post(
                "app/procesar/guardarcritica.php",
                {**datos, "puntuacion": "8", "csrf": "incorrecto"},
            ).status
            == 403
        )
        assert (
            ir("admin/obras.php").status == 403
            and ir("admin/criticas.php").status == 403
        )
        ok(
            "Crítica pendiente, login de retorno, nota inválida y lector sin permisos de administración"
        )
        logout()
        login("pruebas")
        ir("admin/criticas.php")
        fila = tarjeta("Crítica integrada pendiente")
        id_critica = fila.locator("[name=id_critica]").input_value()
        version = fila.locator("[name=version]").input_value()
        captura("04-moderacion")
        logout()
        login("lector_ficticio")
        ficha(pelicula)
        critica("Crítica integrada revisada", 9)
        logout()
        login("pruebas")
        ir("admin/criticas.php")
        token = (
            tarjeta("Crítica integrada revisada").locator("[name=csrf]").input_value()
        )
        assert (
            post(
                "admin/criticas.php?estado=pendiente",
                {
                    "csrf": token,
                    "id_critica": id_critica,
                    "estado": "aprobada",
                    "version": version,
                },
            ).status
            == 409
        )
        moderar("Crítica integrada revisada", "Aprobar")
        ficha(pelicula)
        media("9,0/10")
        assert (
            pagina.locator(".critica-publica")
            .get_by_text("Crítica integrada revisada", exact=True)
            .is_visible()
        )
        ok("Moderación rechaza versión antigua y aprueba la versión revisada")
        logout()
        login("lector_ficticio")
        ficha(serie)
        critica("Crítica integrada de serie", 7)
        media("Sin puntuación del público")
        logout()
        login("ana_ficticia")
        assert ir(f"admin/obras.php?id={pelicula}").status == 403
        ir("admin/criticas.php?estado=")
        assert tarjeta("Crítica integrada revisada").count() == 0
        fila = tarjeta("Crítica integrada de serie")
        token = fila.locator("[name=csrf]").input_value()
        assert (
            post(
                "admin/criticas.php?estado=",
                {
                    "csrf": token,
                    "id_critica": id_critica,
                    "estado": "rechazada",
                    "version": "a" * 64,
                },
            ).status
            == 403
        )
        moderar("Crítica integrada de serie", "Aprobar")
        ficha(serie)
        media("7,0/10")
        moderar("Crítica integrada de serie", "Rechazar", "aprobada")
        ficha(serie)
        media("Sin puntuación del público")
        ok(
            "Responsable parcial solo modifica su género y el rechazo retira puntuación pública"
        )
        logout()
        login("lector_ficticio")
        ficha(serie)
        assert pagina.locator("#estado-critica").inner_text() == "rechazada"
        logout()
        ficha(serie)
        assert (
            pagina.locator("#estado-critica").count() == 0
            and pagina.locator(".critica-publica").count() == 0
        )
        ok("Estado rechazado privado para su autor y sesión cerrada")

        # >>> Revisar el catálogo y la ficha con un ancho real de 390 px
        sesion_cdp = contexto.new_cdp_session(pagina)
        sesion_cdp.send(
            "Emulation.setDeviceMetricsOverride",
            {"width": 390, "height": 844, "deviceScaleFactor": 1, "mobile": True},
        )
        ir("catalogo.php?tipo=pelicula&genero=2")
        medida = pagina.evaluate(
            "({ancho:innerWidth,contenido:document.documentElement.scrollWidth})"
        )
        assert medida["ancho"] == 390 and medida["contenido"] <= 390, medida
        captura("05-catalogo-movil")
        ficha(pelicula)
        medida = pagina.evaluate(
            "({ancho:innerWidth,contenido:document.documentElement.scrollWidth})"
        )
        assert medida["ancho"] == 390 and medida["contenido"] <= 390, medida
        captura("06-ficha-movil")
        sesion_cdp.send("Emulation.clearDeviceMetricsOverride")
        ok("Catálogo y ficha a 390 px reales sin desbordamiento")
        ficha(pelicula)
        pagina.locator("#criticas").scroll_into_view_if_needed()
        captura("07-resultado-final")
        pagina.bring_to_front()
        assert not errores, errores
        ok("Sin errores JavaScript de página durante el recorrido")
        # >>> Verificación final de persistencia en la misma base ficticia
        registros = json.loads(
            php(
                f"""$datos=[]; foreach (["SELECT Idobra,Idcategoriap FROM ObrasCategorias WHERE Idobra IN ({pelicula},{serie}) ORDER BY Idobra,Idcategoriap", "SELECT Idobra,Idnoticia FROM NoticiasObras WHERE Idobra IN ({pelicula},{serie}) ORDER BY Idobra,Idnoticia", "SELECT Idobra,Idusuario,puntuacion,estado FROM Criticas WHERE Idobra IN ({pelicula},{serie}) ORDER BY Idobra"] as $sql) $datos[]=$c->query($sql)->fetch_all(); echo json_encode($datos);"""
            )
        )
        numeros = lambda filas: [list(map(int, fila)) for fila in filas]
        assert numeros(registros[0]) == [[pelicula, 2], [pelicula, 3], [serie, 2]]
        assert numeros(registros[1]) == [
            [pelicula, 3],
            [pelicula, noticia],
            [serie, 3],
            [serie, noticia],
        ]
        assert [[int(f[0]), int(f[1]), int(f[2]), f[3]] for f in registros[2]] == [
            [pelicula, 2, 9, "aprobada"],
            [serie, 2, 7, "rechazada"],
        ]
        ok("MySQL confirma géneros, vínculos y una crítica por usuario y obra")
        (args.salida / "resultados.json").write_text(
            json.dumps(
                {
                    "pruebas": resultados,
                    "errores_js": errores,
                    "base": base,
                    "pelicula": pelicula,
                    "serie": serie,
                    "noticia": noticia,
                    "url": pagina.url,
                },
                ensure_ascii=False,
                indent=2,
            )
        )
finally:
    php(
        "$c->query(\"DELETE FROM Categoriaprincipal WHERE Idcategoriap=90 AND nombre='Género sin obras'\");"
    )
    assert huella_original() == antes, "La base original cambió durante el recorrido."
    print("OK: Huella de todas las tablas originales idéntica.", flush=True)
