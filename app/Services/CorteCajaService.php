<?php

namespace App\Services;

use App\Models\Pago;
use App\Models\SolicitudCierreCaja;
use App\Models\TurnoCaja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorteCajaService
{
    public function gerenteAsignado(int $tenantId, int $establecimientoId): bool
    {
        return DB::table('usuario_establecimiento as ue')
            ->join('users as u', 'u.id', '=', 'ue.usuario_id')
            ->join('usuario_rol as ur', 'ur.usuario_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->where('ue.tenant_id', $tenantId)->where('ue.establecimiento_id', $establecimientoId)
            ->where('u.tenant_id', $tenantId)->where('u.activo', true)->where('u.puede_ver_cortes', true)
            ->where('ur.tenant_id', $tenantId)->where('r.tenant_id', $tenantId)->where('r.slug', 'gerente')->exists();
    }

    public function puedeRevisar($user, TurnoCaja $turno): bool
    {
        $tenantId = (int) $user->tenant_id;
        if ($tenantId !== (int) $turno->tenant_id || ! $user->puedeAccederModuloGerente('cortes')) return false;
        $roles = $user->roles()->wherePivot('tenant_id', $tenantId)->where('roles.tenant_id', $tenantId)->pluck('roles.slug');
        if ((int) $turno->usuario_id === (int) $user->id && ($roles->contains('admin') || $roles->contains('gerente'))) return true;
        if ($this->gerenteAsignado($tenantId, (int) $turno->establecimiento_id)) {
            return $roles->contains('gerente') && DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)
                ->where('usuario_id', $user->id)->where('establecimiento_id', $turno->establecimiento_id)->exists();
        }
        return $roles->contains('admin');
    }

    public function abrir(int $tenantId, int $establecimientoId, int $almacenId, int $usuarioId, string $fondo): TurnoCaja
    {
        return DB::transaction(function () use ($tenantId, $establecimientoId, $almacenId, $usuarioId, $fondo): TurnoCaja {
            $turnoAbierto = TurnoCaja::query()->where('tenant_id', $tenantId)->where('almacen_id', $almacenId)
                ->where('usuario_id', $usuarioId)->whereIn('estado', ['abierta', 'solicitada'])->lockForUpdate()->exists();
            if ($turnoAbierto) {
                throw ValidationException::withMessages(['fondoInicial' => 'Ya tienes un turno de caja activo en este almacén.']);
            }

            return TurnoCaja::query()->create([
                'tenant_id' => $tenantId,
                'establecimiento_id' => $establecimientoId,
                'almacen_id' => $almacenId,
                'usuario_id' => $usuarioId,
                'fondo_inicial' => $fondo,
                'estado' => 'abierta',
                'iniciada_at' => now(),
            ]);
        });
    }

    public function solicitar(TurnoCaja $turno, int $usuarioId): SolicitudCierreCaja
    {
        return DB::transaction(function () use ($turno, $usuarioId): SolicitudCierreCaja {
            $turno = TurnoCaja::query()->where('tenant_id', $turno->tenant_id)->lockForUpdate()->findOrFail($turno->getKey());
            if ((int) $turno->usuario_id !== $usuarioId || $turno->estado !== 'abierta' || $turno->pausada_at !== null) {
                throw ValidationException::withMessages(['cierreCaja' => 'Este turno no está disponible para solicitar un corte.']);
            }

            $borradores = Venta::query()->where('tenant_id', $turno->tenant_id)->where('turno_caja_id', $turno->getKey())->where('estado', 'borrador')->count();
            if ($borradores > 0) {
                throw ValidationException::withMessages(['cierreCaja' => 'Confirma o cancela los borradores antes de solicitar el corte.']);
            }

            $ventasConfirmadas = Venta::query()->where('tenant_id', $turno->tenant_id)->where('turno_caja_id', $turno->getKey())->where('estado', 'confirmada');
            $ventasCanceladas = Venta::query()->where('tenant_id', $turno->tenant_id)->where('turno_caja_id', $turno->getKey())->where('estado', 'cancelada');
            $ventasSinPagar = (clone $ventasConfirmadas)->whereRaw('total > COALESCE((SELECT SUM(pagos.monto) FROM pagos WHERE pagos.venta_id = ventas.id AND pagos.tenant_id = ventas.tenant_id AND pagos.estado = ?), 0)', ['pagado'])->exists();
            if ($ventasSinPagar) {
                throw ValidationException::withMessages(['cierreCaja' => 'Registra el pago completo de todas las ventas antes de solicitar el corte.']);
            }
            $pagosPorMetodo = Pago::query()->where('tenant_id', $turno->tenant_id)->where('estado', 'pagado')
                ->whereHas('venta', fn ($query) => $query->where('turno_caja_id', $turno->getKey()))
                ->selectRaw('metodo, SUM(monto) AS total')->groupBy('metodo')->pluck('total', 'metodo')
                ->map(fn ($monto): float => round((float) $monto, 2))->all();
            $importeVentas = round((float) (clone $ventasConfirmadas)->sum('total'), 2);
            $importeCancelado = round((float) (clone $ventasCanceladas)->sum('total'), 2);
            $totalCobrado = round(array_sum($pagosPorMetodo), 2);

            $solicitud = SolicitudCierreCaja::query()->create([
                'tenant_id' => $turno->tenant_id,
                'turno_caja_id' => $turno->getKey(),
                'solicitado_por' => $usuarioId,
                'ventas_confirmadas' => (clone $ventasConfirmadas)->count(),
                'importe_ventas' => $importeVentas,
                'ventas_canceladas' => (clone $ventasCanceladas)->count(),
                'importe_cancelado' => $importeCancelado,
                'pagos_por_metodo' => $pagosPorMetodo,
                'total_esperado' => round((float) $turno->fondo_inicial + $totalCobrado, 2),
                'estado' => 'pendiente',
                'solicitada_at' => now(),
            ]);

            $turno->update(['estado' => 'solicitada']);

            return $solicitud;
        });
    }

    public function revisar(SolicitudCierreCaja $solicitud, int $revisorId, string $totalContado): SolicitudCierreCaja
    {
        return DB::transaction(function () use ($solicitud, $revisorId, $totalContado): SolicitudCierreCaja {
            $solicitud = SolicitudCierreCaja::query()->where('tenant_id', $solicitud->tenant_id)
                ->lockForUpdate()->findOrFail($solicitud->getKey());
            if ($solicitud->estado !== 'pendiente') {
                throw ValidationException::withMessages(['totalContado' => 'Esta solicitud ya fue revisada.']);
            }

            $contado = round((float) $totalContado, 2);
            $diferencia = round($contado - (float) $solicitud->total_esperado, 2);
            $turno = TurnoCaja::query()->where('tenant_id', $solicitud->tenant_id)->lockForUpdate()->findOrFail($solicitud->turno_caja_id);
            $cuadra = abs($diferencia) < 0.005;

            $solicitud->update([
                'revisado_por' => $revisorId,
                'total_contado' => $contado,
                'diferencia' => $diferencia,
                'estado' => $cuadra ? 'aprobada' : 'rechazada',
                'revisada_at' => now(),
                'motivo_rechazo' => $cuadra ? null : 'El total contado no coincide con el esperado; verifica efectivo y comprobantes.',
            ]);
            $turno->update([
                'estado' => $cuadra ? 'cerrada' : 'abierta',
                'cerrada_at' => $cuadra ? now() : null,
            ]);

            return $solicitud->refresh();
        });
    }
}
