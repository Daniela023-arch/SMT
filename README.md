# MULTIVERSE

Sistema web multi-tenant para la operación de ferreterías con varios almacenes y sucursales. La aplicación principal está en la raíz del repositorio (`SMT/`) y usa Laravel 13, PHP 8.3+, Livewire 4, Flux, Tailwind CSS, Vite 8 y PostgreSQL. La interfaz prototipo de React/TanStack Start se conserva por separado en `docs/multiverse-ferreterias`.

## Arquitectura y funcionalidades

MULTIVERSE administra ferreterías con múltiples empresas (*tenants*), usuarios, sucursales y almacenes. La interfaz web utiliza Blade, Livewire, Flux, Tailwind CSS y Vite; PostgreSQL almacena los datos y Docker Compose levanta la aplicación (`app`, `nginx`, `vite`) junto con el servicio de base de datos (`db`).

La plataforma usa una base de datos central (`central`) para gestionarse. Los negocios nuevos cuentan con una base PostgreSQL y un rol independientes (`tenant`); algunos negocios heredados pueden seguir usando la base compartida. Al aprobar un tenant nuevo, el sistema aprovisiona su base y su rol dentro del mismo servicio PostgreSQL de Docker (no se crea un contenedor por negocio), ejecuta las migraciones iniciales y prepara sus identidades de acceso. La descripción técnica, los comandos y las precauciones están en [docs/database-per-tenant.md](docs/database-per-tenant.md).

Módulos y capacidades principales:

- **Sitio público:** presenta el sistema, compara los planes vigentes, permite enviar solicitudes de acceso, ofrece contacto, preguntas frecuentes, aviso de privacidad, términos y política de reembolsos, e incluye al asistente **Tornillo** en modo público (`/ayuda/tornillo`).
- **Superadministración:** dashboard global con filtros por periodo, solicitudes de alta, inventarios/tenants, gestión de usuarios (incluidas cuentas aisladas por tenant y recuperación de acceso), módulos, planes (precios, límites de sucursales y avisos por correo ante cambios), suscripciones, promociones, reportes globales con supervisión y configuración de la plataforma.
- **Activación y administración del tenant:** onboarding inicial y pantalla de bienvenida (`/configuracion-inicial`, `/bienvenida`) con personalización visual (logotipo y colores), gestión de personal, roles, permisos por módulo para gerentes (personal, reportes, cortes de caja y compras), sucursales, almacenes, ubicaciones y categorías.
- **Operación:** catálogo de productos con unidades y descripción, inventario por almacén y ubicación, lector/escáner por código, punto de venta con turnos de caja (apertura, pausa/reanudación de caja, cobros, cancelaciones, autorización gerencial de retiros y cortes de caja), compras y recepciones con detalle, además de transferencias (`/transferencias`, accesibles por ruta según permisos y módulo habilitado).
- **Reportes e importación:** consultas operativas con filtros, paginación y vista imprimible/exportación a PDF, así como carga masiva de productos desde CSV.
- **Asistente Tornillo:** chat contextual integrado en el espacio operativo del tenant (`/tornillo`, `/tornillo/opciones`, `/tornillo/sugerencias`) para guías de navegación y consultas de ventas, compras, turno de caja y existencias por nombre o SKU, respetando el rol, las sucursales y los permisos del usuario.
- **API de inventario:** consulta productos por SKU o código de barras respetando el tenant, almacén y permisos autorizados.

Las interfaces incluyen diseño adaptable para escritorio, tabletas y teléfonos, además de selector de tema claro/oscuro. El servicio funciona en línea y requiere conexión activa a internet para iniciar sesión y operar. Las solicitudes para cambiar de plan o periodicidad de suscripción se envían a [multiversgpt@gmail.com](mailto:multiversgpt@gmail.com).

## Inicio rápido con Docker

Requisitos: Git y Docker Desktop (o Docker Engine) con Docker Compose habilitado.

Desde la raíz del proyecto (`SMT/`), en PowerShell:

```powershell
Copy-Item .env.example .env
```

Edita el archivo `.env` (no `.env.example`) y configura secretos aleatorios, distintos y de al menos 32 caracteres para `DB_BOOTSTRAP_PASSWORD`, `DB_PASSWORD` y `DB_PROVISIONER_PASSWORD`. Usa `DB_BOOTSTRAP_USERNAME=multiverse_bootstrap`, `DB_USERNAME=multiverse_runtime` y `DB_PROVISIONER_USERNAME=multiverse_provisioner`. El usuario runtime de Laravel no puede crear bases ni roles; el provisioner se reserva para aprovisionar tenants. Deja `APP_ENV=local` para habilitar los datos demo y configura `APP_URL=http://localhost:8081` si accedes por Docker. No compartas `.env` ni subas secretos al repositorio.

Después ejecuta:

```powershell
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan platform:migrate-central
docker compose exec app php artisan db:seed
docker compose exec app php artisan tenants:migrate
```

