# Historias de usuario — App Ciudadela Santa Cecilia

Versión 2, 26 de noviembre de 2026. Alineada con [RF.md](RF.md) (80 requerimientos de fase 1). Los términos siguen el [GLOSARIO.md](GLOSARIO.md).

## Formato

- **Tarjeta:** Como [rol], quiero [acción], para [beneficio] (Cohn, 2004).
- **Criterios de aceptación:** Dado / Cuando / Entonces, cada uno verificable como cumplido o no cumplido.
- **Prioridad:** MoSCoW (Debe, Debería, Podría).
- **Puntos:** escala Fibonacci (1, 2, 3, 5, 8, 13). Son el valor inicial y se ajustan en el Sprint Planning.
- **Sprint:** sprint sugerido de 2 semanas.
- **RF:** requerimientos de [RF.md](RF.md) que cubre la historia.
- **Pantallas:** pantallas del prototipo en Figma. «Pendiente en prototipo» indica que la pantalla aún no existe.

## Resumen de la fase 1

| Épica | Historias | Puntos |
|---|---|---|
| 1 · Acceso, villas y equipo | 11 | 48 |
| 2 · Publicaciones | 8 | 27 |
| 3 · Reclamos | 7 | 31 |
| 4 · Alícuotas y pagos | 10 | 40 |
| 5 · Notificaciones | 3 | 10 |
| 6 · Auditoría y privacidad | 3 | 13 |
| **Total** | **42** | **169** |

---

## Épica 1 · Acceso, villas y equipo

### HU-US-01 · Invitar al propietario de una villa

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 1 | RF-US-02, RF-US-15, RF-US-16 | W10, M17, M17b, M18 |

Como **administrador**, quiero invitar al propietario de una villa eligiendo manzana, villa y etapa, para que se registre en la app como su representante oficial.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Invitación enviada | Mz 1 · Villa 3 no tiene propietario | ingreso nombre, teléfono y correo y elijo «SMS y correo» | se genera un código único de la villa, válido 7 días y de un solo uso, y se envía al propietario |
| Villa con propietario | Mz 4 · Villa 12 ya tiene propietario | la selecciono | veo «Ya tiene propietario» y no puedo enviar la invitación |
| Entrega en físico | elijo «Lo entrego en físico» | envío la invitación | veo el código en pantalla y puedo imprimirlo |
| Reenvío | la invitación sigue vigente | toco «Reenviar» | se reenvía el mismo código y veo la confirmación |
| Propietario con otra villa | el propietario ya tiene cuenta con Mz 2 · Villa 5 | lo invito para Mz 4 · Villa 12 | se envía el código de la nueva villa, que él asociará a su cuenta |

### HU-US-02 · Registrarse con el código de invitación

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Propietario | Debe | 8 | 1 | RF-US-03, RF-US-04, RF-US-06 | R1 a R6, R6b |

Como **propietario**, quiero registrarme con el código de invitación que me entregó la administración, para entrar a la app vinculado a mi villa.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Código válido | tengo un código vigente | completo mis datos, verifico mi teléfono o correo con OTP y acepto los términos | mi cuenta queda activa de inmediato y veo «¡Tu cuenta está lista!» |
| Código inválido | el código está vencido, ya se usó o no existe | lo ingreso | veo un mensaje de error y no puedo continuar |
| Cédula inválida | ingreso una cédula mal formada o ya registrada en otra cuenta | intento crear la cuenta | veo un mensaje de error y no puedo continuar |
| Términos | no acepté la política de privacidad y los términos de uso | intento crear la cuenta | no puedo continuar; al aceptarlos se guardan la fecha y la versión |

### HU-US-03 · Iniciar sesión y recuperar la contraseña

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Usuario | Debe | 3 | 1 | RF-US-05 | R1, R1b, R1c |

Como **usuario**, quiero iniciar sesión con mi correo o teléfono y recuperar mi contraseña, para entrar sin depender de la administración.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Datos correctos | tengo una cuenta activa | ingreso correo o teléfono y contraseña | entro a la pantalla principal de mi rol: Noticias en la app o el panel web |
| Datos incorrectos | me equivoco de contraseña | intento entrar | veo «Correo o contraseña incorrectos» sin revelar cuál falló |
| Recuperar contraseña | olvidé mi contraseña | pido recuperarla | recibo un código OTP y defino una nueva |
| Cuenta desactivada | la administración desactivó mi cuenta | intento entrar | veo que mi cuenta está desactivada y el contacto de la administración |

### HU-US-07 · Mantener el listado de villas

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 1 | RF-US-01, RF-US-14 | W10, M7, P2 |

