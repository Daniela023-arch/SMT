<?php

namespace App\Livewire\Ventas;

use App\Models\Almacen;
use App\Models\DetalleVenta;
use App\Models\Existencia;
use App\Models\Lote;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\SolicitudCierreCaja;
use App\Models\TurnoCaja;
use App\Models\UnidadInventario;
use App\Models\User;
use App\Models\Venta;
use App\Services\PagoVentaService;
use App\Services\VentaService;
use App\Services\AuditoriaService;
use App\Services\CorteCajaService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Ventas | MULTIVERSE')]
class Index extends Component
{
    use WithPagination;

    #[Locked]
    public int $establecimiento;

    #[Locked]
    public int $almacen;

    public array $lineas = [['producto_id' => '', 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => '']];

    public string $codigoEscaneado = '';

    public int $ventaPagoId = 0;

    public string $montoPago = '';

    public string $metodoPago = 'efectivo';

    public string $referenciaPago = '';

    public string $importeRecibido = '';

    public string $fondoInicial = '';

    public string $totalCortePropio = '';

    public array $totalesConciliados = [];

    public ?array $ventaCompletada = null;

    public bool $mostrarOperaciones = false;

    public bool $mostrarConfirmacionCorte = false;

    public bool $mostrarAutorizacionRetiro = false;

    #[Locked]
    public int $lineaRetiroIndice = -1;

    #[Locked]
    public int $productoRetiroId = 0;

    #[Locked]
    public float $cantidadRetiro = 0;

    public string $correoGerente = '';

    public string $contrasenaGerente = '';

    public string $motivoRetiroLinea = '';

    public function mount(int $establecimiento, int $almacen): void
    {
        $this->establecimiento = $establecimiento;
        $this->almacen = $almacen;
    }

