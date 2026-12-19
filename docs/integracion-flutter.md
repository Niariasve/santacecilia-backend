# Integración local de Flutter con la API de residentes

El [contrato OpenAPI](openapi.yaml) describe lo que realmente implementa Laravel. Flutter consume HTTP, no la base de datos. Las tareas de administración y contabilidad se realizan en el panel web.

| Operación | Estado en este corte |
| --- | --- |
| Validar invitación, solicitar OTP y finalizar el registro | Implementada en `/api/v1/resident-registration`; las rutas sin `/v1` siguen siendo compatibles. |
| `GET /api/v1/me`, `GET /api/v1/villas`, `POST /api/v1/auth/logout` | Implementadas y verificables con tokens creados por las pruebas locales. |
| `POST /api/v1/auth/login` | Implementado. Acepta correo o teléfono, con al menos uno de los dos verificado, y emite un token por dispositivo. |
| Recuperación por OTP | Implementada. Usa el correo verificado o, con SMS configurado, el teléfono verificado. |
| Desactivación y revocación de todos los dispositivos | Implementadas como acciones del administrador (sin ruta móvil): al desactivar la cuenta o desvincular su última villa, los tokens dejan de valer (`401`) y el inicio de sesión responde `403`. Ver la [decisión 010](decisiones/010-vinculos.md). |
| Edición de perfil, asociación de villas, publicaciones, reclamos, pagos y facturas | Implementadas; ver [OpenAPI](openapi.yaml). |
| `POST /api/v1/me/data-requests`, `GET /api/v1/me/data-export` | Implementadas: solicitud por correo a la administración y copia JSON de los datos personales. Ver la [decisión 008](decisiones/008-privacidad.md). |
| `GET /api/v1/notificaciones`, `POST /api/v1/notificaciones/{id}/leida`, `POST /api/v1/notificaciones/leidas` | Implementadas: centro con filtros por categoría y no leídas. Ver la [decisión 009](decisiones/009-notificaciones.md). |
| Push (FCM) | Pendiente. La app debe consultar el centro; hoy no recibe avisos en segundo plano. Los correos de factura y convocatoria ya salen (decisión 009). |

## Probar el registro

1. Seguir el [arranque local](../README.md#desarrollo-local) con una base SQLite aislada, `API_BASE_URL=http://127.0.0.1:8000` y datos sintéticos. Para un recorrido manual, configurar en el backend un buzón de pruebas y las variables `RESIDENT_TERMS_VERSION`, `RESIDENT_TERMS_URL`, `RESIDENT_PRIVACY_VERSION` y `RESIDENT_PRIVACY_URL`. Las URLs deben ser HTTPS. Usar el panel para emitir una invitación de prueba a ese buzón.
2. Enviar `POST /api/v1/resident-registration/validate` con `Accept: application/json`, `Content-Type: application/json` y `{"code":"SC4K2P"}`. Reemplazar el código ilustrativo por el emitido por el panel. El `200` trae `terms` y `privacy`, cada uno con `version` y `url`, e `invitation` con `name`, `phone`, `email` y `villa` (`stage`, `block`, `number` como cadenas) para precargar el formulario. `phone` llega como lo escribió la administración. El correo de la cuenta será siempre el de la invitación.
3. Enviar el mismo JSON a `POST /api/v1/resident-registration/challenge`. Guardar el `challenge_id` del `201`; el correo se envía al destinatario de la invitación, nunca a un correo elegido por Flutter.
4. Enviar a `POST /api/v1/resident-registration/complete` el código, `challenge_id`, OTP de seis dígitos como cadena, `name`, `cedula` (10 dígitos sin espacios, única entre cuentas), `phone`, `password`, `accept_terms: true`, `accept_privacy: true`, y `terms_version` y `privacy_version` devueltas por `validate`. El `201` confirma la cuenta con `{"message":"¡Tu cuenta está lista!"}`. Si se envía `device_name` (opcional, hasta 100 caracteres), trae además `token` y `token_type` para entrar sin pasar por el login.

El código de invitación tiene **6 caracteres**, letras mayúsculas y números (se generan sin `0`, `O`, `1` ni `I`). Tras 20 códigos desconocidos en una hora desde la misma dirección, o 1000 en un día en total, el registro responde `429`. No confundirlo con el OTP de **6 dígitos**, que vence en cinco minutos. Un reenvío reemplaza el desafío anterior después de un minuto; cinco intentos incorrectos agotan el desafío.

Un `422` devuelve `message` y `errors`, por ejemplo `{"message":"El código de invitación no es válido o ya no está disponible.","errors":{"code":["El código de invitación no es válido o ya no está disponible."]}}`. Usar las claves de `errors`, no el texto, para asociar errores a campos. Un `429` pide esperar antes de reintentar; `503` indica que no está disponible la configuración legal o, al solicitar el desafío, que el SMS no está configurado o que el envío (correo o SMS) no pudo confirmarse.

## Iniciar y cerrar sesión

Al registrarse, proporcionar un celular ecuatoriano en formato nacional (por ejemplo, `099 000 0001`) o un número con prefijo internacional. Enviar a `POST /api/v1/auth/login` un cuerpo como `{"identifier":"resident@example.test","password":"example123","device_name":"Teléfono de prueba"}`. Usar el valor `token` en `Authorization: Bearer <token>`. Un `401` indica credenciales incorrectas; un `403` indica que la cuenta no puede acceder como residente. Usar `POST /api/v1/auth/logout` para revocar ese token.

## Recuperar la contraseña

Enviar `{"email":"resident@example.test"}` a `POST /api/v1/auth/password-recovery/challenge`. El `202` trae un `challenge_id` y no confirma si el correo existe o si se envió un código. Para completar la recuperación, enviar `challenge_id`, `otp` de seis dígitos como cadena y la nueva `password` a `POST /api/v1/auth/password-recovery/reset`. El `204` no trae un token: volver al login. El código vence en cinco minutos o después de cinco intentos incorrectos. Esperar al menos un minuto antes de pedir otro.

El correo de recuperación usa la cola cifrada de Laravel. En un entorno de integración, el backend necesita un trabajador de cola activo y el correo configurado (ver [Correo](correo.md)).

## Verificación reproducible sin correo externo

```sh
php artisan test --filter=ResidentRegistrationTest
php artisan test --filter=ResidentMobileAccessTest
php artisan test --filter=ResidentPasswordResetTest
```

Las pruebas generan invitaciones, OTP y tokens sintéticos en SQLite en memoria. Las rutas protegidas esperan `Authorization: Bearer <token>`: `401` si falta, es inválido o fue revocado; `403` si la cuenta no es elegible. El logout devuelve `204` y no afecta otros dispositivos. `stage`, `block` y `number` son cadenas: conservar los ceros iniciales.

Para quien implemente Flutter con IA: usar OpenAPI como contrato, no copiar campos de los mocks y no pegar tokens, OTP ni credenciales en prompts o logs. Estas pruebas verifican el backend local, no la app integrada ni el piloto.

## SMS

En `challenge` del registro, enviar `"channel":"sms"` para recibir el código en el teléfono de la invitación (por defecto, `email`); ese mismo teléfono debe usarse en `complete`. En la recuperación, enviar `phone` en lugar de `email`; solo sirve con un teléfono verificado. Solo admite celulares de Ecuador. Sin proveedor configurado la API responde `503`; al superar el límite diario del número, el registro responde `429`. Ver [SMS](sms.md). En desarrollo, `SMS_DRIVER=log` escribe el código en el log.
