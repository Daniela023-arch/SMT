<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tenant')->table('auditoria', function (Blueprint $table): void {
            $table->string('usuario_nombre_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No se eliminan columnas de auditoría tenant automáticamente.');
    }
};
