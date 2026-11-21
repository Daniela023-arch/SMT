<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->string('imagen_path')->nullable();
        });

        Schema::create('producto_almacen', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('producto_id');
            $table->foreignId('almacen_id');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'almacen_id', 'producto_id'], 'producto_almacen_tenant_almacen_producto_unique');
            $table->foreign(['producto_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('productos')->cascadeOnDelete();
            $table->foreign(['almacen_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('almacenes')->cascadeOnDelete();
        });

        DB::table('existencias')
            ->select(['tenant_id', 'almacen_id', 'producto_id'])
            ->whereNotNull('almacen_id')
            ->distinct()
            ->orderBy('tenant_id')
            ->orderBy('almacen_id')
            ->orderBy('producto_id')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('producto_almacen')->insertOrIgnore([
                        'tenant_id' => $row->tenant_id,
                        'almacen_id' => $row->almacen_id,
                        'producto_id' => $row->producto_id,
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_almacen');
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn('imagen_path');
        });
    }
};
