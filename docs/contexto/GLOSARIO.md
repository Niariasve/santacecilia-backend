# Glosario del dominio — App Ciudadela Santa Cecilia

Términos usados en los requerimientos, el prototipo y el código. Cuando un término solo aplica a la fase 2, se indica entre paréntesis.

| Término | Definición |
|---|---|
| Acuse de lectura («Enterado») | Confirmación que el residente da en una publicación cuando la administración la pide. La administración ve quién confirmó y quién no. No es una reacción. |
| Administrador | Usuario de la administración que trabaja en el panel web. Gestiona villas, invitaciones, roles, reclamos, publicaciones, pagos y configuración. |
| Alícuota | Cargo mensual de mantenimiento de una villa. Su valor puede ser general o propio de cada villa. Estados: Pendiente, En revisión, Pagada, Vencida. |
| Área común | Espacio compartido de la ciudadela, por ejemplo una vía o el parque. Un reclamo puede ubicarse en un área común o en una villa. |
| Aviso de mora | Notificación automática que reciben las villas con alícuotas vencidas. No genera recargo. |
| Aviso emergente | (Fase 2) Aviso urgente con nivel de criticidad leve, normal o crítico. Los críticos se muestran a pantalla completa. |
| Bitácora | Registro de auditoría en el que solo se puede añadir. Guarda usuario, fecha, valor anterior y valor nuevo de los cambios en reclamos, pagos, publicaciones y roles. |
| Calificación | Puntaje de 1 a 5 que el residente da a la solución de un reclamo resuelto. Es opcional y no tiene plazo. |
| Cartera | Situación de pago de todas las villas (al día o con meses pendientes). La administración la consulta, la filtra y la exporta en PDF y Excel. |
| Categoría de publicación | Clasificación de una publicación: aviso oficial, alerta de seguridad, corte de servicio, convocatoria o general. |
| Categoría de reclamo | Tipo de reclamo (por ejemplo, alumbrado, agua o convivencia). La configura el administrador y define el plazo de atención. |
| Centro de notificaciones | Historial de notificaciones del usuario. Desde ahí puede marcarlas como leídas y abrir el elemento relacionado. |
| Cédula | Número de identidad ecuatoriano de 10 dígitos con dígito verificador. El propietario lo ingresa al registrarse y no se repite entre cuentas. |
| Código de invitación | Código único de una villa, de un solo uso y válido por 7 días. Se envía por SMS o correo, o se entrega en físico. Sirve para registrarse o para asociar otra villa a una cuenta existente. |
| Comentario | Mensaje de un residente en una publicación con comentarios activos. Puede reportarse y la administración puede ocultarlo o responderlo. |
| Comprobante | Imagen de la transferencia o el depósito que el residente sube al registrar un pago. Puede repetirse en pagos de varias villas del mismo propietario. |
| Contador | Usuario que carga en el panel web las facturas que emite fuera de la aplicación. Se le invita con un enlace por correo para crear su contraseña. |
| Cuenta | Acceso personal de un usuario a la aplicación. La cuenta de un propietario puede tener varias villas. Puede estar activa o desactivada. |
| Cuota especial | Cargo adicional para cubrir un gasto aprobado fuera de la alícuota. Se asigna solo a las villas elegidas y tiene los mismos estados que la alícuota. |
| Desactivación de cuenta | Acción del administrador, con motivo, que impide el ingreso del propietario y desvincula todas sus villas con el motivo «Cuenta desactivada». Ocurre también al desvincularse la última villa. |
| Desvinculación de villa | Acción del administrador, con motivo, que separa una villa de su propietario (por ejemplo, por venta). Sus reclamos abiertos y pagos En revisión pasan a Rechazado con el motivo «Villa desvinculada». |
| Estado de cuenta | Vista que tiene el residente de una villa: saldo pendiente y, por cada alícuota o cuota especial, su valor, su estado, su factura y el pago que la cubrió. |
| Estado de registro de la villa | Situación de la villa respecto a la aplicación: Sin registrar, Invitación pendiente o Registrada. No indica si la villa está al día con sus pagos. |
| Etapa | Sector de la ciudadela que agrupa manzanas. Es parte de la identificación de una villa. |
| Factura | Documento tributario que el contador emite fuera de la aplicación por cada alícuota o cuota especial y carga en PDF y, si es electrónica, en XML del SRI. Se carga esté pagada o no la alícuota. Cada alícuota tiene una sola factura vigente. |
| Familiar o inquilino | (Fase 2) Persona invitada por el propietario con permisos para pagar o crear reclamos. La administración debe aprobar su cuenta. |
| Hilo del reclamo | Conversación entre el residente y la administración dentro de un reclamo. |
| Invitación | Registro que hace el administrador de los datos del propietario de una villa (nombre, teléfono y correo) y que genera el código de invitación. Se puede reenviar mientras siga vigente. |
| Manzana | Agrupación de villas dentro de una etapa. Es parte de la identificación de una villa. |
| Motivo | Texto obligatorio que explica una decisión: poner un reclamo En espera, rechazar un reclamo o un pago, desvincular una villa o desactivar una cuenta. |
| Notificación | Aviso push, y en algunos casos por correo, de un cambio que afecta al usuario. Las de reclamos, pagos y facturas indican la villa. |
| OTP | Código de un solo uso que se envía por SMS o correo para verificar el teléfono o el correo, recuperar la contraseña o entrar al panel web. |
| Pago | Registro que hace el residente para una villa, con el comprobante y las alícuotas que cubre, completas y empezando por la más antigua. La administración lo aprueba o lo rechaza entero. Estados: En revisión, Aprobado, Rechazado. |
| Personal operativo | (Fase 2) Miembro de seguridad, limpieza o mantenimiento al que la administración delega reclamos. |
| Plazo de atención | Tiempo para atender un reclamo según su categoría. Se le muestra al residente antes de enviarlo. |
| Plazo de validación | Tiempo en el que la administración se compromete a revisar un pago. Se le muestra al residente. Por defecto, 48 horas. |
| Prioridad | Urgencia que la administración asigna a un reclamo: baja, media, alta o urgente. |
| Propietario | Dueño de una o más villas. Es quien recibe la invitación y se registra. En la fase 1 es el único tipo de residente. |
| Publicación | Comunicado oficial de la administración para todos los usuarios. Tiene categoría, fecha de publicación y vigencia, y puede tener imágenes, fijarse, recibir comentarios y pedir acuse de lectura. |
| Reacción | Respuesta rápida del residente a una publicación: «Me gusta» o «Útil». |
| Reclamo | Solicitud privada de un residente a la administración sobre un problema de la ciudadela. Tiene número único, categoría, prioridad y plazo de atención. Estados: Nuevo, Asignado, En progreso, En espera, Resuelto, Rechazado. |
| Recordatorio de pago | Aviso a las villas con alícuotas pendientes. El automático se envía antes del vencimiento (por defecto, 3 días antes). El manual lo envía el administrador a todas las villas, a un grupo o a una villa. |
| Residente | Usuario de la app móvil. En la fase 1 es el propietario. |
| Rol | Conjunto de permisos de un usuario: residente, administrador o contador. Determina qué pantallas y datos ve. |
| Sistema | Actor que ejecuta los procesos automáticos: generar alícuotas, marcar vencidas, enviar recordatorios y notificaciones, y registrar la bitácora. |
| Solicitud de datos personales | Pedido del residente de acceso, rectificación, eliminación u oposición sobre sus datos. Se envía por correo a la administración, que lo atiende fuera de la aplicación. |
| Vigencia | Fecha hasta la que una publicación se muestra a los residentes. Al cumplirse pasa al archivo de la administración. |
| Villa | Vivienda de la ciudadela, identificada por etapa, manzana y número. Tiene como máximo un propietario y es la unidad a la que se asignan alícuotas, pagos, facturas y reclamos. |
| Villa seleccionada | Villa con la que trabaja en la app un propietario que tiene varias. El estado de cuenta, los pagos, las facturas y los reclamos nuevos corresponden a ella. |
