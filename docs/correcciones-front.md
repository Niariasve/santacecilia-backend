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
| Código de cuenta existente | El simulador lo marca con un tipo propio. | Leer `existing_account` en la respuesta de validación. |
| Asociar villa | Valida el código y luego llama a `asociarVilla`. | Enviar el código a `POST /api/v1/villas` y mostrar el mensaje de `errors.code` tal cual. |
| Errores de código | Textos propios en la app. | Mostrar el mensaje que devuelve la API. |

| Editar perfil: celular | Envía 9 dígitos sin el 0. | Enviar `09XXXXXXXX` o `+593...`. |
| Editar perfil: verificación | Verifica con canal y destino; el servidor reenvía si venció. | Guardar el `challenge_id`, verificar con él, pedir otro código si venció y luego `PATCH /api/v1/me`. |
| Editar perfil: foto | Sube la foto y la confirma con «Guardar». | `POST`/`DELETE /api/v1/me/photo` se aplican al instante; `photo_url` dura 5 minutos. |
| Editar perfil: contraseña | No la pide. | Pedir la contraseña actual al cambiar celular o correo y enviarla como `current_password` al pedir el código. |

## Noticias

Ver [decisiones](decisiones/005-publicaciones.md).

| Pantalla o flujo | Hoy en el front | Corrección |
|---|---|---|
| Listado | Recibe todas las publicaciones. | La API pagina de 20 en 20 (`page`, `meta`) y filtra con `categoria`. |
| Listado | Cuenta los comentarios de la lista. | El listado trae `cantidad_comentarios`; los comentarios vienen solo en el detalle. |
| Detalle | No marca ediciones. | Mostrar «Editada» cuando `editada` sea `true`. |
| Fotos | Usa recursos locales. | `imagenes` trae enlaces que duran 5 minutos; recargar la publicación si vencen. |
| Reacciones | `reaccionar(id, null)` quita la reacción. | Usar `PUT` o `DELETE /api/v1/publicaciones/{id}/reaccion`. |
| Autor del comentario | Iniciales y nombre del simulador. | Usar `autor`; mostrar «Tú» cuando `propio` sea `true`. |
| Errores | Textos propios. | Mostrar el mensaje de la API; `404` significa publicación no disponible. |

## Reclamos

Ver [decisiones](decisiones/006-reclamos.md).

| Pantalla o flujo | Hoy en el front | Corrección |
|---|---|---|
| Categorías y horario | Dos métodos separados. | `GET /api/v1/categorias-reclamo` devuelve ambos; el `id` es numérico y el icono sale de `clave` (genérico si no la reconoce). |
| Listado | `reclamosDe(villa)` recibe todo. | `GET /api/v1/reclamos?villa_id=`, paginado de 20 en 20; sin `mensajes`. |
| Crear | Envía `SolicitudReclamo`. | `multipart/form-data` con `en_area_comun` como `1` o `0` y `fotos[]`. |
| Plazo | Muestra la cuenta regresiva si hay `venceEl`. | Con `en_pausa`, mostrar «En pausa»; `vence_en` llega vacío. |
| Seguimiento | Muestra «Ana Lucas · Administradora». | La API no envía nombres; mostrar «Administración». `detalle` puede venir vacío. |
| Comentarios | `comentar` | `POST /api/v1/reclamos/{numero}/mensajes`; vienen en `mensajes`. |
| Calificación | Envía estrellas y comentario. | `POST /api/v1/reclamos/{numero}/calificacion` con `estrellas` y `comentario`. |
| Errores | Textos propios. | Mostrar el mensaje de la API. |

