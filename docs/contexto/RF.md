# Requerimientos funcionales — App Ciudadela Santa Cecilia

Versión corregida, 25 de noviembre de 2026.

## Usuarios, villas y roles (US)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-US-01 | El administrador deberá cargar y mantener el listado de villas (manzana, número de villa, etapa y propietario), de forma individual o mediante la importación de un archivo CSV. | 1 |
| RF-US-14 | El sistema deberá mostrar el estado de registro de cada villa: Sin registrar, Invitación pendiente o Registrada. | 1 |
| RF-US-02 | El administrador deberá invitar al propietario de una villa seleccionando manzana, villa y etapa y registrando su nombre, teléfono y correo. | 1 |
| RF-US-15 | El sistema deberá generar para cada invitación un código único de la villa, válido por 7 días y de un solo uso, y enviarlo por SMS o correo, o mostrarlo para entregarlo en físico. El administrador podrá reenviar una invitación mientras esté vigente. | 1 |
| RF-US-16 | El sistema no deberá permitir invitar a un propietario para una villa que ya tiene uno registrado. Una villa tiene un solo propietario, y un propietario puede tener varias villas. | 1 |
| RF-US-03 | El propietario deberá registrarse con el código de invitación, sus datos personales (incluida su cédula ecuatoriana) y la verificación de su teléfono o correo mediante un código de un solo uso (OTP). | 1 |
| RF-US-19 | El propietario que ya tiene una cuenta deberá asociar otra villa a su cuenta ingresando desde su perfil el código de invitación de esa villa; el sistema no creará una cuenta nueva. | 1 |
| RF-US-20 | El propietario con varias villas deberá elegir en la app la villa con la que trabaja; el estado de cuenta, los pagos, las facturas y la creación de reclamos corresponderán a la villa elegida. | 1 |
| RF-US-04 | El sistema deberá exigir la aceptación de la política de privacidad y de los términos de uso antes de activar la cuenta, y registrar la fecha y la versión aceptadas. | 1 |
| RF-US-05 | El sistema deberá permitir iniciar sesión con correo o teléfono y contraseña, y recuperar la contraseña mediante un código de un solo uso (OTP). | 1 |
| RF-US-06 | El sistema deberá activar automáticamente la cuenta del propietario que se registra con el código de invitación entregado por la administración. | 1 |
| RF-US-17 | El administrador deberá desvincular una villa de su propietario registrando el motivo, por ejemplo por la venta de la villa. Al desvincularla, los reclamos abiertos y los pagos En revisión de esa villa pasarán a Rechazado con el motivo «Villa desvinculada»; las alícuotas de esos pagos volverán a Pendiente o, si ya pasó su vencimiento, a Vencida; y la villa quedará disponible para invitar a un nuevo propietario. El propietario seguirá usando la app con sus otras villas. | 1 |
| RF-US-21 | El administrador deberá desactivar la cuenta de un propietario registrando el motivo; la persona no podrá ingresar y todas sus villas se desvincularán con los efectos descritos en RF-US-17, con el motivo «Cuenta desactivada». El sistema también desactivará la cuenta cuando se desvincule su última villa. | 1 |
| RF-US-07 | El administrador deberá asignar y revocar los roles de administrador y contador. | 1 |
| RF-US-18 | El administrador deberá invitar al contador registrando su nombre, teléfono y correo; el sistema le enviará por correo un enlace para crear su contraseña. | 1 |
| RF-US-10 | El usuario deberá ver y editar su perfil: foto, teléfono, correo y contacto de emergencia. | 1 |
| RF-US-11 | El sistema deberá restringir el acceso a pantallas y datos según el rol del usuario. | 1 |
| RF-US-12 | El administrador deberá configurar los parámetros generales de la ciudadela: nombre, logo, datos de contacto y horario de atención. | 1 |
| RF-US-08 | El propietario deberá invitar a familiares o inquilinos y definir sus permisos (pagar alícuotas y crear reclamos); estas cuentas quedarán pendientes hasta que la administración las apruebe. | 2 |
| RF-US-09 | El administrador deberá registrar al personal operativo con su área (seguridad, limpieza o mantenimiento) y su turno. | 2 |
| RF-US-13 | El administrador deberá aprobar o rechazar las cuentas de familiares o inquilinos invitados por el propietario. | 2 |

