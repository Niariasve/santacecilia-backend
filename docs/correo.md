# Correo

El backend envía correo con la API HTTP de [Brevo](https://www.brevo.com/) (`symfony/brevo-mailer`), porque Railway bloquea el SMTP saliente en su plan gratuito.

## Qué mailer usa cada correo

- **Códigos e invitaciones** (acceso al panel, registro, recuperación de contraseña, cambio de contacto, invitación a la villa) y **solicitudes sobre datos personales**: usan siempre `MAIL_CODE_MAILER`, `brevo` por defecto. Así un código nunca termina en el mailer `log`.
- **Notificaciones** (factura y convocatoria): usan `MAIL_MAILER`, sin fijarlo, para que las pruebas no envíen nada real.

## Variables

| Variable | Producción | Desarrollo local |
| --- | --- | --- |
| `MAIL_MAILER` | `brevo` | `log` |
| `MAIL_CODE_MAILER` | `brevo` (valor por defecto) | `brevo` con una clave de prueba, o `smtp` con un buzón local como Mailpit |
| `BREVO_API_KEY` | Clave de API de Brevo (`xkeysib-…`) | La misma u otra clave, si se usa `brevo` |
| `MAIL_FROM_ADDRESS` | Remitente verificado en Brevo | Cualquiera |
| `MAIL_FROM_NAME` | Nombre visible del remitente | Cualquiera |

`BREVO_API_KEY` es un secreto: va solo en las variables del entorno (Railway), nunca en el repositorio. Sin clave, el envío falla con `IncompleteDsnException`.

## Remitente

Brevo solo envía desde un remitente verificado (**Senders, Domains & Dedicated IPs → Senders**). Con un remitente de Gmail u otro correo gratuito, Brevo puede reescribir la dirección visible y los correos tienen más riesgo de ir a spam; con un dominio propio, autenticarlo en Brevo (registros DKIM, SPF y DMARC) y usar una dirección de ese dominio en `MAIL_FROM_ADDRESS`.

## Cola

La recuperación de contraseña, la factura y la convocatoria salen por cola: el servidor necesita un trabajador (`php artisan queue:work`).
