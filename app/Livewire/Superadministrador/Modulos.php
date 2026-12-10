<?php

namespace App\Livewire\Superadministrador;

use App\Models\Modulo;
use App\Models\ModuloTenant;
use App\Models\Tenant;
use App\Models\TipoInventario;
use App\Services\AuditoriaService;
use App\Services\ModuloTenantService;
use App\Services\TenantDatabaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Módulos | MULTIVERSE')]
class Modulos extends Component
{
    public ?int $tenantId = null;
    public string $tipoInventarioId = '';
    public string $nombreModulo = '';
    public string $claveModulo = '';
    private const CLAVES = ['sucursales', 'stock', 'ventas', 'usuarios', 'cortes', 'inventario_productos', 'inventario_categorias', 'inventario_existencias', 'inventario_estado', 'inventario_ubicaciones'];

    public function mount(): void
    {
        foreach (['usuarios' => 'Personal', 'cortes' => 'Cortes de caja', 'inventario_productos' => 'Productos de inventario', 'inventario_categorias' => 'Categorías de inventario', 'inventario_existencias' => 'Existencias y stock', 'inventario_estado' => 'Estado de inventario', 'inventario_ubicaciones' => 'Ubicaciones de inventario'] as $clave => $nombre) {
            Modulo::query()->firstOrCreate(['clave' => $clave], ['nombre' => $nombre, 'activo' => true]);
        }
        $this->tenantId = Tenant::query()->where('estado', 'activo')->orderBy('nombre')->value('id');
    }

    public function updatedTipoInventarioId(): void
    {
        $this->tenantId = null;
    }

    public function crearModulo(AuditoriaService $auditoria): void
    {
        $datos = $this->validate([
            'nombreModulo' => ['required', 'string', 'min:2', 'max:100'],
            'claveModulo' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
        ]);
        $clave = 'personalizado_'.$datos['claveModulo'];
        if (Modulo::query()->where('clave', $clave)->exists()) {
            $this->addError('claveModulo', 'Ya existe un módulo con esta clave.');
            return;
        }
        $modulo = Modulo::query()->create(['nombre' => trim($datos['nombreModulo']), 'clave' => $clave, 'activo' => true]);
        $auditoria->registrar((int) auth()->id(), 'modulo_global_creado', 'Modulo', $modulo->id, null, null, ['clave' => $clave, 'nombre' => $modulo->nombre]);
        $this->reset('nombreModulo', 'claveModulo');
        Flux::toast(variant: 'success', text: 'Módulo registrado en el catálogo.');
    }

    public function cambiarTenant(int $moduloId, bool $habilitado, ModuloTenantService $service, AuditoriaService $auditoria): void
    {
        $tenantId = (int) $this->validate(['tenantId' => ['required', 'integer', 'exists:tenants,id']])['tenantId'];
        $modulo = Modulo::query()->whereIn('clave', self::CLAVES)->where('activo', true)->findOrFail($moduloId);
        $habilitadoEnEmpresa = fn (string $clave) => ModuloTenant::query()->where('tenant_id', $tenantId)->where('habilitado', true)->whereHas('modulo', fn ($q) => $q->where('clave', $clave)->where('activo', true))->exists();
        if ($habilitado && in_array($modulo->clave, ['stock', 'ventas'], true) && ! $habilitadoEnEmpresa('sucursales')) {
            $this->addError('modulos', 'Activa Sucursales antes de habilitar Inventario o Punto de venta.');
            return;
        }
        if (! $habilitado && $modulo->clave === 'sucursales' && ($habilitadoEnEmpresa('stock') || $habilitadoEnEmpresa('ventas'))) {
            $this->addError('modulos', 'Desactiva Inventario y Punto de venta antes de quitar Sucursales.');
            return;
        }
        $this->resetValidation('modulos');
        $antes = ModuloTenant::query()->where('tenant_id', $tenantId)->where('modulo_id', $moduloId)->value('habilitado');
        $service->habilitar($tenantId, $modulo->clave, $habilitado);
        $auditoria->registrar((int) auth()->id(), 'modulo_tenant_actualizado', 'ModuloTenant', $moduloId, $tenantId, ['habilitado' => $antes], ['habilitado' => $habilitado]);
        Flux::toast(variant: 'success', text: $habilitado ? 'Módulo autorizado para la empresa.' : 'Autorización retirada.');
    }

