# MULTIVERSE

MULTIVERSE es una plataforma SaaS multi-tenant para la gestión de inventarios, compras, transferencias y punto de venta de empresas ferreteras con varias sucursales y centros de distribución. Cada empresa opera como un *tenant* independiente, con su propio catálogo, personal, configuración visual y existencias separadas por almacén.

Este repositorio contiene dos partes relacionadas, todavía independientes entre sí:

- **Aplicación Laravel (`SMT/`):** aplicación principal en la raíz del repositorio, construida con Laravel 13, Livewire 4, Flux y PostgreSQL (o SQLite en pruebas). Incluye sitio público, solicitud de alta, flujo de onboarding, panel de superadministrador y espacio operativo multi-tenant.
- **Maqueta de interfaz (`docs/multiverse-ferreterias`):** prototipo navegable de referencia en React y TanStack Start, con datos locales ficticios. No comparte API ni base de datos con Laravel.

## Lógica del negocio

La jerarquía física del inventario es:

```text
Tenant
└── Establecimiento (sucursal o centro de distribución)
    └── Almacén
        └── Ubicación (pasillo, rack, estante o nivel)
```

- El catálogo de productos y los precios pertenecen a cada tenant.
- Las existencias se controlan por almacén y ubicación.
- Las ventas descuentan inventario del almacén seleccionado dentro de una transacción y permiten generar cierres de caja.
- Las transferencias entre almacenes siguen flujo entre origen y destino con confirmación de recepción.
- El acceso operativo de `ventas` y `almacen` se restringe a los establecimientos y almacenes asignados.

## Aplicación Laravel

### Requisitos

- **Con Docker:** Docker Desktop / Docker Engine con `docker compose`.
- **Ejecución local sin Docker:** PHP `^8.3`, Composer 2, Node.js `22+` con npm y PostgreSQL.

### Ejecutar con Docker (recomendado)

Todos los comandos de Docker Compose deben ejecutarse **dentro de la carpeta del repositorio (`SMT/`)**, donde se encuentra [`compose.yaml`](../compose.yaml):

```powershell
cd SMT
Copy-Item .env.example .env
```

Antes de levantar los contenedores, edita `.env` y define una contraseña no vacía en `DB_PASSWORD` (junto con `DB_DATABASE` y `DB_USERNAME`, que por defecto son `multiverse`). PostgreSQL (`postgres:17-alpine`) no iniciará si `DB_PASSWORD` está vacío.

Luego construye e inicia los servicios:

```powershell
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Si es la primera vez que usas el contenedor `vite` (o si el volumen `node_modules` está vacío), instala las dependencias de Node dentro del servicio para que carguen los estilos y scripts en desarrollo:

```powershell
docker compose exec vite npm ci
```

Notas importantes del entorno Docker:

- La aplicación queda disponible en <http://localhost:8080> (Nginx + PHP-FPM 8.4) y el servidor de desarrollo de Vite en el puerto `5173`.
- El servicio `db` publica PostgreSQL localmente en `127.0.0.1:5433`, mientras que `compose.yaml` inyecta `DB_HOST=db` y `DB_PORT=5432` dentro del contenedor `app`.
- El script [`docker/php/entrypoint.sh`](../docker/php/entrypoint.sh) instala automáticamente `vendor/` desde `composer.lock` dentro del volumen `composer_vendor` al arrancar el contenedor cuando falta o cambia el lockfile.

### Ejecutar localmente sin Docker

Desde la raíz del repositorio (`SMT/`):

```powershell
composer install
npm install
Copy-Item .env.example .env
```

Configura en `.env` los datos de conexión de tu base PostgreSQL local, y después ejecuta:

```powershell
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Para desarrollo con recarga en caliente de Vite y servidor Laravel, también puedes ejecutar `npm run dev` en otra terminal o `composer run dev`.

### Roles y rutas implementadas

En la aplicación Laravel ([`routes/web.php`](../routes/web.php)) existen los siguientes perfiles y secciones:

- **Público:** inicio (`/`) y solicitud de servicio (`/solicitar`), además del webhook de Mercado Pago (`/webhooks/mercadopago`).
- **Onboarding del tenant:** configuración inicial (`/configuracion-inicial`) y vista previa de checkout simulado (`/configuracion-inicial/checkout-preview`).
- **Superadministrador (`superadmin`):** panel global bajo `/superadmin` para dashboard, solicitudes, tenants, planes, suscripciones, módulos, usuarios, promociones, reportes, actividad y configuración.
- **Roles del tenant:**
  - `admin`: administración completa del tenant, personal, reportes, compras, catálogo, sucursales/almacenes, transferencias, inventario y ventas.
  - `gerente`: supervisión de sucursales asignadas, personal, reportes, catálogo, compras (si tiene permiso de almacén), inventario, ventas y transferencias.
  - `ventas`: punto de venta en el almacén y sucursal asignados.
  - `almacen`: gestión de inventario, catálogo de productos y traspasos en los almacenes asignados.

