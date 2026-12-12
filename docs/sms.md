# SMS

No hay proveedor contratado. La API ya soporta el canal y responde `503` mientras no haya uno.

## Agregar un proveedor

1. Crear una clase en `app/Services/Sms` que implemente `SmsSender`:
   - `available()` devuelve `true` solo si están sus credenciales.
   - `send()` recibe el número en formato E.164 y lanza `SmsDeliveryException` si no puede entregar el mensaje. No registrar el mensaje ni el número en logs.
2. Agregar su caso en el `match` de `AppServiceProvider`.
3. Poner sus credenciales en variables de entorno, leídas desde `config/sms.php`, y `SMS_DRIVER=<nombre>`.
4. Ejecutar un trabajador de cola: la recuperación de contraseña envía por cola.

## Reglas que ya aplica la API

- Solo celulares de Ecuador (`+5939…`). Los demás números usan el correo.
- `SMS_DAILY_LIMIT` (5 por defecto) mensajes por número cada 24 horas. En el registro responde `429`; en la recuperación la respuesta no cambia y no se envía.
- En el registro, un fallo de entrega responde `503`. En la recuperación se hacen hasta 3 intentos y se descarta si el código venció.

En desarrollo, `SMS_DRIVER=log` escribe el mensaje en el log (solo en entornos `local` y `testing`).