    public function pausarCaja(): void
    {
        $this->autorizarVentas(true);
        abort_unless($this->esEncargadoVentas(), 403);

        $datos = $this->validate([
            'lineas' => ['array'],
            'lineas.*' => ['array:producto_id,cantidad,lote_id,unidad_inventario_id'],
            'lineas.*.producto_id' => ['nullable', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['nullable', 'numeric'],
            'lineas.*.lote_id' => ['nullable', 'integer', 'min:1'],
            'lineas.*.unidad_inventario_id' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($datos): void {
            $turno = $this->turnoCajaActual(true);
            abort_unless($turno?->estado === 'abierta', 409);

            if ($turno->pausada_at === null) {
                $turno->forceFill([
                    'pausada_at' => now(),
                    'carrito_pausado' => array_values($datos['lineas']),
                ])->save();
            }
        });

        $this->limpiarPantallaPausada();
        $this->resetValidation();
    }

    public function reanudarCaja(#[\SensitiveParameter] string $contrasena): void
    {
        $this->autorizarVentas(true);
        abort_unless($this->esEncargadoVentas(), 403);

        $usuario = auth()->user();
        $limite = 'reanudar-caja:'.$usuario->tenant_id.':'.$usuario->getKey();
        if (RateLimiter::tooManyAttempts($limite, 5)) {
            throw ValidationException::withMessages(['reanudarCaja' => 'Espera un minuto antes de volver a intentar.']);
        }

        RateLimiter::hit($limite, 60);
        if ($contrasena === '' || strlen($contrasena) > 255 || ! Hash::check($contrasena, $usuario->getAuthPassword())) {
            throw ValidationException::withMessages(['reanudarCaja' => 'La contraseña no es correcta.']);
        }

        $lineas = DB::transaction(function (): array {
            $turno = $this->turnoCajaActual(true);
            abort_unless($turno?->estado === 'abierta' && $turno->pausada_at !== null, 409);

            $guardadas = $turno->carrito_pausado ?? [];
            $turno->forceFill(['pausada_at' => null, 'carrito_pausado' => null])->save();

            return $guardadas;
        });

        RateLimiter::clear($limite);
        $this->resetValidation();
        if ($lineas !== []) {
            $this->lineas = $lineas;
        }
        $this->dispatch('barcode-ready');
    }

    private function limpiarPantallaPausada(): void
    {
        $this->reset('lineas', 'codigoEscaneado', 'importeRecibido', 'referenciaPago', 'metodoPago',
            'ventaCompletada', 'mostrarConfirmacionCorte', 'mostrarOperaciones', 'mostrarAutorizacionRetiro',
            'lineaRetiroIndice', 'productoRetiroId', 'cantidadRetiro', 'correoGerente', 'contrasenaGerente',
            'motivoRetiroLinea', 'totalCortePropio');
    }

    public function abrirTurnoCaja(CorteCajaService $cortes): void
    {
        $this->autorizarVentas();
        $datos = $this->validate(['fondoInicial' => ['required', 'numeric', 'gte:0', 'decimal:0,2']]);
        $almacen = $this->almacenActual();
        $cortes->abrir((int) auth()->user()->tenant_id, (int) $almacen->establecimiento_id,
            (int) $almacen->getKey(), (int) auth()->id(), $datos['fondoInicial']);
        $this->reset('fondoInicial');
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'Turno abierto. El fondo inicial quedó registrado.');
    }

    public function solicitarCorteCaja(CorteCajaService $cortes): void
    {
        $this->autorizarVentas();
        $turno = $this->turnoCajaActual();
        if ($turno === null || $turno->estado !== 'abierta') {
            throw ValidationException::withMessages(['cierreCaja' => 'No hay un turno abierto para solicitar el corte.']);
        }
        $propio = auth()->user()->puedeAccederModuloGerente('cortes');
        if ($propio) {
            $this->validate(['totalCortePropio' => ['required', 'numeric', 'gte:0', 'decimal:0,2']], [
                'totalCortePropio.required' => 'Ingresa el total contado.',
                'totalCortePropio.numeric' => 'Ingresa un importe válido.',
            ]);
        }
        $resultado = DB::transaction(function () use ($cortes, $turno, $propio) {
            $solicitud = $cortes->solicitar($turno, (int) auth()->id());
            return $propio ? $cortes->revisar($solicitud, (int) auth()->id(), $this->totalCortePropio) : $solicitud;
        });
        $this->reset('totalCortePropio');
        $this->mostrarConfirmacionCorte = false;
        $this->resetPage();
        Flux::toast(variant: $resultado->estado === 'rechazada' ? 'warning' : 'success', text: match ($resultado->estado) { 'aprobada' => 'Corte aprobado y turno cerrado.', 'rechazada' => 'El total no coincide. El turno sigue abierto.', default => 'Solicitud enviada para revisión.' });
    }

    public function abrirConfirmacionCorte(): void
    {
        $this->turnoCajaAbiertoRequerido();
        $this->mostrarConfirmacionCorte = true;
    }

    public function cancelarConfirmacionCorte(): void
    {
        $this->mostrarConfirmacionCorte = false;
    }

    public function aprobarCorteCaja(int $solicitudId, CorteCajaService $cortes, AuditoriaService $auditoria): void
    {
        $almacen = $this->almacenActual();
        Gate::authorize('manageInWarehouse', [Venta::class, $almacen]);
        $datos = Validator::make([
            'total' => $this->totalesConciliados[$solicitudId] ?? null,
        ], ['total' => ['required', 'numeric', 'gte:0', 'decimal:0,2']])->validate();
        $solicitud = SolicitudCierreCaja::query()->where('tenant_id', auth()->user()->tenant_id)
            ->whereHas('turno', fn ($query) => $query->where('almacen_id', $almacen->getKey()))
            ->findOrFail($solicitudId);
        abort_unless($cortes->puedeRevisar(auth()->user(), $solicitud->turno), 403);
        $resultado = $cortes->revisar($solicitud, (int) auth()->id(), (string) $datos['total']);
        $auditoria->registrar((int) auth()->id(), $resultado->estado === 'aprobada' ? 'corte_caja_aprobado' : 'corte_caja_rechazado',
            SolicitudCierreCaja::class, (int) $resultado->getKey(), (int) auth()->user()->tenant_id, null, [
                'turno_caja_id' => $resultado->turno_caja_id,
                'total_esperado' => $resultado->total_esperado,
                'total_contado' => $resultado->total_contado,
                'diferencia' => $resultado->diferencia,
            ], (int) $almacen->establecimiento_id);
        unset($this->totalesConciliados[$solicitudId]);
        Flux::toast(variant: $resultado->estado === 'aprobada' ? 'success' : 'warning', text: $resultado->estado === 'aprobada'
            ? 'Corte aprobado. El siguiente turno deberá registrar un fondo inicial nuevo.'
            : 'Corte no aprobado: el total no cuadra. El turno volvió a quedar abierto para corregir y solicitar otro corte.');
    }

    public function cancelarVentaBorrador(int $ventaId): void
    {
        $turno = $this->turnoCajaAbiertoRequerido();
        DB::transaction(function () use ($ventaId, $turno): void {
            $turno = TurnoCaja::query()->where('tenant_id', auth()->user()->tenant_id)
                ->lockForUpdate()->findOrFail($turno->getKey());
            if ($turno->estado !== 'abierta' || $turno->pausada_at !== null) {
                throw ValidationException::withMessages(['caja' => 'El turno está pausado o en revisión y no admite cambios.']);
            }
            $venta = Venta::query()->where('tenant_id', auth()->user()->tenant_id)
                ->where('almacen_id', $this->almacen)->where('turno_caja_id', $turno->getKey())
                ->where('estado', 'borrador')->lockForUpdate()->findOrFail($ventaId);
            if (! $this->esAdministradorOGerente() && (int) $venta->usuario_id !== (int) auth()->id()) {
                abort(403);
            }
            if ($venta->pagos()->where('estado', 'pagado')->exists()) {
                throw ValidationException::withMessages(['venta' => 'No se puede cancelar un borrador que ya tiene pagos.']);
            }
            $venta->update(['estado' => 'cancelada']);
        });
        Flux::toast(variant: 'success', text: 'Borrador cancelado y registrado para el corte de caja.');
    }

    private function esAdministradorOGerente(): bool
    {
        $user = auth()->user();
        return $user->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $user->tenant_id)->exists();
    }

    private function turnoCajaActual(bool $bloquear = false): ?TurnoCaja
    {
        return TurnoCaja::query()->where('tenant_id', auth()->user()->tenant_id)
            ->where('almacen_id', $this->almacen)->where('usuario_id', auth()->id())
            ->where('establecimiento_id', $this->establecimiento)
            ->whereIn('estado', ['abierta', 'solicitada'])
            ->when($bloquear, fn ($query) => $query->lockForUpdate())
            ->latest('id')->first();
    }

    private function turnoCajaAbiertoRequerido(): TurnoCaja
    {
        $this->autorizarVentas();
        $turno = $this->turnoCajaActual();
        if ($turno === null || $turno->estado !== 'abierta') {
            throw ValidationException::withMessages(['caja' => 'Abre un turno de caja antes de registrar ventas.']);
        }
        return $turno;
    }

    public function agregarLinea(): void
    {
        $this->autorizarVentas();
        $this->lineas[] = ['producto_id' => '', 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => ''];
    }

    public function agregarProducto(int $productoId): void
    {
        $this->autorizarVentas();
        $this->ventaCompletada = null;
        $producto = Producto::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('activo', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', auth()->user()->tenant_id)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
            ->findOrFail($productoId);

        $esVentas = auth()->user()->roles()->where('roles.slug', 'ventas')->wherePivot('tenant_id', auth()->user()->tenant_id)->exists();
        if ($esVentas && ! Existencia::query()->where('tenant_id', auth()->user()->tenant_id)
            ->where('almacen_id', $this->almacen)->where('producto_id', $productoId)->where('cantidad', '>', 0)->exists()) {
            throw ValidationException::withMessages(['codigoEscaneado' => 'Este producto no tiene existencias disponibles en tu punto de venta.']);
        }

        if (! $producto->requiere_serie) {
            foreach ($this->lineas as $indice => $linea) {
                if ((int) ($linea['producto_id'] ?? 0) === $productoId && blank($linea['unidad_inventario_id'] ?? null)) {
                    $this->lineas[$indice]['cantidad'] = (string) ((float) ($linea['cantidad'] ?: 0) + 1);
                    return;
                }
            }
        }

        if (count($this->lineas) === 1 && blank($this->lineas[0]['producto_id'])) {
            $this->lineas[0]['producto_id'] = (string) $productoId;
            return;
        }

        $this->lineas[] = ['producto_id' => (string) $productoId, 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => ''];
    }

    public function agregarProductoDesdeBusqueda(int $productoId): void
    {
        $this->agregarProducto($productoId);
        $this->reset('codigoEscaneado');
        $this->resetErrorBag('codigoEscaneado');
        $this->dispatch('barcode-ready');
    }

    public function buscarCodigo(): void
    {
        $this->autorizarVentas();
        $datos = $this->validate(['codigoEscaneado' => ['required', 'string', 'max:255']]);
        $tenantId = (int) auth()->user()->tenant_id;
        $codigo = trim($datos['codigoEscaneado']);
        $producto = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
            ->where(fn ($query) => $query->where('sku', $codigo)
                ->orWhereRaw('LOWER(nombre) = ?', [mb_strtolower($codigo)])
                ->orWhereHas('codigosIdentificacion', fn ($codes) => $codes->where('tenant_id', $tenantId)->where('codigo', $codigo)))
            ->first();

        if ($producto === null) {
            $hayResultadosPorNombre = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
                ->where('nombre', 'ilike', '%'.$codigo.'%')->exists();
            if ($hayResultadosPorNombre) {
                $this->resetErrorBag('codigoEscaneado');
                return;
            }

            $esVentas = auth()->user()->roles()->where('roles.slug', 'ventas')->wherePivot('tenant_id', auth()->user()->tenant_id)->exists();
            $this->addError('codigoEscaneado', $esVentas
                ? 'Este código todavía no está asociado. Pide al administrador que registre el producto.'
                : 'Código sin asociar. Selecciona el producto y guarda este código para agregarlo.');
            $this->dispatch('barcode-ready');
            return;
        }

        $this->agregarProducto((int) $producto->getKey());
        $this->reset('codigoEscaneado');
        $this->resetErrorBag('codigoEscaneado');
        $this->dispatch('barcode-ready');
        Flux::toast(variant: 'success', text: "Agregado al carrito: {$producto->nombre}.");
    }

    public function prepararQuitarLinea(int $indice): void
    {
        $this->autorizarVentas();

        if (! array_key_exists($indice, $this->lineas)) {
            return;
        }

        if (! $this->esEncargadoVentas()) {
            $this->eliminarLineaCarrito($indice);
            return;
        }

        $this->resetValidation(['correoGerente', 'contrasenaGerente', 'motivoRetiroLinea']);
        $this->lineaRetiroIndice = $indice;
        $this->productoRetiroId = (int) ($this->lineas[$indice]['producto_id'] ?? 0);
        $this->cantidadRetiro = (float) ($this->lineas[$indice]['cantidad'] ?? 0);
        $this->mostrarAutorizacionRetiro = true;
    }

    public function autorizarYQuitarLinea(AuditoriaService $auditoria): void
    {
        $correo = mb_strtolower(trim($this->correoGerente));
        $contrasena = $this->contrasenaGerente;
        $motivo = trim($this->motivoRetiroLinea);
        // Nunca devolver la contraseña del gerente dentro del snapshot de Livewire.
        $this->reset('contrasenaGerente');

        $this->autorizarVentas();
        abort_unless($this->esEncargadoVentas(), 403);

        if ($this->lineaRetiroIndice < 0 || ! array_key_exists($this->lineaRetiroIndice, $this->lineas)) {
            $this->addError('lineaRetiroIndice', 'La línea del carrito ya no está disponible.');
            return;
        }

        if ($correo === '' || $contrasena === '') {
            $this->addError('contrasenaGerente', 'Ingresa el correo y la contraseña del gerente o administrador.');
            return;
        }

        if (mb_strlen($motivo) < 5) {
            $this->addError('motivoRetiroLinea', 'Describe brevemente por qué se debe quitar el producto.');
            return;
        }

        $limiterKey = 'pos-manager-override:'.auth()->id().':'.$this->establecimiento;
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            $this->addError('contrasenaGerente', 'Se hicieron varios intentos. Espera un minuto e inténtalo de nuevo.');
            return;
        }

        $tenantId = (int) auth()->user()->tenant_id;
        $gerente = User::query()->where('tenant_id', $tenantId)->where('activo', true)
            ->whereRaw('LOWER(email) = ?', [$correo])->first();
        $rolesGerencia = $gerente?->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $tenantId)->get() ?? collect();
        $esAdminTenant = $rolesGerencia->contains('slug', 'admin');
        $esGerenteAsignado = $rolesGerencia->contains('slug', 'gerente') && DB::table('usuario_establecimiento')
            ->where('tenant_id', $tenantId)->where('usuario_id', $gerente?->getKey())
            ->where('establecimiento_id', $this->establecimiento)->exists();

        if ($gerente === null || (! $esAdminTenant && ! $esGerenteAsignado) || ! Hash::check($contrasena, $gerente->password)) {
            RateLimiter::hit($limiterKey, 60);
            $this->addError('contrasenaGerente', 'Las credenciales no corresponden a un gerente o administrador asignado a esta sucursal.');
            return;
        }

        RateLimiter::clear($limiterKey);
        $indice = $this->lineaRetiroIndice;
        $linea = $this->lineas[$indice];
        $producto = Producto::query()->where('tenant_id', $tenantId)->find($this->productoRetiroId);
        if ($producto === null || (int) ($linea['producto_id'] ?? 0) !== $this->productoRetiroId || (float) ($linea['cantidad'] ?? 0) !== $this->cantidadRetiro) {
            $this->addError('lineaRetiroIndice', 'El producto ya no está disponible.');
            return;
        }

        $auditoria->registrar(
            (int) auth()->id(),
            'producto_quitado_caja_autorizado',
            'CarritoVenta',
            null,
            $tenantId,
            null,
            [
                'producto_id' => (int) $producto->getKey(),
                'sku' => $producto->sku,
                'nombre' => $producto->nombre,
                'cantidad' => $this->cantidadRetiro,
                'gerente_autorizador_id' => (int) $gerente->getKey(),
                'motivo' => $motivo,
            ],
            $this->establecimiento,
        );

        $this->eliminarLineaCarrito($indice);
        $this->reset('correoGerente', 'contrasenaGerente', 'motivoRetiroLinea', 'lineaRetiroIndice', 'productoRetiroId', 'cantidadRetiro', 'mostrarAutorizacionRetiro');
        Flux::toast(variant: 'success', text: 'Producto quitado con autorización de gerencia.');
    }

