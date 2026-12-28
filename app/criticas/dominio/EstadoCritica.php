<?php
// >>> Estados de publicación y acciones de moderación
namespace App\Criticas\Dominio;

final class EstadoCritica
{
    public const PENDIENTE = 'pendiente';
    public const APROBADA = 'aprobada';
    public const RECHAZADA = 'rechazada';

    public static function esValido(string $estado): bool
    {
        return in_array($estado, [self::PENDIENTE, self::APROBADA, self::RECHAZADA], true);
    }
}
