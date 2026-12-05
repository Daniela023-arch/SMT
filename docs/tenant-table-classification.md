# Clasificación inicial de tablas para Database per Tenant

La clasificación se basa en las migraciones y modelos existentes. Es una guía de diseño; todavía no mueve datos ni autoriza a borrar tablas. Antes de ejecutar una transferencia se debe comparar con el esquema y los registros reales de cada tenant.

Los modelos de plataforma (`Tenant`, planes, suscripciones, pagos de plataforma, módulos, promociones, solicitudes de inventario, configuración, permisos de referencia y eventos de webhook) usan explícitamente la conexión `central` mediante `CentralModel`. Los modelos operativos usan `TenantModel`: conservan la conexión compartida heredada fuera de un alcance explícito y pasan a `tenant` dentro de `TenantConnectionContext`. Las peticiones autenticadas de tenants `ready` ya activan ese alcance antes de los controles de rol y Livewire; los tenants `legacy_shared` siguen temporalmente en la base compartida. `TenantAwareUserProvider` resuelve cuentas de tenants listos mediante el directorio central y valida la contraseña en la base tenant. `TenantUser` representa las filas locales de usuario dentro de ese alcance. El catálogo de permisos se replica en cada esquema tenant con IDs estables y `TenantPermiso` representa esa copia local. `Idempotencia` usa la conexión tenant para operaciones locales; las filas heredadas sin `tenant_id` aún requieren clasificación antes del corte.

## Central: administración de plataforma

| Tablas | Tratamiento objetivo |
|---|---|
| `tenants`, `tenant_user_directory`, `tipos_inventario`, `solicitudes_inventario` | Registro y ciclo de alta de negocios. `tenant_user_directory` es un localizador de acceso sin contraseñas; referencia el ID del usuario en la base del negocio. `tenants` agrega la referencia y estado de aprovisionamiento. |
| `planes_suscripcion`, `suscripciones_tenant`, `pagos_suscripcion` | Planes y facturación de la plataforma. |
| `promociones_suscripcion`, `asignaciones_promocion`, `promociones_publicas` | Promociones comerciales y su aplicación a suscripciones. |
| `configuraciones_plataforma`, `modulos`, `modulos_tenant` | Configuración y módulos habilitados por tenant. |
| `eventos_webhook` | Recepción idempotente de eventos de PayPal/Mercado Pago de la plataforma. |
| `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` | Infraestructura de Laravel. Los trabajos deben cargar y restablecer el contexto del tenant explícitamente. |
| `migrations` | Un repositorio central para migraciones centrales y otro dentro de cada base tenant para su esquema; la tabla heredada actual conserva el historial compartido durante el corte. |

## Tenant: operación de cada negocio

Estas tablas viven solo en la base de su tenant. Los IDs de otro negocio no deben aparecer en sus filas.

| Área | Tablas |
|---|---|
| Acceso y organización | `users` del negocio, `roles` del negocio, `usuario_rol`, `establecimientos`, `almacenes`, `usuario_establecimiento`, `usuario_almacen`, `configuraciones_tenant`, `auditoria` |
| Catálogo e inventario | `categorias`, `ubicaciones`, `productos`, `producto_almacen`, `lotes`, `unidades_inventario`, `existencias`, `codigos_identificacion`, `datos_bibliograficos`, `configuracion_inventario`, `stock_movimientos` |
| Compras y proveedores comerciales | `proveedores`, `producto_proveedor`, `compras`, `compra_detalles` |
| Ventas y caja | `ventas`, `detalles_venta`, `pagos` (pagos POS), `cierres_caja`, `solicitudes_retiro_venta` |
| Otros movimientos | `bajas`, `detalles_baja`, `detalles_equipos`, `mantenimientos`, `prestamos`, `detalles_prestamos`, `transferencias`, `transferencia_detalles`, `importaciones_csv`, `idempotencias` del negocio |

`auditoria` es operativa por `tenant_id`, pero la revisión de la base actual encontró registros de cuatro tenants cuyo actor está ligado a un usuario global (sin `tenant_id`). El esquema tenant incorpora `usuario_nombre_snapshot`; al copiar una auditoría cuyo autor no pertenece al negocio, el migrador debe guardar ahí el nombre y dejar `usuario_id` nulo. Para autores del propio negocio, conserva la FK local y el ID. No crear en la base tenant una FK a un usuario global.

Las tablas de detalle (`compra_detalles`, `transferencia_detalles` y pivotes sin `tenant_id`) deben seguir la pertenencia de su tabla padre mediante una FK local. No se debe inferir un tenant desde un valor enviado por el navegador.

## Tablas mixtas que requieren una migración especial

- `users`: hoy combina usuarios globales y usuarios de negocio. La cuenta del superadministrador queda central; usuarios y contraseñas de cada negocio pasan a su base. Ya existen un directorio central mínimo y un proveedor que resuelve el tenant y valida contraseñas locales para tenants listos. Falta copiar y reconciliar las cuentas de cada tenant heredado, incluyendo correo/estado en el directorio, antes de cambiar su estado de enrutamiento.
- `roles`: separar roles globales (si los hay) de roles creados para un negocio. El baseline tenant ya siembra el catálogo de permisos de referencia con IDs estables; para los tenants heredados aún se deben copiar y validar roles, pivotes y asignaciones locales.
- `idempotencias`: separar claves de cobros/webhooks de plataforma de idempotencias de ventas e inventario. No reutilizar una misma clave entre tenants.
- `password_reset_tokens` y `sessions`: revisar cómo identificar al usuario tenant cuando sus IDs no son globales. No trasladarlas sin estrategia de sesiones y restablecimiento.
- `permisos` y `modulos`: son catálogos de plataforma; una base tenant no debe depender de una FK entre bases. Copiar permisos de referencia como catálogo inmutable o resolverlos por clave.
- `proveedores`: el modelo actual representa proveedores de mercancía de una ferretería. No es el proveedor de plataforma que administra varios negocios. Ese vínculo de plataforma necesita una entidad central separada y autorización por tenant.

## Dependencias que deben quedar dentro de la misma base

Los FK actuales que apuntan a `tenants`, `users`, `planes_suscripcion`, `modulos` o `permisos` no pueden cruzar bases. Al crear migraciones tenant nuevas:

1. Quitar FKs tenant → `tenants`; el middleware valida el tenant central y cada conexión solo puede apuntar a una base asignada.
2. Mantener FKs entre entidades operativas del mismo tenant (producto-existencia, venta-detalle, compra-detalle, etc.).
3. Guardar IDs de actores operativos en la base tenant. Las FK a usuarios deben ser locales.
4. Mantener planes, suscripciones y pagos de la plataforma solo en central; en operación consultar esos datos por servicios centrales autorizados.
5. Usar `tenant_id` local solo durante la compatibilidad/migración si aporta trazabilidad. Después se puede retirar en un cambio separado con respaldo y aprobación.

## Orden seguro del traslado

Respaldar la central; producir un conteo por tenant; crear y migrar una base vacía; copiar primero identidades y catálogos tenant, después ubicaciones/productos/proveedores, luego existencias y movimientos, y al final ventas/compras/traspasos con sus detalles; validar conteos, FK y saldos; habilitar lectura en sombra; comparar reportes; y solo entonces cambiar tráfico. Conservar los datos centrales originales durante el periodo de reversa. Borrar o limpiar filas operativas centrales requiere aprobación expresa.
