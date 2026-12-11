<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('plan_cambios_precio', function (Blueprint $table): void {
            $table->string('paypal_modo', 10)->nullable();
            $table->string('paypal_plan_id')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No se elimina automáticamente el contexto de cambios de precio.');
    }
};