## Reclamos (TK)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-TK-01 | El residente deberá crear un reclamo indicando la villa a la que corresponde, la categoría, el asunto, la descripción, la ubicación (la villa o un área común) y hasta 3 fotos. | 1 |
| RF-TK-02 | El sistema deberá asignar a cada reclamo un número único y un plazo de atención según su categoría, y mostrarlos al residente. | 1 |
| RF-TK-03 | Antes de enviar el reclamo, el sistema deberá mostrar el horario de atención de la ciudadela y el plazo de atención de la categoría elegida. | 1 |
| RF-TK-04 | El sistema deberá mantener privado cada reclamo: solo podrán verlo el residente que lo creó y la administración, sin opción de hacerlo público. Antes de enviarlo, el sistema recordará al residente que su reclamo es privado. | 1 |
| RF-TK-05 | El sistema deberá gestionar cada reclamo como una solicitud independiente, sin agruparlo ni vincularlo con otros; el residente nunca verá reclamos de otros residentes. | 1 |
| RF-TK-06 | El sistema deberá registrar cada reclamo nuevo en estado Nuevo y cambiarlo a Asignado cuando la administración lo abra por primera vez. | 1 |
| RF-TK-07 | El administrador deberá ver una bandeja de reclamos con filtros por estado, categoría, prioridad, fecha y plazo vencido. | 1 |
| RF-TK-08 | El administrador deberá fijar la prioridad del reclamo: baja, media, alta o urgente. | 1 |
| RF-TK-09 | El administrador deberá cambiar el estado de un reclamo asignado a En progreso o En espera, indicando el motivo en el caso de En espera. | 1 |
| RF-TK-12 | El administrador deberá marcar un reclamo como Resuelto adjuntando una foto de evidencia y una respuesta para el residente. Un reclamo resuelto no se puede reabrir. | 1 |
| RF-TK-13 | El sistema deberá permitir un hilo de comentarios entre el residente y la administración dentro de cada reclamo. | 1 |
| RF-TK-14 | El administrador deberá rechazar un reclamo indicando el motivo, que el residente recibirá en la notificación. | 1 |
| RF-TK-15 | El residente podrá calificar de 1 a 5 la solución de un reclamo resuelto, de forma opcional y sin plazo. Si el problema persiste, deberá crear un reclamo nuevo. | 1 |
| RF-TK-18 | El residente deberá consultar el historial de sus reclamos con la línea de tiempo de sus estados: Nuevo, Asignado, En progreso, En espera, Resuelto o Rechazado. | 1 |
| RF-TK-19 | El administrador deberá configurar las categorías de reclamo y su plazo de atención. | 1 |
| RF-TK-10 | El administrador deberá reasignar un reclamo a otro responsable, registrando el motivo. | 2 |
| RF-TK-11 | El personal operativo deberá ver los reclamos que se le delegaron y cambiar su estado a En progreso, En espera o Resuelto. | 2 |
| RF-TK-17 | El sistema deberá escalar a la administración los reclamos cuyo plazo de atención haya vencido. | 2 |
| RF-TK-20 | El administrador deberá convertir un reclamo en publicación sin exponer los datos del residente que lo creó. | 2 |
| RF-TK-21 | El sistema deberá mostrar métricas de reclamos por categoría: tiempo de respuesta, tiempo de resolución y calificación. | 2 |
| RF-TK-22 | El administrador deberá definir un responsable por defecto para cada categoría, y el sistema le asignará automáticamente los reclamos de esa categoría. | 2 |
| RF-TK-23 | El administrador deberá delegar un reclamo a un miembro del personal operativo, registrando el motivo. | 2 |
| RF-TK-24 | El sistema deberá mostrar métricas de reclamos por equipo, sin un ranking individual público. | 2 |

