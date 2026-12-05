# Mercado Pago: preparar y probar el checkout de suscripción

Esta guía corresponde al checkout de suscripciones de la aplicación Laravel. No hace cargos reales si se usan las credenciales de prueba. No pegues el Access Token en el chat, en capturas ni en archivos versionados.

## Por qué se rechazaba el intento

Los mensajes que aparecieron indican incompatibilidad en la configuración de Mercado Pago, antes de mostrar el formulario de tarjeta:

- **“Both payer and collector must be real or test users”**: vendedor y comprador no están en el mismo entorno.
- **“Payer is associated with a different site”**: el comprador de prueba pertenece a otro país/sitio que la cuenta vendedora.
- **“Invalid value for back_url”**: la URL de regreso no es HTTPS pública o está mal formada.

El Access Token de prueba puede empezar con `APP_USR`, igual que uno de producción en algunas integraciones. El prefijo no demuestra qué entorno copiaste; hay que verificar el selector **Prueba** en el panel de la aplicación.

## Preparar las cuentas

1. En Mercado Pago Developers, abre **Tus integraciones** y selecciona la aplicación usada por MULTIVERSE.
2. En **Credenciales**, selecciona el entorno **Prueba** y copia el Access Token de prueba de esa aplicación.
3. Comprueba que la cuenta vendedora de prueba opere en México (`MLM`).
4. Usa un comprador de prueba del mismo país/sitio (`MLM`). No uses tu cuenta real, una dirección Gmail real ni el nickname `TEST...` como si fuera correo.
5. La pantalla de cuentas puede mostrar el nickname y la contraseña sin presentar el email. Si no aparece el email de un comprador compatible, la API oficial para crear usuarios de prueba devuelve un campo `email` y un `site_id` en la respuesta. Crea una cuenta solo si de verdad necesitas otra: Mercado Pago limita las cuentas de prueba y actualmente no permite eliminar las creadas.

La referencia oficial del endpoint es [Crear usuario de prueba](https://www.mercadopago.com.mx/developers/es/reference/test_user/_users_test/post). Para México, el cuerpo de la petición debe llevar `site_id` igual a `MLM` y una descripción; confirma que la respuesta real indique `MLM` y usa exactamente su campo `email`.

## Configuración local

En el `.env` local, conserva estos valores y reemplaza los marcadores por los tuyos:

```dotenv
MERCADOPAGO_MODE=test
MERCADOPAGO_ACCESS_TOKEN=<ACCESS_TOKEN_DE_PRUEBA_DE_LA_APLICACION>
MERCADOPAGO_TEST_PAYER_EMAIL=<EMAIL_DEL_COMPRADOR_DE_PRUEBA_MLM>
MERCADOPAGO_BACK_URL=https://<DOMINIO_HTTPS_ACTUAL_DEL_TUNEL>/configuracion-inicial
MERCADOPAGO_WEBHOOK_SECRET=<CLAVE_SECRETA_DE_FIRMAS_DE_WEBHOOK>
```

Si usas ngrok, el dominio puede cambiar al reiniciarlo: actualiza `MERCADOPAGO_BACK_URL` con el dominio HTTPS que esté activo. La aplicación también debe recibir notificaciones en `https://<DOMINIO_HTTPS_ACTUAL_DEL_TUNEL>/webhooks/mercadopago`; configura esa URL y los eventos de suscripciones en las notificaciones de la aplicación de Mercado Pago. El secreto de firma debe corresponder a esa configuración.

Después de guardar `.env`, desde la raíz del proyecto ejecuta:

```powershell
docker compose exec app php artisan config:clear
```

Con `php artisan serve`, ejecuta `php artisan config:clear` en la terminal del proyecto.

## Probar el flujo

1. Inicia sesión con el administrador del tenant que está en primer acceso.
2. En el paso **Pago y activación**, pulsa **Guardar y continuar al pago**.
3. La aplicación crea una suscripción pendiente y te redirige al checkout alojado por Mercado Pago. **La tarjeta se introduce en esa página de Mercado Pago, no en el formulario de MULTIVERSE.**
4. En el checkout usa la cuenta y los datos de prueba de Mercado Pago. No uses una tarjeta bancaria real.
5. Al terminar, regresa a la aplicación. El estado se confirma consultando la suscripción y mediante los webhooks; la redirección por sí sola no debe activar el tenant.

Para los detalles de las credenciales consulta [Credenciales de Mercado Pago](https://www.mercadopago.com.mx/developers/es/docs/your-integrations/credentials). Para los datos de cuentas de prueba y la regla de mismo país, consulta [Cuentas de prueba](https://www.mercadopago.com.mx/developers/es/docs/subscriptions/additional-content/your-integrations/test/accounts). El proceso y los campos de la API se describen en [Crear suscripción](https://www.mercadopago.com.mx/developers/es/reference/online-payments/subscriptions/create-preapproval/post).

## Renovaciones, rechazos y cancelación

- Suscripciones usa los eventos `subscription_authorized_payment` y `subscription_preapproval`. El endpoint valida `x-signature` y `x-request-id`, consulta el recurso en la API con el token del servidor y deduplica entregas repetidas antes de aplicar cambios.
- Solo un cobro recurrente con estado `processed` y pago asociado `approved`, cuyo importe y moneda coincidan con el plan, activa el tenant o extiende el periodo. Los pagos rechazados se guardan en `pagos_suscripcion`; un rechazo no renueva el periodo. El middleware bloquea el tenant cuando termina el periodo vigente.
- El administrador del tenant puede cancelar la renovación desde **Configuración inicial**. La cancelación detiene los cobros futuros en Mercado Pago y conserva el acceso hasta `fin_at`. Cada tenant solo puede cancelar la suscripción asociada a su propio tenant.
- Las notificaciones guardan metadatos mínimos y su estado de procesamiento. Los eventos procesados se ignoran si Mercado Pago los reenvía; los fallidos pueden volver a intentarse.

Configura sandbox y producción con `https://<dominio-publico>/webhooks/mercadopago`, y activa los eventos de suscripción indicados arriba. La configuración remota de Webhooks requiere aprobación antes de guardarse. Copia la clave secreta de firma del panel a `MERCADOPAGO_WEBHOOK_SECRET` en `.env`; nunca la guardes en Git. Los endpoints deben ser públicos y usar HTTPS.

## Diagnóstico seguro

- Si aparece error de **entorno**, verifica que el Access Token provenga del selector **Prueba** y que el email sea de un comprador de prueba.
- Si aparece error de **sitio**, crea/elige un comprador de prueba con `site_id=MLM`, de la misma aplicación y país que el vendedor.
- Si aparece error de **URL**, revisa que el HTTPS del túnel siga vigente y que termine en `/configuracion-inicial`.
- Si Mercado Pago abre pero no permite usar tarjeta, sigue las instrucciones de [tarjetas de prueba](https://www.mercadopago.com.mx/developers/es/docs/checkout-api-orders/integration-test/cards) para ese producto y país.
- No compartas el contenido de `.env` para diagnosticarlo. Basta con informar el texto del error y confirmar si la URL del túnel cambió.
