<?php

namespace App\Services;

/** Fixed snapshot of legacy migrations safe to replay for a brand-new tenant schema. */
class TenantLegacyMigrationManifest
{
    /** @return list<string> */
    public static function files(): array
    {
        return [
            '0001_01_01_000000_create_users_table.php',
            '2026_10_25_000004_add_tenant_to_users_table.php',
            '2026_10_25_000005_create_roles_table.php',
            '2026_10_25_000006_create_permisos_table.php',
            '2026_10_25_000007_create_usuario_rol_table.php',
            '2026_10_25_000008_create_rol_permiso_table.php',
            '2026_10_25_000011_create_configuracion_inventario_table.php',
            '2026_10_25_000013_create_categorias_table.php',
            '2026_10_25_000014_create_ubicaciones_table.php',
            '2026_10_25_000015_create_productos_table.php',
            '2026_10_25_000016_create_lotes_table.php',
            '2026_10_25_000017_create_unidades_inventario_table.php',
            '2026_10_25_000018_create_existencias_table.php',
            '2026_10_25_000019_create_codigos_identificacion_table.php',
            '2026_10_25_000020_create_datos_bibliograficos_table.php',
            '2026_10_25_000021_create_proveedores_table.php',
            '2026_10_25_000022_create_producto_proveedor_table.php',
            '2026_10_25_000023_create_stock_movimientos_table.php',
            '2026_10_25_000024_create_bajas_table.php',
            '2026_10_25_000025_create_detalles_baja_table.php',
            '2026_10_25_000026_create_detalles_equipos_table.php',
            '2026_10_25_000027_create_mantenimientos_table.php',
            '2026_10_25_000028_create_ventas_table.php',
            '2026_10_25_000029_create_detalles_venta_table.php',
            '2026_10_25_000030_create_pagos_table.php',
            '2026_10_25_000031_create_idempotencias_table.php',
            '2026_10_25_000032_create_prestamos_table.php',
            '2026_10_25_000033_create_detalles_prestamos_table.php',
            '2026_10_25_000034_create_importaciones_csv_table.php',
            '2026_11_05_000001_create_ferreteria_organization_tables.php',
            '2026_11_05_000002_create_transferencias_tables.php',
            '2026_11_11_000001_create_usuario_almacen_table.php',
            '2026_11_17_000001_add_manager_operational_access_to_users.php',
            '2026_11_17_000001_create_solicitudes_retiro_venta_table.php',
            '2026_11_17_000002_require_password_change_for_new_tenant_admins.php',
            // This is a one-time data backfill that queries central tenants.estado.
            // Existing users carry the resulting debe_cambiar_password value
            // when copied, so it must not run against the tenant ID-only anchor.
            '2026_11_19_000001_add_product_details_to_productos_table.php',
            '2026_11_19_000002_add_product_warehouse_status_and_image.php',
            '2026_11_21_000001_create_compras_tables.php',
            '2026_11_21_000002_create_cierres_caja_table.php',
            '2026_12_01_000001_add_measurement_and_packaging_to_productos_table.php',
            '2026_12_02_000001_enforce_tenant_stock_negative_setting.php',
            '2026_12_02_000002_enforce_tenant_integrity_for_stock.php',
        ];
    }
}