Como **administrador**, quiero cargar y consultar las villas de la ciudadela y su propietario, para saber qué villas están registradas en la app.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Importar CSV | tengo la plantilla con manzana, villa, etapa y propietario | subo el archivo | las villas nuevas se agregan, las existentes se actualizan y no se borra ningún registro |
| Villa duplicada | la combinación manzana + villa + etapa ya existe | intento crearla de nuevo | el sistema no la duplica |
| Estado de registro | hay villas sin invitar, con invitación vigente y con propietario | abro el listado | veo cada villa como «Sin registrar», «Invitación pendiente» o «Registrada» |
| Ver detalle | abro una villa | toco «Ver» | veo su estado de registro, su alícuota y su propietario |

### HU-US-13 · Desvincular una villa de su propietario

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 2 | RF-US-17 | Pendiente en prototipo |

Como **administrador**, quiero desvincular una villa de su propietario registrando el motivo, para invitar al nuevo propietario cuando la villa se vende.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Villa vendida | Mz 4 · Villa 12 fue vendida | la desvinculo con el motivo «Venta de la villa» | la villa queda «Sin registrar», disponible para invitar a otro propietario, y el motivo queda en la bitácora |
| Reclamos y pagos abiertos | la villa tiene un reclamo En progreso y un pago En revisión | la desvinculo | ambos pasan a «Rechazado» con el motivo «Villa desvinculada» y las alícuotas del pago vuelven a «Pendiente» o, si ya vencieron, a «Vencida» |
| Propietario con otras villas | el propietario también tiene Mz 2 · Villa 5 | desvinculo Mz 4 · Villa 12 | sigue usando la app solo con Mz 2 · Villa 5 |
| Última villa | es la única villa del propietario | la desvinculo | su cuenta se desactiva |

### HU-US-14 · Desactivar la cuenta de un propietario

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 2 | RF-US-21 | Pendiente en prototipo |

Como **administrador**, quiero desactivar la cuenta de un propietario registrando el motivo, para impedir su acceso cuando ya no corresponde.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Desactivar | el propietario tiene dos villas | desactivo su cuenta con un motivo | no puede ingresar y sus dos villas se desvinculan con el motivo «Cuenta desactivada» |
| Efectos | una de sus villas tiene un reclamo abierto | desactivo la cuenta | el reclamo pasa a «Rechazado» con el motivo «Cuenta desactivada» |

### HU-US-15 · Asociar otra villa y elegir con cuál trabajo

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Propietario | Debe | 5 | 3 | RF-US-19, RF-US-20 | Pendiente en prototipo |

Como **propietario con varias villas**, quiero asociarlas a mi misma cuenta y elegir con cuál trabajo, para gestionarlas sin tener varias cuentas.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Asociar villa | ya tengo cuenta con Mz 2 · Villa 5 y recibí el código de Mz 4 · Villa 12 | ingreso el código desde mi perfil | Mz 4 · Villa 12 se agrega a mi cuenta sin crear una cuenta nueva |
| Código inválido | el código está vencido o ya se usó | lo ingreso | veo un mensaje de error y no se asocia ninguna villa |
| Elegir villa | tengo dos villas | elijo Mz 4 · Villa 12 | el estado de cuenta, los pagos, las facturas y los reclamos nuevos corresponden a esa villa |
| Una sola villa | tengo una sola villa | uso la app | no veo el selector de villa |

### HU-US-09 · Editar mi perfil

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Usuario | Debe | 3 | 2 | RF-US-10 | 04, 04b, 04c |

Como **usuario**, quiero actualizar mi foto, teléfono, correo y contacto de emergencia, para que la administración pueda ubicarme.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Guardar cambios | edito mi teléfono | toco «Guardar» | veo mis datos actualizados |
| Cambiar foto | elijo una imagen de la galería o la cámara | la confirmo | mi foto se actualiza en el perfil |
| Villas y rol | quiero cambiar mis villas o mi rol | entro al perfil | los veo sin opción de editar y con el aviso de que los gestiona la administración |

### HU-US-10 · Acceso según el rol

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administración | Debe | 5 | 1 | RF-US-11 | Todas |

Como **administración**, quiero que el sistema muestre a cada persona solo las pantallas y datos de su rol, para proteger la información de los residentes.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Residente | inicio sesión como residente | navego la app | no veo el panel web ni datos de villas que no son mías |
| Contador | inicio sesión en el panel como contador | abro el menú | solo veo «Alícuotas sin factura» y las facturas cargadas |
| Acceso directo | intento abrir una pantalla o un dato que no corresponde a mi rol | uso un enlace directo | el sistema me lo impide |

### HU-US-11 · Configurar la ciudadela

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 2 | RF-US-12 | W11, W11b, W11d |

Como **administrador**, quiero definir el nombre, el logo, el contacto y el horario de atención de la ciudadela, para que los residentes sepan cómo comunicarse.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Guardar | cambio el horario de atención | toco «Guardar cambios» | veo «Cambios guardados» y los residentes ven el nuevo horario |
| Registro | guardo un cambio | consulto la bitácora | aparece quién lo cambió y cuándo |

