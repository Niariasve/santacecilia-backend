# Santa Cecilia — Diseño del panel web

El panel de fase 1 es el espacio de trabajo de administración y contabilidad. Este documento propone una base visual para Laravel; no define requisitos nuevos, no elige un framework y no declara pantallas implementadas. La [referencia móvil](docs/contexto/DESIGN.md) permanece intacta.

## Identidad compartida, navegación distinta

| Referencia móvil | Aplicación en el panel |
|---|---|
| Verde ceibo `#1F5F5B` | Acción primaria e indicador activo. No usar como fondo dominante. |
| Ocre puerta `#E0A93B` | Acento para pendientes o acciones en curso. Usar texto oscuro y verificar el contraste de cada combinación. |
| Papel `#F6F5F1`, blanco `#FFFFFF` y tinta `#1B2727` | Superficies, agrupación y texto. Separar por espacio y bordes antes de añadir sombras. |
| Estados marcados con texto | Mostrar los nombres del glosario; color e icono son refuerzos, nunca la única señal. |

No trasladar la barra inferior, tamaños fijos de teléfono, sombras flotantes ni navegación propia de iOS. Usar tipografía del sistema, foco visible, formularios con etiquetas y controles operables con teclado. Verificar zoom y contraste en las pantallas reales; esta guía no certifica accesibilidad.

## Patrones de trabajo

- **Navegación por rol:** agrupar por tareas autorizadas, no por tablas. El menú no sustituye las Policies. El contador consulta cargos y gestiona facturas; no valida pagos.
- **Listados:** título, acción principal, búsqueda y filtros si la HU los requiere. Usar tablas semánticas; conservar filtros al abrir un detalle y diferenciar «sin registros» de «sin coincidencias».
- **Detalle:** identificación de la villa, estado textual y acciones permitidas. Separar historial de edición y no mostrar documentos o datos que el rol no necesita.
- **Formularios y decisiones:** indicar requisitos y errores junto al campo; preservar entradas no sensibles cuando haya validación fallida. En acciones de impacto, explicar qué cambia y solicitar motivo cuando el RF lo exija. Confirmar éxito solo tras la respuesta del servidor.
- **Responsive:** priorizar identificación, estado y acción en ancho reducido. Usar desplazamiento horizontal contenido si una tabla realmente lo requiere; no ocultar información esencial.

## Límites y primera aplicación

El patrón inicial es **listado de villas → detalle → alta individual**, una vez disponible la autorización del panel. Usar [HU-US-07, RF-US-01 y RF-US-14](docs/contexto/HU.md) para definir comportamientos; este diseño no adelanta invitaciones, titularidad, importación CSV ni el contrato de Flutter. Revisar los estados vacío, error, duplicado, éxito y acceso denegado cuando el flujo sea implementado.
