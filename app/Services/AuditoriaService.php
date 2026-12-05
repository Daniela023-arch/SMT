<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\TenantUser;
use App\Models\User;

class AuditoriaService
{
    public function registrar(
        int $usuarioId,
        string $accion,
        ?string $entidad = null,
        ?int $entidadId = null,
        ?int $tenantId = null,
        ?array $anteriores = null,
        ?array $nuevos = null,
        ?int $establecimientoId = null,
    ): Auditoria {
        $context = app(TenantConnectionContext::class);
        $actor = $context->active()
            ? TenantUser::query()->find($usuarioId)
            : User::query()->find($usuarioId);

        $attributes = [
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'tenant_id' => $tenantId,
            'establecimiento_id' => $establecimientoId ?? request()->attributes->get('establecimiento_id'),
            'datos_anteriores' => $anteriores,
            'datos_nuevos' => $nuevos,
            'ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ];

        // Preserve a readable actor label in an isolated tenant DB, even when
        // the original actor has no local user row.
        if ($context->active()) {
            $attributes['usuario_nombre_snapshot'] = $actor?->name;
        }

        return Auditoria::query()->create($attributes);
    }
}
