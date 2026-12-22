<?php

namespace App\Livewire\Superadministrador;

use App\Models\PagoSuscripcion;
use App\Models\PlanSuscripcion;
use App\Models\SuscripcionTenant;
use App\Models\SolicitudCancelacionSuscripcion;
use App\Models\Tenant;
use App\Services\AuditoriaService;
use Flux\Flux;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Suscripciones y pagos | MULTIVERSE')]
class Suscripciones extends Component
{
    use WithPagination;

    public string $buscar = '';
    public string $estadoFiltro = 'todos';
    public int $suscripcionId = 0;
    public int $nuevoPlanId = 0;
    public string $nuevoEstado = '';
    public string $finAt = '';
    public int $tenantNuevoId = 0;
    public int $planNuevoId = 0;
    public bool $mostrarCrear = false;
    public bool $mostrarDetalle = false;

    public function mount(): void
    {
        $this->planNuevoId = (int) (PlanSuscripcion::query()->where('activo', true)->orderBy('precio')->value('id') ?? 0);
        $this->tenantNuevoId = (int) (Tenant::query()->where('estado', 'activo')->orderBy('nombre')->value('id') ?? 0);
    }

    public function abrirCrear(): void
    {
        $this->resetValidation();
        $this->mostrarCrear = true;
    }

    public function cerrarCrear(): void
    {
        $this->mostrarCrear = false;
        $this->resetValidation();
    }

    public function cerrarDetalle(): void
    {
        $this->mostrarDetalle = false;
        $this->resetValidation();
    }

    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    public function updatedEstadoFiltro(): void
    {
        $this->resetPage();
    }

    public function seleccionar(int $id): void
    {
        $suscripcion = SuscripcionTenant::query()->findOrFail($id);
        $this->suscripcionId = $id;
        $this->nuevoPlanId = (int) $suscripcion->plan_id;
        $this->nuevoEstado = $suscripcion->estado;
        $this->finAt = $suscripcion->fin_at?->format('Y-m-d') ?? '';
        $this->resetValidation();
        $this->mostrarDetalle = true;
    }

    public function guardarCambios(AuditoriaService $auditoria): void
    {
        $datos = $this->validate([
            'suscripcionId' => ['required', 'integer', 'exists:suscripciones_tenant,id'],
            'nuevoPlanId' => ['required', 'integer', 'exists:planes_suscripcion,id'],
            'nuevoEstado' => ['required', Rule::in(['activa', 'prueba', 'suspendida', 'cancelada', 'vencida'])],
            'finAt' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $subscription = SuscripcionTenant::query()->findOrFail($datos['suscripcionId']);
        $antes = $subscription->only(['plan_id', 'estado', 'fin_at']);
        $subscription->update([
            'plan_id' => $datos['nuevoPlanId'],
            'estado' => $datos['nuevoEstado'],
            'fin_at' => $datos['finAt'] ? Carbon::parse($datos['finAt'])->endOfDay() : null,
        ]);
        $auditoria->registrar((int) auth()->id(), 'suscripcion_actualizada', 'SuscripcionTenant', $subscription->id, (int) $subscription->tenant_id, $antes, $subscription->only(['plan_id', 'estado', 'fin_at']));
        Flux::toast(variant: 'success', text: 'Suscripción actualizada.');
    }

    public function atenderSolicitud(int $id): void
    {
        $usuario = auth()->user();
        abort_unless($usuario && $usuario->roles()->where('roles.slug', 'superadmin')->whereNull('roles.tenant_id')->wherePivot('tenant_id', null)->exists(), 403);
        $solicitud = SolicitudCancelacionSuscripcion::query()->where('estado', 'pendiente')->findOrFail($id);
        $solicitud->update(['estado' => 'atendida', 'atendida_por' => $usuario->getKey(), 'atendida_at' => now()]);
        Flux::toast(variant: 'success', text: 'Solicitud marcada como atendida. El estado de la suscripción no cambió.');
    }

    public function crearSuscripcion(AuditoriaService $auditoria): void
    {
        $datos = $this->validate([
            'tenantNuevoId' => ['required', 'integer', 'exists:tenants,id'],
            'planNuevoId' => ['required', 'integer', 'exists:planes_suscripcion,id'],
        ]);

        $tenant = Tenant::query()->where('estado', 'activo')->findOrFail($datos['tenantNuevoId']);
        $plan = PlanSuscripcion::query()->where('activo', true)->findOrFail($datos['planNuevoId']);
        $subscription = SuscripcionTenant::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'estado' => 'activa',
            'inicio_at' => now(),
            'fin_at' => $this->periodEnd($plan->periodicidad),
        ]);
        $auditoria->registrar((int) auth()->id(), 'suscripcion_creada', 'SuscripcionTenant', $subscription->id, $tenant->id, null, ['plan_id' => $plan->id]);
        $this->mostrarCrear = false;
        $this->resetValidation();
        Flux::toast(variant: 'success', text: 'Suscripción creada.');
    }

    private function periodEnd(string $periodicidad): Carbon
    {
        return match ($periodicidad) {
            'mensual' => now()->addMonth(),
            'trimestral' => now()->addMonths(3),
            'anual' => now()->addYear(),
            default => now()->addMonth(),
        };
    }

    public function render()
    {
        $suscripciones = SuscripcionTenant::query()
            ->with(['tenant:id,nombre,slug,estado', 'plan:id,nombre,precio,moneda,periodicidad', 'pagosSuscripcion'])
            ->when($this->estadoFiltro !== 'todos', fn ($query) => $query->where('estado', $this->estadoFiltro))
            ->when($this->buscar !== '', fn ($query) => $query->whereHas('tenant', fn ($tenant) => $tenant->where('nombre', 'like', '%'.$this->buscar.'%')))
            ->latest('inicio_at')
            ->paginate(12);

        return view('livewire.superadministrador.suscripciones', [
            'suscripciones' => $suscripciones,
            'solicitudesCancelacion' => SolicitudCancelacionSuscripcion::query()->where('estado', 'pendiente')->with(['tenant:id,nombre', 'suscripcion.plan:id,nombre'])->orderBy('solicitada_at')->get(),
            'resumen' => [
                'total' => SuscripcionTenant::query()->count(),
                'activas' => SuscripcionTenant::query()->where('estado', 'activa')->count(),
                'porVencer' => SuscripcionTenant::query()->where('estado', 'activa')->whereNotNull('fin_at')->whereBetween('fin_at', [now(), now()->addDays(30)])->count(),
                'pagos' => (float) PagoSuscripcion::query()->where('estado', 'pagado')->sum('monto'),
            ],
            'planes' => PlanSuscripcion::query()->orderBy('nombre')->get(),
            'planesActivos' => PlanSuscripcion::query()->where('activo', true)->orderBy('nombre')->get(),
            'tenantsActivos' => Tenant::query()->where('estado', 'activo')->orderBy('nombre')->get(['id', 'nombre']),
            'suscripcionActual' => $this->suscripcionId ? SuscripcionTenant::query()->with(['tenant', 'plan', 'pagosSuscripcion'])->find($this->suscripcionId) : null,
        ])->layout('layouts.superadministrador');
    }
}
