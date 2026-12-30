# >>> Verificación de mantenimiento editorial en una copia web nueva.
import argparse
import json, subprocess, time, urllib.request, urllib.parse, base64, re, socket, tempfile
from pathlib import Path
from playwright.sync_api import sync_playwright

proyecto = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(
    description="Verificar mantenimiento editorial en una copia nueva."
)
parser.add_argument("acceso", type=Path)
parser.add_argument("--salida", type=Path, required=True)
parser.add_argument("--chromium", default="/snap/bin/chromium")
args = parser.parse_args()
info = json.loads(args.acceso.read_text())
url = info["url"]
base = info["base"]
carpeta = Path(info["carpeta"]).resolve()
sitio = carpeta / "ov1"
direccion = urllib.parse.urlparse(url)
if (
    not re.fullmatch(r"Noticias_pruebas_[a-f0-9]{12}", base)
    or direccion.hostname not in ["localhost", "127.0.0.1"]
    or direccion.path != "/ov1/"
    or not str(carpeta).startswith("/tmp/cinefilo-web-")
):
    raise RuntimeError("Usa una copia creada por PrepararWebPruebas.py.")
out = args.salida
out.mkdir(parents=True, exist_ok=True)
with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    puerto = sock.getsockname()[1]
perfil = tempfile.mkdtemp(prefix="ov1-editorial-")


def php(codigo):
    return subprocess.check_output(
        [
            "php",
            "-r",
            'require $argv[1]; if($database!==$argv[2]) throw new RuntimeException("Base no aislada"); $c=new mysqli($servername,$username,$password,$database); $c->set_charset("utf8mb4"); '
            + codigo,
            str(sitio / "php/db_credentials.php"),
            base,
        ],
        text=True,
    )


def consulta(sql):
    return json.loads(
        php(
            "$r=$c->query("
            + json.dumps(sql)
            + "); echo json_encode($r->fetch_all(MYSQLI_ASSOC));"
        )
    )


def ruta(id):
    return consulta(f"SELECT Foton FROM FotosP WHERE Idnoticia={id} ORDER BY IdFoto")[
        0
    ]["Foton"]


def archivo(r):
    return sitio / r.lstrip("/")


def cod(id):
    return urllib.parse.quote(base64.b64encode(str(id).encode()).decode())


poster = (proyecto / "tests/recursos/poster-prueba.png").read_bytes()
with (out / "chromium.log").open("ab") as log:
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
for i in range(60):
    try:
        urllib.request.urlopen(
            f"http://127.0.0.1:{puerto}/json/version", timeout=1
        ).close()
        break
    except OSError:
        time.sleep(0.2)
else:
    raise RuntimeError("Chromium no respondió")
