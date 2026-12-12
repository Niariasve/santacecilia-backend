# 006 · Reclamos

**Fecha:** 2026-12-12 · **Estado:** decisiones del equipo al comparar el front con los requisitos. Estados y plazos: ver [002](002-reglas-operativas-fase-1.md).

| Tema y fuentes | Decisión | Estado en la API |
|---|---|---|
| Comentario al calificar · RF-TK-15 | Opcional, hasta 500 caracteres, visible solo para la administración. Se califica una vez. | Implementado. |
| Área común · RF-TK-01 | La referencia del lugar es obligatoria, hasta 120 caracteres. | Implementado. |
| Categorías · RF-TK-19, HU-TK-07 | Seis iniciales que la administración crea, modifica y desactiva; se borran solo si ningún reclamo las usa. | Implementado sin panel. |
| Descripción e icono de categoría | Se guardan como opcionales. | Implementado. |
| Quién atiende · RF-TK-18 | La app muestra «Administración»; el nombre queda en la bitácora. La nota de cambio de estado es opcional. | Implementado. |
| Horario de atención · RF-TK-03 | Tabla `configuraciones`, editable por la administración. | Implementado sin panel. |
| Límites | Asunto 80; descripción, mensajes, motivo y respuesta 1000; hasta 3 fotos JPG o PNG de 5 MB. | Implementado. |
| Panel · HU-TK-04/05/06/07 | Primero la API; las pantallas quedan pendientes. | Panel: bandeja, detalle y prioridad (HU-TK-04). Estados, respuestas y categorías pendientes. Un reclamo resuelto muestra «Cumplido» y uno rechazado «—». |
| Notificaciones · RF-NT | Se hacen en su módulo. | Pendiente. |

Pendiente: la desvinculación de villa (cuando exista) debe rechazar los reclamos abiertos; verificar migración y concurrencia en PostgreSQL; ejecutar `php artisan migrate` en local.
