# Avisos de renovación de PayPal

La tarea `suscripciones:avisar-renovaciones` consulta en PayPal las suscripciones activas y toma la próxima fecha de cobro del proveedor. Para las renovaciones programadas dentro de diez días envía un correo al contacto del negocio y guarda un registro por suscripción y fecha. Si se repite la tarea, no vuelve a enviar un aviso registrado como enviado; si cambia la fecha en PayPal, se prepara un nuevo aviso.

El correo muestra la fecha en hora del centro de México y un enlace para administrar la suscripción. No afirma el monto del próximo cargo: PayPal puede mantener temporalmente un precio anterior para algunos suscriptores tras una actualización, por lo que la determinación del importe efectivo requiere una validación adicional. El correo dirige a PayPal para consultar el detalle.

## Ejecución

La tarea está programada cada hora mediante Laravel Scheduler. Antes de activarla se debe aplicar la migración central y configurar un servicio o cron que invoque `php artisan schedule:run` cada minuto en el contenedor de aplicación. Comprobar primero que existe un respaldo y que el correo de producción y la URL de la aplicación sean correctos. No ejecutar el comando manualmente con correo real salvo que se pretenda enviar avisos a los negocios elegibles.

La tarea no envía a suscripciones canceladas ni cuando PayPal no las confirma activas. Un error de consulta o correo se registra y se reintenta en una ejecución posterior. Si un aviso se envía con menos de cinco días de anticipación, el comando lo informa como tardío y devuelve estado de error; los operadores deben revisar el caso. Una caída prolongada, falta de correo válido o interrupción de PayPal puede impedir avisar a tiempo: hace falta supervisar el programador, los errores y las entregas reales. Una interrupción después de que el proveedor acepte un mensaje puede dejar el resultado incierto; la deduplicación no garantiza entrega exactamente una vez.

Los estados `enviando` que persistan tras una interrupción requieren revisión manual, para no reenviar mensajes cuyo resultado sea incierto. El registro `enviado` indica aceptación por el transporte de correo, no que el mensaje haya llegado a la bandeja de entrada.

## Antes de producción

- Confirmar con Sandbox la fecha devuelta por PayPal y la entrega real del correo a una dirección de prueba autorizada.
- Establecer supervisión de tareas fallidas, avisos tardíos, destinatarios ausentes y registros `enviando` persistentes.
- Verificar el importe efectivo de la próxima renovación, incluidos cambios de precio y condiciones de PayPal; el aviso actual aún no lo confirma.
- Revisar jurídicamente el contenido y la antelación exigida; informar los precios y derechos aplicables en el proceso de contratación.