Rutas principales del espacio tenant: `/dashboard`, `/personal`, `/reportes`, `/establecimientos`, `/productos`, `/establecimientos/{establecimiento}/almacenes/{almacen}/inventario`, `/establecimientos/{establecimiento}/almacenes/{almacen}/ventas`, `/transferencias`, `/compras` y ajustes de cuenta (`/settings/profile`, `/settings/appearance`, `/settings/security`).

### Datos de demostración

Cuando `APP_ENV=local`, `php artisan migrate --seed` (o `php artisan db:seed`) ejecuta los seeders de demostración y crea:

- **Superadministrador:** `super@multiverse.mx`
- **Tenants de ejemplo:** `ferreteria-alfa`, `ferreteria-beta` (con cuentas `admin`, `gerente`, `ventas` y `almacen`) y `grupo-ferretero-central` (solo con `admin` para probar operación sin personal asignado).
- **Contraseña inicial para cuentas nuevas:** `demo1234` (configurable con `SUPERADMIN_PASSWORD` y `DEMO_TENANT_PASSWORD` en `.env`).

Consulta el detalle de cuentas en [`USUARIOS_DEMO_MULTIVERSE.md`](../USUARIOS_DEMO_MULTIVERSE.md). No usar credenciales de demostración en entornos productivos.

### Pruebas y calidad de código

Las pruebas automatizadas (Pest) utilizan SQLite en memoria según [`phpunit.xml`](../phpunit.xml).

Localmente:

```powershell
php artisan test
```

Para correr la verificación completa definida en [`composer.json`](../composer.json) (limpieza de configuración, Pint, PHPStan y Pest):

```powershell
composer run test
```

Dentro de Docker:

```powershell
docker compose exec app php artisan test
```

## Maqueta de interfaz (referencia React)

El prototipo visual ubicado en [`docs/multiverse-ferreterias`](./multiverse-ferreterias/README.md) utiliza navegación horizontal adaptable a escritorio y móvil con datos locales de demostración (`src/lib/data.ts`, contraseña `demo1234`).

### Pantallas de la maqueta

| Ruta | Contenido |
| --- | --- |
| `/` | Sitio público, funcionalidades, planes y acceso al formulario de solicitud. |
| `/solicitar` | Formulario de demostración para solicitar el servicio. |
| `/login` | Acceso simulado con cuentas de demostración. |
| `/onboarding` | Asistente inicial del tenant: personalización, contraseña, módulos, carga de catálogo y pago simulado. |
| `/superadmin` | Panel global con tenants, solicitudes, suscripciones, módulos y reportes ficticios. |
| `/admin` | Espacio empresarial para catálogo, usuarios, sucursales, almacenes, transferencias, compras y reportes. |
| `/ventas` | Flujo de punto de venta de demostración. |
| `/almacen` | Inventario, ubicaciones y operaciones de almacén de demostración. |
| `/prestamos` | Ruta conservada en la maqueta; no forma parte del alcance ferretero definitivo. |

### Ejecutar la maqueta

Requisitos: Node.js compatible con Vite 8 y npm.

```bash
cd docs/multiverse-ferreterias
npm install
npm run dev
```

Para compilar y ejecutar las pruebas de la interfaz:

```bash
npm run build
npm test
```

## Estado y límites

- La maqueta en `docs/multiverse-ferreterias` conserva estado en el navegador con datos ficticios y no debe usarse como sistema productivo.
- Laravel y la maqueta React siguen siendo independientes (no comparten API ni almacenamiento).
- La integración de cobros con Mercado Pago incluye flujo de simulación local para desarrollo; antes de pasar a producción deben configurarse credenciales reales, validaciones finales, auditoría y pruebas de extremo a extremo.

## Estructura relevante

```text
app/                            Aplicación Laravel: modelos, Livewire, servicios y middleware
compose.yaml                    Orquestación Docker (app, nginx, vite, db)
database/migrations/            Esquema de base de datos
database/seeders/               Seeders base y datos de demostración locales
docker/                         Dockerfiles (php, vite), entrypoint y configuración de Nginx
resources/views/                Vistas Blade y componentes Livewire
routes/                         Rutas web y de configuración de usuario
tests/                          Pruebas unitarias y de funcionalidades (Pest)
USUARIOS_DEMO_MULTIVERSE.md     Credenciales y alcance de los seeders de demostración
CAMBIOS_INTERFACES_MULTIVERSE.md  Notas de adaptación visual del panel tenant
docs/README.md                  Guía general de MULTIVERSE
docs/multiverse-ferreterias/    Maqueta de referencia React/TanStack Start
```

Consulta también [`docs/multiverse-ferreterias/CAMBIOS_MULTIVERSE.md`](./multiverse-ferreterias/CAMBIOS_MULTIVERSE.md) y [`CAMBIOS_INTERFACES_MULTIVERSE.md`](../CAMBIOS_INTERFACES_MULTIVERSE.md).
