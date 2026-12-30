# >>> Verificación de usuarios, sesiones y permisos en una copia web nueva.
import argparse
import json, subprocess, time, urllib.request, urllib.parse, base64
import re, socket, tempfile
from pathlib import Path
from playwright.sync_api import sync_playwright

proyecto = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(
    description="Verificar accesos sobre una copia de pruebas recién creada."
)
parser.add_argument("acceso", type=Path)
parser.add_argument("--salida", type=Path, required=True)
parser.add_argument("--chromium", default="/snap/bin/chromium")
args = parser.parse_args()
info = json.loads(args.acceso.read_text())
url = info["url"]
direccion = urllib.parse.urlparse(url)
if (
    not re.fullmatch(r"Noticias_pruebas_[a-f0-9]{12}", info["base"])
    or direccion.hostname not in ["localhost", "127.0.0.1"]
    or direccion.path != "/ov1/"
):
    raise RuntimeError("Usa una copia creada por PrepararWebPruebas.py.")
out = args.salida
out.mkdir(parents=True, exist_ok=True)
with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    puerto = sock.getsockname()[1]
perfil = tempfile.mkdtemp(prefix="ov1-accesos-")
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
    contexto = b.contexts[0]
    page = contexto.pages[0]
    page.bring_to_front()
    page.set_default_timeout(12000)
    errores = []
    page.on("pageerror", lambda e: errores.append(str(e)))

    def ok(m):
        resultados.append(m)
        print("OK", m, flush=True)

    def captura(nombre):
        page.screenshot(path=str(out / (nombre + ".png")), full_page=True)

    def ir(ruta):
        return page.goto(url + ruta)

    def post(ruta, datos, headers=None):
        return page.request.post(
            url + ruta,
            data=urllib.parse.urlencode(datos, doseq=True),
            headers={
                "Content-Type": "application/x-www-form-urlencoded",
                **(headers or {}),
            },
            max_redirects=0,
        )

    def login(usuario, clave=None, alternativa=False):
        ir("app/paginas/usuario.php" if alternativa else "usuario/usuario.php")
        page.locator("[name=usuario]").fill(usuario)
        page.locator("[name=contrasena]").fill(clave or info["clave"])
        page.locator("input[type=submit]").click()
        page.wait_for_load_state()

    def logout():
        # >>> Cerrar sesión por POST con el token CSRF vigente
        ir("usuario/usuarioadmin.php")
        formulario_logout = page.locator('form[action$="logout/logout.php"]').first
        formulario_logout.evaluate("form => form.requestSubmit()")
        page.wait_for_url("**/index.php")

    def csrf():
        return page.locator("input[name=csrf]").first.input_value()

    def cookies():
        return next(c for c in contexto.cookies() if c["name"] == "OV1PRUEBAS")

    def editar(id, categoria):
        return f"admin/adminmodificar/modificar.php?categoria={categoria}&noticia={id}"

    def b64(id):
        return urllib.parse.quote(base64.b64encode(str(id).encode()).decode())

    def crear_noticia(ruta, titulo):
        ir(ruta)
        page.locator("[name=tipo_contenido][value=noticia]").check()
        page.locator("[name=titulo]").fill(titulo)
        page.locator("[name=subtitulo]").fill("Subtítulo ficticio")
        page.locator("[name=textoarea]").fill("Contenido de prueba de permisos.")
        page.locator("[name=imagen]").set_input_files(
            {
                "name": "prueba.png",
                "mimeType": "image/png",
                "buffer": (proyecto / "tests/recursos/poster-prueba.png").read_bytes(),
            }
        )
        page.locator("input[type=submit]").click()
        page.wait_for_load_state()
        assert "subnoticiagregar.php" in page.url, page.locator("body").inner_text()[
            :1000
        ]
        return int(
            base64.b64decode(
                urllib.parse.parse_qs(urllib.parse.urlparse(page.url).query)["id"][0]
            )
        )

    # >>> Ambas entradas de cuenta y cierre de sesión
    for ruta in [
        "usuario/usuarioadmin.php",
        "app/paginas/usuarioadmin.php",
        "admin/grabar.php?categoria=1",
        "app/paginas/grabar.php?categoria=1",
        "admin/obras.php",
        "admin/criticas.php",
        "admin/adminmodificar/modificar.php?categoria=1",
        "admin/subnoticiagregar.php?id=MQ==",
        "app/paginas/subnoticiagregar.php?id=MQ==",
    ]:
        assert "usuario.php" in ir(ruta).url or page.url.endswith("index.php"), (
            ruta,
            page.url,
        )
    ok("Nueve entradas privadas bloquean visitante anónimo")
    ir("usuario/usuario.php")
    vieja = cookies()["value"]
    assert cookies()["httpOnly"] and cookies()["sameSite"] == "Lax"
    assert (
        post(
            "usuario/usuario.php",
            {"usuario": "pruebas", "contrasena": info["clave"], "csrf": "invalido"},
        ).status
        == 403
    )
    login("pruebas", "incorrecta")
    assert page.get_by_text("Usuario o contraseña incorrectos", exact=True).is_visible()
    assert "usuario/usuario.php" in ir("usuario/usuarioadmin.php").url
    login("pruebas", alternativa=True)
    assert "app/paginas/usuarioadmin.php" in page.url
    assert cookies()["value"] != vieja
    idviejo = cookies()["value"]
    logout()
    assert (
        page.request.get(
            url + "usuario/usuarioadmin.php",
            headers={"Cookie": "OV1PRUEBAS=" + idviejo},
            max_redirects=0,
        ).status
        == 302
    )
    ok(
        "Login alternativo, rechazo de credenciales/CSRF, cookie protegida, regeneración y sesión anterior inválida"
    )
    # >>> El responsable puede gestionar invitaciones, no los lectores.
    login("pruebas")
    assert page.get_by_text("Sin código activo", exact=True).is_visible()
    page.get_by_role("button", name="Generar nuevo código").click()
    page.wait_for_load_state()
    codigo = page.locator(".admin-invite-card strong").inner_text()
    assert len(codigo) == 8
    captura("01-panel-responsable")
    ok("Responsable genera invitación y dispone de enlaces de gestión")
    # Crear una subnoticia de otro autor para comprobar el bloqueo de los IDs.
    ir("admin/subnoticiagregar.php?id=MQ==")
    page.locator("[name=subnoticiax]").fill("Subnoticia protegida de prueba")
    page.locator('[name=rad][value="0"]').check()
    page.locator("[name=imagen]").set_input_files(
        {
            "name": "prueba.png",
            "mimeType": "image/png",
            "buffer": (proyecto / "tests/recursos/poster-prueba.png").read_bytes(),
        }
    )
    page.locator("[name=textogrande]").fill("Texto protegido")
    page.get_by_role("button", name="Guardar Subnoticia").click()
    page.wait_for_load_state()
    assert page.get_by_text("Subnoticia protegida de prueba", exact=True).is_visible()
    ir(editar(1, 1))
    subid = int(page.locator("input[name=idsub]").first.input_value())
    ok("Responsable crea subnoticia propia con token válido")
    logout()
    ir("usuario/registro.php")

    def registro(codigo, alias):
        for campo, valor in {
            "codigo": codigo,
            "alias": alias,
            "nombre": "Lector",
            "apellido": "Nuevo",
            "email": "lector@example.test",
            "password": "PruebaSegura123",
        }.items():
            page.locator(f"[name={campo}]").fill(valor)
        page.locator("input[type=submit]").click()
        page.wait_for_load_state()

    registro("incorrecto", "lector_nuevo_prueba")
    assert page.get_by_text("Código de invitación incorrecto", exact=True).is_visible()
    registro(codigo, "lector_nuevo_prueba")
    assert page.get_by_text("Usuario creado correctamente", exact=True).is_visible()
    registro(codigo, "LECTOR_NUEVO_PRUEBA")
    assert page.get_by_text("Ese alias ya está registrado.", exact=True).is_visible()
    login("lector_nuevo_prueba", "PruebaSegura123")
    assert page.get_by_text(
        "No tienes categorías editoriales asignadas", exact=True
    ).is_visible()
    assert page.get_by_role("button", name="Generar nuevo código").count() == 0
    captura("02-panel-lector-nuevo")
    ok(
        "Registro: invitación inválida rechazada, alta válida y alias duplicado rechazado; lector sin permisos"
    )
    for ruta in [
        "admin/grabar.php?categoria=1",
        "app/paginas/grabar.php?categoria=1",
        "admin/obras.php",
        "admin/criticas.php",
        "admin/subnoticiagregar.php?id=MQ==",
    ]:
        assert ir(ruta).status == 403, ruta
    ok("Cuenta registrada no puede acceder a escritura editorial, obras ni moderación")
    # >>> El permiso CrearNoticia está limitado a la categoría y al autor.
    logout()
    login("lector_ficticio")
    assert page.get_by_role("button", name="Generar nuevo código").count() == 0
    assert page.locator("select[name=menubar] option").count() == 2
    propia = crear_noticia("admin/grabar.php?categoria=1", "Noticia propia autorizada")
    ok("CrearNoticia permite alta en su categoría asignada")
    assert ir("admin/grabar.php?categoria=2").status == 403
    assert ir("app/paginas/grabar.php?categoria=3").status == 403
    ir(editar(propia, 1))
    token = csrf()
    assert (
        post("usuario/usuarioadmin.php", {"csrf": token, "nuevo_codigo": "1"}).status
        == 403
    )
    assert (
        post("admin/grabarnuevo1.php", {"csrf": token, "categoria": "2"}).status == 403
    )
    assert (
        post(
            "app/procesar/grabarnuevo1.php", {"csrf": "incorrecto", "categoria": "1"}
        ).status
        == 403
    )
    assert ir(editar(1, 1)).status == 403
    assert ir("admin/subnoticiagregar.php?id=MQ==").status == 403
    assert ir("app/paginas/subnoticiagregar.php?id=MQ==").status == 403
    assert (
        post(
            editar(propia, 1),
            {
                "csrf": token,
                "accion": "actualizar_noticia",
                "idnoticia": "1",
                "titulo": "No permitido",
                "texto": "No permitido",
            },
        ).status
        == 403
    )
    for accion in ["actualizar_sub", "eliminar_sub"]:
        assert (
            post(
                editar(propia, 1),
                {
                    "csrf": token,
                    "accion": accion,
                    "idsub": str(subid),
                    "titulo_sub": "No permitido",
                    "texto_sub": "No permitido",
                },
            ).status
            == 403
        )
    assert (
        post("admin/grabarnuevosubnoticia1.php", {"csrf": token, "id": "MQ=="}).status
        == 403
    )
    assert (
        post(
            "app/procesar/grabarnuevosubnoticia1.php", {"csrf": token, "id": "MQ=="}
        ).status
        == 403
    )
    assert (
        page.request.post(
            url + "admin/adminmodificar/ordenar_sub.php",
            data=[{"id": subid, "orden": 1}],
            headers={"X-CSRF-Token": token},
        ).status
        == 403
    )
    ok(
        "Bloqueo de categoría ajena, invitaciones, edición de noticia/subnoticia ajena, ordenación y token inválido"
    )
    ir(editar(propia, 1))
    assert (
        page.locator("input[name=titulo]").input_value() == "Noticia propia autorizada"
    )
    captura("03-edicion-propia")
    assert (
        post(
            editar(propia, 1),
            {
                "csrf": csrf(),
                "accion": "actualizar_noticia",
                "idnoticia": str(propia),
                "titulo": "Noticia propia editada",
                "texto": "Texto editado",
            },
        ).status
        # >>> La edición redirige con 303 después de guardar por POST.
        == 303
    )
    ir(f"mostrarnoticia.php?id={b64(propia)}")
    assert page.get_by_role(
        "heading", name="Noticia propia editada", exact=True
    ).is_visible()
    ok("El autor autorizado conserva la capacidad de editar su propia noticia")
    logout()
    login("ana_ficticia")
    assert page.get_by_role("link", name="Administrar películas y series").is_visible()
    assert ir("admin/grabar.php?categoria=1").status == 403
    assert ir("admin/obras.php?id=1").status == 403
    assert ir("admin/obras.php?id=2").status == 200
    ok("Responsable parcial solo gestiona sus categorías y obras")
    # >>> Verificar también los endpoints de borrado de comentarios ajenos.
    logout()
    login("pruebas")
    ir("mostrarnoticia.php?id=MQ==")
    form = page.locator("#form-comentario")
    form.locator("[name=nombre]").fill("Lector ficticio")
    form.locator("[name=comentario]").fill("Comentario protegido para probar permisos.")
    with page.expect_response("**/app/procesar/comentar.php") as respuesta:
        form.locator("button[type=submit]").click()
    assert respuesta.value.json()["status"] == "ok"
    item = (
        page.locator(".comentario-item")
        .filter(has_text="Comentario protegido para probar permisos.")
        .first
    )
    item.wait_for()
    idcom = item.get_attribute("data-id")
    logout()
    login("lector_ficticio")
    ir(editar(propia, 1))
    token = csrf()
    for accion in ["eliminar_completo", "eliminar_respuesta"]:
        assert (
            post(
                editar(propia, 1), {"accion": accion, "csrf": token, "idcom": idcom}
            ).status
            == 403
        )
    ir("mostrarnoticia.php?id=MQ==")
    assert page.get_by_text(
        "Comentario protegido para probar permisos.", exact=True
    ).is_visible()
    ok("Borrado de comentarios ajenos rechazado y comentario conservado")
    logout()
    login("pruebas")
    ir("usuario/usuarioadmin.php")
    captura("04-panel-final")
    page.bring_to_front()
    assert not errores, errores
    (out / "resultados.json").write_text(
        json.dumps(
            {
                "pruebas": resultados,
                "errores_js": errores,
                "base": info["base"],
                "noticia_propia": propia,
                "subnoticia_protegida": subid,
                "comentario_protegido": idcom,
                "url": page.url,
            },
            ensure_ascii=False,
            indent=2,
        )
    )
    print("FIN", errores, flush=True)
