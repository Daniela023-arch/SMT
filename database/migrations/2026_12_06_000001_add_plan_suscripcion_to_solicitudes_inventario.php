<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('solicitudes_inventario', function (Blueprint $table): void {
            $table->foreignId('plan_suscripcion_id')
                ->nullable()
                ->after('tipo_inventario_id')
                ->constrained('planes_suscripcion')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_inventario', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_suscripcion_id');
        });
    }
};
