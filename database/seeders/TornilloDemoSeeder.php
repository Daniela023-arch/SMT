<?php

namespace Database\Seeders;

use App\Models\Almacen;
use App\Models\Establecimiento;
use App\Models\Existencia;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Models\Venta;
use App\Services\AccesoTenantService;
use App\Services\EstablecimientoService;
use App\Services\TenantRoleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TornilloDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Los datos de Tornillo solo se pueden sembrar en el entorno local.');
        }

        $tenant = Tenant::query()->where('slug', 'ferreteria-alfa')->where('estado', 'activo')
            ->where('provisioning_status', 'legacy_shared')->firstOrFail();

        DB::transaction(function () use ($tenant): void {
            $principal = $this->almacen($tenant, 'DEMO-ALFA', 'Sucursal principal demo');
            $secundario = $this->almacen($tenant, 'DEMO-TORNILLO-02', 'Sucursal secundaria Tornillo');
            $usuarios = $this->usuarios($tenant, $principal);

            $producto = Producto::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => 'TORNILLO-DEMO-01'],
                ['nombre' => 'Tornillo hexagonal demo', 'unidad_medida' => 'pieza', 'precio_venta' => 25, 'activo' => true],
            );

            foreach ([[$principal, 12, 100], [$secundario, 35, 225]] as [$almacen, $cantidad, $total]) {
                $ubicacion = $almacen->ubicaciones()->where('tenant_id', $tenant->id)->firstOrFail();
                Existencia::query()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'almacen_id' => $almacen->id, 'producto_id' => $producto->id,
                        'ubicacion_id' => $ubicacion->id, 'lote_id' => null],
                    ['cantidad' => $cantidad],
                );

                Venta::query()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'folio' => 'TORNILLO-DEMO-'.$almacen->establecimiento_id.'-'.now()->format('Ymd')],
                    ['establecimiento_id' => $almacen->establecimiento_id, 'almacen_id' => $almacen->id,
                        'usuario_id' => $usuarios['admin']->id, 'estado' => 'confirmada',
                        'subtotal' => $total, 'impuestos' => 0, 'descuento' => 0, 'total' => $total],
                );
            }
        });
    }

    private function almacen(Tenant $tenant, string $codigo, string $nombre): Almacen
    {
        $servicio = app(EstablecimientoService::class);
        $sucursal = Establecimiento::query()->where('tenant_id', $tenant->id)->where('codigo', $codigo)->first()
            ?? $servicio->crearConAlmacenPrincipal($tenant->id, ['tipo' => 'sucursal', 'codigo' => $codigo, 'nombre' => $nombre]);

        return $sucursal->almacenes()->where('tenant_id', $tenant->id)->where('activo', true)->orderBy('id')->first()
            ?? $servicio->crearAlmacen($tenant->id, $sucursal->id, $codigo.'-PDV', 'Almacén principal');
    }

    private function usuarios(Tenant $tenant, Almacen $almacen): array
    {
        app(TenantRoleService::class)->inicializar($tenant);
        $usuarios = [];
        foreach (['admin', 'gerente', 'ventas', 'almacen'] as $rol) {
            $email = $rol === 'ventas' ? 'ventas@ferreteriaalfa.mx' : $rol.'.tornillo@ferreteriaalfa.mx';
            $usuario = User::query()->where('email', $email)->first();
            if ($usuario !== null) {
                if ((int) $usuario->tenant_id !== (int) $tenant->id || ! $usuario->roles()
                    ->wherePivot('tenant_id', $tenant->id)->where('roles.tenant_id', $tenant->id)
                    ->where('roles.slug', $rol)->exists()) {
                    throw new RuntimeException('La cuenta '.$email.' tiene un alcance distinto al esperado.');
                }
                $usuarios[$rol] = $usuario;

                continue;
            }

            if (TenantUserDirectory::query()->where('email', $email)->exists()) {
                throw new RuntimeException('El correo '.$email.' ya está en el directorio de acceso.');
            }

            $usuario = new User;
            $usuario->forceFill([
                'tenant_id' => $tenant->id, 'name' => ucfirst($rol).' Demo Tornillo', 'email' => $email,
                'password' => env('DEMO_TENANT_PASSWORD') ?: 'demo1234', 'activo' => true,
                'email_verified_at' => now(), 'debe_cambiar_password' => false,
                'puede_ver_punto_venta' => $rol !== 'almacen', 'puede_ver_almacen' => $rol !== 'ventas',
            ])->save();

            $perfil = Rol::query()->where('tenant_id', $tenant->id)->where('slug', $rol)->firstOrFail();
            app(AccesoTenantService::class)->asignarRol($usuario->id, $perfil->id, $tenant->id);
            if ($rol !== 'admin') {
                app(EstablecimientoService::class)->asignarUsuario($tenant->id, $usuario->id, $almacen->establecimiento_id);
            }
            if (in_array($rol, ['ventas', 'almacen'], true)) {
                $usuario->almacenesAsignados()->attach($almacen->id, ['tenant_id' => $tenant->id]);
            }
            $usuarios[$rol] = $usuario;
        }

        return $usuarios;
    }
}
