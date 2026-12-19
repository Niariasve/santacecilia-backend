# 009 — Centro de notificaciones

Estado: implementado en la API (HU-NT-01, HU-NT-02, HU-NT-03; RF-NT-01, RF-NT-03, RF-NT-04, RF-NT-07, RF-NT-09, RF-NT-10, RF-NT-11). El envío push queda pendiente.

| Tema | Decisión |
| --- | --- |
| Alcance | Historial dentro de la app: `GET /api/v1/notificaciones`, `POST /notificaciones/{id}/leida` y `POST /notificaciones/leidas`. Páginas de 20; `meta.no_leidas` cuenta todas las no leídas, sin importar el filtro. |
| Categorías | `reclamo`, `pago`, `factura` y `publicacion`. Las cuotas especiales cuentan como `pago`. |
| Villa | Los avisos de reclamos, pagos y facturas indican la villa (RF-NT-01); los de publicaciones no. |
| Destino | `destino` trae `tipo` (`reclamo`, `pago`, `cargo` o `publicacion`) e `id`. Para `cargo`, abrir el estado de cuenta de la villa indicada. |
| Quién avisa | Reclamo: cada cambio de estado y cada mensaje de la administración. Pago: aprobado o rechazado, con el motivo. Factura: cargada o reemplazada. Cuota especial: villas elegidas. Comentario: respuesta de la administración. |
| Administración | Cada reclamo nuevo y cada mensaje del residente en su hilo avisan a todas las cuentas de administrador activas (RF-NT-03, RF-NT-09), en la misma tabla, con categoría `reclamo` y la villa. El contador no los recibe. La campana del panel aún no está construida. |
| Titular nuevo | Factura y cuota especial avisan solo a quien puede ver el cargo (regla de la [002](002-reglas-operativas-fase-1.md)). |
| Publicaciones | Se anuncian a todos los residentes una sola vez, cuando son visibles. Las programadas las anuncia `php artisan notificaciones:publicaciones`, programado cada minuto. Una retirada o vencida antes de su hora no se anuncia. Las ya existentes no se anunciaron al migrar. |
| Recordatorio de pago | `php artisan notificaciones:pagos`, programado a diario a las 09:00 de Ecuador (RF-AL-11). Avisa una vez por cargo «Pendiente» que vence dentro de `dias_recordatorio` días (3 por defecto; el administrador lo cambia de 1 a 14 con la configuración de cobros). Alícuotas y cuotas especiales por igual. |
| Aviso de mora | Una vez por cargo vencido, incluso si aún no lo marcó la corrida horaria. Las deudas anteriores al sistema reciben su aviso en la primera corrida. Un cargo «En revisión» o pagado no avisa. |
| Correo de factura | Al cargar o reemplazar una factura, cada propietario con acceso al cargo recibe un correo con el PDF adjunto (RF-NT-07); si se reemplaza, el asunto dice «Actualizamos tu factura». El correo indica la villa. |
| Correo de convocatoria | Al anunciarse una publicación de categoría `convocatoria`, todos los residentes reciben un correo con el texto, la fecha y el lugar si los tiene. Las demás categorías no envían correo. |
| Envío de correo | Solo a correos verificados. Las notificaciones van en cola y salen después de confirmar el cambio; el servidor necesita un trabajador de cola (`php artisan queue:work`) y `MAIL_MAILER=brevo` (ver [Correo](../correo.md)); estos correos usan el mailer configurado y no lo fijan, para que las pruebas no envíen nada real. Si el correo falla, el aviso del centro ya quedó guardado. |
| Atomicidad | El aviso se guarda en la misma transacción que el cambio: si este falla, no queda aviso. |
| Lectura | Idempotente: conserva la primera hora de lectura. Una notificación ajena responde `404`. |
| Esquema | Tabla `notificaciones` y columna `publicaciones.notificada_en`, autorizadas el 2026-12-17. |

## Pendiente

- Push con FCM (RF-NT-01): requiere dependencia y credenciales; no se tocó.
- Recordatorios manuales con mensaje editable (RF-AL-29, panel).
- Mostrar en el panel los avisos de la administración.
- Desvinculación y desactivación de cuenta no generan aviso propio.