## Publicaciones (FN)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-FN-01 | El administrador deberá crear publicaciones con título, texto e imágenes opcionales. | 1 |
| RF-FN-02 | El administrador deberá clasificar cada publicación en una categoría: aviso oficial, alerta de seguridad, corte de servicio, convocatoria o general. | 1 |
| RF-FN-03 | El sistema deberá dirigir todas las publicaciones a todos los usuarios de la app, sin segmentación por etapa, manzana ni villa. | 1 |
| RF-FN-04 | El administrador deberá publicar de inmediato o programar la fecha y hora de publicación. | 1 |
| RF-FN-05 | El administrador deberá definir una fecha de vigencia; al cumplirse, la publicación dejará de mostrarse a los residentes y quedará en el archivo de la administración. | 1 |
| RF-FN-06 | El administrador deberá fijar publicaciones en la parte superior de Noticias. | 1 |
| RF-FN-09 | El administrador deberá activar o desactivar los comentarios de cada publicación. | 1 |
| RF-FN-10 | El administrador deberá pedir el acuse de lectura («Enterado») en una publicación y ver quién lo confirmó y quién no. | 1 |
| RF-FN-11 | El residente deberá ver las publicaciones ordenadas por fecha, con las fijadas primero, y filtrarlas por categoría. | 1 |
| RF-FN-12 | El residente deberá reaccionar a una publicación con «Me gusta» o «Útil»; el acuse «Enterado» es una confirmación aparte y no una reacción. | 1 |
| RF-FN-13 | El residente deberá comentar una publicación que tenga los comentarios activados. | 1 |
| RF-FN-14 | El residente deberá reportar un comentario inapropiado. | 1 |
| RF-FN-15 | El administrador deberá ocultar comentarios reportados o inapropiados; la acción quedará registrada en la bitácora. | 1 |
| RF-FN-17 | El administrador deberá editar o retirar una publicación; el sistema conservará la versión original en la bitácora. | 1 |
| RF-FN-18 | El administrador deberá responder los comentarios de los residentes en una publicación; la respuesta se mostrará identificada como de la administración. | 1 |
| RF-FN-07 | El administrador deberá publicar un aviso emergente con título y mensaje libres, eligiendo su nivel de criticidad: leve (aparece en Noticias y en la campana, sin sonido), normal (notificación push con sonido) o crítica (pantalla completa, incluso en horas de silencio). | 2 |
| RF-FN-08 | El sistema deberá mostrar a pantalla completa en el dispositivo del residente los avisos emergentes de nivel crítico. | 2 |
| RF-FN-16 | El administrador deberá ver las estadísticas de cada publicación: alcance, lecturas, reacciones y comentarios. | 2 |

