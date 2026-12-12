# Santa Cecilia — Diseño del panel web

El panel de fase 1 es la herramienta de trabajo de administración y contabilidad, usada sobre todo en escritorio. El aspecto es profesional y sobrio: prioriza leer, comparar y actuar sobre muchos registros. No define requisitos nuevos. La [referencia móvil](docs/contexto/DESIGN.md) es del residente y no dicta formas ni navegación del panel.

## Identidad

Se comparte la marca con la app (verde ceibo y ocre), no su estilo.

| Elemento | Valor y uso |
|---|---|
| Verde ceibo `#1F5F5B` | Acción primaria, enlaces y foco. |
| Barra lateral `#14201F` | Navegación fija; texto claro y sección actual resaltada. |
| Fondo `#F4F5F6`, superficie `#FFFFFF` | Área de trabajo y contenedores. |
| Tinta `#1B2727`, secundaria `#55615F` | Texto principal y de apoyo. |
| Borde `#DDE1E3` | Separar con borde de 1 px; sombras mínimas. |
| Ocre `#E0A93B` | Solo para pendientes o acciones en curso. |

## Forma y densidad

- Tipografía del sistema, base de 14 px; título de página de 20 px semibold.
- Radios de 6 px en controles y 8 px en contenedores. Sin cápsulas salvo las etiquetas de estado.
- Controles de 36 px de alto; filas de tabla compactas.
- Sin ilustraciones ni adornos.

## Patrones

- **Estructura:** barra lateral por rol y área de trabajo. Cada página abre con título y, a la derecha, su acción principal.
- **Listados:** tabla semántica dentro de un contenedor con borde, encabezado gris y resaltado de fila al pasar el cursor. Buscar y filtrar cuando la HU lo pida; distinguir «sin registros» de «sin coincidencias».
- **Estados:** siempre texto del glosario en etiqueta. Ocre: activo o pendiente; gris: cerrado o sin iniciar; verde: completado.
- **Formularios:** una columna de ancho acotado, etiquetas visibles, errores junto al campo y acción primaria al final.
- **Detalle:** datos en pares etiqueta y valor; acciones permitidas junto al título o al pie.
- **Responsive:** en ancho reducido la barra pasa arriba y las tablas se desplazan en horizontal.
- **Accesibilidad:** foco visible, operación con teclado y contraste verificado en pantallas reales. Esta guía no certifica accesibilidad.
