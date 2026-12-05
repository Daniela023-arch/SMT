<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_user_directory', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            // This ID belongs to the tenant database; a cross-database FK is impossible.
            $table->unsignedBigInteger('tenant_user_id');
            // Globally unique to resolve an email login without trusting a tenant ID from the browser.
            $table->string('email')->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'tenant_user_id'], 'tenant_user_directory_user_unique');
            $table->index(['tenant_id', 'activo']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No se elimina el directorio de acceso tenant automáticamente.');
    }
};