## Alícuotas y pagos (AL)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-AL-01 | El administrador deberá configurar el valor de la alícuota, general o por villa. | 1 |
| RF-AL-21 | El administrador deberá configurar el día de generación del cargo mensual y el día de vencimiento de la alícuota, sin recargo por mora. Por defecto, el cargo se genera el día 1 y vence el día 15. | 1 |
| RF-AL-02 | El sistema deberá generar automáticamente cada mes, en el día configurado, el cargo de alícuota de todas las villas. | 1 |
| RF-AL-22 | El sistema deberá marcar como Vencida toda alícuota Pendiente cuya fecha de vencimiento haya pasado; una alícuota En revisión no se marcará como vencida. | 1 |
| RF-AL-03 | El administrador deberá registrar cuotas especiales para cobrar gastos aprobados fuera de la alícuota, asignándolas solo a las villas que elija. El sistema no manejará multas. | 1 |
| RF-AL-04 | El residente deberá consultar el estado de cuenta de cada una de sus villas: el saldo pendiente y, por cada alícuota o cuota especial, su valor, su estado (Pendiente, En revisión, Pagada o Vencida), su factura si ya está disponible y el pago que la cubrió. | 1 |
| RF-AL-05 | El sistema deberá mostrar al residente los datos para pagar: las cuentas bancarias de la ciudadela registradas por el administrador. | 1 |
| RF-AL-06 | El residente deberá registrar un pago por villa eligiendo el tipo de comprobante (transferencia o depósito), marcando las alícuotas que cubre y subiendo la imagen del comprobante, sin escribir su número. Si paga varias villas con una sola transferencia, registrará un pago por cada villa con el mismo comprobante. | 1 |
| RF-AL-23 | Al registrar un pago, el sistema deberá permitir marcar solo alícuotas Pendientes o Vencidas ya generadas, empezando por las más antiguas y por su valor completo; las alícuotas En revisión o Pagadas no se podrán marcar. | 1 |
| RF-AL-24 | Al enviar un pago, el sistema deberá cambiar las alícuotas marcadas a En revisión y mostrar una confirmación con el resumen del pago, su estado y el plazo de validación. | 1 |
| RF-AL-07 | El sistema deberá alertar al administrador si la imagen del comprobante ya fue registrada en otro pago, salvo que se trate de pagos del mismo propietario para villas distintas. | 1 |
| RF-AL-08 | El administrador deberá aprobar o rechazar cada pago reportado en su totalidad, indicando el motivo en caso de rechazo. | 1 |
| RF-AL-25 | Al aprobarse un pago, el sistema deberá marcar como Pagadas las alícuotas que cubre; al rechazarse, deberá devolverlas a Pendiente o, si ya pasó su vencimiento, a Vencida. | 1 |
| RF-AL-26 | El administrador deberá configurar el plazo de validación de pagos que se muestra al residente. Por defecto, 48 horas. | 1 |
| RF-AL-09 | El contador deberá cargar la factura que emite cada mes por cada alícuota o cuota especial (PDF y, si es electrónica, su XML del SRI), indicando su número y fecha de emisión; si adjunta el XML, el sistema completará esos datos automáticamente. La carga no depende de que la alícuota esté pagada. | 1 |
| RF-AL-27 | El sistema deberá mostrar al contador las alícuotas del mes que aún no tienen factura y las facturas ya cargadas. | 1 |
| RF-AL-28 | El contador deberá reemplazar una factura cargada con error; el sistema mantendrá una sola factura vigente por alícuota. | 1 |
| RF-AL-10 | El residente deberá ver en cada alícuota de sus villas si su factura está disponible, consultar una vista previa, descargar el PDF y el XML y compartirlos, esté pagada o no la alícuota. | 1 |
| RF-AL-11 | El sistema deberá enviar automáticamente un recordatorio de pago a las villas con alícuotas Pendientes, con la anticipación al vencimiento que configure el administrador (por defecto, 3 días), y un aviso de mora a las villas con alícuotas Vencidas. | 1 |
| RF-AL-29 | El administrador deberá enviar recordatorios de pago manuales, con un mensaje editable, a todas las villas con alícuotas pendientes o vencidas, a un grupo filtrado o a una villa específica. | 1 |
| RF-AL-12 | El administrador deberá consultar la cartera, filtrar las villas por estado (al día o con meses pendientes) y exportar el reporte de cartera e ingresos en PDF y Excel. | 1 |
| RF-AL-13 | El sistema deberá leer automáticamente la imagen del comprobante (monto, fecha y número) para completar el registro del pago. | 2 |
| RF-AL-15 | El residente deberá pagar por adelantado alícuotas de meses futuros; el sistema generará esos cargos y los marcará como Pagados al aprobarse el pago. | 2 |
| RF-AL-16 | El administrador deberá aprobar pagos parciales, dejando el saldo restante de la alícuota como pendiente. | 2 |
| RF-AL-17 | El administrador deberá anular la aprobación de un pago aprobado por error, registrando el motivo; las alícuotas que cubría volverán a Pendiente o Vencida. | 2 |
| RF-AL-18 | El contador deberá cargar en lote las facturas del mes, y el sistema las asociará a la alícuota de cada villa. | 2 |
| RF-AL-19 | El residente deberá pagar sus alícuotas con tarjeta dentro de la aplicación mediante una pasarela de pago; el pago quedará aprobado al confirmarse la transacción. | 2 |
| RF-AL-20 | El sistema deberá emitir las facturas electrónicas de las alícuotas con el SRI desde la aplicación, integrándose con el sistema contable del contador. | 2 |

