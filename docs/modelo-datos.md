# Modelo de datos de MULTIVERSE

> Documento generado con base en el esquema PostgreSQL consultado el 2 de diciembre de 2026 y contrastado con `database/migrations`. Describe la aplicación Laravel de la raíz, no la maqueta separada de `docs/multiverse-ferreterias`.

## Alcance y criterios

- El esquema contiene entidades de plataforma y de operación. Las tablas de negocio llevan `tenant_id` para separar los datos por empresa cuando corresponde.
- `id` es la llave primaria donde existe. Las columnas de fechas `created_at` y `updated_at` registran auditoría básica; algunas tablas añaden `deleted_at` para baja lógica.
- `tenant_id` identifica al tenant dueño. Las relaciones de pivote resuelven asignaciones muchos a muchos. El aislamiento se refuerza con políticas/servicios y con claves foráneas compuestas en las relaciones que las definen.
- Los tipos y nulabilidad del diccionario corresponden al PostgreSQL de Docker. Las reglas de estados y valores admitidos se validan en servicios, componentes o restricciones descritas en migraciones.

## Diagrama entidad-relación

El archivo editable de origen Mermaid está en [`modelo-er.mmd`](./modelo-er.mmd). El diagrama muestra las relaciones centrales; el diccionario enumera también las entidades auxiliares.

```mermaid
erDiagram
    TIPOS_INVENTARIO ||--o{ TENANTS : clasifica
    TIPOS_INVENTARIO ||--o{ SOLICITUDES_INVENTARIO : solicitado
    TENANTS ||--o{ USERS : pertenece
    TENANTS ||--o{ ROLES : define
    TENANTS ||--o{ ESTABLECIMIENTOS : organiza
    ESTABLECIMIENTOS ||--o{ ALMACENES : contiene
    ALMACENES ||--o{ UBICACIONES : distribuye
    UBICACIONES ||--o{ UBICACIONES : jerarquia
    TENANTS ||--o{ CATEGORIAS : define
    CATEGORIAS ||--o{ CATEGORIAS : jerarquia
    TENANTS ||--o{ PRODUCTOS : cataloga
    CATEGORIAS ||--o{ PRODUCTOS : clasifica
    PRODUCTOS ||--o{ PRODUCTO_ALMACEN : habilita
    ALMACENES ||--o{ PRODUCTO_ALMACEN : contiene
    PRODUCTOS ||--o{ LOTES : identifica
    PRODUCTOS ||--o{ UNIDADES_INVENTARIO : individualiza
    UBICACIONES ||--o{ UNIDADES_INVENTARIO : ubica
    PRODUCTOS ||--o{ EXISTENCIAS : cuantifica
    ALMACENES ||--o{ EXISTENCIAS : contiene
    UBICACIONES ||--o{ EXISTENCIAS : precisa
    LOTES ||--o{ EXISTENCIAS : agrupa
    PRODUCTOS ||--o{ STOCK_MOVIMIENTOS : mueve
    ALMACENES ||--o{ STOCK_MOVIMIENTOS : origen_destino
    TENANTS ||--o{ PROVEEDORES : registra
    PRODUCTOS ||--o{ PRODUCTO_PROVEEDOR : relaciona
    PROVEEDORES ||--o{ PRODUCTO_PROVEEDOR : relaciona
    USERS ||--o{ USUARIO_ROL : tiene
    ROLES ||--o{ USUARIO_ROL : asigna
    USERS ||--o{ USUARIO_ESTABLECIMIENTO : asignado
    ESTABLECIMIENTOS ||--o{ USUARIO_ESTABLECIMIENTO : recibe
    USERS ||--o{ USUARIO_ALMACEN : asignado
    ALMACENES ||--o{ USUARIO_ALMACEN : recibe
    ROLES ||--o{ ROL_PERMISO : concede
    PERMISOS ||--o{ ROL_PERMISO : define
    TENANTS ||--o{ MODULOS_TENANT : habilita
    MODULOS ||--o{ MODULOS_TENANT : instancia
    ALMACENES ||--o{ COMPRAS : recibe
    COMPRAS ||--|{ COMPRA_DETALLES : contiene
    PRODUCTOS ||--o{ COMPRA_DETALLES : comprado
    PROVEEDORES ||--o{ COMPRAS : suministra
    ESTABLECIMIENTOS ||--o{ VENTAS : vende
    ALMACENES ||--o{ VENTAS : descuenta
    VENTAS ||--|{ DETALLES_VENTA : contiene
    PRODUCTOS ||--o{ DETALLES_VENTA : vendido
    VENTAS ||--o{ PAGOS : liquida
    ALMACENES ||--o{ TRANSFERENCIAS : origen_destino
    TRANSFERENCIAS ||--|{ TRANSFERENCIA_DETALLES : contiene
    PRODUCTOS ||--o{ TRANSFERENCIA_DETALLES : transferido
    TENANTS ||--o{ SUSCRIPCIONES_TENANT : contrata
    PLANES_SUSCRIPCION ||--o{ SUSCRIPCIONES_TENANT : define
    SUSCRIPCIONES_TENANT ||--o{ PAGOS_SUSCRIPCION : cobra

```

