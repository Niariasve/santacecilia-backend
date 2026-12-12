# Reclamos: API (HU-TK, RF-TK fase 1)

Rama `main`, sin push. Commits por bloque. Pruebas: `composer test`, `php vendor/bin/pint --test`.

## Specs
- S1. Crear (RF-TK-01/02/04): villa propia, categoría activa, asunto 80, descripción 1000, área común con referencia obligatoria (120), hasta 3 fotos JPG/PNG 5 MB privadas; número único, plazo por categoría, estado «Nuevo».
- S2. Consultar (RF-TK-03/04/05/18): categorías con descripción y clave de icono opcionales, horario de atención desde `configuraciones`; el residente ve solo sus reclamos de villas que sigue teniendo; línea de tiempo sin nombres ("Administración").
- S3. Hilo (RF-TK-13): mensajes de 1000; en estados finales queda en lectura. Calificación (RF-TK-15) 1 a 5 solo resueltos, una vez, comentario opcional de 500 visible solo para la administración; sin reapertura.
- S4. Administración como servicios, sin endpoints: abrir (Nuevo→Asignado, solo la primera), prioridad, En progreso, En espera con motivo, Resuelto con foto y respuesta, Rechazado con motivo, responder, bandeja con filtros (RF-TK-07).
- S5. Plazo en horas corridas, fijado al crear, pausado en «En espera» (decisión 002).
- S6. Categorías (RF-TK-19): seis iniciales (48, 24, 72, 72, 48, 48 h); crear, modificar, desactivar; borrar solo sin reclamos.
- S7. Bitácora de creación y cambios; mensajes de error que dicen qué hacer.

## Tasks
- T1 (S5-S6) esquema y datos. inline
- T2 (S1-S2) crear y consultar. inline
- T3 (S3) hilo y calificación. inline
- T4 (S4-S7) administración. inline
- T5 OpenAPI, decisión 006, correcciones. inline
- T6 verificación independiente. delegada

## Log
- L1 (2026-12-12): "Sí, reclamos". Comparar front y requisitos, decidir cada inconsistencia.
- L2: categorías: "Sigamos a lo que dice el requerimiento en este caso, y en base insertamos esas nosotros. Luego el administrador que las modifique, elimine"; descripción e icono: "guardemoslos". Esquema: "apruebo".
- L3 (2026-12-12): verificador: faltaba bitácora al calificar y escribir (S7); corregido junto a filtros de bandeja, días en hora local, cambios parciales y nombres repetidos por mayúsculas. 179 pruebas y Pint en verde. Cambiar la prioridad de un reclamo final sigue permitido. PostgreSQL sin verificar.
