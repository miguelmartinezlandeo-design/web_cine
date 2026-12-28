<?php
// >>> Carga del módulo de críticas sin dependencias externas
require_once __DIR__ . '/dominio/Critica.php';
require_once __DIR__ . '/dominio/EstadoCritica.php';
require_once __DIR__ . '/puertos/RepositorioCriticas.php';
require_once __DIR__ . '/aplicacion/ConsultarCriticas.php';
require_once __DIR__ . '/aplicacion/GuardarCritica.php';
require_once __DIR__ . '/aplicacion/ModerarCritica.php';
require_once __DIR__ . '/infraestructura/MySqlRepositorioCriticas.php';
