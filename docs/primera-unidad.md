# Primera unidad propuesta — Identidad y alta de villas

Implementar primero la base del catálogo: una villa se identifica por **etapa + manzana + número**. La unicidad debe existir en la base de datos, no solo en una validación. Esta unidad desbloquea invitaciones, selección de villa y cargos sin exponer rutas antes de tener autorización.

**Trazabilidad:** RF-US-01, alcance parcial; HU-US-07, criterio «Villa duplicada». No cierra la historia: panel, importación CSV, estado de registro (RF-US-14) y titularidad quedan fuera.

## Prompt para la próxima sesión

> Trabajá en el backend Laravel de Santa Cecilia. Recuperá Engram y leé AGENTS.md, RF-US-01, HU-US-07, GLOSARIO.md y los documentos de decisiones. Verificá Git y el scaffold antes de editar.
>
> Primera unidad: alta de una villa y unicidad por etapa, manzana y número. Presentá primero la migración propuesta (tipos y restricción) y pedí aprobación explícita si todavía no consta. No asumas formatos ni normalizaciones ausentes; conservá los identificadores con ceros iniciales si el dominio los distingue.
>
> Una vez aprobado el esquema, aplicá TDD en SQLite en memoria: probá que el alta persiste, que repetir la combinación no crea una segunda fila y que una combinación distinta es válida. Verificá la restricción en persistencia. Observá RED, implementá lo mínimo y ejecutá GREEN, la suite y Pint. No agregues HTTP, autenticación, Flutter, CSV, titularidad ni dependencias; no hagas commits ni push. Reportá la evidencia por criterio y dejá pendiente la comprobación equivalente en PostgreSQL aislado.