## Diccionario de datos

Los tipos son los del esquema PostgreSQL (`bigint`, `character varying`, `numeric`, `date`, `timestamp`, `boolean`, `json`, `text`). `requerido` significa `NOT NULL`; `nullable`, que la columna admite `NULL`. Las columnas FK se señalan con su tabla destino. Las claves repetidas como `tenant_id` son deliberadas para poder filtrar y validar propiedad del registro.

## Plataforma, tenants y acceso

### `tipos_inventario`

Catálogo de giros disponibles para clasificar tenants.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `descripcion` | `text`; nullable | Descripción libre. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `nombre`.

### `tenants`

Empresa cliente del sistema; delimita propiedad de los datos operativos.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `slug` | `character varying(255)`; requerido | Identificador textual estable para URL o referencias. |
| `email` | `character varying(255)`; nullable | Correo electrónico de contacto o inicio de sesión. |
| `estado` | `character varying(30)`; requerido | Estado del flujo. |
| `tipo_inventario_id` | `bigint`; FK → tipos_inventario, nullable | Identificador relacionado con tipos_inventario. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `deleted_at` | `timestamp(0) without time zone`; nullable | Fecha lógica de baja cuando la tabla usa soft delete. |

**Unicidad:** `slug`.

### `solicitudes_inventario`

Solicitud pública para crear un espacio de trabajo.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |
| `usuario_solicitante_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `tipo_inventario_id` | `bigint`; FK → tipos_inventario, requerido | Identificador relacionado con tipos_inventario. |
| `nombre_negocio` | `character varying(255)`; requerido | Dato de nombre negocio usado por este proceso. |
| `email_contacto` | `character varying(255)`; requerido | Dato de email contacto usado por este proceso. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `observaciones` | `text`; nullable | Notas del solicitante. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `users`

Cuentas de acceso. tenant_id puede estar vacío para cuentas de plataforma.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `name` | `character varying(255)`; requerido | Nombre de la cuenta. |
| `email` | `character varying(255)`; requerido | Correo electrónico de contacto o inicio de sesión. |
| `email_verified_at` | `timestamp(0) without time zone`; nullable | Momento en que se verificó el correo. |
| `password` | `character varying(255)`; requerido | Hash de contraseña. |
| `remember_token` | `character varying(100)`; nullable | Token de sesión persistente. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `puede_ver_punto_venta` | `boolean`; requerido | Permiso de gerente para ver el punto de venta. |
| `puede_ver_almacen` | `boolean`; requerido | Permiso de gerente para ver almacén. |
| `debe_cambiar_password` | `boolean`; requerido | Obliga a cambiar contraseña al iniciar. |

**Unicidad:** `email`.

### `roles`

Roles de plataforma o tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `slug` | `character varying(255)`; requerido | Identificador textual estable para URL o referencias. |
| `es_sistema` | `boolean`; requerido | Indica si el rol es interno/protegido del sistema. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + slug`.

### `permisos`

Permisos identificados por clave.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `clave` | `character varying(255)`; requerido | Clave única de configuración, módulo, permiso o idempotencia. |
| `descripcion` | `character varying(255)`; nullable | Descripción libre. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `clave`.

### `usuario_rol`

Asignación de roles a usuarios dentro de un tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `usuario_id` | `bigint`; FK → users, requerido | Identificador relacionado con users. |
| `rol_id` | `bigint`; FK → roles, requerido | Identificador relacionado con roles. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |

**Unicidad:** `usuario_id + rol_id`.

### `rol_permiso`

Relación muchos a muchos entre roles y permisos.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `rol_id` | `bigint`; FK → roles, requerido | Identificador relacionado con roles. |
| `permiso_id` | `bigint`; FK → permisos, requerido | Identificador relacionado con permisos. |

### `modulos`

Catálogo de módulos de la plataforma.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `clave` | `character varying(255)`; requerido | Clave única de configuración, módulo, permiso o idempotencia. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `clave`.

### `modulos_tenant`

Módulos habilitados para cada tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `modulo_id` | `bigint`; FK → modulos, requerido | Identificador relacionado con modulos. |
| `habilitado` | `boolean`; requerido | Indica si el módulo está habilitado para el tenant. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + modulo_id`.

### `configuracion_inventario`

Reglas de inventario por tenant, como lotes y stock negativo.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `permitir_stock_negativo` | `boolean`; requerido | Permite o bloquea existencias inferiores a cero. |
| `controlar_lotes` | `boolean`; requerido | Activa control por lote. |
| `controlar_caducidad` | `boolean`; requerido | Activa control de fecha de caducidad. |
| `controlar_series` | `boolean`; requerido | Activa control por número de serie. |
| `opciones` | `json`; nullable | Opciones flexibles de configuración. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id`.

### `configuraciones_tenant`

