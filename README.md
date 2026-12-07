# MULTIVERSE

Sistema web para la operación de ferreterías con varios almacenes y sucursales. La aplicación principal está en la raíz del repositorio y usa Laravel 13, PHP 8.3+, Livewire 4 y PostgreSQL. La interfaz prototipo de React/TanStack Start se conserva por separado en `docs/multiverse-ferreterias`.

## Arquitectura y funcionalidades

MULTIVERSE es una aplicación Laravel para administrar ferreterías con varios usuarios, almacenes y sucursales. La interfaz web utiliza Blade, Livewire, Tailwind CSS y Vite; PostgreSQL almacena los datos y Docker Compose levanta la aplicación y el servicio de base de datos.

La plataforma usa una base de datos central para administrar la plataforma y una base PostgreSQL independiente por tenant. Al aprobar un tenant nuevo, el sistema aprovisiona su base y su rol, ejecuta las migraciones iniciales y prepara el acceso. Todos los tenants comparten el mismo servicio PostgreSQL de Docker; no se crea un contenedor por negocio. La descripción técnica, los comandos y las precauciones para la migración están en [docs/database-per-tenant.md](docs/database-per-tenant.md).

Módulos principales:

- **Sitio público:** presenta el sistema y los planes, y permite enviar solicitudes.
- **Superadministración:** administra tenants, usuarios de plataforma, módulos, planes, suscripciones, pagos y reportes globales.
- **Administración del tenant:** gestiona personal, roles, permisos, sucursales, almacenes y configuración del negocio.
- **Operación:** catálogo, categorías, marcas, inventario, movimientos, punto de venta, compras y transferencias.
- **Reportes e importación:** consultas operativas y carga masiva de productos desde CSV.
- **API de inventario:** consulta productos por SKU o código de barras respetando el tenant, almacén y permisos autorizados.

Las interfaces incluyen ajustes responsive para pantallas de escritorio, tabletas y teléfonos. El servicio funciona en línea y requiere una conexión activa a internet para iniciar sesión y usar el sistema. Las solicitudes para cambiar de plan o periodicidad de suscripción se envían a [multiversgpt@gmail.com](mailto:multiversgpt@gmail.com).

## Inicio rápido con Docker

Requisitos: Git y Docker Desktop con Docker Compose habilitado.

Desde la raíz del proyecto, en PowerShell:

```powershell
Copy-Item .env.example .env
```

Edita el archivo `.env` (no `.env.example`) y configura secretos aleatorios, distintos y de al menos 32 caracteres para `DB_BOOTSTRAP_PASSWORD`, `DB_PASSWORD` y `DB_PROVISIONER_PASSWORD`. Usa `DB_BOOTSTRAP_USERNAME=multiverse_bootstrap`, `DB_USERNAME=multiverse_runtime` y `DB_PROVISIONER_USERNAME=multiverse_provisioner`. El usuario runtime de Laravel no puede crear bases ni roles; el provisioner se reserva para aprovisionar tenants. Deja `APP_ENV=local` para habilitar los datos demo. No compartas `.env` ni subas secretos al repositorio.

Después ejecuta:

```powershell
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan platform:migrate-central
docker compose exec app php artisan db:seed
docker compose exec app php artisan tenants:migrate
```

