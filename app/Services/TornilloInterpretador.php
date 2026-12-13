<?php

namespace App\Services;

use Illuminate\Support\Str;

class TornilloInterpretador
{
    public function interpretar(string $pregunta): ?string
    {
        $pregunta = trim($pregunta, " \t\n\r?");
        $pregunta = preg_replace('/^¿\s*/u', '', $pregunta);
        $pregunta = preg_replace('/^(?:tornillo[,\s]+|por favor[,\s]+)/iu', '', $pregunta);
        $pregunta = preg_replace('/[,\s]+por favor$/iu', '', $pregunta);

        if (preg_match('/^(?:cu[aá]nt(?:as piezas|as unidades|os|as|o) (?:quedan|queda|hay)(?: de)?|(?:hay|tienen|tenemos) (?:existencias|stock) de|(?:dime|mu[eé]strame|puedes consultar) (?:el stock|las existencias) de)\s+(.+)$/iu', $pregunta, $partes)) {
            return 'Existencias: '.trim($partes[1], " \t\n\r\"'");
        }

        if (preg_match('/^(?:cu[aá]nto (?:hemos vendido|vendimos|se vendi[oó])|(?:dime|dame|mu[eé]strame) (?:el total de |las )?ventas)\s+(hoy|esta semana|de la semana)(?:\s+en\s+(.+))?$/iu', $pregunta, $partes)) {
            $periodo = Str::lower($partes[1]) === 'hoy' ? 'hoy' : 'la semana';
            $sucursal = preg_replace('/^(?:la sucursal|el establecimiento)\s+/iu', '', $partes[2] ?? '');
            if (in_array(Str::ascii(Str::lower($sucursal)), ['todas las sucursales', 'toda la empresa'], true)) {
                return 'Ventas de '.$periodo;
            }

            return 'Ventas de '.$periodo.($sucursal === '' ? '' : ': '.$sucursal);
        }

        return match (Str::ascii(Str::lower($pregunta))) {
            'cuantas compras hicimos esta semana', 'cuantas compras se registraron esta semana',
            'cuantas compras registramos esta semana', 'dime las compras de esta semana' => 'Compras de la semana',
            'tengo un turno abierto', 'tengo un turno de caja abierto', 'esta abierta mi caja',
            'mi turno sigue abierto', 'como esta mi turno de caja' => 'Mi turno de caja',
            'que puedes hacer', 'que puedo preguntarte', 'en que me puedes ayudar', 'como me puedes ayudar' => 'Ayuda',
            default => null,
        };
    }
}