### HU-US-12 · Invitar al contador y gestionar los roles

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 2 | RF-US-07, RF-US-18 | W12, M12, M14 |

Como **administrador**, quiero invitar al contador y asignar o revocar los roles de administrador y contador, para que cada persona tenga el acceso que le corresponde.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Invitar | necesito registrar al contador | ingreso nombre, teléfono y correo | recibe por correo un enlace para crear su contraseña y aparece como invitación pendiente |
| Revocar | el contador deja de trabajar con la ciudadela | revoco su rol | ya no puede entrar al panel desde su siguiente acceso |
| Sin acceso a pagos | el contador inicia sesión | intenta aprobar o rechazar un pago | el sistema no se lo permite, porque la validación de pagos es del administrador |

---

## Épica 2 · Publicaciones

### HU-FN-01 · Ver las publicaciones de la ciudadela

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 3 | 2 | RF-FN-11, RF-FN-03, RF-FN-05 | 01, 01b, 06, 06b |

Como **residente**, quiero ver las publicaciones ordenadas por fecha y filtrarlas por categoría, para enterarme de lo que pasa en la ciudadela.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Orden | hay publicaciones fijadas y normales | abro Noticias | veo primero las fijadas y luego el resto, de la más nueva a la más antigua |
| Filtro | elijo la categoría «Corte de servicio» | aplico el filtro | solo veo publicaciones de esa categoría |
| Fotos | una publicación tiene varias fotos | la abro | veo las fotos en carrusel con el texto debajo |
| Para todos | la administración publica un aviso | cualquier residente abre Noticias, sin importar su etapa o manzana | ve la publicación |
| Vigencia cumplida | la vigencia de una publicación terminó | abro Noticias | ya no la veo |

### HU-FN-02 · Reaccionar a una publicación

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 2 | 5 | RF-FN-12 | 01, 06 |

Como **residente**, quiero reaccionar con «Me gusta» o «Útil», para mostrar mi opinión sin escribir un comentario.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Reaccionar | veo una publicación | toco «Me gusta» | el contador sube en 1 y el botón queda marcado |
| Cambiar | ya reaccioné con «Me gusta» | toco «Útil» | mi reacción cambia y solo cuento una vez |
| Quitar | ya reaccioné | toco de nuevo la misma reacción | mi reacción se quita |

### HU-FN-03 · Comentar y reportar comentarios

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 3 | 5 | RF-FN-13, RF-FN-14 | 06 |

Como **residente**, quiero comentar las publicaciones y reportar comentarios inapropiados, para participar en una conversación respetuosa.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Comentar | la publicación tiene comentarios activados | escribo y envío un comentario | aparece con mi nombre y la hora |
| Comentarios desactivados | la administración desactivó los comentarios | abro la publicación | no veo el campo para comentar |
| Reportar | un comentario es ofensivo | lo reporto con un motivo | la administración recibe el reporte |

### HU-FN-04 · Confirmar «Enterado»

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 2 | 4 | RF-FN-10 | 01, 06 |

Como **residente**, quiero confirmar que leí un aviso importante, para que la administración sepa que estoy informado.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Confirmar | la publicación pide «Enterado» | toco «Enterado» | queda registrada mi confirmación con fecha y hora, y el botón cambia a «Confirmado» |
| Sin pedido | la publicación no pide confirmación | la abro | no veo el botón «Enterado» |
| Distinto de reacción | ya confirmé | reacciono con «Me gusta» | la confirmación y la reacción se guardan por separado |

### HU-FN-05 · Publicar un comunicado con vista previa

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 8 | 2 | RF-FN-01, RF-FN-02, RF-FN-04, RF-FN-06, RF-FN-09, RF-FN-10 | W7, M2, M2b |

Como **administrador**, quiero redactar una publicación con texto y fotos opcionales y revisarla antes de publicarla, para comunicar sin errores.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Vista previa | completé categoría, título y texto | toco «Continuar» | veo la publicación tal como la verán los residentes y puedo volver a editar |
| Publicar | estoy en la vista previa | toco «Publicar» | se publica para todos los usuarios y los residentes reciben la notificación |
| Fotos opcionales | no agrego fotos | publico | la publicación se muestra solo con texto |
| Programar | elijo una fecha y hora futuras | confirmo | queda «Programada» y se publica sola a esa hora |
| Opciones | activo «Fijar» y «Pedir Enterado» y desactivo los comentarios | publico | la publicación respeta esas opciones |
| Seguimiento de «Enterado» | pedí «Enterado» en una publicación | la abro en el panel | veo quién confirmó y quién no |

### HU-FN-07 · Moderar comentarios

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 4 | RF-FN-15 | W7, P4 |

