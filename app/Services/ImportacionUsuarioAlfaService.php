<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Importación limitada a la cuenta piloto; nunca actualiza cuentas existentes. */
class ImportacionUsuarioAlfaService
{
    public function __construct(private readonly string $huellaEsperada = 'a85a3ab3c6b04ed8') {}

    public function revisar(array $datos): array
    {
        $db = DB::connection((new Tenant)->getConnectionName());
        $email = mb_strtolower(trim((string) ($datos['email'] ?? '')));
        $hash = (string) ($datos['password_hash'] ?? '');
        if (($datos['version'] ?? null) !== 1 || ($datos['tenant_slug'] ?? null) !== 'ferreteria-alfa'
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! hash_equals($this->huellaEsperada, substr(hash('sha256', $email), 0, 16))
            || empty(password_get_info($hash)['algo'])
            || ($datos['roles'] ?? null) !== ['ventas'] || ($datos['branches'] ?? null) !== ['CEDIS']
            || ($datos['warehouses'] ?? null) !== [['codigo' => 'GENERAL', 'sucursal' => 'CEDIS']]
            || ! is_string($datos['name'] ?? null) || trim($datos['name']) === ''
            || ! is_bool($datos['activo'] ?? null) || ! is_bool($datos['debe_cambiar_password'] ?? null)
            || ! is_bool($datos['puede_ver_punto_venta'] ?? null) || ! is_bool($datos['puede_ver_almacen'] ?? null)) {
            throw new RuntimeException('El paquete no coincide con la cuenta y asignaciones autorizadas.');
        }
        $tenant = Tenant::query()->where('slug', 'ferreteria-alfa')->firstOrFail();
        if ($tenant->provisioning_status !== 'legacy_shared') {
            throw new RuntimeException('El negocio destino no utiliza la base compartida esperada.');
        }
        if ($db->table('users')->whereRaw('lower(email) = ?', [$email])->exists()
            || $db->table('tenant_user_directory')->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw new RuntimeException('El correo ya existe en AWS; no se modificó ninguna cuenta.');
        }
        $role = $db->table('roles')->where('tenant_id', $tenant->id)->where('slug', 'ventas')->where('es_sistema', false)->get();
        $branch = $db->table('establecimientos')->where('tenant_id', $tenant->id)->where('codigo', 'CEDIS')->where('activo', true)->get();
        if ($role->count() !== 1 || $branch->count() !== 1) {
            throw new RuntimeException('El rol de ventas o la sucursal no coinciden con un único registro activo.');
        }
        $warehouse = $db->table('almacenes')->where('tenant_id', $tenant->id)->where('establecimiento_id', $branch->first()->id)
            ->where('codigo', 'GENERAL')->where('activo', true)->get();
        if ($warehouse->count() !== 1) {
            throw new RuntimeException('El almacén no coincide con un único registro activo de CEDIS.');
        }
        return ['tenant_id' => (int) $tenant->id, 'role_id' => (int) $role->first()->id,
            'branch_id' => (int) $branch->first()->id, 'warehouse_id' => (int) $warehouse->first()->id];
    }

    public function importar(array $datos): int
    {
        $db = DB::connection((new Tenant)->getConnectionName());
        return $db->transaction(function () use ($db, $datos): int {
            $destino = $this->revisar($datos);
            $ahora = now();
            $usuarioId = (int) $db->table('users')->insertGetId([
                'tenant_id' => $destino['tenant_id'], 'name' => $datos['name'],
                'email' => mb_strtolower(trim($datos['email'])), 'password' => $datos['password_hash'],
                'email_verified_at' => $datos['email_verified_at'], 'activo' => $datos['activo'],
                'debe_cambiar_password' => $datos['debe_cambiar_password'],
                'puede_ver_punto_venta' => $datos['puede_ver_punto_venta'], 'puede_ver_almacen' => $datos['puede_ver_almacen'],
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $db->table('usuario_rol')->insert(['tenant_id' => $destino['tenant_id'], 'usuario_id' => $usuarioId, 'rol_id' => $destino['role_id']]);
            $db->table('usuario_establecimiento')->insert(['tenant_id' => $destino['tenant_id'], 'usuario_id' => $usuarioId, 'establecimiento_id' => $destino['branch_id'], 'asignado_por' => null, 'created_at' => $ahora, 'updated_at' => $ahora]);
            $db->table('usuario_almacen')->insert(['tenant_id' => $destino['tenant_id'], 'usuario_id' => $usuarioId, 'almacen_id' => $destino['warehouse_id'], 'asignado_por' => null, 'created_at' => $ahora, 'updated_at' => $ahora]);
            return $usuarioId;
        });
    }
}
