<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('planes_suscripcion', function (Blueprint $table): void {
            $table->string('paypal_sandbox_product_id')->nullable();
            $table->string('paypal_sandbox_plan_id')->nullable();
            $table->string('paypal_sandbox_fingerprint', 64)->nullable();
            $table->string('paypal_live_product_id')->nullable();
            $table->string('paypal_live_plan_id')->nullable();
            $table->string('paypal_live_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('planes_suscripcion', function (Blueprint $table): void {
            $table->dropColumn([
                'paypal_sandbox_product_id', 'paypal_sandbox_plan_id', 'paypal_sandbox_fingerprint',
                'paypal_live_product_id', 'paypal_live_plan_id', 'paypal_live_fingerprint',
            ]);
        });
    }
};