<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection('central');
        $duplicate = $connection->table('tenant_user_directory')
            ->select('tenant_user_id')
            ->groupBy('tenant_user_id')
            ->havingRaw('count(*) > 1')
            ->first();

        if ($duplicate !== null) {
            throw new RuntimeException('El directorio tenant contiene IDs locales repetidos; resuélvelos antes de activar el login aislado.');
        }

        Schema::connection('central')->table('tenant_user_directory', function (Blueprint $table): void {
            $table->unique('tenant_user_id', 'tenant_user_directory_global_id_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('tenant_user_directory', function (Blueprint $table): void {
            $table->dropUnique('tenant_user_directory_global_id_unique');
        });
    }
};
