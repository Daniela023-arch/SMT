# Migración a Database per Tenant

## Estado de implementación

El alta de un tenant nuevo agenda, después del commit central, la creación de una base/rol PostgreSQL propios, el baseline y los permisos locales; copia también los usuarios y roles de ese tenant si ya existe un administrador asignado. Los seis tenants que existían en la base compartida fueron migrados el 5 de diciembre de 2026 a bases propias. La base compartida se conserva intacta como respaldo/fuente histórica; las peticiones de esos tenants ya usan sus bases aisladas. Las cuentas tenant conservan una réplica de identidad en la tabla central `users`; retirarla requiere migrar referencias y claves foráneas centrales.

El panel de superadministración consulta metadatos centrales del tenant y el estado de aprovisionamiento. La vista de Supervisión usa el directorio mínimo de acceso (correo y estado) y limita la bitácora a acciones de superadministradores. No debe consultar ventas, existencias, movimientos, transferencias, roles ni asignaciones operativas de las bases tenant.

No ejecutar `migrate:fresh`, borrar la base actual ni eliminar información. La migración de metadatos `2026_12_03_000001_add_tenant_database_provisioning_metadata` es aditiva y debe respaldarse antes de aplicarla a datos reales.

## Arquitectura objetivo

- `central`: tenants, usuarios superadministradores, planes, suscripciones, pagos de plataforma, proveedores de plataforma, configuraciones y directorio mínimo para resolver el acceso.
- Una base PostgreSQL por tenant, dentro del mismo servicio `db` de Docker. Cada una tendrá un rol PostgreSQL exclusivo y el rol `PUBLIC` no tendrá acceso de conexión.
- `tenant_provisioner`: credencial separada, usada solo para crear roles y bases. No usarla para consultas de negocio.
- `tenant`: conexión dinámica que `TenantDatabaseService::withTenantConnection` configura solo durante una operación autorizada, cambia temporalmente la conexión predeterminada para que `DB::table()` y `DB::transaction()` también usen el tenant, y la restaura/purga al salir incluso si ocurre una excepción.

## Variables de entorno para aprovisionar tenants nuevos

Configurar en `.env` local (no versionar credenciales). Las contraseñas deben ser aleatorias, distintas y de al menos 32 caracteres:

```dotenv
DB_BOOTSTRAP_USERNAME=multiverse_bootstrap
DB_BOOTSTRAP_PASSWORD=<secreto-bootstrap-local>
DB_USERNAME=multiverse_runtime
DB_PASSWORD=<secreto-runtime-local>
DB_PROVISIONER_USERNAME=multiverse_provisioner
DB_PROVISIONER_PASSWORD=<secreto-aleatorio-de-64-caracteres>
DB_TENANT_DATABASE_PREFIX=tenant
DB_TENANT_ROLE_PREFIX=tn_app
```

`DB_BOOTSTRAP_USERNAME` y `DB_BOOTSTRAP_PASSWORD` son la cuenta administrativa del contenedor PostgreSQL; `DB_USERNAME`/`DB_PASSWORD` son para consultas de la app y no deben tener `SUPERUSER`, `CREATEDB` ni `CREATEROLE`. `DB_PROVISIONER_USERNAME`/`DB_PROVISIONER_PASSWORD` se usan solo para crear bases y roles tenant. Nunca reutilizar la cuenta bootstrap para peticiones de Laravel.

En volúmenes nuevos, `docker/postgres/init/10-application-roles.sql` crea los roles con privilegios separados, transfiere los objetos del esquema `public` a la cuenta runtime y elimina acceso público innecesario. El contenedor sigue siendo un único servicio PostgreSQL. Para un volumen que ya existía antes de añadir el script, se puede ejecutar una sola vez tras revisar el respaldo: `docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/10-application-roles.sql'`. El script es idempotente y no borra datos. Si faltan credenciales de aprovisionamiento, el alta central se conserva, el aprovisionamiento queda marcado como fallido y puede reintentarse luego de corregir `.env`.

