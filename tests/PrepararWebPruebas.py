#!/usr/bin/env python3
# >>> Preparar una copia navegable con base y sesiones independientes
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


def main():
    original = pruebas.php(pruebas.CONEXION + pruebas.HUELLA)
    carpeta = Path(tempfile.mkdtemp(prefix='cinefilo-web-'))
    sitio = carpeta / 'ov1'
    sesiones = carpeta / 'sesiones'
    sesiones.mkdir()
    # Copiar código y recursos, excluyendo credenciales, datos y Git.
    shutil.copytree(pruebas.PROYECTO, sitio, ignore=shutil.ignore_patterns(
        '.git', 'database', 'tests', 'db_credentials*.php', '*.log', '__pycache__', '.codex', '.agents'))
    # >>> Incorporar medios ficticios de la ficha solo en la copia web
    recursos = sitio / 'imagen' / 'pruebas'
    recursos.mkdir(parents=True, exist_ok=True)
    for nombre in ['poster-prueba.png', 'trailer-prueba.webm']:
        shutil.copyfile(pruebas.PROYECTO / 'tests' / 'recursos' / nombre, recursos / nombre)
    # >>> Guardar rutas diferentes para las publicaciones ficticias.
    extensiones_imagen = {'.jpg', '.jpeg', '.jfif', '.png', '.webp', '.gif', '.avif'}
    rutas_imagenes = sorted(
        ruta.relative_to(sitio).as_posix()
        for ruta in (sitio / 'imagen').rglob('*')
        if ruta.is_file() and ruta.suffix.lower() in extensiones_imagen
    )
    if len(rutas_imagenes) < 19:
        raise RuntimeError('No hay suficientes imágenes distintas para preparar las muestras.')
    clave = secrets.token_urlsafe(15)
    pruebas.php(pruebas.CONEXION + '''
$destino = $argv[2];
$c->query("CREATE DATABASE `$destino` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
$estructuras = [];
$tablas = $c->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
while ($fila = $tablas->fetch_row()) {
    $tabla = str_replace('`', '``', $fila[0]);
    $estructuras[] = $c->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
}
$c->select_db($destino);
$c->query('SET FOREIGN_KEY_CHECKS=0');
foreach ($estructuras as $sql) { $c->query($sql); }
$c->query('SET FOREIGN_KEY_CHECKS=1');
$columnas = $c->query("SHOW COLUMNS FROM Noticias LIKE 'tipo_contenido'");
if (!$columnas->num_rows) {
    $c->query(file_get_contents($argv[1] . '/database/migrations/001_add_tipo_contenido_to_noticias.sql'));
}
// >>> Asegurar alias únicos únicamente en la copia de pruebas
$indiceAlias = $c->query("SHOW INDEX FROM Usuarios WHERE Key_name='uq_usuarios_alias'");
if (!$indiceAlias->num_rows) {
    $c->query(file_get_contents($argv[1] . '/database/migrations/003_unique_usuario_alias.sql'));
}
// >>> Preparar el catálogo y las relaciones ficticias del paso 6.
if (!$c->query("SHOW TABLES LIKE 'Obras'")->num_rows) {
    $c->multi_query(file_get_contents($argv[1] . '/database/migrations/002_crear_obras_y_criticas.sql'));
    while ($c->more_results() && $c->next_result()) {}
}
// >>> Copias nuevas también ejercitan la integridad de comentarios y votos.
$clavesInteracciones = ['fk_comentarios_noticia','fk_comentarios_padre','fk_reacciones_comentario','fk_votos_noticia'];
$presentesInteracciones = 0;
$consultaForanea = $c->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE='FOREIGN KEY'");
foreach ($clavesInteracciones as $nombreForanea) {
    $consultaForanea->bind_param('s', $nombreForanea);
    $consultaForanea->execute();
    $presentesInteracciones += (int)$consultaForanea->get_result()->fetch_row()[0];
}
$consultaForanea->close();
if ($presentesInteracciones === 0) {
    $c->multi_query(file_get_contents($argv[1] . '/database/migrations/005_integridad_interacciones.sql'));
    do {
        $resultado = $c->store_result();
        if ($resultado) $resultado->free();
        if (!$c->more_results()) break;
        if (!$c->next_result()) throw new RuntimeException('Falló la migración de integridad.');
    } while (true);
} elseif ($presentesInteracciones !== count($clavesInteracciones)) {
    throw new RuntimeException('La copia tiene una migración parcial de integridad.');
}
$c->multi_query(file_get_contents($argv[1] . '/tests/datos_obras.sql'));
while ($c->more_results() && $c->next_result()) {}
$hash = password_hash($argv[4], PASSWORD_DEFAULT);
$stmt = $c->prepare("UPDATE Usuarios SET Alias='pruebas', contrasena=? WHERE Idusuario=1");
$stmt->bind_param('s', $hash);
$stmt->execute();
// >>> Cuentas ficticias para verificar permisos, con la misma clave de pruebas.
$stmt = $c->prepare("UPDATE Usuarios SET contrasena=? WHERE Idusuario IN (2,3)");
$stmt->bind_param('s', $hash);
$stmt->execute();
// Escribir credenciales únicamente en la copia temporal.
$config = "<?php\\n// >>> Conexión exclusiva de la web de pruebas\\n";
foreach (['servername'=>$servername,'username'=>$username,'password'=>$password,'database'=>$destino] as $nombre=>$valor) {
    $config .= '$'.$nombre.' = '.var_export($valor,true).";\\n";
}
file_put_contents($argv[3].'/php/db_credentials.php', $config);
chmod($argv[3].'/php/db_credentials.php', 0600);
''', str(sitio), clave)
    pruebas.php(pruebas.CONEXION + '''
$c->select_db($argv[2]);
$rutasImagenes = json_decode($argv[3], true, flags: JSON_THROW_ON_ERROR);
if (!is_array($rutasImagenes) || count($rutasImagenes) < 19) {
    throw new RuntimeException('Faltan rutas distintas para las imágenes de muestra.');
}
$indiceImagen = 0;
// >>> Medios locales de ejemplo, no asociados a obras reales.
$c->query("UPDATE Obras SET poster='imagen/pruebas/poster-prueba.png', trailer='imagen/pruebas/trailer-prueba.webm' WHERE Idobra=1");
// >>> Dar una imagen distinta a cada noticia ficticia.
$stmtFoto = $c->prepare('INSERT INTO FotosP (Idnoticia,Foton) VALUES (?,?)');
foreach ([1, 2, 3, 4] as $id) {
    $ruta = $rutasImagenes[$indiceImagen++];
    $stmtFoto->bind_param('is', $id, $ruta);
    $stmtFoto->execute();
}
$tipos = ['noticia','evaluacion','retrospectiva'];
for ($i=1; $i<=15; $i++) {
    $categoria = (($i-1)%3)+1;
    $tipo = $tipos[($i-1)%3];
    $titulo = "[PRUEBA] Publicación $i - $tipo";
    $resumen = 'Contenido ficticio para revisar el portal';
    $texto = 'Esta publicación pertenece a la base de pruebas. Puedes crear contenido y revisar las imágenes aquí.';
    $stmt = $c->prepare('INSERT INTO Noticias (Idcategoria,Titulo,Descrititulo,Texto,Idusuario,tipo_contenido) VALUES (?,?,?,?,1,?)');
    $stmt->bind_param('issss',$categoria,$titulo,$resumen,$texto,$tipo);
    $stmt->execute();
    $id = $stmt->insert_id;
    $foto = $c->prepare('INSERT INTO FotosP (Idnoticia,Foton) VALUES (?,?)');
    $ruta = $rutasImagenes[$indiceImagen++];
    $foto->bind_param('is',$id,$ruta);
    $foto->execute();
}
$resultado = $c->query('SELECT COUNT(*) total, COUNT(DISTINCT Foton) rutas FROM FotosP')->fetch_assoc();
if ((int)$resultado['total'] !== 19 || (int)$resultado['rutas'] !== 19) {
    throw new RuntimeException('Las publicaciones ficticias no quedaron con imágenes distintas.');
}
''', json.dumps(rutas_imagenes))
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        puerto = sock.getsockname()[1]
    registro = open(carpeta / 'servidor.log', 'ab')
    servidor = subprocess.Popen([
        'php', '-d', f'session.save_path={sesiones}', '-d', 'session.name=OV1PRUEBAS',
        '-S', f'127.0.0.1:{puerto}', '-t', str(carpeta),
    ], stdin=subprocess.DEVNULL, stdout=registro, stderr=registro, start_new_session=True)
    registro.close()
    url = f'http://localhost:{puerto}/ov1/'
    for intento in range(50):
        try:
            with urllib.request.urlopen(url + 'index.php', timeout=2) as respuesta:
                if respuesta.status == 200:
                    break
        except OSError:
            time.sleep(0.1)
    else:
        raise RuntimeError(f'No arrancó el servidor. Revisar {carpeta}/servidor.log')
    pruebas.comprobar(pruebas.php(pruebas.CONEXION + pruebas.HUELLA) == original,
                     'Las seis tablas originales siguen intactas')
    datos = dict(url=url, base=pruebas.BASE_PRUEBAS, usuario='pruebas', clave=clave,
                 carpeta=str(carpeta), pid=servidor.pid)
    (carpeta / 'acceso.json').write_text(json.dumps(datos, indent=2))
    os.chmod(carpeta / 'acceso.json', 0o600)
    print(json.dumps(datos, indent=2))


if __name__ == '__main__':
    main()
