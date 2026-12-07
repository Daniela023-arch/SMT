# Diagramas de análisis y diseño — MULTIVERSE

Fuentes Mermaid editables para la arquitectura implementada en la aplicación Laravel de la raíz. Se deben mantener junto con las migraciones y el modelo de datos.

| Diagrama | Archivo |
| --- | --- |
| Contexto del sistema | [contexto.mmd](contexto.mmd) |
| Casos de uso por perfil | [casos-de-uso.mmd](casos-de-uso.mmd) |
| Estados y transiciones de traspaso | [estados-traspaso.mmd](estados-traspaso.mmd) |
| Tabla de transiciones del traspaso | [transiciones-traspaso.md](transiciones-traspaso.md) |
| Estados de venta | [estados-venta.mmd](estados-venta.mmd) |
| Arquitectura lógica | [arquitectura.mmd](arquitectura.mmd) |
| Despliegue local Docker | [despliegue-local.mmd](despliegue-local.mmd) |
| Actividad: aprovisionar tenant | [actividad-alta-tenant.mmd](actividad-alta-tenant.mmd) |
| Actividad: confirmar venta | [actividad-venta.mmd](actividad-venta.mmd) |
| Actividad: transferencia entre almacenes | [actividad-traspaso.mmd](actividad-traspaso.mmd) |
| ER central | [modelo-er-central.mmd](../modelo-er-central.mmd) |
| ER de cada tenant | [modelo-er-tenant.mmd](../modelo-er-tenant.mmd) |
| Vista general de bases | [modelo-er.mmd](../modelo-er.mmd) |

El diagrama de despliegue representa solo Docker en una computadora local. No representa ni presupone una publicación en internet. Los diagramas son modelos de análisis: las migraciones Laravel siguen siendo la definición ejecutable del esquema.
