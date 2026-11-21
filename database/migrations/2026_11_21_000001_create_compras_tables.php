<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('almacen_id');
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('folio', 80);
            $table->date('fecha_compra');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->unique(['id', 'tenant_id']);
            $table->unique(['tenant_id', 'folio']);
            $table->foreign(['almacen_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('almacenes')->restrictOnDelete();
            $table->index(['tenant_id', 'fecha_compra']);
        });

        Schema::create('compra_detalles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('compra_id');
            $table->foreignId('producto_id');
            $table->decimal('cantidad', 14, 4);
            $table->decimal('costo_unitario', 14, 2);
            $table->decimal('total', 14, 2);
            $table->timestamps();
            $table->foreign(['compra_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('compras')->cascadeOnDelete();
            $table->foreign(['producto_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('productos')->restrictOnDelete();
            $table->index(['tenant_id', 'producto_id']);
        });

        Schema::table('detalles_venta', function (Blueprint $table): void {
            $table->decimal('costo_unitario', 14, 2)->nullable()->after('precio_unitario');
        });
    }

    public function down(): void
    {
        Schema::table('detalles_venta', fn (Blueprint $table) => $table->dropColumn('costo_unitario'));
        Schema::dropIfExists('compra_detalles');
        Schema::dropIfExists('compras');
    }
};
