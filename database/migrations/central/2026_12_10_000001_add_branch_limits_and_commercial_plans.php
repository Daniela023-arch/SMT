<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('planes_suscripcion', function (Blueprint $table): void {
            $table->unsignedInteger('limite_sucursales')->nullable();
        });

        foreach ([
            ['Básico', 1, [299, 807, 2990]],
            ['Ultra', 3, [799, 2157, 7990]],
            ['Promax', 8, [1499, 4047, 14990]],
        ] as [$nombre, $limite, $precios]) {
            foreach (['mensual', 'trimestral', 'anual'] as $i => $periodo) {
                DB::table('planes_suscripcion')->insertOrIgnore([
                    'nombre' => $nombre.' '.ucfirst($periodo),
                    'precio' => $precios[$i], 'moneda' => 'MXN', 'periodicidad' => $periodo,
                    'limite_sucursales' => $limite, 'limite_usuarios' => null,
                    'limite_productos' => null, 'activo' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('La migración de planes no se revierte automáticamente para preservar las suscripciones.');
    }
};