Como **administrador**, quiero ocultar comentarios reportados o inapropiados, para mantener la conversación respetuosa.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Ocultar | un comentario fue reportado | lo oculto | deja de verse para los residentes |
| Registro | oculto un comentario | consulto la bitácora | veo quién lo ocultó, cuándo y el texto original |

### HU-FN-09 · Editar o retirar una publicación

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 4 | RF-FN-17, RF-FN-05 | W7, P4 |

Como **administrador**, quiero corregir o retirar una publicación ya enviada y definir su vigencia, para no dejar información equivocada ni desactualizada.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Editar | cambio el texto de una publicación | guardo | los residentes ven la versión nueva con la marca «Editada» y la original queda en la bitácora |
| Retirar | retiro una publicación | confirmo | deja de verse en Noticias y la original queda en la bitácora |
| Vigencia | la publicación tenía fecha de vigencia | llega esa fecha | los residentes dejan de verla y pasa al archivo de la administración |

### HU-FN-10 · Responder comentarios

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 5 | RF-FN-18, RF-NT-10 | W7, P4 |

Como **administrador**, quiero responder los comentarios de los residentes en una publicación, para aclarar dudas en el mismo lugar donde se publicó el aviso.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Responder | un residente preguntó «¿El corte incluye la Etapa 2?» | escribo la respuesta y la envío | aparece debajo del comentario, identificada como «Administración», y el residente recibe una notificación |
| Comentarios desactivados | desactivé los comentarios de la publicación | abro la publicación | ya no puedo agregar respuestas nuevas, pero las anteriores siguen visibles |

---

## Épica 3 · Reclamos

### HU-TK-01 · Crear un reclamo privado

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 8 | 2 | RF-TK-01 a RF-TK-05 | 06, 07, 08, 09 (flujo de reclamo) |

Como **residente**, quiero crear un reclamo con categoría, descripción, ubicación y fotos, para que la administración lo atienda.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Reclamo enviado | elegí la categoría «Convivencia» y escribí asunto y descripción | envío el reclamo | recibe un número único y un plazo de atención según su categoría, y queda «Nuevo» |
| Villa | tengo seleccionada Mz 4 · Villa 12 | creo un reclamo | el reclamo queda asociado a Mz 4 · Villa 12 |
| Fotos | adjunté 3 fotos | intento subir una cuarta | el sistema solo permite hasta 3 |
| Horario y plazo | elegí «Alumbrado», con plazo de 48 h | llego a la pantalla de revisión | veo «Te responderemos en 48 h» y el horario de atención de la ciudadela |
| Privacidad | estoy en la pantalla de revisión | veo el resumen | aparece el aviso de que solo lo verá la administración |
| Independiente | otro residente reportó algo parecido | envío el mío | se gestiona como un reclamo aparte y no veo el del otro residente |

### HU-TK-02 · Seguir mis reclamos y conversar

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 5 | 4 | RF-TK-18, RF-TK-13, RF-NT-09 | 02, 02b, 10 |

Como **residente**, quiero ver el estado de mis reclamos y escribir a la administración, para saber cómo avanza sin llamar a la oficina.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Línea de tiempo | tengo un reclamo «En progreso» | lo abro | veo cada cambio de estado con su fecha |
| Conversación | la administración me pidió un dato | respondo en el hilo | la administración recibe mi mensaje y una notificación |
| Respuesta de la administración | la administración escribe en el hilo | se envía | recibo una notificación |
| Sin reclamos | nunca creé uno | entro a Reclamos | veo un mensaje vacío con el botón para crear el primero |

### HU-TK-03 · Calificar la solución

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 2 | 4 | RF-TK-15 | 11 |

Como **residente**, quiero calificar la solución de mi reclamo, para que la administración sepa cómo fue la atención.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Calificar | mi reclamo está «Resuelto» | lo califico de 1 a 5 | se guarda mi calificación |
| Sin calificar | no califico | pasa el tiempo | el reclamo sigue «Resuelto» y puedo calificarlo cuando quiera |
| Sin reapertura | el problema sigue | abro el reclamo resuelto | no veo la opción de reabrirlo; para el mismo problema creo un reclamo nuevo |

### HU-TK-04 · Revisar la bandeja de reclamos

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 3 | RF-TK-07, RF-TK-08 | W6 |

Como **administrador**, quiero ver todos los reclamos con filtros y fijar su prioridad, para atender primero lo más urgente.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Filtrar | hay 12 reclamos abiertos | filtro por «Plazo vencido» | solo veo los que pasaron su plazo de atención |
| Prioridad | abro un reclamo | cambio su prioridad a «Urgente» | la bandeja lo muestra con esa prioridad |
| Plazo visible | reviso la bandeja | miro la columna Plazo | veo «Quedan 20 h», «Vencido · 4 h», «En pausa» o «Cumplido» |