Identidad y preferencias visuales de un tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `logotipo` | `character varying(255)`; nullable | Ruta del logotipo del tenant. |
| `color_primario` | `character varying(20)`; nullable | Color principal configurado por el tenant. |
| `color_secundario` | `character varying(20)`; nullable | Color secundario configurado por el tenant. |
| `preferencias` | `json`; nullable | Preferencias visuales/funcionales del tenant. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id`.

### `configuraciones_plataforma`

Ajustes globales clave/valor.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `clave` | `character varying(255)`; requerido | Clave única de configuración, módulo, permiso o idempotencia. |
| `valor` | `text`; nullable | Dato de valor usado por este proceso. |
| `actualizado_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `clave`.

### `usuario_establecimiento`

Sucursales asignadas a usuarios.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, requerido | Identificador relacionado con users. |
| `establecimiento_id` | `bigint`; FK → establecimientos, requerido | Identificador relacionado con establecimientos. |
| `asignado_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `usuario_id + establecimiento_id`.

### `usuario_almacen`

Almacenes asignados a usuarios.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, requerido | Identificador relacionado con users. |
| `almacen_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `asignado_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `usuario_id + almacen_id`.

## Organización e inventario

### `establecimientos`

Sucursales o centros de distribución de un tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `codigo` | `character varying(40)`; requerido | Código interno o de identificación. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `tipo` | `character varying(30)`; requerido | Tipo o categoría del registro. |
| `email` | `character varying(255)`; nullable | Correo electrónico de contacto o inicio de sesión. |
| `telefono` | `character varying(30)`; nullable | Dato de telefono usado por este proceso. |
| `direccion` | `text`; nullable | Dato de direccion usado por este proceso. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `deleted_at` | `timestamp(0) without time zone`; nullable | Fecha lógica de baja cuando la tabla usa soft delete. |

**Unicidad:** `id + tenant_id`; `tenant_id + codigo`.

### `almacenes`

Almacenes pertenecientes a un establecimiento.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `establecimiento_id` | `bigint`; FK → establecimientos, requerido | Identificador relacionado con establecimientos. |
| `codigo` | `character varying(40)`; requerido | Código interno o de identificación. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `establecimiento_id + codigo`; `id + tenant_id`.

### `ubicaciones`

Pasillos, racks y posiciones dentro de un almacén; pueden anidarse.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `ubicacion_padre_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `codigo` | `character varying(255)`; nullable | Código interno o de identificación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `almacen_id` | `bigint`; FK → almacenes, nullable | Identificador relacionado con almacenes. |

**Unicidad:** `id + tenant_id`; `tenant_id + codigo`.

### `categorias`

Categorías de productos con jerarquía padre/hija.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `categoria_padre_id` | `bigint`; FK → categorias, nullable | Identificador relacionado con categorias. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `id + tenant_id`; `tenant_id + nombre`.

### `productos`

Catálogo de productos por tenant, con unidad, precio, costo y estado.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `categoria_id` | `bigint`; FK → categorias, nullable | Identificador relacionado con categorias. |
| `sku` | `character varying(255)`; requerido | Clave de producto del tenant. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `descripcion` | `text`; nullable | Descripción libre. |
| `unidad_medida` | `character varying(30)`; requerido | Unidad base con la que se vende o almacena el producto. |
| `precio_venta` | `numeric(12,2)`; nullable | Precio de venta vigente del producto. |
| `stock_minimo` | `numeric(14,3)`; requerido | Umbral de alerta de existencias. |
| `requiere_serie` | `boolean`; requerido | Indica si el producto requiere seguimiento unitario por serie. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `deleted_at` | `timestamp(0) without time zone`; nullable | Fecha lógica de baja cuando la tabla usa soft delete. |
| `fabricante` | `character varying(255)`; nullable | Fabricante o marca del producto. |
| `modelo` | `character varying(255)`; nullable | Modelo del producto o equipo. |
| `costo_unitario` | `numeric(12,2)`; requerido | Costo unitario aplicado o conservado como histórico. |
| `imagen_path` | `character varying(255)`; nullable | Ruta de imagen del producto. |
| `especificacion_medida` | `character varying(120)`; nullable | Detalle de medida o presentación comercial. |
| `unidad_empaque` | `character varying(60)`; nullable | Nombre del empaque comercial. |
| `cantidad_por_empaque` | `numeric(14,3)`; nullable | Cantidad de unidades por empaque. |

**Unicidad:** `id + tenant_id`; `tenant_id + sku`.

### `producto_almacen`

Habilitación de un producto para un almacén.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → almacenes, productos, tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `almacen_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + almacen_id + producto_id`.

### `proveedores`

Directorio de proveedores por tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `rfc` | `character varying(13)`; nullable | Dato de rfc usado por este proceso. |
| `email` | `character varying(255)`; nullable | Correo electrónico de contacto o inicio de sesión. |
| `telefono` | `character varying(30)`; nullable | Dato de telefono usado por este proceso. |
| `direccion` | `text`; nullable | Dato de direccion usado por este proceso. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `deleted_at` | `timestamp(0) without time zone`; nullable | Fecha lógica de baja cuando la tabla usa soft delete. |

**Unicidad:** `id + tenant_id`.

### `producto_proveedor`

