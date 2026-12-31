#!/usr/bin/env python3
# >>> Verificar interacciones por HTTP en una copia web y base aislada
import argparse
import concurrent.futures
import copy
import os
import signal
import socket
import time
import http.cookiejar
import json
from pathlib import Path
import re
import subprocess
import urllib.error
import urllib.parse
import urllib.request

parser = argparse.ArgumentParser()
parser.add_argument('acceso', help='Archivo acceso.json de una copia recién creada')
args = parser.parse_args()
info = json.loads(Path(args.acceso).read_text())
if not re.fullmatch(r'Noticias_pruebas_[0-9a-f]{12}', info['base']):
    raise SystemExit('Se requiere una base de pruebas creada por PrepararWebPruebas.py')
url = info['url']
if not re.fullmatch(r'http://localhost:\d+/ov1/', url):
    raise SystemExit('Se requiere una web local de pruebas')
config = Path(info['carpeta']) / 'ov1/php/db_credentials.php'


def consulta(sql):
    # La configuración usada es la de la copia, nunca la base habitual.
    codigo = '''require $argv[1];
    if (!preg_match('/^Noticias_pruebas_[a-f0-9]{12}$/', $database)) exit(2);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $c = new mysqli($servername, $username, $password, $database);
    $c->set_charset('utf8mb4');
    $r = $c->query($argv[2]);
    echo json_encode($r === true ? [] : $r->fetch_all(MYSQLI_ASSOC));'''
    resultado = subprocess.run(['php', '-r', codigo, str(config), sql], capture_output=True, text=True, check=True)
    return json.loads(resultado.stdout)


class Cliente:
    def __init__(self):
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))

    def enviar(self, ruta, datos=None, headers=None):
        contenido = None if datos is None else urllib.parse.urlencode(datos).encode()
        req = urllib.request.Request(url + ruta, data=contenido, headers=headers or {})
        try:
            res = self.opener.open(req, timeout=15)
        except urllib.error.HTTPError as error:
            res = error
        return res.status, res.read().decode(), res.headers

    def pagina(self, id=1):
        estado, cuerpo, _ = self.enviar('mostrarnoticia.php?id=' + {1:'MQ==',2:'Mg==',3:'Mw==',4:'NA=='}[id])
        assert estado == 200
        return cuerpo

    def token(self, id=1):
        html = self.pagina(id)
        encontrado = re.search(r'<meta name="csrf-interacciones" content="([^"]+)"', html)
        assert encontrado, 'Falta token en detalle público'
        return encontrado.group(1)

    def post(self, ruta, datos):
        estado, cuerpo, cabeceras = self.enviar('app/procesar/' + ruta + '.php', datos)
        try:
            return estado, json.loads(cuerpo), cabeceras
        except json.JSONDecodeError as error:
            raise AssertionError(f'Respuesta no JSON: {estado}, {cuerpo[:500]}') from error


def comprobar(condicion, mensaje):
    if not condicion:
        raise AssertionError(mensaje)
    print('OK:', mensaje, flush=True)

# >>> Arrancar varios procesos para comprobar peticiones simultáneas reales
with socket.socket() as socket_libre:
    socket_libre.bind(('127.0.0.1', 0))
    puerto = socket_libre.getsockname()[1]
