<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TornilloPublicoController
{
    private const TEMAS = [
        'sistema' => [
            'pregunta' => '¿Qué es MULTIVERSE?',
            'respuesta' => 'MULTIVERSE ayuda a ferreterías a administrar inventario, ventas, compras y operación por sucursal. Las funciones disponibles dependen del plan y de los permisos de cada cuenta.',
            'destino' => 'home', 'ancla' => '#funcionalidades', 'enlace' => 'Ver funcionalidades',
        ],
        'planes' => [
            'pregunta' => '¿Dónde veo los planes?',
            'respuesta' => 'En la sección Planes puedes comparar las opciones vigentes y revisar qué incluye cada una.',
            'destino' => 'home', 'ancla' => '#planes', 'enlace' => 'Ver planes',
        ],
        'solicitud' => [
            'pregunta' => '¿Cómo solicito acceso?',
            'respuesta' => 'Abre «Solicitar acceso» y llena el formulario con los datos de tu negocio. El equipo revisará la solicitud antes de activar tu espacio de trabajo.',
            'destino' => 'public.solicitar', 'ancla' => '', 'enlace' => 'Solicitar acceso',
        ],
        'sesion' => [
            'pregunta' => '¿Cómo inicio sesión?',
            'respuesta' => 'En «Iniciar sesión» usa el correo y la contraseña de tu cuenta de MULTIVERSE. Si olvidaste la contraseña, usa el enlace de recuperación que aparece en esa pantalla.',
            'destino' => 'login', 'ancla' => '', 'enlace' => 'Abrir inicio de sesión',
        ],
        'soporte' => [
            'pregunta' => '¿Cómo contacto a soporte?',
            'respuesta' => 'Abre Contacto para ver los canales y horarios de atención de MULTIVERSE.',
            'destino' => 'public.contacto', 'ancla' => '', 'enlace' => 'Ver contacto y horarios',
        ],
    ];

    public function __invoke(Request $request): JsonResponse
    {
        if ($request->isMethod('GET')) {
            $opciones = array_values(array_map(fn (array $tema) => ['texto' => $tema['pregunta']], self::TEMAS));

            return response()->json(['opciones' => $opciones])->header('Cache-Control', 'no-store');
        }

        $datos = $request->validate(['pregunta' => ['required', 'string', 'max:300']]);
        $texto = trim(Str::ascii(Str::lower($datos['pregunta'])), " \r\n\t?!");
        $tema = match (true) {
            preg_match('/^(?:(?:donde|como|que) (?:puedo )?(?:veo |ver |consulto |consultar |cuestan |ofrecen |tienen )?(?:los |que )?(?:planes|precios)(?: (?:de multiverse|hay|manejan|tienen))?|planes de multiverse)$/', $texto) === 1 => 'planes',
            preg_match('/^(?:(?:como|donde) (?:puedo )?(?:solicito|solicitar|pido|pedir) (?:acceso|el sistema)(?: a multiverse)?|quiero solicitar acceso)$/', $texto) === 1 => 'solicitud',
            preg_match('/^(?:(?:como|donde) (?:puedo )?(?:inicio|iniciar) sesion(?: en multiverse)?|(?:olvide|no recuerdo) mi contrasena(?: de multiverse)?)$/', $texto) === 1 => 'sesion',
            preg_match('/^(?:(?:como|donde) (?:puedo )?(?:contacto|contactar) (?:a |al )?soporte(?: de multiverse)?|horarios de soporte de multiverse)$/', $texto) === 1 => 'soporte',
            preg_match('/^(?:que es multiverse|para que sirve multiverse|que hace multiverse|que funciones tiene multiverse|que puedo hacer con multiverse|como funciona multiverse)$/', $texto) === 1 => 'sistema',
            default => null,
        };

        if ($tema === null) {
            return response()->json([
                'respuesta' => 'Aquí puedo ayudarte con información pública de MULTIVERSE: funciones, planes, acceso y soporte. Para consultar ventas, existencias u otros datos de tu empresa, inicia sesión con tu cuenta.',
            ])->header('Cache-Control', 'no-store');
        }

        $guia = self::TEMAS[$tema];

        return response()->json([
            'respuesta' => $guia['respuesta'],
            'enlaces' => [[
                'texto' => $guia['enlace'],
                'url' => route($guia['destino'], [], false).$guia['ancla'],
            ]],
        ])->header('Cache-Control', 'no-store');
    }
}
