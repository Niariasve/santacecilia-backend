# Publicaciones: API (HU-FN, RF-FN fase 1)

Rama `main` (sin cambiar, sin push). Entrega: commits por bloque. Pruebas: `composer test`, `php vendor/bin/pint --test`.

## Specs
- S1. HU-FN-01: "veo primero las fijadas y luego el resto, de la más nueva a la más antigua"; filtro por categoría; vencidas, programadas y retiradas no se ven.
- S2. HU-FN-02: una reacción por usuario («Me gusta» o «Útil»), cambiar y quitar. HU-FN-04: «Enterado» "Por persona y villa": se guarda por persona y se cuentan villas confirmadas.
- S3. HU-FN-03: comentar si están activados ("aparece con mi nombre y la hora", nombre corto «Andrea P.»); reportar con los cuatro motivos del front (ofensivo, spam, datos personales, otro con detalle).
- S4. Convocatorias: fecha y lugar opcionales, los dos o ninguno.
- S5. Límites: título 120, texto 2500, comentario 1000, hasta 10 imágenes JPG o PNG de 5 MB, privadas con enlace temporal.
- S6. Administración como servicios probados, sin endpoints ni panel: crear, programar, editar (marca «Editada»), retirar, ocultar, responder, ver quién confirmó y quién no. Bitácora de solo inserción con el original.
- S7. Mensajes de error que dicen qué hacer. Vigencia opcional (supuesto confirmado al aprobar el esquema).

## Tasks
- T1 (S5-S6) esquema, modelos, bitácora. inline
- T2 (S1, S4) listar y ver. inline
- T3 (S2) reacciones y Enterado. inline
- T4 (S3) comentar y reportar. inline
- T5 (S6) servicios de administración. inline
- T6 OpenAPI, decisión 005, correcciones del front. inline
- T7 verificación independiente. delegada (`odd-verify`)

## Log
- L1 (2026-12-12): "Santa Cecilia, backend Laravel (...) Objetivo: seguir completando la API comparando el front con los requisitos, y decidir juntos cada inconsistencia." Siguiente módulo: noticias/publicaciones.
- L2: "no incluyamos el panel todavía, terminemos la API primero". "5000 en texto creo que es mucho, dejemloslo en la mitad". Esquema: "apruebo".
- L3 (2026-12-12): verificador independiente: S4 fallaba al editar (evento a medias); corregido junto a D2-D5 (vigencia antes de publicar, ids enormes, quitar imágenes, reprogramar, bitácora de respuestas). 158 pruebas y Pint en verde. Commits: 4dec551, e071b5b, ec11452, abe07b5, 9c6ae7b, e8b5ab2. PostgreSQL sin verificar.
