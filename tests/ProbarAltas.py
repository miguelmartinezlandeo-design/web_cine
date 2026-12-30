#!/usr/bin/env python3
# >>> Prueba HTTP de las altas con base, archivos y sesiones aislados
# >>> Copiar dependencias compartidas y tablas usadas en la limpieza de medios
import base64
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import uuid

PROYECTO = Path(__file__).resolve().parents[1]
BASE_PRUEBAS = 'Noticias_pruebas_' + uuid.uuid4().hex[:12]


def php(codigo, *argumentos):
    resultado = subprocess.run(
        ['php', '-r', codigo, str(PROYECTO), BASE_PRUEBAS, *argumentos],
        capture_output=True, text=True,
    )
    if resultado.returncode:
        raise RuntimeError(resultado.stderr)
    return resultado.stdout


# >>> Leer la base original y crear solamente una base nueva con datos ficticios
CONEXION = '''
require $argv[1] . '/php/db_credentials.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$c = new mysqli($servername, $username, $password, $database);
$c->set_charset('utf8mb4');
'''
HUELLA = '''
$datos = [];
foreach (['Usuarios','Categoriaprincipal','Categorias','Visualizacion','Noticias','FotosP'] as $tabla) {
    $datos[] = $c->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
    $datos[] = $c->query("SELECT * FROM `$tabla` ORDER BY 1")->fetch_all(MYSQLI_ASSOC);
}
echo hash('sha256', json_encode($datos));
'''


