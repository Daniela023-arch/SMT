<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('database_name', 63)->nullable()->unique();
            $table->string('database_username', 63)->nullable()->unique();
            $table->text('database_password')->nullable();
            $table->string('provisioning_status', 24)->default('legacy_shared');
            $table->text('provisioning_error')->nullable();
            $table->timestamp('provisioned_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropUnique(['database_name']);
            $table->dropUnique(['database_username']);
            $table->dropColumn([
                'database_name',
                'database_username',
                'database_password',
                'provisioning_status',
                'provisioning_error',
                'provisioned_at',
            ]);
        });
    }
};