Relación producto/proveedor y condiciones de referencia.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `proveedor_id` | `bigint`; FK → proveedores, requerido | Identificador relacionado con proveedores. |
| `codigo_proveedor` | `character varying(255)`; nullable | Dato de codigo proveedor usado por este proceso. |
| `costo_referencia` | `numeric(12,2)`; nullable | Costo de referencia del proveedor. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + producto_id + proveedor_id`.

### `lotes`

Lotes y fechas asociados a productos.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `numero_lote` | `character varying(255)`; requerido | Identificador del lote del fabricante. |
| `fecha_fabricacion` | `date`; nullable | Fecha de fabricación del lote. |
| `fecha_caducidad` | `date`; nullable | Fecha de caducidad del lote. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `id + tenant_id`; `tenant_id + producto_id + numero_lote`.

### `unidades_inventario`

Unidades físicas serializadas o rastreables de un producto.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `ubicacion_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `numero_serie` | `character varying(255)`; nullable | Número de serie individual. |
| `codigo_activo` | `character varying(255)`; nullable | Código patrimonial de una unidad. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `id + tenant_id`; `tenant_id + codigo_activo`; `tenant_id + numero_serie`.

### `codigos_identificacion`

Códigos de barras/QR del producto o unidad.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, nullable | Identificador relacionado con productos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, nullable | Identificador relacionado con unidades_inventario. |
| `tipo` | `character varying(25)`; requerido | Tipo o categoría del registro. |
| `codigo` | `character varying(255)`; requerido | Código interno o de identificación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + tipo + codigo`.

### `existencias`

Cantidad de un producto por almacén, ubicación y lote.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → lotes, productos, tenants, ubicaciones, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `ubicacion_id` | `bigint`; FK → ubicaciones, requerido | Identificador relacionado con ubicaciones. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `cantidad` | `numeric(14,3)`; requerido | Cantidad registrada, con precisión decimal. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `almacen_id` | `bigint`; FK → almacenes, nullable | Identificador relacionado con almacenes. |

### `stock_movimientos`

Kardex de entradas, salidas, transferencias y ajustes.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, nullable | Identificador relacionado con unidades_inventario. |
| `ubicacion_origen_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `ubicacion_destino_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `tipo` | `character varying(25)`; requerido | Tipo o categoría del registro. |
| `cantidad` | `numeric(14,3)`; requerido | Cantidad registrada, con precisión decimal. |
| `referencia_tipo` | `character varying(50)`; nullable | Dato de referencia tipo usado por este proceso. |
| `referencia_id` | `bigint`; nullable | Dato de referencia id usado por este proceso. |
| `motivo` | `text`; nullable | Razón de la operación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `almacen_origen_id` | `bigint`; FK → almacenes, nullable | Identificador relacionado con almacenes. |
| `almacen_destino_id` | `bigint`; FK → almacenes, nullable | Identificador relacionado con almacenes. |

### `datos_bibliograficos`

Datos editoriales opcionales de productos tipo libro.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `isbn` | `character varying(255)`; nullable | ISBN del libro, cuando aplica. |
| `autor` | `character varying(255)`; nullable | Autor del libro. |
| `editorial` | `character varying(255)`; nullable | Editorial del libro. |
| `anio_publicacion` | `smallint`; nullable | Año de publicación. |
| `edicion` | `character varying(255)`; nullable | Edición del libro. |
| `idioma` | `character varying(30)`; nullable | Idioma del libro. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + producto_id`.

### `detalles_equipos`

Atributos de equipo asociados a una unidad inventariada.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, requerido | Identificador relacionado con unidades_inventario. |
| `marca` | `character varying(255)`; nullable | Dato de marca usado por este proceso. |
| `modelo` | `character varying(255)`; nullable | Modelo del producto o equipo. |
| `procesador` | `character varying(255)`; nullable | Procesador del equipo inventariado. |
| `ram` | `character varying(255)`; nullable | Memoria RAM del equipo. |
| `almacenamiento` | `character varying(255)`; nullable | Capacidad de almacenamiento del equipo. |
| `fecha_compra` | `date`; nullable | Fecha de compra. |
| `fin_garantia` | `date`; nullable | Fecha en que termina la garantía. |
| `especificaciones` | `json`; nullable | Características adicionales del equipo. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `unidad_inventario_id`.

### `mantenimientos`

Eventos de mantenimiento de una unidad de inventario.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, requerido | Identificador relacionado con unidades_inventario. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `tipo` | `character varying(30)`; requerido | Tipo o categoría del registro. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `descripcion` | `text`; nullable | Descripción libre. |
| `fecha_programada` | `date`; nullable | Fecha programada para la actividad. |
| `fecha_realizada` | `timestamp(0) without time zone`; nullable | Fecha/hora en que se realizó la actividad. |
| `costo` | `numeric(12,2)`; nullable | Costo de mantenimiento u operación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

## Compras, ventas y movimientos

### `compras`

