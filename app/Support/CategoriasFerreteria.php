<?php

namespace App\Support;

use Illuminate\Support\Str;

class CategoriasFerreteria
{
    /** @var list<string> */
    public const TODAS = [
        'Adhesivos y selladores',
        'Brocas y accesorios',
        'Cables y extensiones',
        'Cerrajería y seguridad',
        'Discos abrasivos',
        'Herramientas eléctricas',
        'Herramientas manuales',
        'Material eléctrico',
        'Materiales de construcción',
        'Medición y trazado',
        'Niveles y medición',
        'Pinturas',
        'Plomería y llaves',
        'Seguridad industrial',
        'Sujeción y corte',
        'Tornillería',
    ];

    public static function canonica(string $nombre): ?string
    {
        $normalizado = self::normalizar($nombre);

        foreach (self::TODAS as $categoria) {
            if (self::normalizar($categoria) === $normalizado) {
                return $categoria;
            }
        }

        return null;
    }

    private static function normalizar(string $nombre): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(Str::ascii(trim($nombre)))) ?? '';
    }
}
