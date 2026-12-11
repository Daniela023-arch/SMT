<?php

namespace App\Livewire\Superadministrador;

use App\Models\Modulo;
use App\Models\PlanSuscripcion;
use App\Models\SolicitudInventario;
use App\Services\ProvisionamientoTenantService;
use Flux\Flux;
use Illuminate\Validation\Rule;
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

    private const MODULOS_SOLICITUD = ['sucursales', 'stock', 'ventas', 'usuarios', 'cortes', 'inventario_ubicaciones', 'inventario_productos', 'inventario_categorias', 'inventario_existencias', 'inventario_estado'];

    public array $modulos = [];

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
        $this->resetValidation();
        $this->modulos = [];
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
            'modulos' => ['present', 'array'],
            'modulos.*' => ['required', 'string', 'distinct', Rule::in(self::MODULOS_SOLICITUD)],
        ]);

        if ((in_array('stock', $datos['modulos'], true) || in_array('ventas', $datos['modulos'], true)) && ! in_array('sucursales', $datos['modulos'], true)) {
            $this->addError('modulos', 'Selecciona Sucursales para habilitar Inventario o Punto de venta.');
            return;
        }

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

    /** Recupera los datos del formulario conservados en observaciones, incluso si contienen varias líneas. */
    private function datosSolicitud(?string $observaciones): array
    {
        $texto = trim($observaciones ?? '');
        $campos = [];
        $etiquetas = 'Responsable|Teléfono|Plan solicitado|Descripción|Comentarios|Aviso de privacidad aceptado';
        preg_match_all('/(?:\A|\n)('.$etiquetas.'):[ \t]*(.*?)(?=\n(?:'.$etiquetas.'):[ \t]*|\z)/su', $texto, $coincidencias, PREG_SET_ORDER);
        foreach ($coincidencias as $coincidencia) {
            $campos[$coincidencia[1]] = trim($coincidencia[2]);
        }

        return ['campos' => $campos, 'texto_anterior' => $campos === [] ? $texto : ''];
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

        $solicitudActual = $this->solicitudSeleccionada
            ? SolicitudInventario::query()->with(['tipoInventario:id,nombre', 'planSuscripcion'])->find($this->solicitudSeleccionada)
            : null;
        $email = mb_strtolower(trim((string) $solicitudActual?->email_contacto));
        $correoYaRegistrado = $solicitudActual?->estado === 'pendiente' && $email !== ''
            && (\App\Models\User::query()->whereRaw('lower(email) = ?', [$email])->exists()
                || \App\Models\TenantUserDirectory::query()->where('email', $email)->exists());

        return view('livewire.superadministrador.solicitudes', [
            'solicitudes' => $solicitudes,
            'solicitudActual' => $solicitudActual,
            'correoYaRegistrado' => $correoYaRegistrado,
            'datosSolicitud' => $this->datosSolicitud($this->solicitudSeleccionada ? SolicitudInventario::query()->whereKey($this->solicitudSeleccionada)->value('observaciones') : null),
            'modulosDisponibles' => collect(['usuarios' => 'Personal', 'cortes' => 'Cortes de caja', 'sucursales' => 'Sucursales', 'stock' => 'Inventario', 'ventas' => 'Punto de venta', 'inventario_ubicaciones' => 'Ubicaciones de inventario', 'inventario_productos' => 'Productos', 'inventario_categorias' => 'Categorías', 'inventario_existencias' => 'Existencias y stock', 'inventario_estado' => 'Estado'])->map(fn ($nombre, $clave) => (object) compact('nombre', 'clave'))->values(),
            'pendientes' => SolicitudInventario::query()->where('estado', 'pendiente')->count(),
        ])->layout('layouts.superadministrador');
    }
}
