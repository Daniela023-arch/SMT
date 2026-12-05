<?php

namespace App\Services;

/**
 * Parent-before-child order for copying tenant-owned rows out of the legacy
 * shared database. TenantLegacyDataMigrationService executes these phases.
 */
class TenantDataMigrationManifest
{
    /** @return array<string, list<string>> */
    public static function phases(): array
    {
        return [
            'Identidad y organización' => [
                'users', 'roles', 'usuario_rol', 'rol_permiso', 'configuraciones_tenant',
                'establecimientos', 'almacenes', 'usuario_establecimiento', 'usuario_almacen', 'auditoria',
            ],
            'Catálogo' => [
                'categorias', 'proveedores', 'productos', 'producto_proveedor', 'unidades_inventario',
                'datos_bibliograficos', 'codigos_identificacion', 'ubicaciones', 'lotes',
            ],
            'Existencias y movimientos' => [
                'configuracion_inventario', 'producto_almacen', 'existencias', 'stock_movimientos',
                'bajas', 'detalles_baja', 'detalles_equipos', 'mantenimientos',
            ],
            'Operación y documentos' => [
                'compras', 'compra_detalles', 'ventas', 'detalles_venta', 'pagos', 'cierres_caja',
                'transferencias', 'transferencia_detalles', 'prestamos', 'detalles_prestamos',
                'solicitudes_retiro_venta', 'importaciones_csv', 'idempotencias',
            ],
        ];
    }

    /** @return list<string> */
    public static function excludedOrRequiresSeparatePlan(): array
    {
        return [
            'tenants', 'permisos', 'modulos', 'modulos_tenant', 'planes_suscripcion',
            'suscripciones_tenant', 'pagos_suscripcion', 'eventos_webhook', 'password_reset_tokens', 'sessions',
        ];
    }
}