### HU-TK-05 · Tomar o rechazar un reclamo

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 3 | RF-TK-06, RF-TK-14 | W6, P1, M21 |

Como **administrador**, quiero que un reclamo quede asignado cuando lo abro y poder rechazarlo con motivo, para que el residente sepa que su reclamo fue recibido.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Al abrirlo | hay un reclamo «Nuevo» en la bandeja | lo abro por primera vez | pasa a «Asignado» y el residente ve el cambio en su línea de tiempo |
| Ya abierto | el reclamo ya está «Asignado» | otro administrador lo abre | su estado no cambia |
| Rechazar | el reclamo no corresponde a la administración | lo rechazo con un motivo | pasa a «Rechazado» y el residente recibe el motivo en la notificación |

### HU-TK-06 · Atender un reclamo

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 3 | RF-TK-09, RF-TK-12 | W6, P1 |

Como **administrador**, quiero actualizar el estado de un reclamo y registrar su solución, para informar el avance al residente sin llamadas ni mensajes.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| En progreso | el reclamo está «Asignado» | lo marco «En progreso» | el residente ve el cambio en su línea de tiempo y recibe una notificación |
| En espera | falta material | marco «En espera» con un motivo | el plazo de atención se pausa y el residente ve el motivo |
| Resolver | terminé el trabajo | marco «Resuelto» | el sistema me pide una foto de evidencia y una respuesta para el residente antes de guardar |
| Estado final | el reclamo está «Resuelto» | intento cambiar su estado | no puedo, porque Resuelto es final |

### HU-TK-07 · Configurar categorías y plazos

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 2 | RF-TK-19 | W9, M6, M6b |

Como **administrador**, quiero definir las categorías de reclamo con su plazo de atención, para que cada reclamo tenga un plazo claro.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Nueva categoría | creo «Seguridad · cámaras y garita» con plazo de 48 h | la guardo | aparece como opción al crear un reclamo |
| Cambiar plazo | cambio el plazo de «Alumbrado» a 24 h | guardo | aplica solo a los reclamos nuevos |
| Desactivar | desactivé una categoría | un residente crea un reclamo | ya no la ve |

---

## Épica 4 · Alícuotas y pagos

### HU-AL-01 · Ver mi estado de cuenta

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 5 | 3 | RF-AL-04, RF-AL-05 | 03, 03b, 03c, 08, 08b |

Como **residente**, quiero ver cuánto debo y, por cada mes, su estado, su factura y el pago que lo cubrió, para saber qué meses he pagado y si estoy al día.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Al día | pagué octubre y lo aprobaron | abro Alícuotas | veo «Estás al día», saldo $0,00 y el próximo cargo con su fecha |
| Estado por mes | tengo octubre pagado y noviembre pendiente | abro Alícuotas | veo cada mes con su valor y su estado: octubre «Pagada» con la fecha de aprobación y noviembre «Pendiente» |
| En revisión | registré el pago de noviembre | abro Alícuotas | veo noviembre «En revisión» |
| Ver pago | octubre está pagado | toco «Ver pago» en octubre | veo el comprobante, la fecha de aprobación y los meses que cubrió ese pago |
| Varias villas | tengo dos villas | cambio la villa seleccionada | veo el estado de cuenta de esa villa |
| Datos para pagar | quiero transferir | abro los datos de pago | veo las cuentas bancarias de la ciudadela |

### HU-AL-02 · Registrar un pago con comprobante

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 5 | 3 | RF-AL-06, RF-AL-23, RF-AL-24 | 03, 09, 09b, 09c |

Como **residente**, quiero registrar el pago de uno o varios meses subiendo la foto del comprobante, para que la administración lo valide sin ir a la oficina.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Pago registrado | tengo alícuotas pendientes en Mz 4 · Villa 12 | elijo transferencia o depósito, marco las alícuotas, subo la foto y toco «Enviar» | el pago queda «En revisión», sus alícuotas pasan a «En revisión» y veo el resumen con el plazo de validación |
| Varios meses | debo septiembre, octubre y noviembre ($85,00 cada uno) | marco los tres | veo el total de $255,00 y registro un solo pago con un solo comprobante |
| Más antiguo primero | debo septiembre y octubre | intento marcar solo octubre | el sistema me pide incluir primero septiembre |
| Mes en revisión | el pago de noviembre está en revisión | registro un nuevo pago | no puedo volver a marcar noviembre |
| Varias villas, un comprobante | pagué Mz 2 · Villa 5 y Mz 4 · Villa 12 con una sola transferencia | registro un pago en cada villa con el mismo comprobante | se registran dos pagos, uno por villa, sin alerta de comprobante repetido |
| Sin factura aún | el contador no ha cargado la factura de noviembre | registro el pago de noviembre | el pago se registra igual |
| Sin comprobante | no subí la imagen | intento enviar | el botón queda desactivado y veo «Sube la foto del comprobante» |
| Sin alícuotas | no marqué ninguna alícuota | intento continuar | no puedo avanzar hasta marcar al menos una |