Abre el puerto publicado por el servicio `nginx` en `compose.yaml`. En el Compose base es [http://localhost:8080](http://localhost:8080) y PostgreSQL se publica en `127.0.0.1:5433`; si cambiaste los puertos por conflictos locales, usa los que aparezcan en tu archivo. En este clon, la configuración local actual usa `8081` para la aplicación y `5434` para PostgreSQL. Docker Compose instala las dependencias PHP al iniciar el contenedor cuando hacen falta; el servicio `vite` atiende los recursos del frontend.

En un volumen nuevo, el script de PostgreSQL crea los roles separados automáticamente. En un volumen existente, aplica una vez el paso documentado en [database-per-tenant.md](docs/database-per-tenant.md) después de respaldar la base. Desde entonces, al aprobar un tenant nuevo, MULTIVERSE crea automáticamente su base y rol PostgreSQL dentro del mismo servicio Docker, aplica el esquema y prepara sus identidades. La cuenta de aprovisionamiento tiene `CREATEDB`/`CREATEROLE`, sin ser superusuario; el usuario normal de Laravel no tiene esos permisos. Si falla el aprovisionamiento, la ficha central se conserva y se puede reintentar con `docker compose exec app php artisan tenants:provision ID`. Los tenants demo o heredados no reciben bases vacías automáticamente.

Comandos útiles:

```powershell
docker compose ps
docker compose logs -f app
docker compose down
```

`docker compose down` detiene y elimina los contenedores, pero conserva los datos del volumen de PostgreSQL. Para borrar también la base local de Docker se tendría que eliminar el volumen `postgres_data`; eso borra sus datos.

## Ejecución directa en la computadora

Requisitos: PHP 8.3 o superior, Composer, Node.js/npm y PostgreSQL. En este modo, configura `.env` para conectar Laravel a PostgreSQL en el puerto publicado por Compose (`5433` en el Compose base; `5434` en este clon) o al puerto de tu instalación local.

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

La aplicación queda en [http://localhost:8000](http://localhost:8000). Mantén ambas terminales abiertas mientras trabajas. `php artisan serve` atiende Laravel; `npm run dev` compila y actualiza CSS/JavaScript durante el desarrollo.

## Cuentas y datos de demostración

Con `APP_ENV=local`, `php artisan migrate --seed` crea los datos demo incluidos por `DatabaseSeeder`, como tenants, usuarios, catálogo, existencias y operaciones de ejemplo. Las credenciales de referencia están en [USUARIOS_DEMO_MULTIVERSE.md](USUARIOS_DEMO_MULTIVERSE.md).

Por defecto, los seeders usan `demo1234` para cuentas nuevas (`SUPERADMIN_PASSWORD` para el superadministrador y `DEMO_TENANT_PASSWORD` para usuarios de tenant permiten cambiarlo en `.env`). Si una cuenta ya existía, el seeder conserva su contraseña; volver a sembrar no la restablece. Estas cuentas y contraseñas son solo para desarrollo local.

Perfiles principales:

- **Superadministrador:** configura y supervisa la plataforma global.
- **Administrador del tenant:** administra la empresa, sus usuarios, sucursales, almacenes y operación.
- **Gerente:** consulta y opera según los permisos que le concedió el administrador.
- **Encargado de ventas:** registra ventas en los almacenes/cajas asignados.
- **Encargado de almacén:** administra inventario y transferencias en los almacenes asignados.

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

La suite verifica flujos y servicios implementados. Para revisar formato y análisis estático, Composer también define `composer lint:check` y `composer types:check`.

## API del lector de inventario

La aplicación incluye una consulta JSON autenticada para buscar un producto por SKU o código de barras dentro del almacén autorizado:

```text
GET /api/establecimientos/{establecimiento}/almacenes/{almacen}/producto?codigo={sku_o_codigo}
```

La respuesta se limita al tenant y almacén permitidos por la sesión. Consulta el detalle de autorización, parámetros y respuestas en [docs/api-inventario.md](docs/api-inventario.md).

## Integración de suscripciones

El checkout de suscripción usa PayPal. Configura en `.env` `PAYPAL_MODE=sandbox`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID` y `PAYPAL_BRAND_NAME`; Laravel los lee desde `config/services.php`. El `WEBHOOK_ID` se obtiene al registrar el webhook en PayPal y debe corresponder al webhook configurado para la URL pública del entorno. Para una demostración escolar usa credenciales Sandbox; no compartas secretos ni actives credenciales Live. Para enviar por correo accesos temporales al aprobar solicitudes, configura también SMTP con `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` y `MAIL_FROM_ADDRESS`. Sin SMTP configurado, la aprobación puede completarse sin que el correo se entregue.

## Operación de bases de datos por tenant

Los tenants nuevos aprobados se aprovisionan automáticamente en una base PostgreSQL y un rol propios dentro del mismo servicio `db`; no se crea un contenedor por negocio. El tenant solo queda listo cuando la base, el esquema y la identidad inicial están preparados. Para actualizar migraciones de todos los tenants listos, ejecuta `docker compose exec app php artisan tenants:migrate`; el comando también acepta un ID para actualizar solo un tenant. Si falla el alta, corrige la configuración y reintenta con `docker compose exec app php artisan tenants:provision ID`.

No ejecutes `migrate:fresh` ni migres datos heredados sin respaldo y sin revisar primero el plan. Los detalles de conexiones, roles, migraciones y traslado están en [docs/database-per-tenant.md](docs/database-per-tenant.md).

## Documentación del proyecto

- [Modelo de datos, diccionario y normalización](docs/modelo-datos.md)
- Diagramas entidad-relación: [base central](docs/modelo-er-central.mmd), [base tenant](docs/modelo-er-tenant.mmd) y [archivo editable Draw.io](docs/modelo_entidad_relacion.drawio)
- [Diagramas de contexto, casos de uso, estados, arquitectura y actividades](docs/diagramas/README.md)
- [Contrato del endpoint del lector](docs/api-inventario.md)
- [Plan de pruebas y evidencias de 6.º semestre](docs/plan-pruebas-y-evidencias-6to.md)
- [Cuentas de demostración](USUARIOS_DEMO_MULTIVERSE.md)
- [Documentación adicional y prototipo de interfaz](docs/README.md)

## Alcance

Este repositorio contiene la aplicación Laravel y un prototipo de interfaz independiente. La documentación describe la implementación que existe en el código; los datos de demostración sirven para desarrollo y no son datos de operación real. El despliegue en internet y la configuración de producción quedan fuera de esta guía.