Encabezado de compra recibida por un almacén.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → almacenes, tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `almacen_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `proveedor_id` | `bigint`; FK → proveedores, nullable | Identificador relacionado con proveedores. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `folio` | `character varying(80)`; requerido | Número legible de operación, único dentro del tenant cuando aplica. |
| `fecha_compra` | `date`; requerido | Fecha de compra. |
| `subtotal` | `numeric(14,2)`; requerido | Importe antes de impuestos/descuentos adicionales. |
| `notas` | `text`; nullable | Texto complementario del registro. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `id + tenant_id`; `tenant_id + folio`.

### `compra_detalles`

Productos, cantidades y costos de cada compra.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → compras, productos, tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `compra_id` | `bigint`; FK → compras, requerido | Identificador relacionado con compras. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `cantidad` | `numeric(14,4)`; requerido | Cantidad registrada, con precisión decimal. |
| `costo_unitario` | `numeric(14,2)`; requerido | Costo unitario aplicado o conservado como histórico. |
| `total` | `numeric(14,2)`; requerido | Importe final de la operación o partida. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `ventas`

Encabezado de venta y totales cobrados.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `folio` | `character varying(255)`; requerido | Número legible de operación, único dentro del tenant cuando aplica. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `subtotal` | `numeric(14,2)`; requerido | Importe antes de impuestos/descuentos adicionales. |
| `impuestos` | `numeric(14,2)`; requerido | Importe de impuestos. |
| `descuento` | `numeric(14,2)`; requerido | Importe descontado. |
| `total` | `numeric(14,2)`; requerido | Importe final de la operación o partida. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `establecimiento_id` | `bigint`; FK → establecimientos, nullable | Identificador relacionado con establecimientos. |
| `almacen_id` | `bigint`; FK → almacenes, nullable | Identificador relacionado con almacenes. |

**Unicidad:** `tenant_id + folio`.

### `detalles_venta`

Renglones de productos vendidos, precio y costo histórico.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `venta_id` | `bigint`; FK → ventas, requerido | Identificador relacionado con ventas. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, nullable | Identificador relacionado con unidades_inventario. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `cantidad` | `numeric(14,3)`; requerido | Cantidad registrada, con precisión decimal. |
| `precio_unitario` | `numeric(14,2)`; requerido | Precio por unidad aplicado a la operación. |
| `descuento` | `numeric(14,2)`; requerido | Importe descontado. |
| `impuesto` | `numeric(14,2)`; requerido | Dato de impuesto usado por este proceso. |
| `total` | `numeric(14,2)`; requerido | Importe final de la operación o partida. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `cantidad_devuelta` | `numeric(14,3)`; requerido | Cantidad de una venta ya devuelta. |
| `costo_unitario` | `numeric(14,2)`; nullable | Costo unitario aplicado o conservado como histórico. |

### `pagos`

Pagos aplicados a una venta, por método y referencia.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `venta_id` | `bigint`; FK → ventas, requerido | Identificador relacionado con ventas. |
| `monto` | `numeric(14,2)`; requerido | Importe monetario. |
| `metodo` | `character varying(30)`; requerido | Método de pago. |
| `referencia` | `character varying(255)`; nullable | Referencia de pago. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `pagado_at` | `timestamp(0) without time zone`; nullable | Fecha/hora en que se registró el pago. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `solicitudes_retiro_venta`

Solicitud y resolución para retirar/ajustar un artículo vendido.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `venta_id` | `bigint`; FK → ventas, requerido | Identificador relacionado con ventas. |
| `detalle_venta_id` | `bigint`; FK → detalles_venta, requerido | Identificador relacionado con detalles_venta. |
| `solicitante_id` | `bigint`; FK → users, requerido | Identificador relacionado con users. |
| `resuelto_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `motivo` | `text`; requerido | Razón de la operación. |
| `estado` | `character varying(20)`; requerido | Estado del flujo. |
| `respuesta` | `text`; nullable | Respuesta guardada del primer intento. |
| `monto_ajustado` | `numeric(14,2)`; nullable | Importe ajustado después de resolver una solicitud. |
| `monto_reembolso` | `numeric(14,2)`; nullable | Importe a reembolsar. |
| `resuelto_at` | `timestamp(0) without time zone`; nullable | Dato de resuelto at usado por este proceso. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `bajas`

Encabezado de una baja de inventario.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `folio` | `character varying(255)`; requerido | Número legible de operación, único dentro del tenant cuando aplica. |
| `motivo` | `character varying(60)`; requerido | Razón de la operación. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `aprobada_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de aprobación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + folio`.

### `detalles_baja`

Productos, unidades, lotes y cantidades de una baja.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `baja_id` | `bigint`; FK → bajas, requerido | Identificador relacionado con bajas. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, nullable | Identificador relacionado con unidades_inventario. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `cantidad` | `numeric(14,3)`; requerido | Cantidad registrada, con precisión decimal. |
| `observacion` | `text`; nullable | Dato de observacion usado por este proceso. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `transferencias`