### HU-AL-03 · Validar los pagos reportados

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 3 | RF-AL-08, RF-AL-07, RF-AL-25 | W2, M3 |

Como **administrador**, quiero aprobar o rechazar cada pago con su comprobante a la vista, para mantener la cartera al día.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Aprobar | el monto del comprobante coincide | toco «Aprobar pago» | el pago queda aprobado, sus alícuotas quedan «Pagada» y el residente recibe la notificación |
| Rechazar | el comprobante muestra otro monto | rechazo con un motivo | el residente recibe el motivo y las alícuotas vuelven a «Pendiente» |
| Monto incompleto | el comprobante cubre $60,00 de $85,00 | rechazo con el motivo «Monto incompleto» | el residente recibe el motivo, porque no se aceptan pagos parciales |
| Rechazo tras el vencimiento | la alícuota venció mientras el pago estaba en revisión | rechazo el pago | la alícuota pasa a «Vencida» |
| Comprobante repetido | la imagen ya se usó en un pago de otro propietario | abro el pago | veo la alerta «Comprobante repetido» antes de decidir |

### HU-AL-04 · Cargar las facturas del mes

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Contador | Debe | 5 | 4 | RF-AL-09, RF-AL-27, RF-AL-28 | W2b, W2c, W2d, W2e, W2f |

Como **contador**, quiero cargar la factura que emití cada mes para cada villa, asociada a su alícuota, para que el residente la descargue en la app, haya pagado o no.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Sin factura | se generaron las alícuotas de noviembre | abro «Alícuotas sin factura» | veo cuántas facturas faltan y de qué villas, por ejemplo «237 de 240 cargadas» |
| Con XML | abrí la alícuota de noviembre de Mz 4 · Villa 12 | subo el PDF y el XML del SRI | el número y la fecha de emisión se completan solos desde el XML |
| Sin XML | solo tengo el PDF | lo subo | escribo el número y la fecha a mano |
| Sin pago | la alícuota de noviembre aún está «Pendiente» | cargo su factura | la factura queda disponible para el residente y la alícuota sigue «Pendiente» |
| Cuota especial | Mz 2 · Villa 5 tiene una cuota especial | abro esa cuota | cargo su factura igual que una alícuota |
| Reemplazar | cargué una factura con error | toco «Reemplazar» y subo la correcta | queda una sola factura vigente y el residente recibe «Tu factura fue actualizada» |
| Sin PDF | no subí el PDF | intento guardar | el botón queda desactivado |

### HU-AL-05 · Descargar mis facturas

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 3 | 4 | RF-AL-10 | 03, 03c, 07, 10, 10b, 10c |

Como **residente**, quiero descargar la factura de cada mes, para tener mi documento tributario.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Aún no disponible | el contador no ha cargado la factura de noviembre | abro noviembre en Alícuotas | veo «Factura aún no disponible» |
| Disponible | el contador cargó la factura de noviembre y aún no pago | abro noviembre | veo la vista previa y puedo descargar el PDF y el XML o compartirlos |
| Mes pagado | noviembre ya está «Pagada» | abro noviembre | la factura sigue disponible |
| Actualizada | el contador reemplazó mi factura | abro noviembre | veo la factura nueva |

### HU-AL-06 · Generar el cargo mensual

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Sistema | Debe | 3 | 3 | RF-AL-02, RF-AL-22 | 03, W8 |

Como **administración**, quiero que el sistema genere el cargo de alícuota de cada villa cada mes, para no crearlos uno por uno.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Cargo mensual | hay 240 villas, la alícuota es $85,00 y la configuración es la de por defecto | llega el día 1 | se crea un cargo «Pendiente» por villa con vencimiento el día 15 |
| Sin duplicados | el cargo de un mes ya existe para una villa | se ejecuta de nuevo el proceso | no se crea otro cargo |
| Vencida | pasa el día 15 sin pago | se revisan los cargos | la alícuota pasa a «Vencida», sin recargo por mora |
| En revisión no vence | subí el comprobante el día 14 y aún no lo validan | pasa el día 15 | la alícuota sigue «En revisión» |

### HU-AL-07 · Configurar la alícuota, los plazos y los datos para pagar

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 5 | 1 | RF-AL-01, RF-AL-05, RF-AL-21, RF-AL-26 | W11 |

