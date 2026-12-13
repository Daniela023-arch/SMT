<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos_caja', function (Blueprint $table): void {
            $table->timestamp('pausada_at')->nullable();
            $table->json('carrito_pausado')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turnos_caja', function (Blueprint $table): void {
            $table->dropColumn(['pausada_at', 'carrito_pausado']);
        });
    }
};
