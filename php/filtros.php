<?php
require_once __DIR__ . '/../app/contenido/dominio/FiltroComentarios.php';

// >>> Entrada histórica al mismo filtro que usa el caso de uso.
function filtrarPalabras(string $texto): string
{
    return App\Contenido\Dominio\FiltroComentarios::filtrar($texto);
}
