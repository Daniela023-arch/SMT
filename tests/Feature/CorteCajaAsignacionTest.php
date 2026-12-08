<?php

namespace Tests\Feature;

use App\Models\TurnoCaja;
use App\Models\User;
use App\Services\CorteCajaService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CorteCajaAsignacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->boolean('activo'); foreach (['punto_venta', 'almacen', 'compras', 'reportes', 'personal', 'cortes'] as $permiso) $t->boolean('puede_ver_'.$permiso)->default(true); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->string('slug'); });
        Schema::create('usuario_rol', function (Blueprint $t) { $t->unsignedBigInteger('usuario_id'); $t->unsignedBigInteger('rol_id'); $t->unsignedBigInteger('tenant_id'); });
        Schema::create('usuario_establecimiento', function (Blueprint $t) { $t->unsignedBigInteger('usuario_id'); $t->unsignedBigInteger('establecimiento_id'); $t->unsignedBigInteger('tenant_id'); });
        Schema::create('turnos_caja', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->unsignedBigInteger('establecimiento_id'); $t->unsignedBigInteger('almacen_id'); $t->unsignedBigInteger('usuario_id'); $t->decimal('fondo_inicial',14,2); $t->string('estado'); $t->timestamp('iniciada_at'); $t->timestamp('cerrada_at')->nullable(); $t->timestamps(); });
        Schema::create('ventas', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->unsignedBigInteger('turno_caja_id'); $t->string('estado'); $t->decimal('total',14,2); });
        Schema::create('pagos', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->unsignedBigInteger('venta_id'); $t->string('estado'); $t->string('metodo'); $t->decimal('monto',14,2); });
        Schema::create('solicitudes_cierre_caja', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('tenant_id'); $t->unsignedBigInteger('turno_caja_id'); $t->unsignedBigInteger('solicitado_por'); $t->unsignedBigInteger('revisado_por')->nullable(); $t->integer('ventas_confirmadas'); $t->decimal('importe_ventas',14,2); $t->integer('ventas_canceladas'); $t->decimal('importe_cancelado',14,2); $t->json('pagos_por_metodo'); $t->decimal('total_esperado',14,2); $t->decimal('total_contado',14,2)->nullable(); $t->decimal('diferencia',14,2)->nullable(); $t->string('estado'); $t->timestamp('solicitada_at'); $t->timestamp('revisada_at')->nullable(); $t->string('motivo_rechazo')->nullable(); $t->timestamps(); });
        DB::table('users')->insert([['id'=>1,'tenant_id'=>1,'activo'=>true],['id'=>2,'tenant_id'=>1,'activo'=>true],['id'=>3,'tenant_id'=>1,'activo'=>true],['id'=>4,'tenant_id'=>2,'activo'=>true]]);
        DB::table('roles')->insert([['id'=>1,'tenant_id'=>1,'slug'=>'admin'],['id'=>2,'tenant_id'=>1,'slug'=>'gerente'],['id'=>3,'tenant_id'=>1,'slug'=>'ventas'],['id'=>4,'tenant_id'=>2,'slug'=>'gerente']]);
        DB::table('usuario_rol')->insert([['usuario_id'=>1,'rol_id'=>1,'tenant_id'=>1],['usuario_id'=>2,'rol_id'=>2,'tenant_id'=>1],['usuario_id'=>3,'rol_id'=>3,'tenant_id'=>1],['usuario_id'=>4,'rol_id'=>4,'tenant_id'=>2]]);
    }

    public function test_se_asigna_al_gerente_y_sin_gerente_al_administrador(): void
    {
        $service = app(CorteCajaService::class);
        $turno = new TurnoCaja(['tenant_id'=>1,'establecimiento_id'=>10,'almacen_id'=>20,'usuario_id'=>3]);
        $admin = User::findOrFail(1); $gerente = User::findOrFail(2);
        $this->assertTrue($service->puedeRevisar($admin, $turno));
        $this->assertFalse($service->puedeRevisar($gerente, $turno));
        DB::table('usuario_establecimiento')->insert(['usuario_id'=>2,'establecimiento_id'=>10,'tenant_id'=>1]);
        $this->assertTrue($service->puedeRevisar($gerente, $turno));
        $this->assertFalse($service->puedeRevisar($admin, $turno));
        $this->assertFalse($service->puedeRevisar(User::findOrFail(4), $turno));
        DB::table('users')->where('id',2)->update(['activo'=>false]);
        $this->assertTrue($service->puedeRevisar($admin, $turno));
    }

    public function test_administrador_y_gerente_pueden_revisar_su_propio_turno(): void
    {
        $service = app(CorteCajaService::class);
        foreach ([1,2] as $id) {
            $turno = new TurnoCaja(['tenant_id'=>1,'establecimiento_id'=>10,'almacen_id'=>20,'usuario_id'=>$id]);
            $this->assertTrue($service->puedeRevisar(User::findOrFail($id), $turno));
        }
    }
    public function test_solicitud_aprobacion_y_rechazo_conservan_los_movimientos(): void
    {
        $service = app(CorteCajaService::class);
        $turno = $service->abrir(1, 10, 20, 3, '100.00');
        DB::table('ventas')->insert(['id'=>1,'tenant_id'=>1,'turno_caja_id'=>$turno->id,'estado'=>'confirmada','total'=>50]);
        DB::table('pagos')->insert(['tenant_id'=>1,'venta_id'=>1,'estado'=>'pagado','metodo'=>'efectivo','monto'=>50]);
        $solicitud = $service->solicitar($turno, 3);
        $this->assertSame('solicitada', $turno->fresh()->estado);
        $this->assertSame('150.00', $solicitud->total_esperado);
        $rechazada = $service->revisar($solicitud, 1, '140.00');
        $this->assertSame('rechazada', $rechazada->estado);
        $this->assertSame('abierta', $turno->fresh()->estado);
        $segunda = $service->solicitar($turno->fresh(), 3);
        $aprobada = $service->revisar($segunda, 1, '150.00');
        $this->assertSame('aprobada', $aprobada->estado);
        $this->assertSame('cerrada', $turno->fresh()->estado);
        $this->assertSame(1, DB::table('ventas')->count());
        $this->assertSame(1, DB::table('pagos')->count());
    }

    public function test_todas_las_combinaciones_de_modulos_y_acceso_directo(): void
    {
        $modulos = ['ventas' => 'punto_venta', 'almacen' => 'almacen', 'compras' => 'compras', 'reportes' => 'reportes', 'personal' => 'personal', 'cortes' => 'cortes'];
        $middleware = app(\App\Http\Middleware\EnsureManagerModule::class);
        for ($combinacion = 0; $combinacion < 64; $combinacion++) {
            $cambios = []; $indice = 0;
            foreach ($modulos as $columna) $cambios['puede_ver_'.$columna] = (bool) ($combinacion & (1 << $indice++));
            DB::table('users')->where('id', 2)->update($cambios);
            $gerente = User::findOrFail(2);
            $peticion = \Illuminate\Http\Request::create('/');
            $peticion->setUserResolver(fn () => $gerente);
            foreach ($modulos as $modulo => $columna) {
                $permitido = $cambios['puede_ver_'.$columna];
                $this->assertSame($permitido, $gerente->puedeAccederModuloGerente($modulo));
                try {
                    $respuesta = $middleware->handle($peticion, fn () => response('ok'), $modulo);
                    $this->assertTrue($permitido, "El módulo {$modulo} debía estar bloqueado");
                    $this->assertSame(200, $respuesta->getStatusCode());
                } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                    $this->assertFalse($permitido, "El módulo {$modulo} debía estar habilitado");
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }
        }
    }

    public function test_si_gerente_no_tiene_cortes_revisa_el_administrador(): void
    {
        DB::table('usuario_establecimiento')->insert(['usuario_id'=>2,'establecimiento_id'=>10,'tenant_id'=>1]);
        DB::table('users')->where('id', 2)->update(['puede_ver_cortes' => false]);
        $turno = new TurnoCaja(['tenant_id'=>1,'establecimiento_id'=>10,'almacen_id'=>20,'usuario_id'=>3]);
        $servicio = app(CorteCajaService::class);
        $this->assertFalse($servicio->puedeRevisar(User::findOrFail(2), $turno));
        $this->assertTrue($servicio->puedeRevisar(User::findOrFail(1), $turno));
    }

}
