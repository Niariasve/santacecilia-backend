# 008 — Privacidad y derechos sobre los datos

Estado: implementado en la API (HU-AU-04; RF-AU-03, RF-AU-04). Complementa la [002](002-reglas-operativas-fase-1.md).

| Tema | Decisión |
| --- | --- |
| Solicitud | `POST /api/v1/me/data-requests` con `type` (`acceso`, `rectificacion`, `eliminacion`, `oposicion`) y `detail`. Se envía por correo a la administración, que la atiende fuera de la app (RF-AU-03). No se guarda en la base. |
| Detalle | Obligatorio salvo en `acceso`: sin él la administración no sabe qué corregir, eliminar u oponer. |
| Destino | `PRIVACY_REQUESTS_EMAIL`. Sin esa variable, o si el correo no sale, responde `503` con un mensaje que indica qué hacer; no se finge un envío. |
| Responder | El correo lleva el correo del residente como `Reply-To`, con nombre, cédula y teléfono para identificarlo. |
| Copia | `GET /api/v1/me/data-export` entrega un JSON adjunto con cuenta, aceptaciones legales, villas (con su historial de vínculos), reclamos con conversación y línea de tiempo, pagos y actividad en publicaciones. |
| Exclusiones | Sin archivos (fotos y comprobantes), contraseña, tokens ni datos de otras personas. Los mensajes de la administración aparecen solo como texto de «administración». |
| Límite | 5 solicitudes o descargas por minuto y por cuenta. |

## Pendiente

- Bitácora de las solicitudes: RF-AU-01 no las incluye; no se registran.
- Incluir los archivos en la copia: requeriría un paquete comprimido; no se pidió.