    public function render()
    {
        $modulos = Modulo::query()->whereIn('clave', self::CLAVES)
            ->withCount(['tenants as tenants_count' => fn ($query) => $query->where('modulos_tenant.habilitado', true)])
            ->orderBy('nombre')
            ->get();
        $tenants = Tenant::query()->where('estado', 'activo')->when($this->tipoInventarioId !== '', fn ($query) => $query->where('tipo_inventario_id', (int) $this->tipoInventarioId))->orderBy('nombre')->get(['id', 'nombre']);
        $autorizados = $this->tenantId
            ? ModuloTenant::query()->where('tenant_id', $this->tenantId)->where('habilitado', true)->pluck('modulo_id')->map(fn ($id) => (int) $id)->all()
            : [];
        if ($this->tenantId) {
            foreach ($modulos->whereIn('clave', ['inventario_productos', 'inventario_categorias', 'inventario_existencias', 'inventario_estado', 'usuarios', 'cortes']) as $opcion) {
                $configurada = ModuloTenant::query()->where('tenant_id', $this->tenantId)->where('modulo_id', $opcion->id)->exists();
                if (! $configurada) {
                    $autorizados[] = (int) $opcion->id;
                }
            }
        }
        $opcionesConfiguradas = $this->tenantId
            ? ModuloTenant::query()->where('tenant_id', $this->tenantId)->pluck('modulo_id')->map(fn ($id) => (int) $id)->all()
            : [];
        $ubicacionesDesconocidas = false;
        $opcionUbicaciones = $modulos->firstWhere('clave', 'inventario_ubicaciones');
        if ($this->tenantId && $opcionUbicaciones && ! in_array((int) $opcionUbicaciones->id, $opcionesConfiguradas, true)) {
            try {
                $tenant = Tenant::on('central')->findOrFail($this->tenantId);
                $leerPreferencia = static function ($conexion) use ($tenant): bool {
                    $json = $conexion->table('configuraciones_tenant')->where('tenant_id', $tenant->id)->value('preferencias');
                    $preferencias = is_string($json) ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : $json;
                    return (bool) data_get($preferencias, 'inventario.usar_ubicaciones', true);
                };
                $activa = $tenant->provisioning_status === 'legacy_shared'
                    ? $leerPreferencia(DB::connection('central'))
                    : app(TenantDatabaseService::class)->withTenantConnection($tenant, $leerPreferencia);
                if ($activa) {
                    $autorizados[] = (int) $opcionUbicaciones->id;
                }
            } catch (\Throwable $exception) {
                $ubicacionesDesconocidas = true;
                Log::warning('No fue posible consultar la preferencia de ubicaciones.', ['tenant_id' => $this->tenantId, 'exception_class' => $exception::class]);
            }
        }
        $autorizados = array_values(array_intersect($autorizados, $modulos->where('activo', true)->pluck('id')->map(fn ($id) => (int) $id)->all()));
        $tenantSeleccionado = $tenants->firstWhere('id', $this->tenantId);

        return view('livewire.superadministrador.modulos', [
            'modulos' => $modulos,
            'tenants' => $tenants,
            'tiposInventario' => TipoInventario::query()->orderBy('nombre')->get(['id', 'nombre']),
            'modulosPersonalizados' => Modulo::query()->where('clave', 'like', 'personalizado_%')->orderBy('nombre')->get(['id', 'nombre', 'clave']),
            'autorizados' => $autorizados,
            'ubicacionesDesconocidas' => $ubicacionesDesconocidas,
            'tenantSeleccionado' => $tenantSeleccionado,
            'modulosActivos' => $modulos->where('activo', true)->count(),
            'modulosInactivos' => $modulos->where('activo', false)->count(),
            'autorizacionesTotales' => $modulos->sum('tenants_count'),
        ])->layout('layouts.superadministrador');
    }
}
