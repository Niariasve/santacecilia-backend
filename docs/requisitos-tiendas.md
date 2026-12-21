# Requisitos del backend para publicar en las tiendas

Tareas del backend que faltan para enviar la app a Google Play y a la App Store sin rechazo. Salen de la revisión de la app contra las pautas vigentes de Apple y Google (19 de diciembre de 2026). Lo que corresponde a la app Flutter va en su propio repositorio.

Los revisores solo prueban la app móvil con una cuenta de demostración; no entran al panel. Por eso el panel puede seguir incompleto, pero todo lo que la app usa debe funcionar en producción durante la revisión (Apple 2.1: «turn on your back-end service»).

Las marcadas **Bloqueante** impiden el envío. Las demás reducen el riesgo de rechazo.

## 1. Eliminar la cuenta

- [ ] **Bloqueante.** Fusionar el PR 1 (`DELETE /api/v1/me`), desplegarlo y probarlo en producción con una cuenta de prueba. La app ya llama a esa ruta desde Perfil › Privacidad y mis datos › Eliminar mi cuenta. Apple (5.1.1(v)) y Google exigen eliminar la cuenta desde la app.
- [ ] **Bloqueante para Google.** Agregar un comando de artisan para que la administración elimine una cuenta que lo pida por correo, con el mismo efecto que `DELETE /api/v1/me` (desvincular con «Cuenta eliminada», revocar tokens y anonimizar), sin pedir la contraseña del residente y con registro en la bitácora. Google exige además un enlace web para pedir la eliminación sin la app; la política lo promete por correo, y hoy la administración no tiene cómo cumplirlo.

## 2. Archivos, correo y procesos en Railway

- [ ] **Bloqueante.** Fusionar el PR 3 (Supabase Storage), crear el bucket privado y poner `PRIVATE_FILES_DRIVER=s3` en Railway. Railway borra el disco en cada despliegue: sin esto, las fotos, comprobantes y facturas de la cuenta de demostración desaparecen y el revisor ve enlaces rotos.
- [ ] **Bloqueante.** Fusionar el PR 2 (correo por la API de Brevo), resolviendo el choque con el PR 3 en `composer.json`, `composer.lock` y `phpunit.xml`. Configurar `BREVO_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` y después `MAIL_MAILER=brevo`. Probar un envío real. Sin esto no llegan los códigos de registro ni la recuperación de contraseña.
- [ ] **Bloqueante.** Crear en Railway un servicio que ejecute `php artisan queue:work`. La recuperación de contraseña, la factura y la convocatoria salen por cola.
- [ ] **Bloqueante.** Crear en Railway un servicio que ejecute `php artisan schedule:work` (o un cron con `schedule:run` cada minuto). Sin él no corre `alicuotas:generar` y la cuenta de demostración no tiene alícuotas ni recordatorios.
- [ ] Confirmar que `RESIDENT_TERMS_URL`, `RESIDENT_TERMS_VERSION`, `RESIDENT_PRIVACY_URL` y `RESIDENT_PRIVACY_VERSION` están en Railway con las URL públicas definitivas. Si falta alguna, el registro responde `503`.

## 3. Contenido generado por usuarios (Apple 1.2)

Apple exige, para apps donde los usuarios publican contenido que ven otros: filtrar contenido ofensivo, reportarlo con respuesta oportuna, bloquear usuarios abusivos y publicar un contacto. Los comentarios en publicaciones entran en esa regla. Reportar ya funciona (`POST /api/v1/comentarios/{id}/reportes`).

- [ ] **Bloqueante.** Fusionar el PR 4 (pantalla `/panel/comentarios` para ver reportes y ocultar comentarios).
- [ ] **Bloqueante.** Desactivar la cuenta de un residente desde el panel. `GestionVinculos::desactivarCuenta` ya existe pero no tiene ruta ni pantalla. Es la forma de «bloquear a un usuario abusivo del servicio».
- [ ] **Recomendado, Apple suele pedirlo.** Que un residente pueda bloquear a otro: deja de ver sus comentarios. Requiere una tabla nueva (por ejemplo `bloqueos_residente` con `user_id` y `bloqueado_id`), una ruta como `POST /api/v1/comentarios/{id}/bloquear-autor` (la API no expone el id del autor) y excluir esos comentarios en `VistaPublicacion`. Es un cambio de esquema y de contrato: acordarlo antes, versionarlo en `docs/openapi.yaml` y avisar para hacer la parte de la app.
- [ ] Filtro básico de palabras ofensivas al comentar en `ResidentPublicacionController::comment`, que rechace el comentario con un mensaje claro. La lista de palabras va en configuración.
- [ ] Avisar a la administración (correo o notificación del panel) cuando llega un reporte, para poder responder el mismo día. Durante la revisión de Apple alguien debe mirar los reportes a diario.

## 4. SMS

- [ ] Sin proveedor de SMS, `POST /api/v1/me/contact-changes` con `channel=sms` responde `503`. La app va a bloquear el cambio de celular hasta que exista un proveedor. Cuando se contrate, avisar para reactivarlo en la app con `--dart-define=SMS_DISPONIBLE=true`.

## 5. Datos para la cuenta de demostración

No hay API de administración: estos datos se crean con `php artisan tinker` en Railway, llamando a los servicios para que quede la bitácora. No insertar filas por SQL.

- [ ] Villa de demostración e invitación desde el panel; registrar dos cuentas desde la app (la segunda sirve si el revisor elimina la primera y para dejar comentarios que se puedan reportar).
- [ ] Dos publicaciones vigentes con `GestionPublicaciones::crear`: una que pida «Enterado» y otra con comentarios.
- [ ] Un reclamo Resuelto con foto de evidencia y respuesta (`GestionReclamos::resolver`) y otro En progreso con mensajes.
- [ ] Cuentas bancarias configuradas (`GestionCobros::guardarCuenta`), una alícuota Pendiente sin pagar, y otra Pagada (`GestionCobros::aprobar`) con factura PDF cargada (`GestionFacturas::cargar`).
- [ ] No desplegar cambios en el backend mientras la app está en revisión.
