<?php
// >>> Cargar el módulo sin dependencias externas ni Composer
require_once __DIR__ . '/dominio/TipoObra.php';
require_once __DIR__ . '/dominio/Obra.php';
require_once __DIR__ . '/puertos/RepositorioObras.php';
require_once __DIR__ . '/aplicacion/ListarObras.php';
require_once __DIR__ . '/aplicacion/ConsultarObra.php';
require_once __DIR__ . '/aplicacion/ListarGeneros.php';
require_once __DIR__ . '/infraestructura/MySqlRepositorioObras.php';
