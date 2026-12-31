<?php
// >>> Entrada numérica y salida de texto compartidas por las páginas del portal.
function enteroPortal($valor, int $minimo = 1, int $maximo = 2147483647): ?int
{
    if (!is_int($valor) && (!is_string($valor) || !preg_match('/^[0-9]+$/D', $valor))) {
        return null;
    }
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]);
    return $numero === false ? null : $numero;
}

function exigirEnteroPortal($valor, int $minimo = 1): int
{
    $numero = enteroPortal($valor, $minimo);
    if ($numero === null) {
        http_response_code(400);
        exit('Identificador no válido.');
    }
    return $numero;
}

function noticiaCodificadaPortal($valor): ?int
{
    if (!is_string($valor) || !preg_match('~^[A-Za-z0-9+/]+={0,2}$~D', $valor)) {
        return null;
    }
    $decodificado = base64_decode($valor, true);
    if ($decodificado === false || rtrim(base64_encode($decodificado), '=') !== rtrim($valor, '=')) {
        return null;
    }
    return enteroPortal($decodificado);
}

function escaparPortal($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// >>> La portada permite todas las categorías o una categoría y dos páginas.
function filtrosPortadaPortal(array $parametros): ?array
{
    $categoria = $parametros['menubar'] ?? '';
    $pagina = $parametros['sigue'] ?? '';
    $categoria = $categoria === '' ? 0 : enteroPortal($categoria, 0);
    $pagina = $pagina === '' ? 0 : enteroPortal($pagina, 0, 2);
    if ($categoria === null || $pagina === null) return null;
    return ['menubar' => $categoria, 'sigue' => $pagina];
}
