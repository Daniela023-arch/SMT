<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cierres_caja', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('establecimiento_id');
            $table->foreignId('almacen_id');
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('efectivo_esperado', 14, 2);
            $table->decimal('efectivo_contado', 14, 2);
            $table->decimal('diferencia', 14, 2);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->foreign(['establecimiento_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('establecimientos')->restrictOnDelete();
            $table->foreign(['almacen_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('almacenes')->restrictOnDelete();
            $table->unique(['tenant_id', 'almacen_id', 'fecha_inicio', 'fecha_fin'], 'cierres_caja_periodo_unique');
            $table->index(['tenant_id', 'fecha_inicio', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cierres_caja');
    }
};
