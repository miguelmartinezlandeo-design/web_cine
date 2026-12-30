<?php
// >>> Cargar el módulo sin dependencias externas ni Composer
require_once __DIR__ . '/dominio/TipoObra.php';
require_once __DIR__ . '/dominio/Obra.php';
require_once __DIR__ . '/puertos/RepositorioObras.php';
require_once __DIR__ . '/puertos/RepositorioDatosCatalogo.php';
require_once __DIR__ . '/aplicacion/ConsultarDatosCatalogo.php';
require_once __DIR__ . '/aplicacion/ListarObras.php';
require_once __DIR__ . '/aplicacion/ConsultarObra.php';
require_once __DIR__ . '/aplicacion/ListarGeneros.php';
require_once __DIR__ . '/infraestructura/MySqlRepositorioObras.php';
// >>> Casos de uso y adaptador para administrar obras
require_once __DIR__ . '/puertos/RepositorioGestionObras.php';
require_once __DIR__ . '/aplicacion/GuardarObra.php';
require_once __DIR__ . '/infraestructura/MySqlRepositorioGestionObras.php';
