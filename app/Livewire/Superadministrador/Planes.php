<?php

namespace App\Livewire\Superadministrador;

use App\Models\PlanSuscripcion;
use App\Services\AuditoriaService;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Planes | MULTIVERSE')]
class Planes extends Component
{
    public bool $mostrarFormulario = false;

    public string $pestanaFormulario = 'plan';

    public ?int $planEditando = null;
    public string $nombre = '';
    public string $precio = '';
    public string $periodicidad = 'mensual';
    public string $limiteUsuarios = '';
    public string $limiteSucursales = '';
    public string $limiteProductos = '';

    public function guardar(AuditoriaService $auditoria): void
    {
        abort_if($this->planEditando === null, 403);
        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:255', Rule::unique('planes_suscripcion', 'nombre')->ignore($this->planEditando)],
            'precio' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'periodicidad' => ['required', Rule::in(['mensual', 'trimestral', 'anual'])],
            'limiteUsuarios' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limiteSucursales' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limiteProductos' => ['nullable', 'integer', 'min:1', 'max:10000000'],
        ]);

        $attributes = [
            'nombre' => $datos['nombre'],
            'precio' => $datos['precio'],
            'moneda' => 'MXN',
            'periodicidad' => PlanSuscripcion::query()->findOrFail($this->planEditando)->periodicidad,
            'limite_usuarios' => $datos['limiteUsuarios'] ?: null,
            'limite_sucursales' => $datos['limiteSucursales'] ?: null,
            'limite_productos' => $datos['limiteProductos'] ?: null,
        ];

        if ($this->planEditando) {
            $plan = PlanSuscripcion::query()->findOrFail($this->planEditando);
            $antes = $plan->only(['nombre', 'precio', 'periodicidad', 'limite_usuarios', 'limite_sucursales', 'limite_productos', 'activo']);
            $resultadoAvisos = null;
            if (bccomp((string) $plan->precio, (string) $attributes['precio'], 2) !== 0) {
                $cambios = app(\App\Services\PlanPrecioCambioService::class);
                $cambio = $cambios->iniciar($plan, (string) $attributes['precio']);
                $resultadoAvisos = $cambios->procesar($cambio);
                $plan->refresh();
            }
            if ($plan->nombre !== $attributes['nombre']) {
                [$unit, $count] = match ($plan->periodicidad) {
                    'mensual' => ['MONTH', 1], 'trimestral' => ['MONTH', 3], 'anual' => ['YEAR', 1],
                };
                foreach (['sandbox', 'live'] as $modo) {
                    $field = 'paypal_'.$modo.'_fingerprint';
                    $remoteField = 'paypal_'.$modo.'_plan_id';
                    $fingerprint = fn ($nombre) => hash('sha256', implode('|', [$plan->getKey(), $nombre, number_format((float) $plan->precio, 2, '.', ''), mb_strtoupper($plan->moneda ?: 'MXN'), $unit, $count]));
                    if ($plan->{$remoteField} && $plan->{$field} && hash_equals($plan->{$field}, $fingerprint($plan->nombre))) {
                        $attributes[$field] = $fingerprint($attributes['nombre']);
                    }
                }
            }
            $plan->update($attributes);
            $auditoria->registrar((int) auth()->id(), 'plan_actualizado', 'PlanSuscripcion', $plan->id, null, $antes, $attributes);
        } else {
            $plan = PlanSuscripcion::query()->create($attributes + ['activo' => true]);
            $auditoria->registrar((int) auth()->id(), 'plan_creado', 'PlanSuscripcion', $plan->id, null, null, $attributes);
        }

        $this->cancelarEdicion();
        Flux::toast(variant: ($resultadoAvisos['fallidos'] ?? 0) > 0 ? 'warning' : 'success', text: ($resultadoAvisos['fallidos'] ?? 0) > 0 ? 'Precio actualizado; hay avisos pendientes de envío.' : 'Plan guardado.');
    }

    public function editar(int $planId): void
    {
        $plan = PlanSuscripcion::query()->findOrFail($planId);
        $this->planEditando = $plan->id;
        $this->nombre = $plan->nombre;
        $this->precio = (string) $plan->precio;
        $this->periodicidad = $plan->periodicidad;
        $this->limiteUsuarios = (string) ($plan->limite_usuarios ?? '');
        $this->limiteSucursales = (string) ($plan->limite_sucursales ?? '');
        $this->limiteProductos = (string) ($plan->limite_productos ?? '');
        $this->pestanaFormulario = 'plan';
        $this->mostrarFormulario = true;
        $this->resetValidation();
    }

    public function cancelarEdicion(): void
    {
        $this->reset('planEditando', 'nombre', 'precio', 'limiteUsuarios', 'limiteSucursales', 'limiteProductos');
        $this->periodicidad = 'mensual';
        $this->pestanaFormulario = 'plan';
        $this->mostrarFormulario = false;
        $this->resetValidation();
    }

    public function reintentarCambio(int $cambioId): void
    {
        $cambio = \App\Models\PlanCambioPrecio::query()->whereIn('estado', ['pendiente', 'fallido'])->findOrFail($cambioId);
        $resultado = app(\App\Services\PlanPrecioCambioService::class)->procesar($cambio);
        Flux::toast(variant: $resultado['fallidos'] ? 'warning' : 'success', text: $resultado['fallidos'] ? 'Precio actualizado; hay avisos pendientes.' : 'Precio actualizado y avisos enviados.');
    }

    public function reintentarAvisos(int $cambioId): void
    {
        $cambio = \App\Models\PlanCambioPrecio::query()->where('estado', 'confirmado')->findOrFail($cambioId);
        $resultado = app(\App\Services\PlanCambioAvisosService::class)->enviarPendientes($cambio);
        Flux::toast(variant: $resultado['fallidos'] ? 'warning' : 'success', text: $resultado['fallidos'] ? 'Algunos avisos siguen pendientes. Revisa el correo saliente.' : 'Los avisos pendientes fueron enviados.');
    }

    public function render()
    {
        return view('livewire.superadministrador.planes', [
            'planes' => PlanSuscripcion::query()->withCount('suscripciones')->orderBy('precio')->get(),
            'cambiosPendientes' => \App\Models\PlanCambioPrecio::query()->whereIn('estado', ['pendiente', 'fallido'])->latest()->get(),
            'cambiosEnProceso' => \App\Models\PlanCambioPrecio::query()->where('estado', 'procesando')->count(),
            'avisosPendientes' => \App\Models\PlanCambioPrecio::query()->where('estado', 'confirmado')->whereHas('avisos', fn ($q) => $q->whereIn('estado', ['pendiente', 'fallido']))->withCount(['avisos as pendientes_count' => fn ($q) => $q->whereIn('estado', ['pendiente', 'fallido'])])->latest()->get(),
        ])->layout('layouts.superadministrador');
    }
}
