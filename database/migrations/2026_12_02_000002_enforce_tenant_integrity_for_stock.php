<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('existencias', function (Blueprint $table): void {
            $table->foreign(['producto_id', 'tenant_id'], 'existencias_producto_tenant_fk')
                ->references(['id', 'tenant_id'])->on('productos')->restrictOnDelete();
            $table->foreign(['ubicacion_id', 'tenant_id'], 'existencias_ubicacion_tenant_fk')
                ->references(['id', 'tenant_id'])->on('ubicaciones')->restrictOnDelete();
            $table->foreign(['lote_id', 'tenant_id'], 'existencias_lote_tenant_fk')
                ->references(['id', 'tenant_id'])->on('lotes')->restrictOnDelete();
        });

        $this->installStockGuard();
    }

    public function down(): void
    {
        Schema::table('existencias', function (Blueprint $table): void {
            $table->dropForeign('existencias_producto_tenant_fk');
            $table->dropForeign('existencias_ubicacion_tenant_fk');
            $table->dropForeign('existencias_lote_tenant_fk');
        });

        $this->installStockGuard();
    }

    private function installStockGuard(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS existencias_no_negativas_insert ON existencias;');
            DB::unprepared('DROP TRIGGER IF EXISTS existencias_no_negativas_update ON existencias;');
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION validar_existencia_no_negativa() RETURNS trigger AS $$
                BEGIN
                    IF NEW.cantidad < 0 AND NOT EXISTS (
                        SELECT 1 FROM configuracion_inventario
                        WHERE tenant_id = NEW.tenant_id AND permitir_stock_negativo = TRUE
                    ) THEN
                        RAISE EXCEPTION 'La existencia no puede ser negativa para este tenant.'
                            USING ERRCODE = '23514';
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER existencias_no_negativas_insert
                    BEFORE INSERT ON existencias
                    FOR EACH ROW EXECUTE FUNCTION validar_existencia_no_negativa();

                CREATE TRIGGER existencias_no_negativas_update
                    BEFORE UPDATE OF cantidad, tenant_id ON existencias
                    FOR EACH ROW EXECUTE FUNCTION validar_existencia_no_negativa();
                SQL);

            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS existencias_no_negativas_insert;');
            DB::unprepared('DROP TRIGGER IF EXISTS existencias_no_negativas_update;');
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER existencias_no_negativas_insert
                BEFORE INSERT ON existencias
                WHEN NEW.cantidad < 0 AND COALESCE((
                    SELECT permitir_stock_negativo FROM configuracion_inventario
                    WHERE tenant_id = NEW.tenant_id
                ), 0) = 0
                BEGIN
                    SELECT RAISE(ABORT, 'La existencia no puede ser negativa para este tenant.');
                END;

                CREATE TRIGGER existencias_no_negativas_update
                BEFORE UPDATE OF cantidad, tenant_id ON existencias
                WHEN NEW.cantidad < 0 AND COALESCE((
                    SELECT permitir_stock_negativo FROM configuracion_inventario
                    WHERE tenant_id = NEW.tenant_id
                ), 0) = 0
                BEGIN
                    SELECT RAISE(ABORT, 'La existencia no puede ser negativa para este tenant.');
                END;
                SQL);
        }
    }
};