## Notificaciones (NT)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-NT-01 | El sistema deberá enviar notificaciones push al residente por: cambios de estado de sus reclamos, aprobación o rechazo de sus pagos, factura disponible o actualizada y publicaciones nuevas. Las notificaciones sobre reclamos, pagos y facturas indicarán la villa a la que corresponden. | 1 |
| RF-NT-03 | El sistema deberá notificar a la administración cada reclamo nuevo. | 1 |
| RF-NT-09 | El sistema deberá notificar al residente cuando la administración escriba en el hilo de su reclamo, y a la administración cuando el residente escriba en él. | 1 |
| RF-NT-10 | El sistema deberá notificar al residente cuando la administración responda su comentario en una publicación. | 1 |
| RF-NT-11 | El sistema deberá notificar a los residentes de las villas a las que se asigne una cuota especial. | 1 |
| RF-NT-04 | El usuario deberá consultar un centro de notificaciones con el historial, marcarlas como leídas y abrir el elemento relacionado. | 1 |
| RF-NT-07 | El sistema deberá enviar por correo las convocatorias oficiales y el aviso de factura disponible, con el PDF adjunto. | 1 |
| RF-NT-02 | El sistema deberá notificar al personal operativo cada reclamo que se le asigne o reasigne. | 2 |
| RF-NT-05 | El usuario deberá activar o desactivar notificaciones por categoría; las alertas de seguridad y los avisos oficiales no podrán desactivarse. | 2 |
| RF-NT-06 | El usuario deberá definir horas de silencio, de las que se exceptúan los avisos emergentes críticos. | 2 |
| RF-NT-08 | El sistema deberá notificar a la administración cada reclamo cuyo plazo de atención haya vencido. | 2 |

## Auditoría, privacidad y reportes (AU)

| ID | Requerimiento | Fase |
| --- | --- | --- |
| RF-AU-01 | El sistema deberá registrar en una bitácora de solo escritura la creación y los cambios de reclamos, pagos y publicaciones, y los cambios de roles, con usuario, fecha, valor anterior y valor nuevo. | 1 |
| RF-AU-02 | El administrador deberá consultar y filtrar la bitácora por usuario, módulo y rango de fechas. | 1 |
| RF-AU-03 | El residente deberá enviar desde la app una solicitud sobre sus datos personales (acceso, rectificación, eliminación u oposición); el sistema la enviará por correo a la administración, que la atenderá fuera de la aplicación. | 1 |
| RF-AU-04 | El residente deberá descargar una copia de sus datos personales. | 1 |
| RF-AU-05 | El administrador deberá ver un panel general con indicadores: reclamos abiertos y vencidos, tiempo de respuesta promedio, recaudación del mes, porcentaje de villas al día y morosidad. | 2 |
| RF-AU-06 | El sistema deberá registrar los indicadores de adopción del piloto: villas registradas, usuarios activos y reclamos hechos por la app. | 2 |

## Requerimientos eliminados

| ID | Motivo |
| --- | --- |
| RF-TK-16 | Se eliminó el cierre automático de reclamos: un reclamo queda finalizado al marcarse como Resuelto y no se puede reabrir. |
