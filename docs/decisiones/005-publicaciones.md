# 005 · Publicaciones (noticias)

**Fecha:** 2026-12-12 · **Estado:** decisiones del equipo al comparar el front con los requisitos.

| Tema y fuentes | Decisión | Estado en la API |
|---|---|---|
| «Enterado» · RF-FN-10, HU-FN-04 | Se guarda por persona; la app muestra cuántas villas tienen al menos una confirmación. | Implementado. |
| Convocatorias · RF-FN-01/02 | Fecha y lugar del evento opcionales, los dos o ninguno. RF-FN-01 debe actualizarse. | Implementado. |
| Autor de comentarios · HU-FN-03 | La app muestra nombre e inicial del apellido («Andrea P.»); el panel, nombre completo y villa. | Implementado en la API. Con tres o más palabras se asume el orden nombre, apellido paterno, materno. |
| Reportes · RF-FN-14 | Motivos: ofensivo, spam, datos personales y otro (con detalle). | Implementado. |
| Marca «Editada» · HU-FN-09 | La API la envía. | Implementado. |
| Límites | Título 120, texto 2500, comentario 1000, hasta 10 imágenes JPG o PNG de 5 MB. | Implementado. |
| Vigencia · RF-FN-05 | Opcional: sin fecha, la publicación no vence. | Implementado. |
| Panel · HU-FN-05/07/09/10 | Primero la API; las pantallas quedan pendientes. | Moderación de comentarios (HU-FN-07) en `/panel/comentarios`. El resto son casos de uso en `GestionPublicaciones`, sin rutas. |
| Notificaciones · HU-FN-05, RF-NT-10 | Se hacen en el módulo de notificaciones. | Pendiente. |

Las claves y rutas nuevas usan español, según `AGENTS.md`; los módulos anteriores usan inglés y no se cambiaron.

Pendiente: verificar la migración (incluido el disparador de la bitácora) en PostgreSQL y ejecutar `php artisan migrate` en local.
