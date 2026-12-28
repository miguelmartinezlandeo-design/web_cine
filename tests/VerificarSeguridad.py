#!/usr/bin/env python3
# >>> Verificar seguridad por HTTP en una copia web y base aislada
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
import uuid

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

    def multipart(self, ruta, datos, nombre, archivo):
        limite = 'Prueba' + uuid.uuid4().hex
        partes = []
        for campo, valor in datos.items():
            partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="{campo}"\r\n\r\n{valor}\r\n'.encode())
        partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="imagen"; filename="{nombre}"\r\nContent-Type: image/jpeg\r\n\r\n'.encode() + archivo + b'\r\n')
        partes.append(f'--{limite}--\r\n'.encode())
        req = urllib.request.Request(url + ruta, data=b''.join(partes), headers={'Content-Type':f'multipart/form-data; boundary={limite}'})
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

    # >>> Rutas públicas rechazan filtros y parámetros malformados
    rutas_invalidas = ['index.php?menubar[]=1', 'index.php?menubar=1abc',
                       'index.php?menubar=%3Cscript%3E', 'index.php?sigue=3',
                       'app/paginas/indexmv.php?menubar[]=1']
    for ruta in rutas_invalidas:
        comprobar(Cliente().enviar(ruta)[0] == 400, ruta + ': filtro inválido rechazado')
    for ruta in ['mostrarnoticia.php?id[]=1', 'mostrarnoticia.php?id=invalid']:
        estado, cuerpo, _ = Cliente().enviar(ruta)
        comprobar(estado == 200 and 'Fatal error' not in cuerpo, ruta + ': redirección segura')

    # >>> Seguridad de entradas y manejo de errores en interacciones públicas
    visitante = Cliente()
    token = visitante.token()
    consulta("INSERT INTO codigo_invitacion(codigo,activo) VALUES ('INVITA85',1)")
    for ruta, datos in [
        ('comentar', {'id[]':'1', 'nombre':'N', 'comentario':'Prueba'}),
        ('comentar', {'id':'1 OR 1=1', 'nombre':'N', 'comentario':'Prueba'}),
        ('votar', {'id[]':'1', 'tipo':'like'}),
        ('reaccionar', {'id':'1 OR 1=1', 'tipo':'love'}),
    ]:
        estado, cuerpo, _ = visitante.post(ruta, {'csrf':token, **datos})
        comprobar(estado >= 400 and cuerpo.get('status') != 'ok', ruta + ': rechaza tipos y parámetros manipulados')
    estado, cuerpo, _ = visitante.post('comentar', {'csrf':token, 'id':1,
        'nombre':'<img src=x onerror=alert(1)>', 'comentario':'<script>alert(1)</script>'})
    comprobar(estado == 200 and '<script>' not in cuerpo['html'] and '<img src=x' not in cuerpo['html'],
              'Escape de HTML de nombre y comentario en respuesta pública')

    # >>> Registro simultáneo con un mismo alias y sesiones independientes
    clientes = [Cliente() for _ in range(4)]
    tokens = []
    for cliente in clientes:
        estado, html, _ = cliente.enviar('usuario/registro.php')
        assert estado == 200
        tokens.append(re.search(r'name="csrf" value="([^"]+)"', html).group(1))
    def registrar(i):
        return clientes[i].enviar('usuario/registro.php', {'csrf':tokens[i], 'codigo':'INVITA85',
            'alias':'usuario_carrera85', 'nombre':'Prueba', 'apellido':'Paralela',
            'email':'prueba@example.test', 'password':'PruebaSegura123'})
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as executor:
        registros = list(executor.map(registrar, range(4)))
    cuenta = consulta("SELECT COUNT(*) AS n FROM Usuarios WHERE Alias='usuario_carrera85'")[0]['n']
    exitos = sum('Usuario creado correctamente' in cuerpo for _, cuerpo, _ in registros)
    comprobar(int(cuenta) == 1 and exitos == 1, 'Cuatro registros simultáneos crean un solo alias')
    comprobar(all('Fatal error' not in cuerpo and 'SQLSTATE' not in cuerpo for _, cuerpo, _ in registros),
              'Registro concurrente no expone errores internos')

    # >>> La transacción de voto revierte la inserción si falla el contador
    antes = consulta('SELECT me_gusta,no_me_gusta FROM Noticias WHERE Idnoticia=2')[0]
    try:
        consulta("CREATE TRIGGER prueba_fallo_voto85 BEFORE UPDATE ON Noticias FOR EACH ROW BEGIN IF NEW.me_gusta > OLD.me_gusta THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo simulado 85'; END IF; END")
        estado, cuerpo, _ = visitante.post('votar', {'csrf':token, 'id':2, 'tipo':'like'})
        despues = consulta('SELECT me_gusta,no_me_gusta FROM Noticias WHERE Idnoticia=2')[0]
        votos = consulta('SELECT COUNT(*) AS n FROM votos_noticias WHERE Idnoticia=2')[0]['n']
        comprobar(estado == 500 and cuerpo.get('status') != 'ok' and antes == despues and int(votos) == 0,
                  'Fallo simulado revierte voto y contador')
        comprobar('fallo simulado' not in json.dumps(cuerpo), 'Error de base no expone detalles al visitante')
    finally:
        consulta('DROP TRIGGER IF EXISTS prueba_fallo_voto85')

    # >>> Sesión de editor y altas con archivos genuinos y falsificados
    editor = Cliente()
    _, html, _ = editor.enviar('usuario/usuario.php')
    token_login = re.search(r'name="csrf" value="([^"]+)"', html).group(1)
    editor.enviar('usuario/usuario.php', {'csrf':token_login, 'usuario':info['usuario'], 'contrasena':info['clave']})
    estado, html, _ = editor.enviar('admin/grabar.php?categoria=1')
    comprobar(estado == 200, 'Editor autenticado accede a alta editorial')
    token_editor = re.search(r'name="csrf" value="([^"]+)"', html).group(1)
    datos = {'csrf':token_editor, 'categoria':'1', 'tipo_contenido':'noticia', 'titulo':'Alta prueba 85',
             'subtitulo':'Prueba', 'textoarea':'Contenido ficticio para prueba de seguridad'}
    poster = (Path(__file__).parent / 'recursos/poster-prueba.png').read_bytes()
    carpeta_medios = carpeta / 'ov1/imagen/fotoserieypelis'
    for ruta in ['admin/grabarnuevo1.php', 'app/procesar/grabarnuevo1.php']:
        total_antes = int(consulta('SELECT COUNT(*) AS n FROM Noticias')[0]['n'])
        estado, _, _ = editor.multipart(ruta, datos, 'falso.jpg', b'archivo no es imagen')
        comprobar(estado >= 400 and int(consulta('SELECT COUNT(*) AS n FROM Noticias')[0]['n']) == total_antes,
                  ruta + ': imagen falsa rechazada sin alta parcial')
        estado, _, _ = editor.multipart(ruta, datos, 'prueba.png', poster)
        nuevos = int(consulta('SELECT COUNT(*) AS n FROM Noticias')[0]['n'])
        comprobar(estado < 400 and nuevos == total_antes + 1,
                  ruta + f': imagen PNG válida y alta guardada (HTTP {estado}, filas {total_antes}→{nuevos})')
        total_antes += 1
        existentes = set(carpeta_medios.iterdir())
        try:
            consulta("CREATE TRIGGER prueba_fallo_foto85 BEFORE INSERT ON FotosP FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo simulado 85'")
            estado, cuerpo, _ = editor.multipart(ruta, datos, 'prueba.png', poster)
            comprobar(estado == 500 and int(consulta('SELECT COUNT(*) AS n FROM Noticias')[0]['n']) == total_antes
                      and set(carpeta_medios.iterdir()) == existentes,
                      ruta + ': rollback de noticia y archivo ante fallo de foto')
            comprobar('fallo simulado' not in cuerpo, ruta + ': no expone detalle de fallo SQL')
        finally:
            consulta('DROP TRIGGER IF EXISTS prueba_fallo_foto85')

    # >>> Cierre protegido y rechazo de reutilización de sesión
    sesion = next(c for c in editor.cookies if c.name == 'OV1PRUEBAS')
    antigua = Cliente()
    antigua.cookies.set_cookie(copy.copy(sesion))
    comprobar(editor.enviar('logout/logout.php')[0] == 405, 'Logout por GET rechazado')
    comprobar(editor.enviar('logout/logout.php', {'csrf':'incorrecto'})[0] == 403,
              'Logout sin CSRF válido rechazado')
    comprobar(editor.enviar('admin/grabar.php?categoria=1')[0] == 200,
              'Sesión permanece activa tras intentos inválidos de logout')
    estado, cuerpo, _ = editor.enviar('logout/logout.php', {'csrf':token_editor})
    comprobar(estado == 200 and 'Fatal error' not in cuerpo, 'Logout válido redirige sin errores')
    estado, cuerpo, _ = antigua.enviar('admin/grabar.php?categoria=1')
    comprobar(estado == 200 and 'Login' in cuerpo, 'Cookie antigua no conserva la sesión cerrada')
    print('Base aislada:', info['base'], flush=True)
finally:
    os.killpg(servidor.pid, signal.SIGTERM)
    servidor.wait(timeout=10)
