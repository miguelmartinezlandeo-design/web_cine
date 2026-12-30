#!/usr/bin/env python3
# >>> Preparar una web privada desde Noticias y el catálogo integrado verificado
from pathlib import Path
import json
import os
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.request

import ProbarAltas as pruebas

BASE_INTEGRADA = 'Noticias_pruebas_2d5207536612'
PHP = 'php'


def php(codigo, *argumentos):
    resultado = subprocess.run(
        [PHP, '-r', codigo, str(pruebas.PROYECTO), pruebas.BASE_PRUEBAS, *argumentos],
        capture_output=True,
        text=True,
    )
    if resultado.returncode:
        raise RuntimeError(resultado.stderr)
    return resultado.stdout


def preparar():
    # >>> Confirmar la fuente integrada y tomar huella de las tablas originales
    subprocess.run(
        [PHP, str(pruebas.PROYECTO / 'tests/VerificarDatosIntegrados.php'), BASE_INTEGRADA],
        check=True,
    )
    huella = php(pruebas.CONEXION + pruebas.HUELLA)
    carpeta = Path(tempfile.mkdtemp(prefix='cinefilo-web-integrada-'))
    sitio = carpeta / 'ov1'
    sesiones = carpeta / 'sesiones'
    sesiones.mkdir()
    # >>> Copiar aplicación y medios locales sin incluir secretos ni Git
    shutil.copytree(
        pruebas.PROYECTO,
        sitio,
        ignore=shutil.ignore_patterns(
            '.git', 'database', 'tests', 'db_credentials*.php', '*.log',
            '__pycache__', '.codex', '.agents',
        ),
    )
    clave = secrets.token_urlsafe(18)
    # >>> Clonar la base habitual para una prueba reversible
    php(
        pruebas.CONEXION
        + '''
$origen = 'Noticias';
$destino = $argv[2];
$integrada = 'Noticias_pruebas_2d5207536612';
if ($database !== $origen || $destino === $integrada) {
    throw new RuntimeException('La copia debe partir de Noticias y usar un destino nuevo.');
}
$existe = $c->query("SELECT COUNT(*) cantidad FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='".$c->real_escape_string($destino)."'")->fetch_assoc();
if ((int)$existe['cantidad'] !== 0) {
    throw new RuntimeException('El destino de staging ya existe.');
}
$meta = $c->query("SELECT DEFAULT_CHARACTER_SET_NAME,DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='Noticias'")->fetch_assoc();
$c->query("CREATE DATABASE `".$destino."` CHARACTER SET ".$meta['DEFAULT_CHARACTER_SET_NAME']." COLLATE ".$meta['DEFAULT_COLLATION_NAME']);
$tablas = $c->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='Noticias' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetch_all(MYSQLI_ASSOC);
$c->query('SET FOREIGN_KEY_CHECKS=0');
try {
    foreach ($tablas as $fila) {
        $nombre = str_replace('`', '``', $fila['TABLE_NAME']);
        $crear = $c->query("SHOW CREATE TABLE `Noticias`.`$nombre`")->fetch_row()[1];
        $crear = preg_replace('/^CREATE TABLE `[^`]+`/', 'CREATE TABLE `'.$nombre.'`', $crear, 1);
        $c->select_db($destino);
        $c->query($crear);
    }
    foreach ($tablas as $fila) {
        $nombre = str_replace('`', '``', $fila['TABLE_NAME']);
        $c->query("INSERT INTO `$destino`.`$nombre` SELECT * FROM `Noticias`.`$nombre`");
    }
} finally {
    $c->query('SET FOREIGN_KEY_CHECKS=1');
}
''',
    )
    # >>> Aplicar en staging las migraciones y relaciones verificadas de obras
    subprocess.run(
        [PHP, str(pruebas.PROYECTO / 'tests/MigrarCatalogoIntegrado.php'), pruebas.BASE_PRUEBAS, '--aplicar'],
        check=True,
    )
    # >>> Sustituir perfiles, credenciales, invitaciones y rastros de red solo en staging
    php(
        pruebas.CONEXION
        + '''
$destino = $argv[2];
$clavePlano = $argv[3];
$sitio = $argv[4];
$c->select_db($destino);
$hash = password_hash($clavePlano, PASSWORD_DEFAULT);
$aliases = [1 => 'pruebas', 2 => 'lector_ficticio', 3 => 'ana_ficticia'];
$usuarios = $c->query('SELECT Idusuario FROM Usuarios ORDER BY Idusuario')->fetch_all(MYSQLI_ASSOC);
$actualizar = $c->prepare('UPDATE Usuarios SET Nombre=?, Apellidos=?, FechaNac=NULL, email=?, Movil=NULL, Alias=?, contrasena=? WHERE Idusuario=?');
foreach ($usuarios as $fila) {
    $id = (int)$fila['Idusuario'];
    $alias = $aliases[$id] ?? 'cuenta_demo_'.$id;
    $nombre = $id === 1 ? 'Responsable de prueba' : ($id === 2 ? 'Lector ficticio' : ($id === 3 ? 'Responsable parcial' : 'Cuenta de prueba'));
    $apellidos = 'Saint Cine';
    $email = 'cuenta'.$id.'@example.invalid';
    $actualizar->bind_param('sssssi', $nombre, $apellidos, $email, $alias, $hash, $id);
    $actualizar->execute();
}
$c->query("UPDATE comentarios_noticias SET nombre='Visitante de prueba', ip='127.0.0.1', cookie_id=CONCAT('staging-comment-',id)");
foreach (['reacciones_comentarios','votos_noticias','visitas_noticias'] as $tabla) {
    $c->query("UPDATE `$tabla` SET ip='127.0.0.1', cookie_id=CONCAT('staging-".$tabla."-',id)");
}
$c->query("UPDATE codigo_invitacion SET codigo=CONCAT('INACTIVA-',id), activo=0");
$config = "<?php\\n// >>> Conexión de la copia privada de datos integrados\\n";
foreach (['servername'=>$servername, 'username'=>$username, 'password'=>$password, 'database'=>$destino] as $nombre=>$valor) {
    $config .= '$'.$nombre.' = '.var_export($valor, true).";\\n";
}
if (file_put_contents($sitio.'/php/db_credentials.php', $config, LOCK_EX) === false) {
    throw new RuntimeException('No se pudo escribir la conexión privada de staging.');
}
chmod($sitio.'/php/db_credentials.php', 0600);
''',
        clave,
        str(sitio),
    )
    if php(pruebas.CONEXION + pruebas.HUELLA) != huella:
        raise RuntimeError('La base habitual cambió mientras se preparaba el staging.')
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        puerto = sock.getsockname()[1]
    registro = open(carpeta / 'servidor.log', 'ab')
    os.chmod(carpeta / 'servidor.log', 0o600)
    servidor = subprocess.Popen(
        [PHP, '-d', f'session.save_path={sesiones}', '-d', 'session.name=OV1PRUEBAS',
         '-S', f'127.0.0.1:{puerto}', '-t', str(carpeta)],
        stdin=subprocess.DEVNULL,
        stdout=registro,
        stderr=registro,
        start_new_session=True,
    )
    registro.close()
    url = f'http://localhost:{puerto}/ov1/'
    for _ in range(60):
        try:
            with urllib.request.urlopen(url + 'catalogo.php', timeout=2) as respuesta:
                if respuesta.status == 200:
                    break
        except OSError:
            time.sleep(0.1)
    else:
        raise RuntimeError('No arrancó el staging; revisa el log privado de la carpeta temporal.')
    datos = dict(url=url, base=pruebas.BASE_PRUEBAS, usuario='ana_ficticia', clave=clave,
                 carpeta=str(carpeta), pid=servidor.pid)
    acceso = carpeta / 'acceso.json'
    acceso.write_text(json.dumps(datos, indent=2))
    os.chmod(acceso, 0o600)
    print(json.dumps({k: datos[k] for k in ('url', 'base', 'carpeta', 'pid')}, indent=2))


if __name__ == '__main__':
    preparar()
