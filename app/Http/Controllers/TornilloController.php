<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\Almacen;
use App\Models\Compra;
use App\Models\Establecimiento;
use App\Models\Existencia;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Models\Venta;
use App\Policies\VentaPolicy;
use App\Services\TornilloInterpretador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TornilloController
{
    public function __invoke(Request $request, TornilloInterpretador $interpretador): JsonResponse
    {
        $user = $request->user();
        $tenant = $user->tenant_id;
        $roles = $user->roles()->wherePivot('tenant_id', $tenant)
            ->where('roles.tenant_id', $tenant)->pluck('roles.slug');
        abort_if($roles->intersect(['admin', 'gerente', 'ventas', 'almacen'])->isEmpty(), 403);

        $admin = $roles->contains('admin');
        $gerente = $roles->contains('gerente');
        $sucursales = $user->establecimientos()->wherePivot('tenant_id', $tenant)
            ->where('establecimientos.tenant_id', $tenant)->pluck('establecimientos.id');
        $almacenes = Almacen::query()->where('tenant_id', $tenant)->where('activo', true)
            ->whereHas('establecimiento', fn ($query) => $query->where('tenant_id', $tenant)->where('activo', true));

        if ($request->routeIs('tornillo.opciones')) {
            [$opciones] = $this->orientacion($request, $admin, $gerente, $roles, $sucursales, $almacenes);

            return response()->json(['opciones' => $opciones])->header('Cache-Control', 'no-store');
        }

        if ($request->routeIs('tornillo.sugerencias')) {
            $termino = $request->validate(['termino' => ['required', 'string', 'min:2', 'max:100']])['termino'];
            $existencias = $this->existenciasAutorizadas($request, $admin, $gerente, $roles->contains('almacen'), $roles->contains('ventas'), $sucursales, $almacenes);
            $patron = '%'.strtr(Str::lower($termino), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $productos = Producto::query()->where('tenant_id', $tenant)->where('activo', true)
                ->whereIn('id', $existencias->select('producto_id'))
                ->whereRaw("(LOWER(nombre) LIKE ? ESCAPE '!' OR LOWER(sku) LIKE ? ESCAPE '!')", [$patron, $patron])
                ->orderBy('nombre')->orderBy('id')->limit(6)->get(['nombre', 'sku']);

            return response()->json(['productos' => $productos])->header('Cache-Control', 'no-store');
        }

        $datos = $request->validate(['pregunta' => ['required', 'string', 'max:300']]);
        $pregunta = trim($datos['pregunta']);
        $texto = Str::ascii(Str::lower($pregunta));
        if (! preg_match('/^(?:ventas de (?:hoy|la semana)(?::|$)|compras de la semana$|mi turno de caja$|existencias:|ayuda$|hola$)/', $texto)) {
            $pregunta = $interpretador->interpretar($pregunta) ?? $pregunta;
            $texto = Str::ascii(Str::lower($pregunta));
        }

        $tema = $this->temaGuia($texto);
        if ($tema !== null) {
            [, $guias] = $this->orientacion($request, $admin, $gerente, $roles, $sucursales, $almacenes);
            $guia = $guias[$tema];
            $permitida = $guia['enlaces'] !== [];

            return response()->json([
                'respuesta' => $permitida ? $guia['respuesta'] : 'Tu cuenta no tiene una pantalla autorizada para esta tarea.',
                'enlaces' => $guia['enlaces'],
            ])->header('Cache-Control', 'no-store');
        }

        try {
            $respuesta = match (true) {
                preg_match('/^ventas de (hoy|la semana)(:|$)/', $texto) === 1 => $this->ventas($request, $admin, $sucursales, $pregunta, $texto),
                $texto === 'compras de la semana' => $this->compras($request, $admin, $sucursales, $almacenes),
                $texto === 'mi turno de caja' => $this->turno($request, $almacenes),
                str_starts_with($texto, 'existencias:') => $this->existencias($request, $admin, $gerente, $roles->contains('almacen'), $roles->contains('ventas'), $sucursales, $almacenes, trim(Str::after($pregunta, ':'))),
                $texto === 'ayuda' || $texto === 'hola' => 'Puedo consultar ventas de hoy o de la semana, compras de la semana, tu turno de caja o existencias por nombre o SKU, según tu acceso. Elige una opción para empezar.',
                default => 'Puedo consultar ventas de hoy o esta semana, compras de la semana, tu turno de caja y existencias. Prueba «¿Cuánto vendimos hoy?» o «¿Cuántas piezas quedan de [producto]?»',
            };
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 403) {
                throw $exception;
            }

            $respuesta = 'Tu cuenta no tiene acceso a esa consulta.';
        }

        return response()->json(['respuesta' => $respuesta])->header('Cache-Control', 'no-store');
    }

    private function ventas(Request $request, bool $admin, $sucursales, string $pregunta, string $texto): string
    {
        $user = $request->user();
        abort_unless($user->puedeAccederModuloGerente('reportes'), 403);
        $hoy = now();
        $desde = str_starts_with($texto, 'ventas de hoy') ? $hoy : $hoy->copy()->startOfWeek();
        $alcance = $admin ? 'tu empresa' : 'tus sucursales asignadas';
        $ventas = Venta::query()->where('tenant_id', $user->tenant_id)->where('estado', 'confirmada')
            ->when(! $admin, fn ($query) => $query->whereIn('establecimiento_id', $sucursales))
            ->whereDate('created_at', '>=', $desde->toDateString())
            ->whereDate('created_at', '<=', $hoy->toDateString());

        if (str_contains($pregunta, ':')) {
            $nombre = Str::lower(trim(Str::after($pregunta, ':')));
            $opciones = Establecimiento::query()->where('tenant_id', $user->tenant_id)
                ->when(! $admin, fn ($query) => $query->whereIn('id', $sucursales))
                ->whereRaw('LOWER(nombre) = ?', [$nombre])->limit(2)->get(['id', 'nombre']);
            if ($opciones->count() !== 1) {
                return 'Escribe el nombre exacto de una sucursal a la que tengas acceso. Si el nombre está duplicado, revisa el desglose en Reportes.';
            }
            $sucursal = $opciones->first();
            $alcance = $sucursal->nombre;
            $ventas->where('establecimiento_id', $sucursal->id);
        }

        return sprintf('Ventas confirmadas en %s del %s al %s: $%s.', $alcance, $desde->toDateString(), $hoy->toDateString(), number_format((float) $ventas->sum('total'), 2));
    }

    private function compras(Request $request, bool $admin, $sucursales, $almacenes): string
    {
        $user = $request->user();
        abort_unless($user->puedeAccederModuloGerente('compras'), 403);
        $hoy = now();
        $desde = $hoy->copy()->startOfWeek()->toDateString();
        $cantidad = Compra::query()->where('tenant_id', $user->tenant_id)
            ->when(! $admin, fn ($query) => $query->whereIn('almacen_id', $almacenes->whereIn('establecimiento_id', $sucursales)->select('id')))
            ->whereBetween('fecha_compra', [$desde, $hoy->toDateString()])->count();

        return "Compras registradas en tu alcance del {$desde} al {$hoy->toDateString()}: {$cantidad}.";
    }

    private function turno(Request $request, $almacenes): string
    {
        $this->modulo($request, 'ventas');
        $user = $request->user();
        $policy = app(VentaPolicy::class);
        $turnos = TurnoCaja::query()->where('tenant_id', $user->tenant_id)->where('usuario_id', $user->id)
            ->whereIn('estado', ['abierta', 'solicitada'])
            ->whereIn('almacen_id', $almacenes->select('id'))->with('almacen')->latest('id')->get();
        $turno = $turnos->first(fn ($turno) => $turno->almacen
            && (int) $turno->establecimiento_id === (int) $turno->almacen->establecimiento_id
            && $policy->operateInWarehouse($user, $turno->almacen));

        return match ($turno?->estado) {
            'abierta' => 'Tienes un turno abierto en '.$turno->almacen->nombre.'.',
            'solicitada' => 'Tu turno en '.$turno->almacen->nombre.' tiene un corte pendiente.',
            default => 'No encontré un turno propio abierto o pendiente en tus almacenes autorizados.',
        };
    }

    private function existencias(Request $request, bool $admin, bool $gerente, bool $almacen, bool $ventas, $sucursales, $almacenes, string $producto): string
    {
        $existencias = $this->existenciasAutorizadas($request, $admin, $gerente, $almacen, $ventas, $sucursales, $almacenes);
        if ($producto === '') {
            return 'Escribe «Existencias:» seguido del nombre o SKU del producto.';
        }
        $termino = Str::lower($producto);
        $porSku = (clone $existencias)->whereHas('producto', fn ($query) => $query->whereRaw('LOWER(sku) = ?', [$termino]));
        if ($porSku->exists()) {
            $existencias = $porSku;
        } else {
            $ids = (clone $existencias)->whereHas('producto', fn ($query) => $query->whereRaw('LOWER(nombre) = ?', [$termino]))
                ->distinct()->limit(2)->pluck('producto_id');

            if ($ids->count() > 1) {
                return 'Hay varios productos con ese nombre en tu alcance. Escribe el SKU para elegir uno.';
            }
            $existencias->whereIn('producto_id', $ids);
        }

        $totales = $existencias->selectRaw('almacen_id, SUM(cantidad) as total')
            ->groupBy('almacen_id')->with('almacen:id,nombre')->orderBy('almacen_id')->limit(20)->get();

        if ($totales->isEmpty()) {
            return 'No encontré existencias para ese nombre o SKU en tus almacenes autorizados.';
        }

        return "Existencias por almacén (hasta 20 resultados):\n".$totales
            ->map(fn ($fila) => $fila->almacen->nombre.': '.$fila->total)->implode("\n");
    }

    private function existenciasAutorizadas(Request $request, bool $admin, bool $gerente, bool $almacen, bool $ventas, $sucursales, $almacenes): \Illuminate\Database\Eloquent\Builder
    {
        $user = $request->user();
        $soloPuntoVenta = ! $admin && ! $gerente && $ventas && ! ($almacen && $user->puede_ver_almacen);
        $this->modulo($request, $soloPuntoVenta ? 'ventas' : 'stock');
        abort_unless($admin || (($gerente || $almacen) && $user->puede_ver_almacen)
            || ($soloPuntoVenta && $user->puede_ver_punto_venta), 403);


        if (! $admin) {
            if ($gerente) {
                $almacenes->whereIn('establecimiento_id', $sucursales);
            } else {
                $almacenes->whereIn('id', $user->almacenesAsignados()->wherePivot('tenant_id', $user->tenant_id)
                    ->where('almacenes.tenant_id', $user->tenant_id)->pluck('almacenes.id'));
            }
        }

        $existencias = Existencia::query()->where('tenant_id', $user->tenant_id)
            ->whereIn('almacen_id', $almacenes->select('id'))
            ->whereHas('producto', fn ($query) => $query->where('tenant_id', $user->tenant_id)
                ->where('activo', true));
        if ($soloPuntoVenta) {
            $existencias->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen')
                ->where('producto_almacen.tenant_id', $user->tenant_id)->where('producto_almacen.activo', true)
                ->whereColumn('producto_almacen.almacen_id', 'existencias.almacen_id')
                ->whereColumn('producto_almacen.producto_id', 'existencias.producto_id'));
        }

        return $existencias;
    }

    private function orientacion(Request $request, bool $admin, bool $gerente, $roles, $sucursales, $almacenes): array
    {
        $user = $request->user();
        $reportes = $user->puedeAccederModuloGerente('reportes');
        $compras = $user->puedeAccederModuloGerente('compras');
        $inventario = ($admin || (($gerente || $roles->contains('almacen')) && $user->puede_ver_almacen))
            && $this->moduloDisponible($request, 'stock');
        $puntoVenta = ($admin || (($gerente || $roles->contains('ventas')) && $user->puede_ver_punto_venta))
            && $this->moduloDisponible($request, 'ventas');

        $base = (clone $almacenes)->with('establecimiento:id,nombre')->orderBy('nombre')->orderBy('id');
        if (! $admin) {
            $base->whereIn('establecimiento_id', $sucursales);
            if (! $gerente) {
                $base->whereIn('id', $user->almacenesAsignados()->wherePivot('tenant_id', $user->tenant_id)
                    ->where('almacenes.tenant_id', $user->tenant_id)->pluck('almacenes.id'));
            }
        }

        $linksInventario = $inventario ? $this->enlacesAlmacenes(clone $base, 'inventario.show', 'Abrir inventario') : [];
        $linksCaja = $puntoVenta ? $this->enlacesAlmacenes(clone $base, 'ventas.index', 'Abrir punto de venta') : [];
        $guias = [
            'reportes' => [
                'pregunta' => '¿Cómo consulto un reporte de ventas?',
                'respuesta' => 'En Reportes, elige las fechas y, si quieres acotar la consulta, selecciona el almacén. Pulsa «Aplicar filtros» y revisa el total de ventas confirmadas.',
                'enlaces' => $reportes ? [['texto' => 'Abrir Reportes', 'url' => route('tenant.reportes', [], false)]] : [],
            ],
            'compras' => [
                'pregunta' => '¿Cómo registro una compra?',
                'respuesta' => 'En «Registrar compra recibida», selecciona el almacén destino, indica el proveedor si aplica y agrega los artículos con sus cantidades y costos. Revisa los datos y pulsa «Registrar compra y recibir mercancía».',
                'enlaces' => $compras ? [['texto' => 'Abrir Compras', 'url' => route('compras.index', [], false)]] : [],
            ],
            'inventario' => [
                'pregunta' => '¿Cómo reviso el inventario?',
                'respuesta' => 'Abre el inventario de un almacén y busca el producto por nombre o SKU para revisar sus existencias. También puedes consultarme por un producto desde el chat.',
                'enlaces' => $linksInventario,
            ],
            'caja' => [
                'pregunta' => '¿Cómo abro mi turno de caja?',
                'respuesta' => 'En el punto de venta, captura el fondo inicial que recibiste y pulsa «Iniciar turno». Si ya tienes un turno abierto, puedes continuar desde la pantalla de venta.',
                'enlaces' => $linksCaja,
            ],
            'ventas' => [
                'pregunta' => '¿Cómo registro una venta?',
                'respuesta' => 'En el punto de venta, abre tu turno si hace falta. Escanea el código o busca el producto, revisa el carrito y selecciona la forma de pago antes de pulsar «Cobrar».',
                'enlaces' => $linksCaja,
            ],
            'corte' => [
                'pregunta' => '¿Cómo solicito un corte de caja?',
                'respuesta' => 'En el punto de venta, pulsa «Solicitar corte de caja» y sigue las indicaciones para capturar y confirmar el total contado de tu turno.',
                'enlaces' => $linksCaja,
            ],
        ];

        $opciones = [];
        if ($reportes) $opciones[] = ['texto' => 'Ventas de hoy'];
        if ($compras) $opciones[] = ['texto' => 'Compras de la semana'];
        if ($puntoVenta) $opciones[] = ['texto' => 'Mi turno de caja'];
        if ($inventario || ($puntoVenta && ! $admin && ! $gerente && $roles->contains('ventas') && ! ($roles->contains('almacen') && $user->puede_ver_almacen))) $opciones[] = ['texto' => 'Existencias por nombre o SKU', 'relleno' => 'Existencias: '];

        foreach ($guias as $guia) {
            if ($guia['enlaces'] !== []) {
                $opciones[] = ['texto' => $guia['pregunta']];
            }
        }

        return [$opciones, $guias];
    }

    private function enlacesAlmacenes($almacenes, string $ruta, string $texto): array
    {
        return $almacenes->limit(4)->get()->map(fn (Almacen $almacen) => [
            'texto' => $texto.' · '.$almacen->establecimiento->nombre.' / '.$almacen->nombre,
            'url' => route($ruta, [
                'establecimiento' => $almacen->establecimiento_id,
                'almacen' => $almacen->id,
            ], false),
        ])->all();
    }

    private function temaGuia(string $texto): ?string
    {
        if (! preg_match('/^(?:como\b|donde\b|en que pantalla\b|guia para\b|que pasos\b)/', ltrim($texto, ' ?'))) {
            return null;
        }

        return match (true) {
            preg_match('/\b(?:corte|cerrar|cierro|cierre)\b/', $texto) === 1 => 'corte',
            preg_match('/\b(?:turno|caja)\b/', $texto) === 1 => 'caja',
            preg_match('/\bcompras?\b/', $texto) === 1 => 'compras',
            preg_match('/\b(?:inventario|existencias|stock|almacen)\b/', $texto) === 1 => 'inventario',
            preg_match('/\b(?:reporte|reportes|resumen|total)\b/', $texto) === 1 => 'reportes',
            preg_match('/\b(?:venta|ventas|vender|cobrar)\b/', $texto) === 1 => 'ventas',
            default => null,
        };
    }

    private function moduloDisponible(Request $request, string $modulo): bool
    {
        try {
            $this->modulo($request, $modulo);

            return true;
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 403) {
                throw $exception;
            }

            return false;
        }
    }
    private function modulo(Request $request, string $modulo): void
    {
        app(EnsureModuleEnabled::class)->handle($request, fn () => response()->noContent(), $modulo);
    }
}