class SinRedireccion(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


# >>> Enviar el mismo formulario multipart que utilizan los navegadores
CLIENTE = urllib.request.build_opener(SinRedireccion)
IMAGEN = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')


def enviar(url, tipo='noticia', texto='Texto ficticio', categoria='11', sesion=True, imagen=True):
    limite = 'Prueba' + uuid.uuid4().hex
    partes = []
    for nombre, valor in dict(csrf='tokenpruebaaltas', categoria=categoria, tipo_contenido=tipo, titulo='Prueba de alta', subtitulo='Resumen ficticio', textoarea=texto).items():
        partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="{nombre}"\r\n\r\n{valor}\r\n'.encode())
    if imagen:
        partes.append(f'--{limite}\r\nContent-Disposition: form-data; name="imagen"; filename="prueba.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + IMAGEN + b'\r\n')
    partes.append(f'--{limite}--\r\n'.encode())
    cabeceras = {'Content-Type': f'multipart/form-data; boundary={limite}'}
    if sesion:
        cabeceras['Cookie'] = 'PHPSESSID=sesionpruebaaltas'
    solicitud = urllib.request.Request(url, data=b''.join(partes), headers=cabeceras)
    try:
        respuesta = CLIENTE.open(solicitud, timeout=10)
    except urllib.error.HTTPError as error:
        respuesta = error
    return respuesta.status, respuesta.headers.get('Location', ''), respuesta.read()


def comprobar(condicion, mensaje):
    if not condicion:
        raise AssertionError(mensaje)
    print('OK:', mensaje)


def main():
    huella_inicial = php(CONEXION + HUELLA)
    php(CONEXION + '''
$destino = $argv[2];
$c->query("CREATE DATABASE `$destino` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
$estructuras = [];
foreach (['Usuarios','Categoriaprincipal','Categorias','Visualizacion','Privilegios','Noticias','FotosP','subnoticias','Subnoticiafoto'] as $tabla) {
    $estructuras[] = $c->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
}
$c->select_db($destino);
foreach ($estructuras as $sql) { $c->query($sql); }
$c->query("INSERT INTO Usuarios (Idusuario,Apellidos,Nombre,Alias,contrasena) VALUES (1,'Pruebas','Usuario','prueba','sin-acceso')");
$c->query("INSERT INTO Categoriaprincipal (Idcategoriap,nombre) VALUES (11,'Categoria ficticia')");
$c->query("INSERT INTO Categorias (Idcategoria,nombre,descripcion,Idcategoriap) VALUES (21,'Subcategoria ficticia','Prueba',11)");
$c->query("INSERT INTO Visualizacion (Idcategoria,Idcategoria1,Idusuario) VALUES (31,21,1)");
$c->query("INSERT INTO Privilegios (Idusuario,privilegio,Idcategoria) VALUES (1,'Responsable',11)");
$c->query("INSERT INTO Noticias (Idcategoria,Titulo,Descrititulo,Texto,Idusuario) VALUES (31,'Anterior a migracion','Prueba','Texto ficticio',1)");
// >>> La base fuente puede traer la migración 001 aplicada ya.
$tipoContenido = $c->query("SHOW COLUMNS FROM Noticias LIKE 'tipo_contenido'");
if ($tipoContenido->num_rows === 0) {
    $c->query(file_get_contents($argv[1] . '/database/migrations/001_add_tipo_contenido_to_noticias.sql'));
}
''')
    print('Base aislada:', BASE_PRUEBAS)
    conexion_pruebas = CONEXION + '$c->select_db($argv[2]);\n'

    with tempfile.TemporaryDirectory(prefix='ov1-altas-') as temporal:
        raiz = Path(temporal)
        sitio = raiz / 'ov1'
        sesiones = raiz / 'sesiones'
        sesiones.mkdir()
        for archivo in ['php/config.php', 'php/acceso.php', 'php/db_credentials.php', 'php/crear_publicacion_web.php', 'admin/grabarnuevo1.php', 'app/procesar/grabarnuevo1.php']:
            destino = sitio / archivo
            destino.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(PROYECTO / archivo, destino)
        credenciales = sitio / 'php/db_credentials.php'
        os.chmod(credenciales, 0o600)
        # Sustituir solo la configuración de la copia temporal, nunca la original.
        credenciales.write_text(credenciales.read_text() + '\n' + ('<?php\n' if '?>' in credenciales.read_text() else '') + f'$database = "{BASE_PRUEBAS}";\n')
        shutil.copytree(PROYECTO / 'app/contenido', sitio / 'app/contenido')
        fotos = sitio / 'imagen/fotoserieypelis'
        fotos.mkdir(parents=True)
        php('session_save_path($argv[3]); session_id("sesionpruebaaltas"); session_start(); $_SESSION=["id"=>1,"usuario"=>"prueba","csrf_portal"=>"tokenpruebaaltas"]; session_write_close();', str(sesiones))
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            puerto = sock.getsockname()[1]
        servidor = subprocess.Popen(['php', '-d', f'session.save_path={sesiones}', '-S', f'127.0.0.1:{puerto}', '-t', str(raiz)], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            for intento in range(50):
                try:
                    with socket.create_connection(('127.0.0.1', puerto), timeout=0.1):
                        break
                except OSError:
                    time.sleep(0.1)
            for ruta in ['admin/grabarnuevo1.php', 'app/procesar/grabarnuevo1.php']:
                url = f'http://127.0.0.1:{puerto}/ov1/{ruta}'
                for tipo in ['noticia', 'evaluacion', 'retrospectiva']:
                    estado, destino, cuerpo = enviar(url, tipo=tipo)
                    prefijo = '/ov1/admin/subnoticiagregar.php?id=' if ruta.startswith('admin/') else '/ov1/app/paginas/subnoticiagregar.php?id='
                    comprobar(estado == 302 and destino.startswith(prefijo), f'{ruta}: alta {tipo} y redirección (HTTP {estado}, destino {destino})')
                    identificador = int(base64.b64decode(destino.split('id=')[1]))
                    fila = json.loads(php(conexion_pruebas + '$r=$c->query("SELECT n.tipo_contenido,n.Idcategoria,n.Idusuario,f.Foton FROM Noticias n JOIN FotosP f ON f.Idnoticia=n.Idnoticia WHERE n.Idnoticia=".(int)$argv[3]); echo json_encode($r->fetch_assoc());', str(identificador)))
                    comprobar(fila['tipo_contenido'] == tipo and int(fila['Idcategoria']) == 31 and int(fila['Idusuario']) == 1, 'Tipo, categoría relacionada y autor correctos')
                    comprobar((sitio / fila['Foton'].lstrip('/')).read_bytes() == IMAGEN, 'Imagen guardada y asociada correctamente')
                for parametros in [dict(tipo='invalido'), dict(texto=''), dict(imagen=False)]:
                    comprobar(enviar(url, **parametros)[0] == 400, f'{ruta}: rechaza {parametros}')
                comprobar(enviar(url, categoria='999')[0] == 403, f'{ruta}: rechaza categoría no autorizada')
                comprobar(enviar(url, sesion=False)[0] == 302, f'{ruta}: exige sesión')
            php(conexion_pruebas + "$c->query(\"CREATE TRIGGER fallo_foto BEFORE INSERT ON FotosP FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo simulado de prueba'\");")
            for ruta in ['admin/grabarnuevo1.php', 'app/procesar/grabarnuevo1.php']:
                comprobar(enviar(f'http://127.0.0.1:{puerto}/ov1/{ruta}')[0] == 500, f'{ruta}: controla fallo de persistencia')
            php(conexion_pruebas + '$c->query("DROP TRIGGER fallo_foto");')
            conteos = json.loads(php(conexion_pruebas + 'echo json_encode([$c->query("SELECT COUNT(*) FROM Noticias")->fetch_row()[0],$c->query("SELECT COUNT(*) FROM FotosP")->fetch_row()[0],$c->query("SELECT COUNT(*) FROM Noticias WHERE tipo_contenido IS NULL")->fetch_row()[0]]);'))
            comprobar(list(map(int, conteos)) == [7, 6, 1], 'Seis altas, una noticia anterior sin clasificar y ningún registro parcial')
            comprobar(len(list(fotos.iterdir())) == 6, 'Los errores no dejan imágenes huérfanas')
        finally:
            servidor.terminate()
            servidor.wait(timeout=10)
    comprobar(php(CONEXION + HUELLA) == huella_inicial, 'Esquema y datos originales sin cambios en las seis tablas')
    print('Base de pruebas conservada:', BASE_PRUEBAS)
    print('Servidor, sesiones e imágenes temporales eliminados; la base conserva solo las filas ficticias.')


if __name__ == '__main__':
    main()