resultados = []
with sync_playwright() as p:
    b = p.chromium.connect_over_cdp(f"http://127.0.0.1:{puerto}", slow_mo=125)
    page = b.contexts[0].pages[0]
    page.bring_to_front()
    page.set_default_timeout(12000)
    errores = []
    page.on("pageerror", lambda e: errores.append(str(e)))
    page.on("dialog", lambda d: d.accept())

    def ok(m):
        resultados.append(m)
        print("OK", m, flush=True)

    def captura(nombre):
        page.screenshot(path=str(out / (nombre + ".png")), full_page=True)

    def ir(ruta):
        return page.goto(url + ruta)

    def login(usuario):
        ir("usuario/usuario.php")
        page.locator("[name=usuario]").fill(usuario)
        page.locator("[name=contrasena]").fill(info["clave"])
        page.locator("input[type=submit]").click()
        page.wait_for_load_state()

    def edit(id):
        ir(f"admin/adminmodificar/modificar.php?categoria=1&noticia={id}")
        page.locator("[data-tab=noticia]").click()

    def subtab(id):
        edit(id)
        page.locator("[data-tab=sub]").click()

    def imagen(selector):
        selector.set_input_files(
            {"name": "test.png", "mimeType": "image/png", "buffer": poster}
        )

    def editar(titulo, subtitulo, tipo, con_imagen=False):
        f = page.locator("form").filter(
            has=page.locator("[name=accion][value=actualizar_noticia]")
        )
        f.locator("[name=titulo]").fill(titulo)
        f.locator("[name=subtitulo]").fill(subtitulo)
        f.locator("[name=tipo_contenido]").select_option(tipo)
        f.locator("[name=texto]").fill("Texto actualizado de prueba.")
        if con_imagen:
            imagen(f.locator("[name=imagen]"))
        f.get_by_role("button", name="Guardar cambios").click()
        page.wait_for_load_state()

    def subcrear(ruta, titulo):
        ir(ruta)
        page.locator("[name=subnoticiax]").fill(titulo)
        page.locator('[name=rad][value="0"]').check()
        imagen(page.locator("[name=imagen]"))
        page.locator("[name=textogrande]").fill("Texto de prueba " + titulo)
        page.get_by_role("button", name="Guardar Subnoticia").click()
        page.wait_for_load_state()
        assert page.get_by_role("status").is_visible(), page.locator(
            "body"
        ).inner_text()[:1000]

    def orden_publico(id):
        ir("mostrarnoticia.php?id=" + cod(id))
        return page.locator(".subnoticia-item .texto-sub b").all_text_contents()

    login("pruebas")
    # >>> Verificar reemplazo de un archivo compartido sin dañar otras noticias.
    php(
        """$compartida = $c->query("SELECT Foton FROM FotosP WHERE Idnoticia=1 ORDER BY IdFoto LIMIT 1")->fetch_assoc()["Foton"];
        $stmt = $c->prepare("UPDATE FotosP SET Foton=? WHERE Idnoticia=2 ORDER BY IdFoto LIMIT 1");
        $stmt->bind_param("s", $compartida);
        $stmt->execute();"""
    )
    compartida = ruta(1)
    assert compartida == ruta(2) and archivo(compartida).exists()
    edit(1)
    editar(
        "Estreno de La última señal - edición",
        "Resumen actualizado",
        "evaluacion",
        True,
    )
    assert (
        ruta(1) != compartida and archivo(compartida).exists() and ruta(2) == compartida
    )
    ok("Edición de noticia y conservación de imagen compartida")
    # >>> Crear una noticia propia y comprobar archivos de su mantenimiento.
    ir("admin/grabar.php?categoria=1")
    page.locator("[name=tipo_contenido][value=noticia]").check()
    page.locator("[name=titulo]").fill("Noticia para mantenimiento 8.2")
    page.locator("[name=subtitulo]").fill("Resumen ficticio")
    page.locator("[name=textoarea]").fill("Contenido ficticio")
    imagen(page.locator("[name=imagen]"))
    page.locator("input[type=submit]").click()
    page.wait_for_load_state()
    id = int(
        base64.b64decode(
            urllib.parse.parse_qs(urllib.parse.urlparse(page.url).query)["id"][0]
        )
    )
    antes = ruta(id)
    edit(id)
    editar("Noticia editada 8.2", "Subtítulo editado", "retrospectiva", True)
    nueva = ruta(id)
    assert antes != nueva and not archivo(antes).exists() and archivo(nueva).exists()
    assert consulta(
        f"SELECT Titulo,Descrititulo,tipo_contenido FROM Noticias WHERE Idnoticia={id}"
    )[0] == {
        "Titulo": "Noticia editada 8.2",
        "Descrititulo": "Subtítulo editado",
        "tipo_contenido": "retrospectiva",
    }
    ok("Edición de título, subtítulo, tipo e imagen exclusiva")
    # >>> Simular fallo al reemplazar la foto y verificar que no hay efecto parcial.
    conjunto = set((sitio / "imagen/fotoserieypelis").iterdir())
    php(
        "$c->query(\"CREATE TRIGGER fallo_edicion_foto BEFORE UPDATE ON FotosP FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo simulado 8.2'\");"
    )
    try:
        edit(id)
        editar("No debe persistir", "No debe persistir", "evaluacion", True)
        assert ruta(id) == nueva and archivo(nueva).exists()
        assert (
            consulta(f"SELECT Titulo FROM Noticias WHERE Idnoticia={id}")[0]["Titulo"]
            == "Noticia editada 8.2"
        )
        assert set((sitio / "imagen/fotoserieypelis").iterdir()) == conjunto
        assert page.locator(".mensaje-error").is_visible()
        ok("Rollback real ante fallo de foto, sin archivo huérfano")
    finally:
        php('$c->query("DROP TRIGGER fallo_edicion_foto");')
    # >>> Crear subnoticias desde las dos rutas y el editor.
    subcrear("admin/subnoticiagregar.php?id=" + cod(id), "Primera subnoticia")
    subcrear("app/paginas/subnoticiagregar.php?id=" + cod(id), "Segunda subnoticia")
    subtab(id)
    f = page.locator("form").filter(has=page.locator("[name=accion][value=crear_sub]"))
    f.locator("[name=titulo_sub]").fill("Tercera subnoticia")
    f.locator("[name=texto_sub]").fill("Texto tercero")
    f.locator("[name=tipo_sub][value=imagen]").check()
    imagen(f.locator("[name=media_sub]"))
    f.get_by_role("button", name="Agregar subnoticia").click()
    page.wait_for_load_state()
    page.locator("[data-tab=sub]").click()
    assert page.locator(".sub-box").count() == 3
    assert orden_publico(id) == [
        "Primera subnoticia",
        "Segunda subnoticia",
        "Tercera subnoticia",
    ]
    ok("Las tres entradas de alta agregan al final")
    subtab(id)
    tercera = page.locator(".sub-box").filter(
        has=page.locator('[name=titulo_sub][value="Tercera subnoticia"]')
    )
    tercera.get_by_role("button", name="Subir subnoticia").click()
    page.get_by_text("Orden guardado correctamente.").wait_for()
    tercera.get_by_role("button", name="Subir subnoticia").click()
    page.get_by_text("Orden guardado correctamente.").wait_for()
    page.wait_for_timeout(250)
    page.reload()
    page.locator("[data-tab=sub]").click()
    assert page.locator(".sub-box [name=titulo_sub]").evaluate_all(
        "(a)=>a.map(e=>e.value)"
    ) == ["Tercera subnoticia", "Primera subnoticia", "Segunda subnoticia"]
    captura("01-orden-administracion")
    assert orden_publico(id) == [
        "Tercera subnoticia",
        "Primera subnoticia",
        "Segunda subnoticia",
    ]
    captura("02-orden-publico")
    ok("Orden manual persistente y coincidente en detalle público")
    subtab(id)
    segunda = page.locator(".sub-box").filter(
        has=page.locator('[name=titulo_sub][value="Segunda subnoticia"]')
    )
    idsub = int(segunda.get_attribute("data-id"))
    foto_sub = consulta(f"SELECT foto FROM Subnoticiafoto WHERE Idsubnoticias={idsub}")[
        0
    ]["foto"]
    segunda.locator("[name=titulo_sub]").fill("Segunda editada")
    segunda.locator("[name=texto_sub]").fill("Texto editado")
    imagen(segunda.locator("[name=media_sub]"))
    segunda.get_by_role("button", name="Guardar subnoticia", exact=True).click()
    page.wait_for_load_state()
    assert orden_publico(id) == [
        "Tercera subnoticia",
        "Primera subnoticia",
        "Segunda editada",
    ]
    assert not archivo(foto_sub).exists()
    ok("Edición de subnoticia conserva posición y sustituye archivo exclusivo")
    subtab(id)
    segunda = page.locator(f'.sub-box[data-id="{idsub}"]')
    foto_sub = consulta(f"SELECT foto FROM Subnoticiafoto WHERE Idsubnoticias={idsub}")[
        0
    ]["foto"]
    segunda.get_by_role("button", name="Eliminar", exact=True).click()
    page.wait_for_load_state()
    assert orden_publico(id) == ["Tercera subnoticia", "Primera subnoticia"]
    assert not archivo(foto_sub).exists()
    assert not consulta(f"SELECT * FROM Subnoticiafoto WHERE Idsubnoticias={idsub}")
    ok("Borrado de subnoticia, archivo y relaciones; orden restante correcto")
    # >>> Crear relaciones de prueba para comprobar la eliminación completa.
    php(
        f"""$id={id};$c->query("INSERT INTO NoticiasObras(Idnoticia,Idobra) VALUES ($id,1)");$c->query("INSERT INTO Notas(Idnoticia,Nota) VALUES ($id,8)");$c->query("INSERT INTO Comentarios(Idnoticia,Idusuario,texto,fecha) VALUES ($id,1,'Prueba',NOW())");$c->query("INSERT INTO votos_noticias(Idnoticia,ip,cookie_id,tipo) VALUES ($id,'127.0.0.1','prueba','like')");$c->query("INSERT INTO comentarios_noticias(Idnoticia,nombre,comentario,ip,cookie_id,estado) VALUES ($id,'Lector','Prueba','127.0.0.1','prueba','aprobado')");$comentario=$c->insert_id;$c->query("INSERT INTO reacciones_comentarios(Idcomentario,ip,cookie_id,tipo) VALUES ($comentario,'127.0.0.1','prueba','love')");"""
    )
    subrutas = [
        r["foto"]
        for r in consulta(
            f"SELECT f.foto FROM Subnoticiafoto f JOIN subnoticias s ON s.Idsubnoticias=f.Idsubnoticias WHERE s.Idnoticia={id}"
        )
    ]
    comentario = consulta(f"SELECT id FROM comentarios_noticias WHERE Idnoticia={id}")[
        0
    ]["id"]
    criticas = consulta("SELECT COUNT(*) AS n FROM Criticas WHERE Idobra=1")[0]["n"]
    subids = [
        r["Idsubnoticias"]
        for r in consulta(f"SELECT Idsubnoticias FROM subnoticias WHERE Idnoticia={id}")
    ]
    edit(id)
    page.get_by_role("button", name="Eliminar noticia", exact=False).click()
    page.wait_for_load_state()
    assert page.get_by_text("Noticia eliminada correctamente.", exact=True).is_visible()
    captura("03-noticia-eliminada")
    for tabla in [
        "Noticias",
        "NoticiasObras",
        "Notas",
        "Comentarios",
        "FotosP",
        "subnoticias",
        "votos_noticias",
        "visitas_noticias",
        "comentarios_noticias",
    ]:
        assert not consulta(f"SELECT * FROM `{tabla}` WHERE Idnoticia={id}"), tabla
    assert not consulta(
        f"SELECT * FROM reacciones_comentarios WHERE Idcomentario={comentario}"
    )
    assert not consulta(
        "SELECT * FROM Subnoticiafoto WHERE Idsubnoticias IN ("
        + ",".join(map(str, subids))
        + ")"
    )
    assert not archivo(nueva).exists() and all(
        not archivo(r).exists() for r in subrutas
    )
    assert (
        consulta("SELECT COUNT(*) AS n FROM Criticas WHERE Idobra=1")[0]["n"]
        == criticas
        and consulta("SELECT * FROM Obras WHERE Idobra=1")
        and archivo(compartida).exists()
    )
    ok(
        "Borrado definitivo de noticia, relaciones y archivos; obra, críticas e imagen compartida conservadas"
    )
    # >>> Cerrar sesión usando el formulario POST protegido por CSRF
    ir("usuario/usuarioadmin.php")
    formulario_logout = page.locator('form[action$="logout/logout.php"]').first
    formulario_logout.evaluate("form => form.requestSubmit()")
    page.wait_for_url("**/index.php")
    login("lector_ficticio")
    assert ir("admin/adminmodificar/modificar.php?categoria=1&noticia=1").status == 403
    ok("Contenido ajeno sigue protegido")
    ir("usuario/usuarioadmin.php")
    formulario_logout = page.locator('form[action$="logout/logout.php"]').first
    formulario_logout.evaluate("form => form.requestSubmit()")
    page.wait_for_url("**/index.php")
    login("pruebas")
    edit(1)
    page.bring_to_front()
    assert not errores, errores
    (out / "resultados.json").write_text(
        json.dumps(
            {
                "pruebas": resultados,
                "errores_js": errores,
                "base": base,
                "noticia_eliminada": id,
                "url": page.url,
            },
            ensure_ascii=False,
            indent=2,
        )
    )
    print("FIN", page.url, flush=True)