    public function cancelarAutorizacionRetiro(): void
    {
        $this->reset('correoGerente', 'contrasenaGerente', 'motivoRetiroLinea', 'lineaRetiroIndice', 'productoRetiroId', 'cantidadRetiro', 'mostrarAutorizacionRetiro');
        $this->resetValidation(['correoGerente', 'contrasenaGerente', 'motivoRetiroLinea', 'lineaRetiroIndice']);
    }

    private function eliminarLineaCarrito(int $indice): void
    {
        unset($this->lineas[$indice]);
        $this->lineas = array_values($this->lineas);

        if ($this->lineas === []) {
            $this->lineas = [['producto_id' => '', 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => '']];
        }
    }

    public function registrarVenta(): void
    {
        $this->autorizarVentas();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('tenant_id', $tenantId)->where('activo', true)],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'],
            'lineas.*.lote_id' => ['nullable', 'integer'],
            'lineas.*.unidad_inventario_id' => ['nullable', 'integer'],
        ]);
        $tenantId = (int) auth()->user()->tenant_id;
        $this->crearBorrador($datos['lineas'], $tenantId);

        $this->reset('lineas');
        $this->lineas = [['producto_id' => '', 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => '']];
        $this->ventaCompletada = null;
        $this->dispatch('barcode-ready');
        Flux::toast(variant: 'success', text: 'Venta en borrador creada. Confirma para descontar existencias.');
    }

    public function cerrarResultadoVenta(): void
    {
        $this->reset('ventaCompletada');
        $this->resetErrorBag();
        $this->dispatch('barcode-ready');
    }

    public function cobrarVenta(VentaService $ventaService, PagoVentaService $pagoService): void
    {
        $this->autorizarVentas();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('tenant_id', $tenantId)->where('activo', true)],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'],
            'lineas.*.lote_id' => ['nullable', 'integer'],
            'lineas.*.unidad_inventario_id' => ['nullable', 'integer'],
            'metodoPago' => ['required', 'in:efectivo,tarjeta,transferencia,otro'],
            'importeRecibido' => ['required_if:metodoPago,efectivo', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
            'referenciaPago' => ['nullable', 'string', 'max:255'],
        ], [
            'lineas.*.producto_id.required' => 'Selecciona un producto antes de cobrar.',
            'lineas.*.producto_id.exists' => 'El producto seleccionado no está disponible.',
            'lineas.*.cantidad.required' => 'Ingresa la cantidad del producto.',
            'lineas.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'lineas.*.cantidad.min' => 'La cantidad debe ser al menos uno.',
            'importeRecibido.required_if' => 'Ingresa el importe recibido.',
            'importeRecibido.numeric' => 'El importe recibido debe ser un número válido.',
            'importeRecibido.gt' => 'El importe recibido debe ser mayor que cero.',
            'importeRecibido.decimal' => 'El importe recibido debe tener como máximo dos decimales.',
            'metodoPago.required' => 'Selecciona la forma de pago.',
            'metodoPago.in' => 'Selecciona una forma de pago válida.',
        ]);
        $tenantId = (int) auth()->user()->tenant_id;

        $venta = DB::transaction(function () use ($datos, $tenantId, $ventaService, $pagoService): Venta {
            $venta = $this->crearBorrador($datos['lineas'], $tenantId);
            $total = (float) $venta->total;
            $recibido = $datos['metodoPago'] === 'efectivo' ? (float) $datos['importeRecibido'] : $total;

            if ($recibido + 0.0001 < $total) {
                throw ValidationException::withMessages(['importeRecibido' => 'El importe recibido debe cubrir el total de la venta.']);
            }

            $venta = $ventaService->confirmar($venta);
            $pagoService->registrar(
                (int) $venta->getKey(),
                number_format($total, 2, '.', ''),
                $datos['metodoPago'],
                filled($datos['referenciaPago'] ?? null) ? trim($datos['referenciaPago']) : null,
            );

            return $venta->fresh(['detallesVenta.producto', 'pagos']);
        });

        $total = (float) $venta->total;
        $recibido = $datos['metodoPago'] === 'efectivo' ? (float) $datos['importeRecibido'] : $total;
        $this->ventaCompletada = [
            'folio' => $venta->folio,
            'total' => number_format($total, 2),
            'cambio' => number_format(max(0, $recibido - $total), 2),
        ];
        $this->reset('lineas', 'importeRecibido', 'referenciaPago');
        $this->lineas = [['producto_id' => '', 'cantidad' => '1', 'lote_id' => '', 'unidad_inventario_id' => '']];
        $this->resetPage();
        $this->dispatch('barcode-ready');
    }

    /** @param array<int, array<string, mixed>> $lineas */
    private function crearBorrador(array $lineas, int $tenantId): Venta
    {
        return DB::transaction(function () use ($lineas, $tenantId): Venta {
            $turno = TurnoCaja::query()->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)
                ->where('usuario_id', auth()->id())->where('estado', 'abierta')->lockForUpdate()->firstOrFail();
            if ($turno->pausada_at !== null) {
                throw ValidationException::withMessages(['caja' => 'Reanuda la caja antes de registrar una venta.']);
            }
            $venta = Venta::query()->create([
                'tenant_id' => $tenantId,
                'establecimiento_id' => $this->establecimiento,
                'almacen_id' => $this->almacen,
                'turno_caja_id' => $turno->getKey(),
                'usuario_id' => (int) auth()->id(),
                'folio' => 'V-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'estado' => 'borrador',
                'subtotal' => 0,
                'impuestos' => 0,
                'descuento' => 0,
                'total' => 0,
            ]);

            $subtotal = 0;
            foreach ($lineas as $indice => $linea) {
                $producto = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
                    ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
                    ->findOrFail($linea['producto_id']);
                $cantidad = (float) $linea['cantidad'];

                if (floor($cantidad) !== $cantidad) {
                    throw ValidationException::withMessages([
                        "lineas.{$indice}.cantidad" => "La cantidad de {$producto->nombre} debe ser un número entero.",
                    ]);
                }

                $loteId = filled($linea['lote_id'] ?? null) ? (int) $linea['lote_id'] : null;
                $unidadId = filled($linea['unidad_inventario_id'] ?? null) ? (int) $linea['unidad_inventario_id'] : null;

                if ($loteId !== null && ! Lote::query()->where('tenant_id', $tenantId)->where('producto_id', $producto->getKey())->whereKey($loteId)->exists()) {
                    throw ValidationException::withMessages(["lineas.{$indice}.lote_id" => 'El lote seleccionado no existe o no pertenece a este producto.']);
                }
                if ($producto->requiere_serie && $unidadId === null) {
                    throw ValidationException::withMessages(['lineas' => 'Selecciona la unidad serializada de cada producto que lo requiera.']);
                }
                if ($unidadId !== null) {
                    $unidad = UnidadInventario::query()->where('tenant_id', $tenantId)->where('producto_id', $producto->getKey())->where('estado', 'disponible')->findOrFail($unidadId);
                    if ((int) $unidad->ubicacion?->almacen_id !== $this->almacen || $cantidad !== 1.0) {
                        throw ValidationException::withMessages(['lineas' => 'La unidad debe estar disponible en este almacén y su cantidad debe ser uno.']);
                    }
                }

                $precio = (float) $producto->precio_venta;
                $importe = round($precio * $cantidad, 2);
                DetalleVenta::query()->create([
                    'tenant_id' => $tenantId,
                    'venta_id' => $venta->getKey(),
                    'producto_id' => $producto->getKey(),
                    'unidad_inventario_id' => $unidadId,
                    'lote_id' => $loteId,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'costo_unitario' => $producto->costo_unitario,
                    'descuento' => 0,
                    'impuesto' => 0,
                    'total' => $importe,
                ]);
                $subtotal += $importe;
            }

            $venta->update(['subtotal' => $subtotal, 'total' => $subtotal]);

            return $venta;
        });
    }

    public function confirmar(int $ventaId, VentaService $service): void
    {
        $this->autorizarGestionVentas();
        $venta = Venta::query()->where('tenant_id', auth()->user()->tenant_id)->where('establecimiento_id', $this->establecimiento)->where('almacen_id', $this->almacen)
            ->whereHas('turnoCaja', fn ($query) => $query->where('estado', 'abierta'))->findOrFail($ventaId);
        $service->confirmar($venta);
        $this->dispatch('barcode-ready');
        Flux::toast(variant: 'success', text: 'Venta confirmada y existencias actualizadas.');
    }

    public function registrarPago(PagoVentaService $service): void
    {
        $this->autorizarGestionVentas();
        $datos = $this->validate([
            'ventaPagoId' => ['required', 'integer', 'min:1'],
            'montoPago' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'metodoPago' => ['required', 'in:efectivo,tarjeta,transferencia,otro'],
            'referenciaPago' => ['nullable', 'string', 'max:255'],
        ]);
        Venta::query()->where('tenant_id', auth()->user()->tenant_id)
            ->where('establecimiento_id', $this->establecimiento)->where('almacen_id', $this->almacen)
            ->whereHas('turnoCaja', fn ($query) => $query->where('estado', 'abierta'))
            ->findOrFail($datos['ventaPagoId']);
        $service->registrar($datos['ventaPagoId'], $datos['montoPago'], $datos['metodoPago'], $datos['referenciaPago'] ?: null);
        $this->reset('ventaPagoId', 'montoPago', 'referenciaPago');
        $this->dispatch('barcode-ready');
        Flux::toast(variant: 'success', text: 'Pago registrado.');
    }

    private function esEncargadoVentas(): bool
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;

        return ! $user->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $tenantId)->exists()
            && $user->roles()->where('roles.slug', 'ventas')->wherePivot('tenant_id', $tenantId)->exists();
    }

    private function autorizarGestionVentas(): void
    {
        $this->autorizarVentas();
        Gate::authorize('manageInWarehouse', [Venta::class, $this->almacenActual()]);
    }

    private function autorizarVentas(bool $permitirPausa = false): void
    {
        Gate::authorize('operateInWarehouse', [Venta::class, $this->almacenActual()]);
        if (! $permitirPausa && $this->turnoCajaActual()?->pausada_at !== null) {
            throw ValidationException::withMessages(['caja' => 'Reanuda la caja antes de continuar.']);
        }
    }

    private function almacenActual(): Almacen
    {
        return Almacen::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('establecimiento_id', $this->establecimiento)
            ->where('activo', true)
            ->whereHas('establecimiento', fn ($query) => $query->where('activo', true))
            ->findOrFail($this->almacen);
    }

    public function render()
    {
        $this->autorizarVentas(true);
        $tenantId = (int) auth()->user()->tenant_id;
        $turnoCaja = $this->turnoCajaActual();
        if ($turnoCaja?->pausada_at !== null) {
            $this->limpiarPantallaPausada();

            return view('livewire.ventas.caja-pausada')->layout('layouts.app');
        }
        $ventas = Venta::query()->where('tenant_id', $tenantId)
            ->where('establecimiento_id', $this->establecimiento)->where('almacen_id', $this->almacen)
            ->where('turno_caja_id', $turnoCaja?->getKey() ?? 0)
            ->with(['detallesVenta.producto', 'pagos', 'usuario:id,name'])->latest('id')->paginate(20);
        $productosEnCarrito = collect($this->lineas)->pluck('producto_id')->filter()->map(fn ($id) => (int) $id)->all();
        $esVendedor = auth()->user()->roles()->where('roles.slug', 'ventas')->wherePivot('tenant_id', $tenantId)->exists();
        $productos = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
            ->withSum(['existencias as stock_disponible' => fn ($query) => $query
                ->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')
            ->when($esVendedor, fn ($query) => $query->whereHas('existencias', fn ($existencias) => $existencias
                ->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->where('cantidad', '>', 0)))
            ->when(filled($this->codigoEscaneado), function ($query): void {
                $termino = trim($this->codigoEscaneado);
                $query->where(function ($builder) use ($termino): void {
                    $builder->where('nombre', 'ilike', "%{$termino}%")
                        ->orWhere('sku', 'ilike', "%{$termino}%");
                });
            })
            ->orderBy('nombre')->limit(60)->get(['id', 'sku', 'nombre', 'unidad_medida', 'especificacion_medida', 'unidad_empaque', 'cantidad_por_empaque', 'precio_venta', 'requiere_serie']);
        if ($productosEnCarrito !== []) {
            $productos = $productos->merge(Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
                ->whereIn('id', $productosEnCarrito)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
                ->withSum(['existencias as stock_disponible' => fn ($query) => $query
                    ->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')
                ->get(['id', 'sku', 'nombre', 'unidad_medida', 'especificacion_medida', 'unidad_empaque', 'cantidad_por_empaque', 'precio_venta', 'requiere_serie']))
                ->unique('id')->values();
        }
        $unidadesPorProducto = $productosEnCarrito === []
            ? collect()
            : UnidadInventario::query()->where('tenant_id', $tenantId)->whereIn('producto_id', $productosEnCarrito)
                ->where('estado', 'disponible')
                ->whereHas('ubicacion', fn ($query) => $query->where('almacen_id', $this->almacen))
                ->orderBy('numero_serie')->get(['id', 'producto_id', 'numero_serie', 'codigo_activo'])
                ->groupBy('producto_id');

        $puedeGestionarVentas = $this->esAdministradorOGerente();
        $cortesPendientes = $puedeGestionarVentas
            ? SolicitudCierreCaja::query()->where('tenant_id', $tenantId)->where('estado', 'pendiente')
                ->whereHas('turno', fn ($query) => $query->where('almacen_id', $this->almacen)->where('establecimiento_id', $this->establecimiento))
                ->with(['turno.usuario:id,name'])->oldest('solicitada_at')->get()->filter(fn ($solicitud) => app(CorteCajaService::class)->puedeRevisar(auth()->user(), $solicitud->turno))
            : collect();
        $corteTurnoActual = $turnoCaja?->solicitudesCierre()->latest('id')->first();
        $ventasConfirmadasTurno = $turnoCaja ? Venta::query()->where('tenant_id', $tenantId)->where('turno_caja_id', $turnoCaja->getKey())->where('estado', 'confirmada') : null;
        $ventasCanceladasTurno = $turnoCaja ? Venta::query()->where('tenant_id', $tenantId)->where('turno_caja_id', $turnoCaja->getKey())->where('estado', 'cancelada') : null;
        $pagosPorMetodoTurno = $turnoCaja ? Pago::query()->where('tenant_id', $tenantId)->where('estado', 'pagado')
            ->whereHas('venta', fn ($query) => $query->where('turno_caja_id', $turnoCaja->getKey()))
            ->selectRaw('metodo, SUM(monto) AS total')->groupBy('metodo')->pluck('total', 'metodo') : collect();
        $totalEsperadoTurno = $turnoCaja ? round((float) $turnoCaja->fondo_inicial + (float) $pagosPorMetodoTurno->sum(), 2) : 0.0;

        return view('livewire.ventas.index', compact(
            'ventas', 'productos', 'unidadesPorProducto', 'turnoCaja', 'puedeGestionarVentas', 'cortesPendientes',
            'corteTurnoActual', 'ventasConfirmadasTurno', 'ventasCanceladasTurno', 'pagosPorMetodoTurno', 'totalEsperadoTurno',
        ))->layout('layouts.app');
    }
}
