<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_retiro_venta', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $table->foreignId('detalle_venta_id')->constrained('detalles_venta')->restrictOnDelete();
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo');
            $table->string('estado', 20)->default('pendiente');
            $table->text('respuesta')->nullable();
            $table->decimal('monto_ajustado', 14, 2)->nullable();
            $table->decimal('monto_reembolso', 14, 2)->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'estado', 'created_at']);
            $table->index(['venta_id', 'detalle_venta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_retiro_venta');
    }
};
