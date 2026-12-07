# Clasificación vigente de tablas — Database per Tenant

La clasificación corresponde a la arquitectura migrada: un servicio PostgreSQL en Docker, una base central y una base aislada por tenant. La base compartida se conserva como respaldo/historial; los tenants que ya están `ready` operan desde sus bases dedicadas. No se deben borrar bases ni datos históricos como parte de esta documentación.

Los modelos de plataforma usan `CentralModel`. Los modelos operativos usan `TenantModel` dentro de un `TenantConnectionContext` autorizado. `EnsureAuthenticatedTenantDatabase` configura la conexión antes de procesar rutas tenant; `ResetTenantConnectionState` limpia conexiones dinámicas al finalizar peticiones y trabajos. El aprovisionamiento usa una credencial privilegiada separada del usuario runtime.

## Base central

| Grupo | Tablas | Uso |
|---|---|---|
| Registro y alta | `tenants`, `tipos_inventario`, `solicitudes_inventario`, `tenant_user_directory` | Ficha, estado/provisión, giro, solicitud y directorio mínimo para resolver el acceso. El directorio guarda correo, estado e ID local; no guarda contraseñas ni tiene FK entre bases. |
| Plataforma y facturación | `planes_suscripcion`, `suscripciones_tenant`, `pagos_suscripcion` | Planes, ciclo de suscripción y pagos de la plataforma. |
| Módulos y promociones | `modulos`, `modulos_tenant`, `promociones_suscripcion`, `asignaciones_promocion`, `promociones_publicas` | Configuración comercial y funciones habilitadas para cada tenant. |
| Configuración e integración | `configuraciones_plataforma`, `eventos_webhook` | Parámetros generales e idempotencia/historial de webhooks de facturación, incluido PayPal. |
| Infraestructura Laravel | `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`, `migrations` | Cola, caché y control de migraciones centrales. Las tablas equivalentes pueden existir también en cada tenant. |
| Identidad heredada | `users` y roles globales requeridos por compatibilidad | La cuenta de plataforma se autentica en central. Algunas filas tenant todavía se conservan como réplica heredada por referencias antiguas; la identidad autorizada y la contraseña tenant se resuelven en su base propia. |

## Base de cada tenant

Cada base contiene datos de un solo negocio. El baseline incluye un ancla local `tenants(id)` para mantener relaciones migradas que esperan `tenant_id`; esta ancla no replica la ficha comercial central ni crea una relación física entre bases.

| Área | Tablas principales |
|---|---|
| Identidad y permisos locales | `users`, `roles`, `permisos` (catálogo replicado con IDs estables), `usuario_rol`, `rol_permiso`, `usuario_establecimiento`, `usuario_almacen`, `configuraciones_tenant`, `auditoria` |
| Organización | `establecimientos`, `almacenes`, `ubicaciones` |
| Catálogo e inventario | `categorias`, `productos`, `producto_almacen`, `lotes`, `unidades_inventario`, `codigos_identificacion`, `datos_bibliograficos`, `existencias`, `configuracion_inventario`, `stock_movimientos` |
| Proveedores y compras del negocio | `proveedores`, `producto_proveedor`, `compras`, `compra_detalles` |
| Ventas y caja | `ventas`, `detalles_venta`, `pagos` (pagos POS), `cierres_caja`, `solicitudes_retiro_venta` |
| Operación adicional | `bajas`, `detalles_baja`, `detalles_equipos`, `mantenimientos`, `prestamos`, `detalles_prestamos`, `transferencias`, `transferencia_detalles`, `importaciones_csv`, `idempotencias` operativas |

Los proveedores en esta arquitectura son proveedores de mercancía de una ferretería y viven en su tenant. Un registro de proveedor de plataforma con relaciones a varios negocios sería otra entidad central y no está representado por la tabla operativa `proveedores`.

## Relaciones y límites

- Las FK de datos operativos apuntan a tablas de la misma base tenant. No hay FK desde central a filas de una base tenant ni entre dos bases tenant.
- `tenant_user_directory.tenant_user_id` es una referencia lógica al ID local, no una FK entre bases. El correo es único para que el login encuentre el tenant sin confiar en un tenant enviado por el navegador.
- Los IDs de módulo y permiso se copian como catálogos de referencia estables donde una FK local los necesita; la aplicación no consulta esos registros tenant como fuente administrativa global.
- La columna local `tenant_id` y el ancla se mantienen por compatibilidad/integridad del esquema actual. No deben usarse para alternar conexiones ni autorizar acceso.
- Auditorías operativas pertenecen al tenant. Para un actor global sin cuenta local se conserva `usuario_nombre_snapshot`, sin crear una FK cruzada.
- Los webhooks de suscripción y pagos de plataforma son centrales. Los pagos POS y sus cierres permanecen en el tenant.

## Migraciones y mantenimiento

- `database/migrations/central`: cambios exclusivos de plataforma, ejecutados con `php artisan platform:migrate-central`.
- `database/migrations/tenant`: baseline y futuras migraciones operativas, ejecutadas con `php artisan tenants:migrate` sobre tenants `ready`.
- La lista de migraciones históricas permitidas para una base nueva está en `TenantLegacyMigrationManifest`; el aprovisionamiento agrega seeders indispensables y la identidad inicial del negocio.
- Antes de una migración de datos, se genera respaldo, se revisa el plan de conteos y se valida el resultado. No ejecutar `migrate:fresh`, eliminar bases ni limpiar la base compartida sin autorización expresa.
- La guía de aprovisionamiento, reintentos y migración heredada está en [database-per-tenant.md](database-per-tenant.md). La estructura ER actual está en [modelo-er-central.mmd](modelo-er-central.mmd) y [modelo-er-tenant.mmd](modelo-er-tenant.mmd).
