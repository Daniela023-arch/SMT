<?php

use App\Services\TenantLegacyMigrationManifest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection('tenant')->getDriverName() !== 'pgsql') {
            throw new RuntimeException('El esquema aislado de tenant requiere PostgreSQL.');
        }

        $sourceDirectory = database_path('migrations');
        $files = TenantLegacyMigrationManifest::files();
        foreach ($files as $file) {
            if (! is_file($sourceDirectory.DIRECTORY_SEPARATOR.$file)) {
                throw new RuntimeException("Falta la migración histórica requerida para el esquema tenant: {$file}");
            }
        }

        $previousDefault = DB::getDefaultConnection();
        DB::setDefaultConnection('tenant');

        try {
            // A local ID-only anchor preserves existing tenant_id FK behavior
            // without copying registry, billing, or identity data from central.
            Schema::connection('tenant')->create('tenants', function (Blueprint $table): void {
                $table->unsignedBigInteger('id')->primary();
            });

            foreach ($files as $file) {
                $migration = require $sourceDirectory.DIRECTORY_SEPARATOR.$file;
                $migration->up();
            }
        } finally {
            DB::setDefaultConnection($previousDefault);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('No se eliminan esquemas tenant automáticamente. Usa un respaldo y un procedimiento de retiro autorizado.');
    }
};
