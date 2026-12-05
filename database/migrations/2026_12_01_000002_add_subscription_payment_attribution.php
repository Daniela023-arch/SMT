<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suscripciones_tenant', function (Blueprint $table): void {
            $table->foreignId('creada_por')->nullable()->after('plan_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('pagos_suscripcion', function (Blueprint $table): void {
            $table->string('origen', 30)->default('historico')->after('estado');
            $table->foreignId('registrado_por')->nullable()->after('origen')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pagos_suscripcion', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropColumn('origen');
        });

        Schema::table('suscripciones_tenant', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('creada_por');
        });
    }
};