Solicitud, despacho y recepción entre almacenes.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `establecimiento_origen_id` | `bigint`; FK → establecimientos, requerido | Identificador relacionado con establecimientos. |
| `establecimiento_destino_id` | `bigint`; FK → establecimientos, requerido | Identificador relacionado con establecimientos. |
| `almacen_origen_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `almacen_destino_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `solicitante_id` | `bigint`; FK → users, requerido | Identificador relacionado con users. |
| `autorizador_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `folio` | `character varying(50)`; requerido | Número legible de operación, único dentro del tenant cuando aplica. |
| `estado` | `character varying(30)`; requerido | Estado del flujo. |
| `motivo` | `text`; nullable | Razón de la operación. |
| `motivo_rechazo` | `text`; nullable | Motivo por el que se rechazó la operación. |
| `solicitada_at` | `timestamp(0) without time zone`; requerido | Fecha/hora de solicitud. |
| `autorizada_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de autorización. |
| `en_transito_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de despacho. |
| `recibida_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de recepción. |
| `cancelada_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de cancelación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + folio`.

### `transferencia_detalles`

Productos y cantidades solicitadas, enviadas y recibidas.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `transferencia_id` | `bigint`; FK → transferencias, requerido | Identificador relacionado con transferencias. |
| `producto_id` | `bigint`; FK → productos, requerido | Identificador relacionado con productos. |
| `lote_id` | `bigint`; FK → lotes, nullable | Identificador relacionado con lotes. |
| `ubicacion_origen_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `ubicacion_destino_id` | `bigint`; FK → ubicaciones, nullable | Identificador relacionado con ubicaciones. |
| `cantidad_solicitada` | `numeric(18,4)`; requerido | Cantidad pedida en la transferencia. |
| `cantidad_enviada` | `numeric(18,4)`; requerido | Cantidad efectivamente despachada. |
| `cantidad_recibida` | `numeric(18,4)`; requerido | Cantidad confirmada en destino. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `cierres_caja`

Conteo de caja por almacén y periodo.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → almacenes, establecimientos, tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `establecimiento_id` | `bigint`; FK → establecimientos, requerido | Identificador relacionado con establecimientos. |
| `almacen_id` | `bigint`; FK → almacenes, requerido | Identificador relacionado con almacenes. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `fecha_inicio` | `date`; requerido | Fecha inicial del periodo. |
| `fecha_fin` | `date`; requerido | Fecha final del periodo. |
| `efectivo_esperado` | `numeric(14,2)`; requerido | Efectivo que debería estar en caja según pagos en efectivo registrados. |
| `efectivo_contado` | `numeric(14,2)`; requerido | Efectivo contado físicamente. |
| `diferencia` | `numeric(14,2)`; requerido | Efectivo contado menos efectivo esperado. |
| `notas` | `text`; nullable | Texto complementario del registro. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + almacen_id + fecha_inicio + fecha_fin`.

### `prestamos`

Préstamo de unidades de inventario a una persona.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `folio` | `character varying(255)`; requerido | Número legible de operación, único dentro del tenant cuando aplica. |
| `prestatario_nombre` | `character varying(255)`; requerido | Dato de prestatario nombre usado por este proceso. |
| `prestatario_contacto` | `character varying(255)`; nullable | Dato de prestatario contacto usado por este proceso. |
| `fecha_prestamo` | `date`; requerido | Fecha en que se prestó la unidad. |
| `fecha_limite` | `date`; requerido | Fecha prevista de devolución. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `tenant_id + folio`.

### `detalles_prestamos`

Unidades incluidas en cada préstamo y su devolución.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `prestamo_id` | `bigint`; FK → prestamos, requerido | Identificador relacionado con prestamos. |
| `unidad_inventario_id` | `bigint`; FK → unidades_inventario, requerido | Identificador relacionado con unidades_inventario. |
| `devuelto_at` | `timestamp(0) without time zone`; nullable | Dato de devuelto at usado por este proceso. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

## Suscripciones y comunicación pública

### `planes_suscripcion`

Oferta comercial, precio, periodicidad y límites.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `nombre` | `character varying(255)`; requerido | Nombre visible del registro. |
| `precio` | `numeric(12,2)`; requerido | Dato de precio usado por este proceso. |
| `moneda` | `character varying(3)`; requerido | Código de moneda. |
| `periodicidad` | `character varying(20)`; requerido | Frecuencia de cobro del plan. |
| `limite_usuarios` | `integer`; nullable | Máximo de usuarios permitido por plan. |
| `limite_productos` | `integer`; nullable | Máximo de productos permitido por plan. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `nombre`.

### `suscripciones_tenant`

Vigencia y estado del plan contratado por un tenant.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `plan_id` | `bigint`; FK → planes_suscripcion, requerido | Identificador relacionado con planes_suscripcion. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `proveedor` | `character varying(255)`; nullable | Proveedor de pago o proveedor comercial relacionado. |
| `suscripcion_externa_id` | `character varying(255)`; nullable | Identificador de suscripción en el proveedor externo. |
| `inicio_at` | `timestamp(0) without time zone`; requerido | Dato de inicio at usado por este proceso. |
| `fin_at` | `timestamp(0) without time zone`; nullable | Dato de fin at usado por este proceso. |
| `cancelada_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de cancelación. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `creada_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |

