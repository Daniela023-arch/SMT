<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->string('fabricante')->nullable();
            $table->string('modelo')->nullable();
            $table->decimal('costo_unitario', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn(['fabricante', 'modelo', 'costo_unitario']);
        });
    }
};
