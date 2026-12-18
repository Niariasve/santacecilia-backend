# 010 — Desvincular una villa y desactivar una cuenta

Estado: implementado como casos de uso del administrador, sin rutas (el panel las llamará). HU-US-13, HU-US-14; RF-US-17, RF-US-21; RNF-03.

| Tema | Decisión |
| --- | --- |
| Servicio | `GestionVinculos::desvincularVilla` y `desactivarCuenta`. Solo el administrador; el motivo es obligatorio (hasta 1000 caracteres). |
| Motivo | Queda en la bitácora (`villa.desvinculada` y `cuenta.desactivada`, con el motivo escrito y el efecto). No hay columna nueva: no se necesitó cambiar el esquema. |
| Efectos en la villa | Los reclamos abiertos pasan a «Rechazado» con el detalle «Villa desvinculada» («Cuenta desactivada» si vino de una desactivación). Los pagos «En revisión» pasan a «Rechazado» con el mismo motivo y sus alícuotas vuelven a «Pendiente» o, si ya vencieron, a «Vencida». Los reclamos y pagos ya finales no cambian. |
| Villa libre | La villa queda «Sin registrar» y admite una invitación nueva. El titular nuevo no ve los cargos generados antes de la salida del anterior ([002](002-reglas-operativas-fase-1.md)). |
| Última villa | Al desvincular la última villa de un propietario, su cuenta se desactiva y se revocan todos sus tokens. Con otras villas, sigue usando la app solo con ellas. |
| Desactivar cuenta | Desvincula todas sus villas, fija `deactivated_at` y revoca todos los dispositivos: el siguiente uso de un token responde `401` y el inicio de sesión responde `403`. |
| Cuentas del panel | No se desactivan con este caso de uso (`cuenta`). Una cuenta ya desactivada tampoco. |
| Atomicidad | Todo ocurre en una transacción con bloqueo de la villa y de la cuenta. |
| Avisos | Los reclamos rechazados generan su aviso en el centro de notificaciones como cualquier rechazo; la cuenta desactivada ya no puede leerlo. |

## Pendiente

- Rutas y pantallas del panel para ambas acciones.
- Verificar en PostgreSQL el bloqueo concurrente de la villa y de la cuenta.
