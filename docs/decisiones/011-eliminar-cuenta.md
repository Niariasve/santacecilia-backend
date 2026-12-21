# 011 — El residente elimina su cuenta

Estado: implementado en la API (`DELETE /api/v1/me`). HU-AU-04; RF-AU-07 (nuevo, acordado el 2026-12-18); RNF-01, RNF-03. Complementa la [008](008-privacidad.md) y la [010](010-vinculos.md).

Motivo: Apple y Google exigen que una cuenta creada en la app también se pueda eliminar desde la app. Antes, «Eliminar mi cuenta» solo enviaba un correo a la administración y ningún proceso borraba los datos.

| Tema | Decisión |
| --- | --- |
| Quién | Solo el propio residente, desde la app. Confirma con su contraseña (`current_password`); con cinco errores queda bloqueado 15 minutos (`429`). Las cuentas con rol del panel no se eliminan por aquí. |
| Efecto inmediato | Sin plazo de gracia. `GestionVinculos::eliminarCuenta` desvincula todas sus villas con el motivo «Cuenta eliminada», con las mismas reglas de la [010](010-vinculos.md): los reclamos abiertos y los pagos «En revisión» pasan a «Rechazado» y sus alícuotas vuelven a «Pendiente» o «Vencida». Además fija `deactivated_at` y revoca todos los tokens. |
| Actor | El residente queda como actor del rechazo de sus reclamos y pagos, del cierre de sus vínculos y de la desactivación. Por eso `GestionReclamos` y `GestionCobros` exponen `rechazarPorDesvinculo`: hace lo mismo que `rechazar`, pero sin exigir el rol de administrador, porque `GestionVinculos` ya decidió quién puede hacerlo. |
| Anonimización | El nombre pasa a «Cuenta eliminada» y el correo a `cuenta-eliminada-{id}@eliminada.invalid`, que es único y no recibe correo. La contraseña se reemplaza por una aleatoria. Cédula, celular, contacto de emergencia y foto quedan en `null`, y la foto se borra del disco. Las invitaciones usadas por la persona en sus villas se anonimizan igual, y se borran sus códigos de cambio de contacto y de recuperación. No hizo falta cambiar el esquema. |
| Se conserva | Reclamos, pagos, cargos y facturas siguen en la villa, igual que en una desvinculación. Los comentarios en publicaciones quedan con el autor «Cuenta eliminada». La bitácora no se modifica (solo admite inserciones) y registra `cuenta.eliminada` con el motivo y los ids de las villas, sin datos personales. |
| Después | El token usado responde `401`. El correo anterior ya no existe, así que el inicio de sesión responde `422`. La villa queda libre para una invitación nueva. |

## Pendiente

- La bitácora anterior a la eliminación puede tener datos personales en los valores de algunos eventos. Por ser de solo inserción no se reescribe. Si hace falta borrarlos, se necesita una política de redacción aprobada.
- La conservación de pagos y facturas por obligación contable debe figurar con su plazo en la política de privacidad.
