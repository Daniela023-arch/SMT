# Plan de pruebas y evidencias — 6.º semestre

Este documento organiza una demostración verificable de MULTIVERSE. Se limita a la aplicación Laravel de la raíz del repositorio y a los requisitos de desarrollo de 6.º semestre; no cubre despliegue en internet. Los resultados manuales y las capturas se deben completar al ejecutar cada caso: este archivo no afirma que ya se hayan realizado.

## Preparación

1. Levanta la aplicación con Docker siguiendo el [README principal](../README.md) y entra en `http://localhost:8080`.
2. Usa únicamente la base local con datos de demostración (`APP_ENV=local`). Consulta los correos y contraseñas de nuevas cuentas en [Usuarios demo](../USUARIOS_DEMO_MULTIVERSE.md).
3. Identifica una cuenta de cada tenant demo y al menos una cuenta de cada rol que participe en la prueba.
4. Antes de probar permisos, confirma qué sucursales, almacenes y módulos tiene asignados cada usuario.
5. Guarda capturas en `docs/evidencias/6to/` con el nombre indicado. Oculta correos personales, tokens y cualquier dato sensible antes de compartirlas.

## Casos manuales y evidencia pendiente

| ID | Requisito / flujo | Pasos de comprobación | Resultado esperado | Evidencia sugerida | Estado |
| --- | --- | --- | --- | --- | --- |
| M01 | Inicio de sesión y acceso por perfil | Iniciar sesión con superadministrador, administrador, gerente, ventas y almacén; abrir el panel correspondiente. | Cada perfil llega a sus funciones permitidas; no aparece navegación para capacidades no asignadas. | `M01-perfiles.png` | Pendiente |
| M02 | Aislamiento de tenants | Iniciar con el usuario del tenant Alfa e intentar abrir por URL un establecimiento, almacén o producto perteneciente a Beta; repetir a la inversa. | La operación ajena se rechaza (404/403 según la ruta) y no muestra ni modifica datos del otro tenant. | `M02-aislamiento.png` | Pendiente |
| M03 | Asignación de sucursal/almacén | Abrir inventario y ventas con usuarios que tengan almacenes distintos; intentar acceder a un almacén no asignado. | Solo se consultan y operan los establecimientos y almacenes asignados. | `M03-asignaciones.png` | Pendiente |
| M04 | Catálogo y existencias | En el inventario de un almacén, crear o editar un producto, consultar existencia y revisar el movimiento generado. | Datos válidos se guardan para el tenant y almacén; valores inválidos se rechazan y no dejan cambios parciales. | `M04-inventario-correcto.png`, `M04-inventario-invalido.png` | Pendiente |
| M05 | Regla de stock | Intentar registrar una salida superior a la existencia disponible y luego una salida permitida. | La salida que dejaría stock negativo se rechaza; la permitida actualiza existencia y movimiento. | `M05-stock.png` | Pendiente |
| M06 | Transferencia entre almacenes | Solicitar una transferencia, revisar el origen/destino, despachar y recibir las cantidades; después intentar una cantidad no válida. | Los estados avanzan según la operación y el stock cambia al despachar/recibir conforme a la lógica implementada; la cantidad inválida no altera existencias. | `M06-traspaso-correcto.png`, `M06-traspaso-invalido.png` | Pendiente |
| M07 | Venta y pago | Registrar una venta con producto existente; repetir una operación con cantidad mayor al stock; revisar historial y movimiento de inventario. | La venta válida queda registrada con su método de pago y descuenta stock; la inválida no confirma ni descuenta. | `M07-venta-correcta.png`, `M07-venta-invalida.png` | Pendiente |
| M08 | Reportes y filtros | Elegir un periodo y, cuando aplique, un almacén; aplicar filtros; comparar totales con ventas y movimientos fuente; exportar PDF. | Los filtros cambian los resultados y el PDF refleja el mismo periodo y cifras que la pantalla y los registros fuente. | `M08-reporte-filtro.png`, `M08-reporte-pdf.pdf` | Pendiente |
| M09 | API JSON del lector | Con sesión autorizada, consultar un código válido, un código inexistente y omitir `codigo`; repetir con almacén de otro usuario/tenant. | Código válido devuelve JSON del producto autorizado; inexistente devuelve 404, parámetro inválido 422 y recurso no autorizado se rechaza sin revelar datos. | `M09-api-valido.json`, `M09-api-rechazado.png` | Pendiente |
| M10 | Errores personalizados | Abrir una ruta no existente y una ruta protegida sin el rol requerido; provocar una validación de formulario inválida. | Se muestra la página de error correspondiente sin exponer traza, consulta ni secretos. | `M10-errores.png` | Pendiente |

## Pruebas automatizadas que ya están en el repositorio

Las pruebas siguientes cubren áreas relacionadas con los casos manuales. Su presencia no equivale a afirmar que pasaron en esta revisión; para obtener resultados actuales, ejecuta `php artisan test` desde el host o `docker compose exec app php artisan test` con Docker.

| Cobertura | Archivos de prueba principales |
| --- | --- |
| Aislamiento y permisos | `tests/Feature/Access/TenantAssignmentAccessTest.php`, `tests/Feature/Access/OperationPoliciesTest.php`, `tests/Feature/Access/ProductoPolicyTest.php` |
| Inventario y códigos | `tests/Feature/Services/InventarioServiceTest.php`, `tests/Feature/Services/ProductoPorCodigoAccessTest.php`, `tests/Feature/Services/ProductoServiceTest.php` |
| Ventas y pagos | `tests/Feature/Services/VentaServiceTest.php`, `tests/Feature/Services/PagoVentaServiceTest.php` |
| Transferencias | `tests/Feature/Services/TransferenciaServiceTest.php` |
| Reportes | `tests/Feature/Services/ReportesTest.php` |
| Respuestas de error | `tests/Feature/ErrorPagesTest.php` |

## Registro de ejecución

Completa este registro después de correr los casos. Conserva el comando, fecha, resultado y ruta de evidencia para que otra persona pueda repetir la validación.

| Fecha | Entorno / commit | Casos ejecutados | Resultado | Responsable |
| --- | --- | --- | --- | --- |
| Pendiente | Docker local / pendiente | Pendiente | Pendiente | Pendiente |

## Observaciones

- Si una prueba descubre un defecto, registra el ID del caso, los pasos exactos, el resultado observado y la evidencia; después vuelve a ejecutar el caso tras el arreglo.
- Para comparar reportes, toma los valores de registros del mismo tenant, almacén y periodo. No mezcles datos de tenants.
- Usa datos de demostración. No captures ni adjuntes el archivo `.env`, access tokens, claves o datos personales reales.