Como **administrador**, quiero definir el valor de la alícuota, sus plazos y las cuentas bancarias, para que los residentes sepan cuánto, cuándo y dónde pagar.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Cambiar valor | la alícuota es $85,00 | la cambio y guardo | aplica desde el próximo cargo mensual |
| Valor por villa | Mz 1 · Villa 1 tiene un valor distinto | lo configuro para esa villa | sus próximos cargos usan ese valor |
| Plazos | cambio el día de generación, el día de vencimiento o el plazo de validación | guardo | aplican a los próximos cargos y pagos; sin cambios, se usan el día 1, el día 15 y 48 horas |
| Cuentas | agrego una cuenta bancaria | guardo | los residentes la ven en los datos para pagar |
| Comprobantes | reviso los tipos aceptados | abro la configuración | solo existen transferencia y depósito |

### HU-AL-08 · Registrar cuotas especiales

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 5 | RF-AL-03, RF-NT-11 | W8, M19, M20 |

Como **administrador**, quiero registrar una cuota especial solo para las villas que elija, para cobrar gastos aprobados fuera de la alícuota.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Villas elegidas | registro una cuota especial de $40,00 con su concepto para Mz 2 · Villa 5 y Mz 6 · Villa 3 | guardo | se crea un cargo solo para esas dos villas y aparece en su estado de cuenta con el concepto |
| Aviso | registré la cuota especial | guardo | solo los residentes de esas villas reciben la notificación; las demás no ven el cargo |

### HU-AL-09 · Enviar recordatorios de pago

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 5 | RF-AL-11, RF-AL-29 | W8, M5 |

Como **administrador**, quiero que se envíen recordatorios antes del vencimiento y avisos a quienes tienen alícuotas vencidas, para reducir la morosidad.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Automático | faltan 3 días para el vencimiento (por defecto) | llega esa fecha | cada villa con alícuotas pendientes recibe un recordatorio; las que están en revisión o pagadas no |
| Aviso de mora | una villa tiene alícuotas vencidas | se ejecuta el proceso | recibe un aviso de mora |
| Manual a un grupo | hay 53 villas pendientes | elijo los destinatarios, edito el mensaje y envío | solo esas villas reciben el recordatorio |
| Una villa | abro el detalle de Mz 3 · Villa 9 | toco «Notificar al residente» | se envía el mensaje con los meses pendientes |

### HU-AL-10 · Consultar y exportar la cartera

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 5 | RF-AL-12 | W8, M4 |

Como **administrador**, quiero ver qué villas están al día o con meses pendientes y exportar el reporte, para cuadrar los pagos con el contador.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Filtrar | abro la cartera | filtro por «2 meses» | solo veo villas con 2 meses pendientes |
| Exportar | elijo Excel o PDF y el rango de fechas | toco «Descargar» | obtengo el reporte de cartera e ingresos con los filtros aplicados |

---

## Épica 5 · Notificaciones

### HU-NT-01 · Recibir avisos de lo que me afecta

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 5 | 4 | RF-NT-01, RF-NT-07 | 07, Noticias |

Como **residente**, quiero recibir notificaciones cuando cambia mi reclamo, se valida mi pago, está lista mi factura o hay una publicación nueva, para no revisar la app a cada rato.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Reclamo | tengo un reclamo abierto | cambia de estado | recibo una notificación push con el nuevo estado |
| Pago | registré un pago | la administración lo aprueba o lo rechaza | recibo el resultado y, si lo rechaza, el motivo |
| Factura | el contador cargó mi factura | queda disponible | recibo un push y un correo con el PDF adjunto |
| Publicación nueva | la administración publica un aviso | se publica | todos los usuarios reciben la notificación |
| Convocatoria | la administración publica una convocatoria | se publica | además del push, recibo un correo |
| Varias villas | tengo dos villas | se aprueba el pago de Mz 4 · Villa 12 | la notificación indica la villa |

### HU-NT-02 · Avisar a la administración

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 2 | 3 | RF-NT-03, RF-NT-09 | W6, P3 |

Como **administrador**, quiero enterarme al instante de los reclamos nuevos y de los mensajes de los residentes, para responder a tiempo.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Reclamo nuevo | un residente crea un reclamo | se envía | la administración recibe el aviso en el panel |
| Mensaje en el hilo | un residente escribe en el hilo de su reclamo | se envía | la administración recibe el aviso |

### HU-NT-03 · Revisar mi centro de notificaciones

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Usuario | Debe | 3 | 4 | RF-NT-04 | 07, P3 (web) |

Como **usuario**, quiero ver el historial de mis notificaciones y abrir lo que señalan, para no perder ningún aviso.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Abrir | tengo una notificación de pago aprobado | la toco | se marca como leída y se abre mi estado de cuenta |
| Filtrar | tengo varias notificaciones | elijo «Reclamos» o «No leídas» | solo veo las de ese filtro |
| Marcar todas | tengo 4 sin leer | toco «Marcar todas como leídas» | el contador vuelve a cero |

---

## Épica 6 · Auditoría y privacidad

### HU-AU-01 · Registrar las acciones en la bitácora

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Sistema | Debe | 5 | 1 | RF-AU-01 | W5 |

