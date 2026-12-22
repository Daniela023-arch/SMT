<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('solicitudes_cancelacion_suscripcion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones_tenant')->restrictOnDelete();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('solicitada_por');
            $table->timestamp('solicitada_at');
            $table->string('estado', 20)->default('pendiente')->index();
            $table->unsignedBigInteger('atendida_por')->nullable();
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('El historial de solicitudes no se elimina automáticamente.');
    }
};
