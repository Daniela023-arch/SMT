<?php

namespace App\Livewire\Superadministrador;

use App\Models\Modulo;
use App\Models\PlanSuscripcion;
use App\Models\SolicitudInventario;
use App\Services\ProvisionamientoTenantService;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Solicitudes y altas | MULTIVERSE')]
class Solicitudes extends Component
{
    public string $buscar = '';

    public string $estadoFiltro = 'pendiente';

    public ?int $solicitudSeleccionada = null;

    public string $adminNombre = '';

    public array $modulos = ['sucursales', 'productos', 'stock', 'ventas', 'transferencias'];

    public string $motivoRechazo = '';

    #[Locked]
    public ?string $passwordTemporal = null;

    #[Locked]
    public ?string $credencialesEmail = null;

    #[Locked]
    public ?int $tenantCredentialId = null;

    #[Locked]
    public ?string $correoEstado = null;

    public function restablecerFiltros(): void
    {
        $this->reset('buscar', 'estadoFiltro');
    }
    public function updatedAdminNombre(): void
    {
        $this->resetValidation('adminNombre');
    }

    public function seleccionar(int $solicitudId): void
    {
        $solicitud = SolicitudInventario::query()->with(['tipoInventario', 'planSuscripcion'])->findOrFail($solicitudId);
        $this->solicitudSeleccionada = $solicitudId;
        $this->adminNombre = $this->extraerResponsable($solicitud->observaciones) ?? '';
        $this->asignarPlanDeSolicitudAnterior($solicitud);
        $this->reset('passwordTemporal', 'credencialesEmail', 'tenantCredentialId', 'correoEstado', 'motivoRechazo');
    }

    public function cerrarDetalle(): void
    {
        $this->reset('solicitudSeleccionada', 'adminNombre', 'motivoRechazo');
        $this->resetValidation();
    }

    public function aprobar(ProvisionamientoTenantService $service): void
    {
        $datos = $this->validate([
            'solicitudSeleccionada' => ['required', 'integer', 'exists:solicitudes_inventario,id'],
            'adminNombre' => ['required', 'string', 'min:2', 'max:120'],
            'modulos' => ['required', 'array', 'min:1'],
            'modulos.*' => ['required', 'string', 'distinct', 'exists:modulos,clave'],
        ]);

        $resultado = $service->aprobarSolicitud(
            (int) $datos['solicitudSeleccionada'],
            $datos['adminNombre'],
            $datos['modulos'],
            (int) auth()->id(),
        );

        $this->passwordTemporal = $resultado['passwordTemporal'];
        $this->credencialesEmail = $resultado['administrador']->email;
        $this->tenantCredentialId = (int) $resultado['tenant']->getKey();
        $this->correoEstado = $resultado['correoEstado'];

        Flux::toast(
            variant: $this->correoEstado === 'enviado' ? 'success' : 'warning',
            text: $this->correoEstado === 'enviado'
                ? 'Tenant creado y correo de acceso enviado al administrador.'
                : 'Tenant creado, pero el correo de acceso no pudo entregarse. Revisa el aviso y las credenciales de respaldo.',
        );
    }

    public function reenviarCorreoAcceso(ProvisionamientoTenantService $service): void
    {
        abort_unless(
            $this->tenantCredentialId !== null
                && $this->passwordTemporal !== null
                && $this->solicitudSeleccionada !== null,
            403,
        );

        try {
            $service->reenviarAccesoInicial($this->solicitudSeleccionada, $this->tenantCredentialId, $this->passwordTemporal);
            $this->passwordTemporal = null;
            $this->correoEstado = 'enviado';
            Flux::toast(variant: 'success', text: 'Correo de acceso enviado al administrador.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->addError('correo', $exception->errors()['correo'][0] ?? 'No se pudo enviar el correo.');
            Flux::toast(variant: 'danger', text: 'No se pudo enviar el correo de acceso. Revisa el aviso.');
        }
    }

    public function rechazar(ProvisionamientoTenantService $service): void
    {
        $datos = $this->validate([
            'solicitudSeleccionada' => ['required', 'integer', 'exists:solicitudes_inventario,id'],
            'motivoRechazo' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $service->rechazarSolicitud((int) $datos['solicitudSeleccionada'], $datos['motivoRechazo'], (int) auth()->id());
        $this->reset('solicitudSeleccionada', 'motivoRechazo', 'adminNombre');
        Flux::toast(variant: 'success', text: 'Solicitud marcada como rechazada.');
    }

    private function extraerResponsable(?string $observaciones): ?string
    {
        if ($observaciones === null || ! preg_match('/(?:^|\n)Responsable:\s*(.+)/u', $observaciones, $coincidencia)) {
            return null;
        }

        return trim($coincidencia[1]);
    }

    private function asignarPlanDeSolicitudAnterior(SolicitudInventario $solicitud): void
    {
        if ($solicitud->plan_suscripcion_id !== null) {
            return;
        }
        if (! preg_match('/Periodicidad solicitada:\s*(Mensual|Trimestral|Anual)/iu', $solicitud->observaciones ?? '', $matches)) {
            return;
        }

        $planesCoincidentes = PlanSuscripcion::query()
            ->where('activo', true)
            ->whereRaw('lower(periodicidad) = ?', [mb_strtolower($matches[1])])
            ->limit(2)
            ->get();

        // Las solicitudes antiguas guardaban solo la periodicidad. Asignamos
        // un plan únicamente si existe una opción activa con esa periodicidad.
        if ($planesCoincidentes->count() === 1) {
            $solicitud->plan_suscripcion_id = $planesCoincidentes->sole()->getKey();
            $solicitud->save();
        }
    }

    public function render()
    {
        $solicitudes = SolicitudInventario::query()
            ->with(['tipoInventario:id,nombre', 'planSuscripcion'])
            ->when($this->estadoFiltro !== 'todas', fn ($query) => $query->where('estado', $this->estadoFiltro))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($solicitudes) => $solicitudes
                ->where('nombre_negocio', 'like', '%'.$this->buscar.'%')
                ->orWhere('email_contacto', 'like', '%'.$this->buscar.'%')))
            ->latest('id')
            ->paginate(12);

        return view('livewire.superadministrador.solicitudes', [
            'solicitudes' => $solicitudes,
            'solicitudActual' => $this->solicitudSeleccionada
                ? SolicitudInventario::query()->with(['tipoInventario:id,nombre', 'planSuscripcion'])->find($this->solicitudSeleccionada)
                : null,
            'modulosDisponibles' => Modulo::query()->where('activo', true)->orderBy('nombre')->get(),
            'pendientes' => SolicitudInventario::query()->where('estado', 'pendiente')->count(),
        ])->layout('layouts.superadministrador');
    }
}
