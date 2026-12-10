<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Modulo;
use App\Models\ModuloTenant;
use App\Models\PlanSuscripcion;
use App\Models\Rol;
use App\Models\SolicitudInventario;
use App\Models\SuscripcionTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Mail\TenantAccessCredentialsMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProvisionamientoTenantService
{
    public function aprobarSolicitud(
        int $solicitudId,
        string $adminNombre,
        array $modulos,
        int $actorId,
    ): array {
        $resultado = DB::transaction(function () use ($solicitudId, $adminNombre, $modulos, $actorId): array {
            $solicitud = SolicitudInventario::query()->lockForUpdate()->findOrFail($solicitudId);

            if ($solicitud->estado !== 'pendiente' || $solicitud->tenant_id !== null) {
                throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue atendida.']);
            }

            $plan = PlanSuscripcion::query()->find($solicitud->plan_suscripcion_id);
            if ($plan === null) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se encontró el plan que eligió el solicitante. Pídele que envíe una nueva solicitud con un plan vigente.',
                ]);
            }
            $tipoFerreteria = $solicitud->tipoInventario;

            if ($tipoFerreteria === null || Str::lower($tipoFerreteria->nombre) !== 'ferretería') {
                throw ValidationException::withMessages(['solicitud' => 'La solicitud no corresponde al tipo de negocio ferretero configurado.']);
            }

            $email = Str::lower($solicitud->email_contacto);
            if (User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['adminEmail' => 'Ya existe un usuario con el correo de contacto de esta solicitud.']);
            }

            foreach (['usuarios' => 'Personal', 'cortes' => 'Cortes de caja', 'inventario_ubicaciones' => 'Ubicaciones de inventario', 'inventario_productos' => 'Productos de inventario', 'inventario_categorias' => 'Categorías de inventario', 'inventario_existencias' => 'Existencias y stock', 'inventario_estado' => 'Estado de inventario'] as $clave => $nombre) {
                Modulo::query()->firstOrCreate(['clave' => $clave], ['nombre' => $nombre, 'activo' => true]);
            }

            $modulosDisponibles = Modulo::query()
                ->where('activo', true)
                ->whereIn('clave', $modulos)
                ->pluck('id', 'clave');

            if ($modulosDisponibles->count() !== count(array_unique($modulos))) {
                throw ValidationException::withMessages(['modulos' => 'Uno o más módulos ya no están disponibles en la plataforma.']);
            }

            $tenant = app(TenantService::class)->crear(
                $solicitud->nombre_negocio,
                (int) $solicitud->tipo_inventario_id,
                $solicitud->email_contacto,
            );
            // La aprobación administrativa crea el acceso inicial, pero no activa
            // el servicio: el cliente debe personalizarlo y completar el primer cobro.
            $tenant->update(['estado' => 'configuracion_pendiente']);

            $suscripcion = SuscripcionTenant::query()->create([
                'tenant_id' => $tenant->getKey(),
                'plan_id' => $plan->getKey(),
                'creada_por' => $actorId,
                'estado' => 'personalizacion_pendiente',
                'proveedor' => 'paypal',
                'inicio_at' => now(),
                'fin_at' => null,
            ]);

            foreach ($modulosDisponibles as $moduloId) {
                ModuloTenant::query()->create([
                    'tenant_id' => $tenant->getKey(),
                    'modulo_id' => $moduloId,
                    'habilitado' => true,
                ]);
            }

            foreach (['usuarios', 'cortes', 'inventario_ubicaciones', 'inventario_productos', 'inventario_categorias', 'inventario_existencias', 'inventario_estado'] as $claveOpcional) {
                $modulo = Modulo::query()->where('clave', $claveOpcional)->firstOrFail();
                ModuloTenant::query()->updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'modulo_id' => $modulo->getKey()],
                    ['habilitado' => in_array($claveOpcional, $modulos, true)],
                );
            }
            $passwordTemporal = Str::random(32);
            $administrador = new User;
            $administrador->forceFill([
                'name' => $adminNombre,
                'email' => $email,
                'password' => $passwordTemporal,
                'debe_cambiar_password' => true,
                'tenant_id' => $tenant->getKey(),
                'activo' => true,
                'email_verified_at' => now(),
            ]);
            $administrador->save();

            app(TenantRoleService::class)->inicializar($tenant);
            $rolAdmin = Rol::query()->where('tenant_id', $tenant->getKey())->where('slug', 'admin')->firstOrFail();
            app(AccesoTenantService::class)->asignarRol((int) $administrador->getKey(), (int) $rolAdmin->getKey(), (int) $tenant->getKey());

            $solicitud->update([
                'estado' => 'aprobada',
                'tenant_id' => $tenant->getKey(),
                'observaciones' => trim(($solicitud->observaciones ? $solicitud->observaciones."\n" : '').'Aprobada por superadministración. Suscripción '.$suscripcion->getKey().'.'),
            ]);

            $this->auditar($actorId, 'solicitud_aprobada', 'SolicitudInventario', $solicitud->getKey(), [
                'tenant_id' => $tenant->getKey(),
                'plan_id' => $plan->getKey(),
                'admin_id' => $administrador->getKey(),
                'modulos' => $modulosDisponibles->keys()->values()->all(),
            ]);

            return compact('tenant', 'administrador', 'plan', 'passwordTemporal');
        });

        // The database provisioning hook runs after the surrounding approval
        // transaction commits, so refresh the central row before checking it.
        $resultado['tenant'] = Tenant::on('central')->find($resultado['tenant']->getKey()) ?? $resultado['tenant'];

        if ($resultado['tenant']->provisioning_status !== 'ready') {
            $resultado['correoEstado'] = 'aprovisionamiento_pendiente';

            return $resultado;
        }

        // The local default mail transport is "log". Never write temporary
        // passwords to application logs; require a real configured transport.
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $resultado['correoEstado'] = 'smtp_no_configurado';

            return $resultado;
        }

        if (config('mail.default') === 'smtp'
            && (blank(config('mail.mailers.smtp.username')) || blank(config('mail.mailers.smtp.password')))) {
            $resultado['correoEstado'] = 'smtp_credenciales_incompletas';

            return $resultado;
        }

        try {
            Mail::to($resultado['administrador']->email)->send(new TenantAccessCredentialsMail(
                tenantName: $resultado['tenant']->nombre,
                adminName: $resultado['administrador']->name,
                email: $resultado['administrador']->email,
                temporaryPassword: $resultado['passwordTemporal'],
                loginUrl: route('login'),
            ));

            $resultado['correoEstado'] = 'enviado';
            $resultado['passwordTemporal'] = null;
        } catch (Throwable $exception) {
            Log::error('No se pudo enviar el acceso inicial por correo.', [
                'tenant_id' => $resultado['tenant']->getKey(),
                'exception_class' => $exception::class,
            ]);
            $resultado['correoEstado'] = 'fallido';
        }

        return $resultado;
    }

    public function reenviarAccesoInicial(int $solicitudId, int $tenantId, string $passwordTemporal): void
    {
        if (in_array(config('mail.default'), ['log', 'array'], true)
            || (config('mail.default') === 'smtp'
                && (blank(config('mail.mailers.smtp.username')) || blank(config('mail.mailers.smtp.password'))))) {
            throw ValidationException::withMessages([
                'correo' => 'Agrega la contraseña de aplicación de Gmail en MAIL_PASSWORD y limpia la configuración antes de reenviar.',
            ]);
        }

        $solicitud = SolicitudInventario::query()
            ->where('estado', 'aprobada')
            ->whereNotNull('tenant_id')
            ->findOrFail($solicitudId);
        if ((int) $solicitud->tenant_id !== $tenantId) {
            throw ValidationException::withMessages([
                'correo' => 'La solicitud seleccionada no corresponde al acceso pendiente.',
            ]);
        }
        $tenant = Tenant::on('central')->findOrFail($solicitud->tenant_id);

        if ($tenant->provisioning_status !== 'ready') {
            throw ValidationException::withMessages([
                'correo' => 'La base de datos del tenant todavía no está lista.',
            ]);
        }

        $administrador = User::on('central')
            ->where('tenant_id', $tenant->getKey())
            ->whereRaw('lower(email) = ?', [Str::lower($solicitud->email_contacto)])
            ->first();

        if ($administrador === null
            || ! $administrador->debe_cambiar_password
            || ! \Illuminate\Support\Facades\Hash::check($passwordTemporal, $administrador->getAuthPassword())) {
            throw ValidationException::withMessages([
                'correo' => 'La contraseña temporal ya no está vigente. Genera un nuevo acceso desde la administración de usuarios.',
            ]);
        }

        try {
            Mail::to($administrador->email)->send(new TenantAccessCredentialsMail(
                tenantName: $tenant->nombre,
                adminName: $administrador->name,
                email: $administrador->email,
                temporaryPassword: $passwordTemporal,
                loginUrl: route('login'),
            ));
        } catch (Throwable $exception) {
            Log::error('No se pudo reenviar el acceso inicial por correo.', [
                'tenant_id' => $tenant->getKey(),
                'exception_class' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'correo' => 'No se pudo conectar con el servidor de correo. Revisa SMTP e inténtalo de nuevo.',
            ]);
        }
    }

    public function rechazarSolicitud(int $solicitudId, string $motivo, int $actorId): SolicitudInventario
    {
        return DB::transaction(function () use ($solicitudId, $motivo, $actorId): SolicitudInventario {
            $solicitud = SolicitudInventario::query()->lockForUpdate()->findOrFail($solicitudId);
            if ($solicitud->estado !== 'pendiente' || $solicitud->tenant_id !== null) {
                throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue atendida.']);
            }

            $solicitud->update([
                'estado' => 'rechazada',
                'observaciones' => trim(($solicitud->observaciones ? $solicitud->observaciones."\n" : '').'Rechazada: '.$motivo),
            ]);

            $this->auditar($actorId, 'solicitud_rechazada', 'SolicitudInventario', $solicitud->getKey(), ['motivo' => $motivo]);

            return $solicitud->refresh();
        });
    }

    private function auditar(int $actorId, string $accion, string $entidad, int $entidadId, array $datos): void
    {
        Auditoria::query()->create([
            'usuario_id' => $actorId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'datos_nuevos' => $datos,
            'ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);
    }
}