Como **administración**, quiero que el sistema registre cada acción con valor administrativo, para demostrar quién hizo qué y cuándo.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Registro | el administrador aprueba un pago | se guarda la aprobación | la bitácora guarda usuario, fecha, módulo, valor anterior y valor nuevo |
| Solo escritura | existe un registro en la bitácora | alguien intenta editarlo o borrarlo | el sistema no lo permite |

### HU-AU-02 · Consultar la bitácora

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Administrador | Debe | 3 | 4 | RF-AU-02 | W5, M4 |

Como **administrador**, quiero buscar en la bitácora por usuario, módulo y fechas, para aclarar un reclamo o una duda de un residente.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Filtrar | necesito ver los pagos del 1 al 12 de octubre | filtro por módulo «Pagos» y esas fechas | solo veo esos registros |
| Por usuario | quiero ver lo que hizo un administrador | filtro por su usuario | solo veo sus acciones |

### HU-AU-04 · Ejercer mis derechos sobre mis datos

| Rol | Prioridad | Puntos | Sprint | RF | Pantallas |
|---|---|---|---|---|---|
| Residente | Debe | 5 | 5 | RF-AU-03, RF-AU-04 | 04, 04e, 04f, 04g, 04h |

Como **residente**, quiero pedir el acceso, la rectificación, la eliminación o la oposición sobre mis datos y descargar una copia, para controlar mi información personal.

| Escenario | Dado | Cuando | Entonces |
|---|---|---|---|
| Solicitud | quiero corregir mi cédula | envío la solicitud de rectificación | se envía por correo a la administración, que la atiende fuera de la app, y veo la confirmación del envío |
| Copia | pido una copia de mis datos | la descargo | obtengo un archivo con mis datos personales |

---

## Fase 2

Historias de la fase 2, sin sprint asignado. Se detallarán cuando se planifique esa fase.

| ID | Historia | Rol | Prioridad | Puntos | RF | Pantallas |
|---|---|---|---|---|---|---|
| HU-US-04 | Invitar a un familiar o inquilino a mi villa, para que use la app sin compartir mi cuenta. | Propietario | Debería | 5 | RF-US-08 | 18, 18d, 18e, 18f |
| HU-US-05 | Decidir quién de mi villa puede pagar alícuotas y crear reclamos, para controlar lo que hace cada persona. | Propietario | Debería | 3 | RF-US-08 | 18, 18b, 18c |
| HU-US-06 | Aprobar o rechazar a los familiares e inquilinos que invita un propietario, para confirmar que pertenecen a la villa. | Administrador | Debe | 3 | RF-US-13 | W10, M9, A14 |
| HU-US-08 | Registrar al personal operativo con su área y turno, para que cada persona vea solo lo que le corresponde. | Administrador | Debe | 5 | RF-US-09 | W12, M12, M14, A16 a A16d |
| HU-FN-06 | Publicar un aviso emergente eligiendo su criticidad, para avisar rápido de un corte o un riesgo. | Administrador | Debe | 5 | RF-FN-07, RF-FN-08 | A11, M1, W1, W7 |
| HU-FN-08 | Ver el alcance, las lecturas, las reacciones y los comentarios de una publicación, para medir su efecto. | Administrador | Debería | 3 | RF-FN-16 | A1b, A15, W7 |
| HU-TK-08 | Recibir aviso de los reclamos cuyo plazo venció, para que ninguno quede olvidado. | Sistema | Debería | 3 | RF-TK-17, RF-NT-08 | W1, W6 |
| HU-TK-09 | Convertir un reclamo en publicación sin exponer a quien lo reportó, para avisar a todos de un problema general. | Administrador | Debería | 3 | RF-TK-20 | A5, A2 |
| HU-TK-10 | Ver tiempos de respuesta, resolución y calificación por categoría, para mejorar el servicio. | Administrador | Debería | 3 | RF-TK-21 | W6, W9 |
| HU-NT-04 | Activar o desactivar notificaciones por tipo y definir horas de silencio, para que la app no me moleste de noche. | Usuario | Debe | 3 | RF-NT-05, RF-NT-06 | 04d, W11d |
| HU-AU-03 | Ver los indicadores principales en un panel, para saber cómo está la ciudadela de un vistazo. | Administrador | Debe | 5 | RF-AU-05 | W1, A0 |
| HU-AU-05 | Conocer cuántas villas y usuarios usan la app, para evaluar el piloto. | Administrador | Debería | 2 | RF-AU-06 | W1, W10 |

Requerimientos de fase 2 que aún no tienen historia de usuario: RF-TK-10, RF-TK-11, RF-TK-22, RF-TK-23, RF-TK-24, RF-NT-02, RF-AL-13, RF-AL-15, RF-AL-16, RF-AL-17, RF-AL-18, RF-AL-19 y RF-AL-20.
