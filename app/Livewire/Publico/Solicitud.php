<?php

namespace App\Livewire\Publico;

use App\Models\SolicitudInventario;
use App\Models\PlanSuscripcion;
use App\Models\TipoInventario;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Solicitar MULTIVERSE')]
class Solicitud extends Component
{
    public string $negocio = '';
    public string $responsable = '';
    public string $email = '';
    public string $telefono = '';
    public ?int $planSuscripcionId = null;
    public string $descripcion = '';
    public string $comentarios = '';
    public bool $privacidad = false;
    public ?string $folio = null;

    public function mount(): void
    {
        $planId = request()->integer('plan_id');
        $plan = $planId > 0
            ? PlanSuscripcion::query()->where('activo', true)->find($planId)
            : null;

        if ($plan === null && in_array(request()->query('plan'), ['Mensual', 'Trimestral', 'Anual'], true)) {
            $periodicidad = mb_strtolower((string) request()->query('plan'));
            $plan = PlanSuscripcion::query()
                ->where('activo', true)
                ->whereRaw('lower(periodicidad) = ?', [$periodicidad])
                ->orderBy('precio')
                ->first();
        }

        $this->planSuscripcionId = $plan?->getKey();
    }

    public function enviar(): void
    {
        $datos = $this->validate([
            'negocio' => ['required', 'string', 'min:2', 'max:120'],
            'responsable' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'telefono' => ['required', 'regex:/^[0-9 +()\-]{8,20}$/'],
            'planSuscripcionId' => ['required', 'integer', 'exists:planes_suscripcion,id'],
            'descripcion' => ['required', 'string', 'min:10', 'max:1000'],
            'comentarios' => ['nullable', 'string', 'max:1000'],
            'privacidad' => ['accepted'],
        ], [
            'telefono.regex' => 'Ingresa un teléfono válido.',
            'privacidad.accepted' => 'Debes aceptar el aviso para enviar la solicitud.',
        ]);

        $plan = PlanSuscripcion::query()
            ->where('activo', true)
            ->find($datos['planSuscripcionId']);

        if ($plan === null) {
            $this->addError('planSuscripcionId', 'El plan elegido ya no está disponible. Selecciona otro plan activo.');

            return;
        }

        $tipo = TipoInventario::firstOrCreate(
            ['nombre' => 'Ferretería'],
            ['descripcion' => 'Operación ferretera con inventario multisucursal.'],
        );

        $solicitud = SolicitudInventario::create([
            'tipo_inventario_id' => $tipo->id,
            'plan_suscripcion_id' => $plan->getKey(),
            'nombre_negocio' => $datos['negocio'],
            'email_contacto' => $datos['email'],
            'estado' => 'pendiente',
            'observaciones' => implode("\n", array_filter([
                'Responsable: '.$datos['responsable'],
                'Teléfono: '.$datos['telefono'],
                'Plan solicitado: '.$plan->nombre.' ('.$plan->periodicidad.')',
                'Descripción: '.$datos['descripcion'],
                filled($datos['comentarios']) ? 'Comentarios: '.$datos['comentarios'] : null,
                'Aviso de privacidad aceptado: '.now()->toDateTimeString(),
            ])),
        ]);

        $this->folio = 'SOL-'.now()->format('Y').'-'.str_pad((string) $solicitud->id, 5, '0', STR_PAD_LEFT);
    }

    public function render()
    {
        return view('livewire.publico.solicitud', [
            'planes' => PlanSuscripcion::query()->where('activo', true)->orderBy('precio')->get(),
            'planSeleccionado' => $this->planSuscripcionId
                ? PlanSuscripcion::query()->where('activo', true)->find($this->planSuscripcionId)
                : null,
        ])->layout('layouts.public.site');
    }
}