carpeta = Path(info['carpeta'])
entorno = dict(os.environ, PHP_CLI_SERVER_WORKERS='4')
servidor = subprocess.Popen([
    'php', '-d', f'session.save_path={carpeta / "sesiones"}', '-d', 'session.name=OV1PRUEBAS',
    '-S', f'127.0.0.1:{puerto}', '-t', str(carpeta),
], env=entorno, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True)
url = f'http://localhost:{puerto}/ov1/'
try:
    for intento in range(50):
        try:
            with urllib.request.urlopen(url + 'index.php', timeout=1):
                break
        except OSError:
            time.sleep(.1)
    else:
        raise RuntimeError('No arrancó el servidor de pruebas')

    fecha_anterior = consulta('SELECT Fecha FROM Noticias WHERE Idnoticia=1')[0]['Fecha']
    a, b = Cliente(), Cliente()
    ta, tb = a.token(), b.token()
    comprobar(any(c.name == 'usuario_unico' for c in a.cookies), 'Detalle público emite cookie de visitante y token')

    def enviar(cliente, token, ruta, **datos):
        return cliente.post(ruta, {'csrf': token, **datos})

    def comentario(cliente, token, id, texto, **extra):
        return enviar(cliente, token, 'comentar', id=id, nombre='Lector de prueba', comentario=texto, **extra)

    # >>> Tokens, datos, límites, HTML y padre de respuesta
    comprobar(a.post('comentar', {'id': 1, 'nombre': 'N', 'comentario': 'Sin token'})[0] == 403,
              'Comentario sin CSRF rechazado')
    for datos in [dict(id=999999, nombre='N', comentario='Prueba'),
                  dict(id=1, nombre='', comentario='Prueba'),
                  dict(id=1, nombre='N', comentario=''),
                  dict(id=1, nombre='N'*81, comentario='Prueba'),
                  dict(id=1, nombre='N', comentario='X'*201)]:
        comprobar(enviar(a, ta, 'comentar', **datos)[1]['status'] != 'ok', 'Comentario inválido rechazado')
    estado, cuerpo, _ = comentario(a, ta, 1, '<script>prueba</script>')
    comprobar(estado == 200 and cuerpo['status'] == 'ok' and '<script>' not in cuerpo['html'],
              'Comentario válido guardado y HTML escapado')
    raiz = int(consulta("SELECT id FROM comentarios_noticias WHERE Idnoticia=1 ORDER BY id DESC LIMIT 1")[0]['id'])
    comprobar(comentario(a, ta, 1, '<script>prueba</script>')[1]['status'] != 'ok',
              'Rechazo de comentario duplicado desde la misma IP')
    comprobar(comentario(a, ta, 2, 'Respuesta de otra noticia', parent_id=raiz)[1]['status'] != 'ok',
              'Rechazo de respuesta con padre de otra noticia')
    comprobar(comentario(a, ta, 1, 'Respuesta al comentario', parent_id=raiz)[1]['status'] == 'ok',
              'Respuesta válida guardada')
    hijo = int(consulta("SELECT id FROM comentarios_noticias WHERE parent_id=" + str(raiz))[0]['id'])
    comprobar(comentario(a, ta, 1, 'Respuesta a respuesta', parent_id=hijo)[1]['status'] != 'ok',
              'Se rechaza respuesta anidada')
    comprobar(comentario(b, tb, 1, 'Tercer comentario desde otra cookie')[1]['status'] == 'ok',
              'Tercer comentario aceptado en misma IP')
    comprobar(comentario(a, ta, 1, 'Cuarto comentario')[1]['status'] != 'ok',
              'Máximo de tres comentarios y respuestas por IP y noticia')

    # >>> Votos y reacciones de navegadores independientes en la misma IP
    for ruta in ['comentar', 'votar', 'reaccionar']:
        comprobar(a.enviar('app/procesar/' + ruta + '.php')[0] == 405, ruta + ': rechaza GET')
    for ruta, parametros in [('votar', {'id': 1, 'tipo': 'like'}),
                             ('reaccionar', {'id': raiz, 'tipo': 'love'})]:
        comprobar(a.post(ruta, parametros)[0] == 403, ruta + ': exige CSRF')
        comprobar(enviar(a, ta, ruta, id=999999, tipo=parametros['tipo'])[1]['status'] != 'ok',
                  ruta + ': elemento inexistente rechazado')
        comprobar(enviar(a, ta, ruta, id=parametros['id'], tipo='invalido')[1]['status'] != 'ok',
                  ruta + ': tipo inválido rechazado')
        comprobar(enviar(a, ta, ruta, **parametros)[1]['status'] == 'ok', ruta + ': primera acción aceptada')
        comprobar(enviar(a, ta, ruta, **parametros)[1]['status'] != 'ok', ruta + ': duplicado rechazado')
        comprobar(enviar(b, tb, ruta, **parametros)[1]['status'] == 'ok',
                  ruta + ': otra cookie en la misma IP aceptada')
    votos = consulta("SELECT COUNT(*) AS n FROM votos_noticias WHERE Idnoticia=1")
    reaccion = consulta("SELECT COUNT(*) AS n FROM reacciones_comentarios WHERE Idcomentario=" + str(raiz))
    comprobar(int(votos[0]['n']) == 2 and int(reaccion[0]['n']) == 2,
              'MySQL confirma dos votos y dos reacciones')

    fecha_actual = consulta('SELECT Fecha FROM Noticias WHERE Idnoticia=1')[0]['Fecha']
    comprobar(fecha_actual == fecha_anterior, 'Visitas y votos no alteran Fecha de publicación')

    # >>> Varias sesiones comparten una cookie de navegador: solo una debe guardar
    clientes = [Cliente() for _ in range(4)]
    tokens = [c.token(3) for c in clientes]
    cookie = next(c for c in clientes[0].cookies if c.name == 'usuario_unico')
    for cliente in clientes[1:]:
        cliente.cookies.set_cookie(copy.copy(cookie))
    def voto_concurrente(i):
        return enviar(clientes[i], tokens[i], 'votar', id=3, tipo='like')[1]['status']
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as executor:
        respuestas = list(executor.map(voto_concurrente, range(4)))
    cuenta = int(consulta("SELECT COUNT(*) AS n FROM votos_noticias WHERE Idnoticia=3")[0]['n'])
    comprobar(respuestas.count('ok') == 1 and cuenta == 1,
              'Peticiones simultáneas de la misma cookie guardan un solo voto')
    # >>> Reacciones simultáneas de la misma cookie con sesiones independientes
    def reaccion_concurrente(i):
        return enviar(clientes[i], tokens[i], 'reaccionar', id=raiz, tipo='wow')[1]['status']
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as executor:
        respuestas = list(executor.map(reaccion_concurrente, range(4)))
    cuenta = int(consulta("SELECT COUNT(*) AS n FROM reacciones_comentarios WHERE Idcomentario=" + str(raiz))[0]['n'])
    comprobar(respuestas.count('ok') == 1 and cuenta == 3,
              'Peticiones simultáneas de la misma cookie guardan una sola reacción')

    # >>> Comentarios concurrentes respetan el límite conjunto por IP
    def comentar_concurrente(i):
        return comentario(clientes[i], tokens[i], 4, 'Comentario simultáneo ' + str(i))[1]['status']
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as executor:
        respuestas = list(executor.map(comentar_concurrente, range(4)))
    total = int(consulta('SELECT COUNT(*) AS n FROM comentarios_noticias WHERE Idnoticia=4')[0]['n'])
    comprobar(respuestas.count('ok') == 3 and total == 3, 'Límite de comentarios aplicado ante concurrencia')

    # >>> Borrado editorial con sesión, CSRF y limpieza de respuestas y reacciones
    admin = Cliente()
    _, login_html, _ = admin.enviar('usuario/usuario.php')
    token_login = re.search(r'name="csrf" value="([^"]+)"', login_html).group(1)
    admin.enviar('usuario/usuario.php', {'csrf': token_login, 'usuario': info['usuario'], 'contrasena': info['clave']})
    ruta_admin = 'admin/adminmodificar/modificar.php?categoria=1&noticia=1'
    estado, editor, _ = admin.enviar(ruta_admin)
    comprobar(estado == 200 and 'eliminar_completo' in editor, 'Acceso de autor a comentarios')
    token_admin = re.search(r'name="csrf" value="([^"]+)"', editor).group(1)
    datos = {'accion': 'eliminar_completo', 'idcom': raiz}
    comprobar(admin.enviar(ruta_admin, {**datos, 'csrf':'incorrecto'})[0] == 403,
              'Borrado administrativo exige CSRF válido')
    ajeno = Cliente()
    _, html_login, _ = ajeno.enviar('usuario/usuario.php')
    csrf_ajeno = re.search(r'name="csrf" value="([^"]+)"', html_login).group(1)
    ajeno.enviar('usuario/usuario.php', {'csrf': csrf_ajeno, 'usuario': 'lector_ficticio', 'contrasena': info['clave']})
    comprobar(ajeno.enviar(ruta_admin)[0] == 403, 'Autor ajeno no accede al editor de esta noticia')
    admin.enviar(ruta_admin, {**datos, 'csrf':token_admin})
    sobrantes = consulta("SELECT COUNT(*) AS n FROM comentarios_noticias WHERE id IN (" + str(raiz) + "," + str(hijo) + ")")
    reacciones = consulta("SELECT COUNT(*) AS n FROM reacciones_comentarios WHERE Idcomentario IN (" + str(raiz) + "," + str(hijo) + ")")
    comprobar(int(sobrantes[0]['n']) == 0 and int(reacciones[0]['n']) == 0,
              'Borrado editorial limpia comentario, respuestas y reacciones')
    print('Base aislada:', info['base'], flush=True)
finally:
    os.killpg(servidor.pid, signal.SIGTERM)
    servidor.wait(timeout=10)
