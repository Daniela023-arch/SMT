<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->string('especificacion_medida', 120)->nullable();
            $table->string('unidad_empaque', 60)->nullable();
            $table->decimal('cantidad_por_empaque', 14, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn(['especificacion_medida', 'unidad_empaque', 'cantidad_por_empaque']);
        });
    }
};
