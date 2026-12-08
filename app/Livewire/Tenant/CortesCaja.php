<?php

namespace App\Livewire\Tenant;

use App\Models\SolicitudCierreCaja;
use App\Services\CorteCajaService;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class CortesCaja extends Component
{
    public array $totales = [];

    public function revisar(int $id, CorteCajaService $cortes, AuditoriaService $auditoria): void
    {
        $user = auth()->user();
        $solicitud = SolicitudCierreCaja::query()->where('tenant_id', $user->tenant_id)->with('turno')->findOrFail($id);
        abort_unless($solicitud->turno && $cortes->puedeRevisar($user, $solicitud->turno), 403);
        $datos = Validator::make(['total' => $this->totales[$id] ?? null], ['total' => ['required', 'numeric', 'gte:0', 'decimal:0,2']], [
            'total.required' => 'Ingresa el total contado.', 'total.numeric' => 'Ingresa un importe válido.',
        ])->validate();
        $resultado = $cortes->revisar($solicitud, (int) $user->id, (string) $datos['total']);
        $auditoria->registrar((int) $user->id, $resultado->estado === 'aprobada' ? 'corte_caja_aprobado' : 'corte_caja_rechazado', SolicitudCierreCaja::class, (int) $resultado->id, (int) $user->tenant_id, null, ['turno_caja_id' => $resultado->turno_caja_id, 'total_esperado' => $resultado->total_esperado, 'total_contado' => $resultado->total_contado, 'diferencia' => $resultado->diferencia], (int) $solicitud->turno->establecimiento_id);
        unset($this->totales[$id]);
        session()->flash('resultado_corte', $resultado->estado === 'aprobada' ? 'Corte aprobado y turno cerrado.' : 'El total no coincide; el turno volvió a quedar abierto.');
    }

    public function render(CorteCajaService $cortes)
    {
        $user = auth()->user();
        $solicitudes = SolicitudCierreCaja::query()->where('tenant_id', $user->tenant_id)->where('estado', 'pendiente')
            ->with(['turno.usuario:id,name', 'turno.almacen:id,nombre'])->oldest('solicitada_at')->get()
            ->filter(fn ($solicitud) => $solicitud->turno && $cortes->puedeRevisar($user, $solicitud->turno));
        return view('livewire.tenant.cortes-caja', compact('solicitudes'))->layout('layouts.app');
    }
}