**Unicidad:** `proveedor + suscripcion_externa_id`.

### `pagos_suscripcion`

Historial de pagos asociados a una suscripción.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `suscripcion_id` | `bigint`; FK → suscripciones_tenant, requerido | Identificador relacionado con suscripciones_tenant. |
| `monto` | `numeric(12,2)`; requerido | Importe monetario. |
| `moneda` | `character varying(3)`; requerido | Código de moneda. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `referencia_externa` | `character varying(255)`; nullable | Referencia del proveedor de pago. |
| `pagado_at` | `timestamp(0) without time zone`; nullable | Fecha/hora en que se registró el pago. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |
| `origen` | `character varying(30)`; requerido | Dato de origen usado por este proceso. |
| `registrado_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |

**Unicidad:** `referencia_externa`.

### `promociones_suscripcion`

Códigos de descuento aplicables a suscripciones.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `codigo` | `character varying(255)`; requerido | Código interno o de identificación. |
| `tipo` | `character varying(20)`; requerido | Tipo o categoría del registro. |
| `valor` | `numeric(12,2)`; requerido | Dato de valor usado por este proceso. |
| `vigencia_inicio` | `timestamp(0) without time zone`; nullable | Inicio de vigencia. |
| `vigencia_fin` | `timestamp(0) without time zone`; nullable | Fin de vigencia. |
| `usos_maximos` | `integer`; nullable | Cantidad máxima de usos de un código. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `codigo`.

### `asignaciones_promocion`

Promociones aplicadas a suscripciones.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `suscripcion_id` | `bigint`; FK → suscripciones_tenant, requerido | Identificador relacionado con suscripciones_tenant. |
| `promocion_id` | `bigint`; FK → promociones_suscripcion, requerido | Identificador relacionado con promociones_suscripcion. |
| `aplicada_at` | `timestamp(0) without time zone`; nullable | Fecha/hora de aplicación de la promoción. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `suscripcion_id + promocion_id`.

### `promociones_publicas`

Anuncios visibles en el sitio público.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `titulo` | `character varying(160)`; requerido | Título del anuncio público. |
| `etiqueta` | `character varying(40)`; nullable | Etiqueta corta de la promoción. |
| `descripcion` | `text`; requerido | Descripción libre. |
| `texto_boton` | `character varying(60)`; nullable | Texto mostrado en el botón público. |
| `url_boton` | `character varying(255)`; nullable | Destino del botón público. |
| `orden` | `smallint`; requerido | Orden de aparición. |
| `activo` | `boolean`; requerido | Indica si la cuenta o recurso está habilitado. |
| `vigencia_inicio` | `timestamp(0) without time zone`; nullable | Inicio de vigencia. |
| `vigencia_fin` | `timestamp(0) without time zone`; nullable | Fin de vigencia. |
| `actualizado_por` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

## Auditoría e integración

### `auditoria`

Registro de acciones de usuarios y cambios relevantes.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `establecimiento_id` | `bigint`; FK → establecimientos, nullable | Identificador relacionado con establecimientos. |
| `accion` | `character varying(100)`; requerido | Acción registrada en auditoría. |
| `entidad` | `character varying(100)`; nullable | Tipo de entidad afectada. |
| `entidad_id` | `bigint`; nullable | Identificador del registro afectado. |
| `datos_anteriores` | `json`; nullable | Estado anterior almacenado para auditoría. |
| `datos_nuevos` | `json`; nullable | Estado nuevo almacenado para auditoría. |
| `ip` | `character varying(45)`; nullable | Dirección IP desde donde ocurrió el evento. |
| `agente_usuario` | `text`; nullable | Navegador o agente que originó la acción. |
| `created_at` | `timestamp(0) without time zone`; requerido | Fecha y hora de creación. |

### `importaciones_csv`

Ejecuciones de importación y resumen de filas procesadas.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, requerido | Tenant propietario; delimita el espacio de datos. |
| `usuario_id` | `bigint`; FK → users, nullable | Identificador relacionado con users. |
| `archivo` | `character varying(255)`; requerido | Nombre/ruta del archivo importado. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `filas_totales` | `integer`; requerido | Número de filas leídas. |
| `filas_exitosas` | `integer`; requerido | Filas importadas correctamente. |
| `filas_fallidas` | `integer`; requerido | Filas rechazadas. |
| `errores` | `json`; nullable | Errores encontrados por fila. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

### `idempotencias`

Llaves para evitar duplicar operaciones reintentadas.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `tenant_id` | `bigint`; FK → tenants, nullable | Tenant propietario; delimita el espacio de datos. |
| `clave` | `character varying(255)`; requerido | Clave única de configuración, módulo, permiso o idempotencia. |
| `operacion` | `character varying(80)`; requerido | Tipo de operación protegida contra duplicados. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `respuesta` | `json`; nullable | Respuesta guardada del primer intento. |
| `expira_at` | `timestamp(0) without time zone`; nullable | Fecha de expiración de la llave de idempotencia. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `clave`.

### `eventos_webhook`

Eventos externos, intentos, resultado y payload recibido.

| Campo | Tipo / regla | Descripción |
|---|---|---|
| `id` | `bigint`; PK, requerido | Identificador primario del registro. |
| `proveedor` | `character varying(50)`; requerido | Proveedor de pago o proveedor comercial relacionado. |
| `evento_externo_id` | `character varying(255)`; requerido | Identificador único del evento del proveedor. |
| `tipo` | `character varying(80)`; requerido | Tipo o categoría del registro. |
| `payload` | `json`; requerido | Datos recibidos del proveedor externo. |
| `estado` | `character varying(25)`; requerido | Estado del flujo. |
| `intentos` | `integer`; requerido | Número de intentos de procesamiento. |
| `procesado_at` | `timestamp(0) without time zone`; nullable | Fecha/hora del último procesamiento. |
| `ultimo_error` | `text`; nullable | Último error reportado. |
| `created_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de creación. |
| `updated_at` | `timestamp(0) without time zone`; nullable | Fecha y hora de última actualización. |

