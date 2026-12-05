# Migraciones operativas por tenant

Este directorio contiene un baseline inicial tenant-only. Ese baseline reproduce una lista explícita de migraciones operativas históricas y añade un ancla local de tenant. No agregues migraciones centrales aquí ni incluyas tablas de suscripciones, pagos de plataforma o administración global.

`php artisan tenants:migrate --pretend` permite inspeccionar una actualización antes de aplicarla. El comando real afecta únicamente tenants cuyo estado sea `ready` y cuya conexión aislada esté configurada. El baseline inicial se ejecuta solo desde `TenantDatabaseProvisioningService::prepareSchema`; no migra registros ni activa el tenant. No ejecutar `migrate:fresh` ni rollback destructivo sobre estas bases.
