<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('plan_cambios_precio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('planes_suscripcion')->restrictOnDelete();
            $table->decimal('precio_anterior', 12, 2);
            $table->decimal('precio_nuevo', 12, 2);
            $table->string('moneda', 3);
            $table->string('estado', 32)->default('pendiente');
            $table->timestamp('paypal_confirmado_at')->nullable();
            $table->timestamps();
        });
        Schema::create('plan_cambio_avisos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cambio_id')->constrained('plan_cambios_precio')->restrictOnDelete();
            $table->foreignId('suscripcion_id')->constrained('suscripciones_tenant')->restrictOnDelete();
            $table->string('email');
            $table->string('estado', 32)->default('pendiente');
            $table->unsignedInteger('intentos')->default(0);
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();
            $table->unique(['cambio_id', 'suscripcion_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('El historial de cambios y avisos no se elimina automáticamente.');
    }
};