## Comandos y corte de datos

El comando `php artisan platform:migrate-central --pretend` revisa migraciones de `database/migrations/central`; `php artisan tenants:migrate --pretend` revisa actualizaciones para las bases tenant listas. Sin `--pretend`, aplican cambios solo a sus respectivas conexiones. El comando tenant recorre tenants listos y también acepta un ID: `php artisan tenants:migrate 12`. La aprobación crea el tenant central dentro de una transacción y, después del commit, ejecuta automáticamente `TenantDatabaseProvisioningService::prepareSchema`. Si ese paso falla, el registro central permanece y puede reintentarse con `php artisan tenants:provision 12`, que solo acepta tenants nuevos/fallidos y rechaza los `legacy_shared` para no crear bases vacías a tenants que ya tienen datos compartidos.

El estado `provisioning_status=ready` significa que la base/esquema, identidad y datos operativos iniciales están preparados; no activa el servicio comercial, que sigue dependiendo de pago/onboarding. Las rutas tenant autenticadas entran al contexto aislado antes de los controles de rol y Livewire. Los modelos operativos (`TenantModel`) y consultas directas dentro de ese contexto apuntan a la base tenant. El traslado de datos existentes ya se realizó y dejó validaciones de conteo por tabla.

1. Completar la auditoría de consultas de módulos, reportes, webhooks, comandos y relaciones entre usuarios; confirmar que cada acceso central/tenant esté explícito también fuera de peticiones HTTP.
2. Retirar las réplicas de identidad tenant de `central.users` solo después de migrar o rediseñar las claves foráneas centrales que todavía apuntan a esas cuentas.
3. Ampliar las verificaciones automatizadas de aislamiento entre dos tenants y cubrir autenticación, proveedor con varios negocios, pagos y webhooks.

La clasificación inicial tabla por tabla está en [tenant-table-classification.md](tenant-table-classification.md). Las tablas mixtas y las FK entre dominios deben resolverse antes de activar una conexión tenant.

El directorio `database/migrations/tenant` contiene un baseline que reutiliza únicamente las migraciones operativas seleccionadas en `TenantLegacyMigrationManifest`. Crea tablas del negocio y un ancla local de ID para mantener las FK; no copia datos de registro, planes, suscripciones, módulos de plataforma ni metadatos de conexión. `TenantMigrationService::migrateInitial` crea el ancla y siembra permisos operativos y configuraciones predeterminadas. El aprovisionamiento automático y las peticiones autenticadas de tenants `ready` ya usan este esquema. Los tenants `legacy_shared` siguen atendiendo desde la base actual hasta completar un traslado verificado.

Para revisar conteos sin mover datos: `php artisan tenants:plan-data-migration 1`. El reporte excluye valores de filas y muestra conteos por `tenant_id`, relaciones FK de tablas detalle sin esa columna y referencias externas. Valida las FK compuestas `(id, tenant_id)` y bloquea las que no puede interpretar; también detecta tablas requeridas ausentes. El manifiesto define el orden de copia por fases.

La regla de identidad propuesta es conservar en central las filas globales de `users` y `roles` (`tenant_id IS NULL`) y copiar a cada base solo las filas con el `tenant_id` correspondiente. `usuario_rol` se copia por su `tenant_id`, validando que el usuario y el rol pertenezcan al mismo negocio. `rol_permiso` no tiene `tenant_id`: se filtra por roles del tenant, y sus permisos deben existir primero en el catálogo local sembrado con IDs estables. La copia debe conservar IDs y ajustar secuencias. Las sesiones y tokens de recuperación requieren un plan separado junto al cambio del proveedor de autenticación.

