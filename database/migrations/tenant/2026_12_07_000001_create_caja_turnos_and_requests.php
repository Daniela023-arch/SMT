<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turnos_caja', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('establecimiento_id');
            $table->foreignId('almacen_id');
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->decimal('fondo_inicial', 14, 2);
            $table->string('estado', 25)->default('abierta');
            $table->timestamp('iniciada_at');
            $table->timestamp('cerrada_at')->nullable();
            $table->timestamps();
            $table->foreign(['establecimiento_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('establecimientos')->restrictOnDelete();
            $table->foreign(['almacen_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('almacenes')->restrictOnDelete();
            $table->index(['tenant_id', 'almacen_id', 'usuario_id', 'estado'], 'turnos_caja_operador_estado_idx');
        });

        DB::statement("CREATE UNIQUE INDEX turnos_caja_unico_abierto_idx ON turnos_caja (tenant_id, almacen_id, usuario_id) WHERE estado IN ('abierta', 'solicitada')");

        Schema::create('solicitudes_cierre_caja', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('turno_caja_id')->constrained('turnos_caja')->cascadeOnDelete();
            $table->foreignId('solicitado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('ventas_confirmadas')->default(0);
            $table->decimal('importe_ventas', 14, 2)->default(0);
            $table->unsignedInteger('ventas_canceladas')->default(0);
            $table->decimal('importe_cancelado', 14, 2)->default(0);
            $table->json('pagos_por_metodo');
            $table->decimal('total_esperado', 14, 2);
            $table->decimal('total_contado', 14, 2)->nullable();
            $table->decimal('diferencia', 14, 2)->nullable();
            $table->string('estado', 25)->default('pendiente');
            $table->timestamp('solicitada_at');
            $table->timestamp('revisada_at')->nullable();
            $table->string('motivo_rechazo', 500)->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'turno_caja_id', 'id'], 'solicitudes_cierre_turno_scope_unique');
            $table->index(['tenant_id', 'estado', 'solicitada_at'], 'solicitudes_cierre_estado_fecha_idx');
        });

        Schema::table('ventas', function (Blueprint $table): void {
            $table->foreignId('turno_caja_id')->nullable()->constrained('turnos_caja')->nullOnDelete();
            $table->index(['tenant_id', 'turno_caja_id'], 'ventas_tenant_turno_caja_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropIndex('ventas_tenant_turno_caja_idx');
            $table->dropConstrainedForeignId('turno_caja_id');
        });
        Schema::dropIfExists('solicitudes_cierre_caja');
        DB::statement('DROP INDEX IF EXISTS turnos_caja_unico_abierto_idx');
        Schema::dropIfExists('turnos_caja');
    }
};
