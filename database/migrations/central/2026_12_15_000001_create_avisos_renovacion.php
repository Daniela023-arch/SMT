<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('avisos_renovacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones_tenant')->restrictOnDelete();
            $table->timestamp('fecha_cobro');
            $table->string('email');
            $table->string('estado', 20)->default('pendiente');
            $table->unsignedInteger('intentos')->default(0);
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();
            $table->unique(['suscripcion_id', 'fecha_cobro']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('El historial de avisos no se elimina automáticamente.');
    }
};