El migrador `TenantLegacyDataMigrationService` copia usuarios, roles, permisos, configuración, catálogo, existencias, movimientos, ventas y documentos, preserva IDs y verifica conteos por tabla. En los registros de auditoría cuyo autor era una cuenta global/de otro tenant, copia el nombre a `usuario_nombre_snapshot` y deja nulo el FK local. Ante un fallo, conserva la base fuente, devuelve el tenant a `legacy_shared` y permite reintentar; no borra recursos parciales.

## Traslado de tenants existentes

Los seis tenants legados están migrados y `ready`. Antes del corte se guardó un respaldo completo en `storage/app/private/db-backups/pre-tenant-data-migration-20261205.dump` (ignorado por Git). La aplicación se mantuvo en un único servicio PostgreSQL de Docker; cada tenant recibió su base y rol propio. La validación comprobó propiedad de base, rol sin privilegios `SUPERUSER`/`CREATEDB`/`CREATEROLE`, usuarios, directorio de acceso, auditorías y cantidades operativas.

Para un futuro entorno con tenants legados pendientes, primero guarda un respaldo externo de PostgreSQL, revisa cada plan (`tenants:plan-data-migration {id}`), luego migra un tenant a la vez o todos los `legacy_shared`:

```powershell
docker compose up -d
docker compose exec app php artisan tenants:plan-data-migration 1
docker compose exec app php artisan tenants:migrate-legacy-data 1
# Para migrar todos los pendientes, omite el ID:
docker compose exec app php artisan tenants:migrate-legacy-data
```

El migrador pausa brevemente el acceso del negocio mientras copia y valida. En error, la fuente compartida queda intacta y el tenant vuelve automáticamente a su ruta anterior. No ejecutar `migrate:fresh` ni borrar bases manualmente.

Se añadió la migración central aditiva `2026_12_04_000001_create_tenant_user_directory_table` y el modelo `TenantUserDirectory`. Este directorio central guarda el identificador local, el correo y el estado de acceso de cada usuario tenant; no almacena contraseñas ni tiene una FK cruzada a la base del negocio. El proveedor `TenantAwareUserProvider` usa el directorio para resolver correo/tenant y valida la contraseña en la base tenant; las cuentas de plataforma siguen en central.

La tabla `tenants` conserva `database_password` cifrada por el cast de Laravel. Nunca registrar ni mostrar ese valor. Los errores de aprovisionamiento guardan solo un mensaje genérico; el detalle técnico se envía al logger de la aplicación.

La restauración de conexión ya se aplica al aprovisionamiento, migraciones iniciales, seeders, autenticación, recuperación de contraseña y peticiones tenant aisladas. El middleware global `ResetTenantConnectionState` y los eventos de cola purgan conexiones y credenciales dinámicas al inicio/final de cada petición y trabajo. Solo tenants `ready` usan su base durante las rutas protegidas; tenants nuevos o futuros `legacy_shared` no se activan hasta estar preparados. En el Docker local se separaron la cuenta central de ejecución (`multiverse_runtime`), la cuenta de aprovisionamiento (`multiverse_provisioner`) y la cuenta bootstrap del contenedor; runtime no es superusuario y no tiene `CREATEDB` ni `CREATEROLE`.

Los modelos operativos ahora extienden `TenantModel`. Solo resuelven a la conexión `tenant` dentro de un `TenantConnectionContext` creado explícitamente por `TenantDatabaseService::withTenantConnection`; fuera de ese alcance conservan la conexión compartida heredada para compatibilidad. Durante ese mismo alcance, la conexión predeterminada cambia temporalmente a `tenant` para que consultas directas y transacciones tampoco caigan en la base común. Los modelos de plataforma extienden `CentralModel` y permanecen en `central`. `TenantAwareUserProvider` valida cuentas tenant `ready` desde su base y restablece contraseñas allí; `EnsureAuthenticatedTenantDatabase` activa el contexto antes de middleware de roles, onboarding y Livewire. `EnsureTenant` mantiene compatibilidad para futuros tenants `legacy_shared` y rechaza aprovisionamientos incompletos.
