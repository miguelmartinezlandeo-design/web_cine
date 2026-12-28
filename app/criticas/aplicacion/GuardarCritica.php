<?php
// >>> Validar la opinión de un usuario antes de guardar su crítica
namespace App\Criticas\Aplicacion;

use App\Criticas\Dominio\Critica;
use App\Criticas\Puertos\RepositorioCriticas;
use InvalidArgumentException;

final class GuardarCritica
{
    public function __construct(private RepositorioCriticas $repositorio)
    {
    }

    public function ejecutar(Critica $critica): void
    {
        if ($critica->idObra <= 0 || $critica->idUsuario <= 0) {
            throw new InvalidArgumentException('Obra o usuario no válido.');
        }
        if (trim($critica->titulo) === '' || mb_strlen($critica->titulo) > 150) {
            throw new InvalidArgumentException('Introduce un título de hasta 150 caracteres.');
        }
        if (mb_strlen($critica->opinion ?? '') > 2000) {
            throw new InvalidArgumentException('La opinión no puede superar los 2000 caracteres.');
        }
        if ($critica->puntuacion < 1 || $critica->puntuacion > 10) {
            throw new InvalidArgumentException('Selecciona una puntuación del 1 al 10.');
        }
        $this->repositorio->guardar($critica);
    }
}