**Unicidad:** `proveedor + evento_externo_id`.

## Reglas de integridad y relaciones

- **Tenant:** `tenants` es la raíz de los datos empresariales. Un usuario puede pertenecer a un tenant; las cuentas superadministradoras pueden tener `tenant_id` nulo.
- **Organización:** un tenant contiene establecimientos; cada establecimiento contiene almacenes; cada almacén puede tener ubicaciones jerárquicas.
- **Catálogo e inventario:** el producto es parte del catálogo del tenant; las existencias lo relacionan con almacén, ubicación y lote. `stock_movimientos` conserva el historial en lugar de sobrescribirlo.
- **Ventas y compras:** los encabezados guardan folio, estado y totales; sus tablas de detalle conservan una fila por producto. Los pagos se asocian a ventas. El costo unitario del detalle de venta conserva el costo histórico usado para estimar utilidad.
- **Traspasos:** una transferencia tiene almacén de origen/destino y sus detalles conservan cantidades solicitadas, enviadas y recibidas, admitiendo recepción parcial.
- **Acceso:** usuario/rol y rol/permiso son relaciones de muchos a muchos. Las asignaciones de establecimiento y almacén delimitan el alcance operativo.
- **Unicidad:** el tenant tiene slug único; SKU único por tenant; folios de ventas, compras, bajas y transferencias únicos por tenant; códigos de almacén por establecimiento; claves globales de módulo y permiso únicas.
- **Llave primaria compuesta:** `rol_permiso(rol_id, permiso_id)` evita repetir la asignación de un permiso al mismo rol. En las otras tablas funcionales, la llave primaria es `id`; las restricciones adicionales se indican en cada tabla del diccionario.

## Normalización hasta tercera forma normal

### Primera forma normal (1FN)

Las entidades principales representan un registro por fila y sus atributos escalares se almacenan en columnas tipadas. Las listas de productos no se guardan como texto en el encabezado: ventas, compras, bajas y transferencias tienen tablas de detalle con una fila por producto. Los usuarios, roles y permisos se separan en tablas relacionadas.

Hay campos `json` para datos flexibles de configuración, errores de importación, respuestas idempotentes, payloads externos y cambios de auditoría. Son documentos auxiliares y no reemplazan las columnas relacionales usadas para buscar, relacionar o aplicar reglas. En la definición teórica estricta, un JSON puede contener una estructura compuesta; por eso se considera una excepción deliberada al modelo tabular puro.

### Segunda forma normal (2FN)

En las tablas de detalle, los atributos de la línea dependen de la línea/operación completa. Las relaciones de muchos a muchos se representan con pivotes como `usuario_rol`, `rol_permiso` y `producto_proveedor`, donde la clave única combina las entidades relacionadas. No se guardan descripciones completas de producto, proveedor o rol en cada pivote.

### Tercera forma normal (3FN)

Los datos descriptivos de tenant, establecimiento, almacén, producto, proveedor, plan y usuario se mantienen en sus tablas maestras. Las operaciones guardan claves foráneas y datos propios del evento; una compra no repite la dirección del proveedor y el detalle de venta no repite el nombre del producto.

Algunos valores se conservan como **instantáneas transaccionales** (totales de venta/compra y costo histórico por línea) para que el historial no cambie al editar el catálogo. `existencias.almacen_id` también acompaña a `ubicacion_id` para consultar stock por almacén y hacer cumplir integridad de tenant. Son redundancias controladas del diseño, no datos maestros duplicados; deben mantenerse consistentes mediante las reglas del servicio y las restricciones de base existentes.

## Tablas técnicas de Laravel

Las tablas `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens` y `sessions` son infraestructura del framework y no forman parte del modelo del negocio. Se excluyen del diagrama, pero pueden aparecer en la base.

## Mantenimiento del documento

Cuando se cambien migraciones, actualizar el diagrama y el diccionario en el mismo cambio. La fuente ejecutable del esquema está en `database/migrations`; este documento sirve como explicación para desarrollo y evaluación, no sustituye las migraciones.
