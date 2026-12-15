<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_inventario', function (Blueprint $table): void {
            $table->string('terminos_version', 30)->nullable();
            $table->timestamp('terminos_aceptados_at')->nullable();
            $table->string('terminos_aceptados_por', 100)->nullable();
            $table->string('terminos_aceptados_email', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_inventario', function (Blueprint $table): void {
            $table->dropColumn(['terminos_version', 'terminos_aceptados_at', 'terminos_aceptados_por', 'terminos_aceptados_email']);
        });
    }
};
