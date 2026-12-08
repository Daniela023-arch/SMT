<?php

namespace App\Livewire\Establecimientos;

use App\Models\Establecimiento;
use App\Services\EstablecimientoService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Establecimientos | MULTIVERSE')]
class Index extends Component
{
    public string $codigo = '';

    public string $nombre = '';

    public string $tipo = 'sucursal';

    public string $direccion = '';

    public int $establecimientoSeleccionado = 0;

    public string $codigoAlmacen = '';

    public string $nombreAlmacen = '';

    public int $usuarioId = 0;

    public function mount(): void
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $sales = $user->roles()->where('roles.slug', 'ventas')->wherePivot('tenant_id', $tenantId)->exists();
        if ($sales && ! $user->puede_ver_punto_venta) {
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }
        if ($sales) {
            $point = DB::table('usuario_almacen')->join('almacenes', 'almacenes.id', '=', 'usuario_almacen.almacen_id')
                ->join('establecimientos', 'establecimientos.id', '=', 'almacenes.establecimiento_id')
                ->where('usuario_almacen.tenant_id', $tenantId)->where('usuario_almacen.usuario_id', $user->getKey())
                ->where('almacenes.tenant_id', $tenantId)->where('almacenes.activo', true)->where('establecimientos.activo', true)
                ->first(['almacenes.id', 'almacenes.establecimiento_id']);
            if ($point === null) {
                $this->redirectRoute('dashboard', navigate: true);

                return;
            }
            $this->redirectRoute('ventas.index', ['establecimiento' => $point->establecimiento_id, 'almacen' => $point->id], navigate: true);
        }
    }

    public function crear(EstablecimientoService $service): void
    {
        $this->autorizarAdmin();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'codigo' => ['required', 'string', 'max:40', Rule::unique('establecimientos', 'codigo')->where('tenant_id', $tenantId)],
            'nombre' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(['sucursal', 'centro_distribucion'])],
            'direccion' => ['nullable', 'string', 'max:2000'],
        ]);

        $datos['tipo'] = 'sucursal';
        $establecimiento = $service->crearConAlmacenPrincipal($tenantId, $datos);
        $this->establecimientoSeleccionado = (int) $establecimiento->getKey();
        $this->reset('codigo', 'nombre', 'direccion');
        Flux::toast(variant: 'success', text: $establecimiento->tipo === 'sucursal' ? 'Sucursal creada con su almacén principal.' : 'Centro de distribución creado.');
    }

    public function crearAlmacen(EstablecimientoService $service): void
    {
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'establecimientoSeleccionado' => ['required', 'integer', Rule::exists('establecimientos', 'id')->where('tenant_id', $tenantId)->where('activo', true)],
            'codigoAlmacen' => ['required', 'string', 'max:40', Rule::unique('almacenes', 'codigo')->where('establecimiento_id', $this->establecimientoSeleccionado)],
            'nombreAlmacen' => ['required', 'string', 'max:255'],
        ]);

        $this->autorizarAdminOGerenteEnSucursal((int) $datos['establecimientoSeleccionado']);

        $service->crearAlmacen($tenantId, $datos['establecimientoSeleccionado'], $datos['codigoAlmacen'], $datos['nombreAlmacen']);
        $this->reset('codigoAlmacen', 'nombreAlmacen');
        Flux::toast(variant: 'success', text: 'Almacén creado con ubicación principal.');
    }

    public function asignarUsuario(EstablecimientoService $service): void
    {
        $this->autorizarAdmin();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'establecimientoSeleccionado' => ['required', 'integer', Rule::exists('establecimientos', 'id')->where('tenant_id', $tenantId)->where('activo', true)],
            'usuarioId' => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)->where('activo', true)],
        ]);

        $service->asignarUsuario(
            (int) auth()->user()->tenant_id,
            $datos['usuarioId'],
            $datos['establecimientoSeleccionado'],
            (int) auth()->id(),
        );

        $this->reset('usuarioId');
        Flux::toast(variant: 'success', text: 'Usuario asignado al establecimiento.');
    }

    private function autorizarAdmin(): void
    {
        abort_unless(auth()->user()->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', auth()->user()->tenant_id)->exists(), 403);
    }

    private function autorizarAdminOGerenteEnSucursal(int $establecimientoId): void
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $admin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        $gerente = $user->roles()->where('roles.slug', 'gerente')->wherePivot('tenant_id', $tenantId)->exists();
        $assigned = DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)
            ->where('usuario_id', $user->getKey())->where('establecimiento_id', $establecimientoId)->exists();
        abort_unless($admin || ($gerente && $user->puede_ver_almacen && $assigned), 403);
    }

    public function render()
    {
        $tenantId = (int) auth()->user()->tenant_id;
        $user = auth()->user();
        $isAdmin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        $isManager = $user->roles()->where('roles.slug', 'gerente')->wherePivot('tenant_id', $tenantId)->exists();
        $isWarehouseOperator = $user->roles()->where('roles.slug', 'almacen')->wherePivot('tenant_id', $tenantId)->exists();
        $puedeVerAlmacen = $isAdmin || (bool) $user->puede_ver_almacen;
        $puedeVerPuntoVenta = $isAdmin || (bool) $user->puede_ver_punto_venta;
        $query = Establecimiento::query()->where('tenant_id', $tenantId)
            ->with(['almacenes' => function ($warehouses) use ($user, $tenantId, $isWarehouseOperator, $isAdmin): void {
                $warehouses->with('ubicaciones');
                if ($isWarehouseOperator && ! $isAdmin) {
                    $warehouses->whereHas('usuarios', fn ($users) => $users->where('users.id', $user->getKey())->where('usuario_almacen.tenant_id', $tenantId));
                }
            }])->orderBy('nombre');
        if (! $isAdmin) {
            $query->whereHas('usuarios', fn ($users) => $users->where('users.id', $user->getKey())->where('usuario_establecimiento.tenant_id', $tenantId));
        }

        return view('livewire.establecimientos.index', [
            'establecimientos' => $query->get(),
            'puedeVerAlmacen' => $puedeVerAlmacen,
            'puedeVerPuntoVenta' => $puedeVerPuntoVenta,
        ])->layout('layouts.app');
    }
}
