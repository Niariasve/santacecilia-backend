# Correcciones pendientes en el front Flutter

Cambios que se hacen en el repositorio del front para alinearlo con la API. Ver [decisiones](decisiones/003-alineacion-con-flutter.md) y [contrato](openapi.yaml).

| Pantalla o flujo | Hoy en el front | Corrección |
|---|---|---|
| Términos y privacidad | Muestra título, fecha y texto dentro de la app. | Abrir la `url` que devuelve la validación del código y enviar su `version` al completar el registro. |
| Recuperación de contraseña | Espera una sesión al guardar la nueva contraseña. | Volver al login; la API responde `204` sin token. |
| Recuperación de contraseña | Verifica el código en un paso aparte. | Enviar código y contraseña juntos a `reset`; no hay un endpoint que solo verifique el código. |
| Registro | Espera una sesión al crear la cuenta. | Enviar `device_name` para recibir el `token`. |
| Registro | Verifica el OTP antes de crear la cuenta. | Enviar `challenge_id` y `otp` en `complete`; no hay un endpoint que solo verifique el código. |
| Requisitos | Copias sin la cédula. | Copiar los cambios de RF-US-03, HU-US-02 y el glosario. |