Abre la aplicación en [http://localhost:8081](http://localhost:8081), puerto publicado por el servicio `nginx` en [`compose.yaml`](compose.yaml). PostgreSQL se publica en `127.0.0.1:5434` y Vite en el puerto `5173`. Si ajustas los puertos en `compose.yaml` por conflictos locales, usa los que definas en tu archivo. El entrypoint del contenedor `app` instala las dependencias PHP desde `composer.lock` cuando faltan o cambia el lockfile, y el servicio `vite` compila y sirve los recursos del frontend.

En un volumen nuevo, el script de inicialización de PostgreSQL (`docker/postgres/init/10-application-roles.sql`) crea los roles separados automáticamente. En un volumen existente, aplica una vez el paso documentado en [database-per-tenant.md](docs/database-per-tenant.md) después de respaldar la base. Desde entonces, al aprobar un tenant nuevo, MULTIVERSE crea automáticamente su base y rol PostgreSQL dentro del mismo servicio Docker, aplica el esquema y prepara sus identidades. La cuenta de aprovisionamiento tiene `CREATEDB`/`CREATEROLE`, sin ser superusuario; el usuario normal de Laravel no tiene esos permisos. Si falla el aprovisionamiento, la ficha central se conserva y se puede reintentar con `docker compose exec app php artisan tenants:provision ID`. Los tenants heredados no reciben bases vacías automáticamente.

Comandos útiles:

```powershell
docker compose ps
docker compose logs -f app
docker compose down
```

`docker compose down` detiene y elimina los contenedores, pero conserva los datos del volumen de PostgreSQL. Para borrar también la base local de Docker se tendría que eliminar el volumen `postgres_data`; eso borra sus datos.

## Ejecución directa en la computadora

Requisitos: PHP 8.3 o superior, Composer 2, Node.js 22+ con npm y PostgreSQL. En este modo, configura `.env` para conectar Laravel a PostgreSQL en el puerto publicado por Compose (`5434` en [`compose.yaml`](compose.yaml)) o al puerto de tu instalación local.

```powershell
Copy-Item .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan platform:migrate-central
php artisan db:seed
php artisan tenants:migrate
```

En una terminal inicia Laravel:

```powershell
php artisan serve
```

En otra terminal inicia Vite:

```powershell
npm run dev
```

También puedes iniciar los servicios locales de desarrollo desde una sola terminal con `composer run dev` o compilar los recursos una sola vez con `npm run build`.

La aplicación queda en [http://localhost:8000](http://localhost:8000). Mientras uses `npm run dev`, mantén ambas terminales abiertas para que Vite compile y actualice CSS/JavaScript durante el desarrollo.

## Cuentas y datos de demostración

Con `APP_ENV=local`, `php artisan db:seed` ejecuta `DatabaseSeeder` y crea los datos demo (superadministrador, planes, tenants, catálogo, existencias, operaciones, solicitudes, promociones y usuarios). Las credenciales de referencia están en [USUARIOS_DEMO_MULTIVERSE.md](USUARIOS_DEMO_MULTIVERSE.md).

Si además deseas poblar los datos y cuentas de prueba específicos del asistente **Tornillo** en `ferreteria-alfa` (en `APP_ENV=local`), ejecuta:

```powershell
php artisan db:seed --class=TornilloDemoSeeder
```

Por defecto, los seeders usan `demo1234` para cuentas nuevas (`SUPERADMIN_PASSWORD` para el superadministrador y `DEMO_TENANT_PASSWORD` para usuarios de tenant permiten cambiarlo en `.env`). Si una cuenta ya existía, el seeder conserva su contraseña; volver a sembrar no la restablece. Estas cuentas y contraseñas son solo para desarrollo local.

Perfiles principales:

- **Superadministrador:** configura y supervisa la plataforma global.
- **Administrador del tenant:** administra la empresa, sus usuarios, sucursales, almacenes y operación completa.
- **Gerente:** consulta y opera según las sucursales y módulos habilitados por el administrador (personal, reportes, cortes de caja y compras).
- **Encargado de ventas:** registra ventas, pagos y cortes de caja en los almacenes/cajas asignados, con opción de pausar y reanudar su caja.
- **Encargado de almacén:** administra inventario, existencias y transferencias en los almacenes asignados.

Para volver a insertar los datos de prueba en una base existente:

```powershell
php artisan db:seed
```

Dentro de Docker, antepón `docker compose exec app` al comando. Los seeders de demostración están protegidos para ejecutarse solamente en `APP_ENV=local`.

## Pruebas y calidad

```powershell
php artisan test
```

Con Docker:

```powershell
docker compose exec app php artisan test
```

Las pruebas automatizadas (Pest) usan SQLite en memoria según [`phpunit.xml`](phpunit.xml). Para ejecutar la verificación completa definida en [`composer.json`](composer.json) (limpieza de configuración, Pint, PHPStan y Pest), usa:

```powershell
composer test
```

También puedes correr por separado `composer lint:check` (Pint) y `composer types:check` (PHPStan).

## API del lector de inventario

La aplicación incluye una consulta JSON autenticada para buscar un producto por SKU o código de barras dentro del almacén autorizado:

```text
GET /api/establecimientos/{establecimiento}/almacenes/{almacen}/producto?codigo={sku_o_codigo}
```

La respuesta se limita al tenant y almacén permitidos por la sesión. Consulta el detalle de autorización, parámetros y respuestas en [docs/api-inventario.md](docs/api-inventario.md).

## Integración de suscripciones

El checkout de suscripción y las renovaciones utilizan PayPal. Configura en `.env` `PAYPAL_MODE=sandbox`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID` y `PAYPAL_BRAND_NAME`; Laravel los lee desde [`config/services.php`](config/services.php) y recibe notificaciones en `/webhooks/paypal`. (Nota: `.env.example` conserva variables de referencia `MERCADOPAGO_*`, pero la integración activa en el código corresponde a PayPal).

El `WEBHOOK_ID` se obtiene al registrar el webhook en PayPal y debe corresponder al webhook configurado para la URL pública del entorno. Para una demostración escolar usa credenciales Sandbox; no compartas secretos ni actives credenciales Live. Para enviar por correo accesos temporales, avisos de cambio de precio y avisos de renovación, configura también SMTP con `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` y `MAIL_FROM_ADDRESS`. Sin SMTP configurado, la aprobación puede completarse sin que el correo se entregue.

## Avisos de renovación

El programador de Laravel ejecuta `suscripciones:avisar-renovaciones` cada hora. Para que funcione de manera automática, el servidor debe ejecutar `php artisan schedule:run` cada minuto. Comprueba la programación con:

```bash
docker compose exec app php artisan schedule:list
```

Configura SMTP, la URL pública de la aplicación y el webhook de PayPal antes de activar los avisos. Una ejecución manual puede enviar correos reales a las suscripciones elegibles. Las condiciones, limitaciones y verificaciones están en [docs/avisos-renovacion.md](docs/avisos-renovacion.md).

## Actualización en AWS EC2

El repositorio incluye un flujo de GitHub Actions que ejecuta pruebas y puede desplegar mediante AWS Systems Manager y autenticación OIDC. El despliegue automático solo se ejecuta si está habilitado y configurado; hacer `push` por sí solo no garantiza que AWS se actualice. Revisa [el flujo](.github/workflows/deploy.yml) y [el script de despliegue](scripts/deploy/multiverse-deploy.sh) antes de habilitarlo.

Para una actualización manual, comprueba la rama, los cambios locales del servidor y el respaldo antes de descargar los cambios. Los pasos posteriores dependen de si cambiaron dependencias, recursos frontend, migraciones o configuración del servidor. No reemplaces los archivos de configuración locales de EC2 sin revisarlos.

El código y los datos se almacenan por separado: actualizar el repositorio no copia a AWS los usuarios ni los negocios creados en localhost. La importación general de negocios con bases independientes sigue pendiente de completar y verificar; no uses las herramientas parciales como si fueran una migración completa.
## Operación de bases de datos por tenant

Los tenants nuevos aprobados se aprovisionan automáticamente en una base PostgreSQL y un rol propios dentro del mismo servicio `db`; no se crea un contenedor por negocio. El tenant solo queda listo cuando la base, el esquema y la identidad inicial están preparados. Para actualizar migraciones de todos los tenants listos, ejecuta `docker compose exec app php artisan tenants:migrate`; el comando también acepta un ID para actualizar solo un tenant. Si falla el alta, corrige la configuración y reintenta con `docker compose exec app php artisan tenants:provision ID`.

Para revisar migraciones centrales o planear/trasladar datos legados existen también `platform:migrate-central`, `tenants:plan-data-migration` y `tenants:migrate-legacy-data`. No ejecutes `migrate:fresh` ni migres datos heredados sin respaldo y sin revisar primero el plan. Los detalles de conexiones, roles, migraciones y traslado están en [docs/database-per-tenant.md](docs/database-per-tenant.md).

## Documentación del proyecto

- [Modelo de datos, diccionario y normalización](docs/modelo-datos.md)
- Diagramas entidad-relación: [base central](docs/modelo-er-central.mmd), [base tenant](docs/modelo-er-tenant.mmd) y [archivo editable Draw.io](docs/modelo_entidad_relacion.drawio)
- [Diagramas de contexto, casos de uso, estados, arquitectura y actividades](docs/diagramas/README.md)
- [Contrato del endpoint del lector](docs/api-inventario.md)
- [Avisos de renovación de PayPal](docs/avisos-renovacion.md)
- [Plan de pruebas y evidencias de 6.º semestre](docs/plan-pruebas-y-evidencias-6to.md)
- [Cuentas de demostración](USUARIOS_DEMO_MULTIVERSE.md)
- [Notas de adaptación visual](CAMBIOS_INTERFACES_MULTIVERSE.md)
- [Documentación adicional y prototipo de interfaz](docs/README.md)

## Alcance

Este repositorio contiene la aplicación Laravel y un prototipo de interfaz independiente. La documentación describe la implementación que existe en el código; los datos de demostración sirven para desarrollo y no son datos de operación real. El despliegue en internet y la configuración de producción quedan fuera de esta guía.
