---
name: App Ciudadela Santa Cecilia
description: App del residente para reclamos, publicaciones, alícuotas y facturas de su villa.
colors:
  verde-ceibo: "#1F5F5B"
  verde-ceibo-claro: "#3A7F78"
  verde-ceibo-velo: "rgba(31, 95, 91, 0.08)"
  ocre-puerta: "#E0A93B"
  ocre-tinta: "#8A6418"
  ocre-tinta-suave: "#9E731A"
  ocre-velo: "rgba(224, 169, 59, 0.28)"
  verde-pagado: "#23763F"
  verde-pagado-velo: "rgba(58, 154, 91, 0.14)"
  verde-exito: "#3A9A5B"
  verde-exito-velo: "rgba(58, 154, 91, 0.10)"
  rojo-ladrillo: "#C2453D"
  tinta: "#1B2727"
  tinta-toast: "#1F2929"
  tinta-secundaria: "rgba(40, 50, 50, 0.7)"
  tinta-terciaria: "rgba(40, 50, 50, 0.4)"
  separador: "rgba(40, 50, 50, 0.2)"
  gris-salvia-velo: "rgba(124, 130, 120, 0.12)"
  papel: "#F6F5F1"
  blanco: "#FFFFFF"
typography:
  large-title:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "34px"
    fontWeight: 700
    lineHeight: "41px"
    letterSpacing: "0.37px"
  title-1:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "28px"
    fontWeight: 700
    lineHeight: "34px"
    letterSpacing: "0.38px"
  title-2:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "22px"
    fontWeight: 700
    lineHeight: "28px"
    letterSpacing: "-0.26px"
  title-3:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "20px"
    fontWeight: 600
    lineHeight: "25px"
    letterSpacing: "-0.45px"
  headline:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "17px"
    fontWeight: 600
    lineHeight: "22px"
    letterSpacing: "-0.43px"
  body:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: "22px"
    letterSpacing: "-0.43px"
  subheadline:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: "20px"
    letterSpacing: "-0.23px"
  footnote:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "13px"
    fontWeight: 400
    letterSpacing: "-0.08px"
  label:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "13px"
    fontWeight: 600
    letterSpacing: "-0.08px"
  caption:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "12px"
    fontWeight: 600
  tab-label:
    fontFamily: "system-ui (SF Pro en iOS, Roboto en Android)"
    fontSize: "10px"
    fontWeight: 600
    letterSpacing: "0.12px"
rounded:
  barra: "2px"
  segmento: "8px"
  control-segmentado: "10px"
  toast: "12px"
  pill: "12px"
  campo: "14px"
  chip: "18px"
  monto: "16px"
  fila-agrupada: "20px"
  tarjeta: "24px"
  boton: "26px"
  tab-bar: "32px"
  circulo: "9999px"
spacing:
  xxs: "2px"
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  margen: "20px"
  seccion: "32px"
components:
  button-primary:
    backgroundColor: "{colors.verde-ceibo}"
    textColor: "{colors.blanco}"
    typography: "{typography.headline}"
    rounded: "{rounded.boton}"
    padding: "15px 20px"
  button-destructive-row:
    backgroundColor: "{colors.papel}"
    textColor: "{colors.rojo-ladrillo}"
    typography: "{typography.body}"
    rounded: "{rounded.fila-agrupada}"
    padding: "14px 16px"
  chip-filter-active:
    backgroundColor: "{colors.verde-ceibo}"
    textColor: "{colors.blanco}"
    typography: "{typography.subheadline}"
    rounded: "{rounded.chip}"
    padding: "7px 14px"
  chip-filter:
    backgroundColor: "{colors.gris-salvia-velo}"
    textColor: "{colors.tinta}"
    typography: "{typography.subheadline}"
    rounded: "{rounded.chip}"
    padding: "7px 14px"
  status-pill-active:
    backgroundColor: "{colors.ocre-velo}"
    textColor: "{colors.ocre-tinta}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 10px"
  status-pill-closed:
    backgroundColor: "{colors.gris-salvia-velo}"
    textColor: "{colors.tinta-secundaria}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 10px"
  input-field:
    backgroundColor: "{colors.papel}"
    textColor: "{colors.tinta}"
    typography: "{typography.body}"
    rounded: "{rounded.campo}"
    padding: "14px 16px"
  card-estado:
    backgroundColor: "{colors.papel}"
    rounded: "{rounded.tarjeta}"
    padding: "18px"
  card-monto:
    backgroundColor: "{colors.blanco}"
    rounded: "{rounded.monto}"
    padding: "12px"
  tab-bar:
    backgroundColor: "rgba(255, 255, 255, 0.82)"
    rounded: "{rounded.tab-bar}"
    height: "64px"
    padding: "4px"
  tab-item-active:
    backgroundColor: "{colors.verde-ceibo-velo}"
    textColor: "{colors.verde-ceibo}"
    typography: "{typography.tab-label}"
    rounded: "28px"
  toast:
    backgroundColor: "{colors.tinta-toast}"
    textColor: "{colors.blanco}"
    rounded: "{rounded.toast}"
    padding: "14px 20px"
---

# Design System: App Ciudadela Santa Cecilia

Fuente: prototipo en Figma aprobado por el cliente (`MtM423oW6JRggvvjtXZU1N`, página «App · Santa Cecilia»), secciones «Pantallas», «Flujo · Reclamo» y «Componentes». El archivo no define variables ni estilos de Figma; los valores de este documento se extrajeron de las capas. Las pantallas de «Fase 2 · App de administración» y «Sidebar · Web» no forman parte de esta app.

## Overview

**Creative North Star: "La Libreta del Barrio"**

La app es la libreta oficial de la ciudadela: ordenada, tranquila y con letra clara. Todo lo que importa queda anotado con fecha, villa y estado, sin el ruido de un grupo de chat. El tono es institucional pero cercano: un verde profundo da autoridad («esto lo dice la administración») y el ocre aparece solo donde hay algo pendiente o en marcha, como un subrayado en la libreta.

La estructura sigue las convenciones de iOS que el residente ya conoce: títulos grandes, listas agrupadas, barra de navegación con «Atrás», barra de pestañas flotante abajo y un botón principal anclado al pie de cada flujo. La densidad es baja: márgenes de 20 px, filas de al menos 64 px de alto y una sola acción principal por pantalla. El mismo diseño se usa en iOS y Android; solo cambian la fuente del sistema y los comportamientos nativos (gesto atrás, áreas seguras, selectores).

**Key Characteristics:**
- Fondo blanco con superficies «papel» cálidas (#F6F5F1) en lugar de sombras para agrupar.
- Un solo color de marca (verde ceibo) para acciones, enlaces y estado activo; ocre reservado para «pendiente / en progreso».
- Estados siempre como texto en pastilla, nunca solo color.
- Botón principal ancho, en cápsula, fijo al pie sobre un degradado blanco.
- Tipografía del sistema con la escala de iOS (34 / 28 / 22 / 20 / 17 / 15 / 13 / 12 / 10).

## Colors

Paleta cálida y contenida: un verde profundo de autoridad, un ocre de atención y neutros con un leve tinte verde‑gris.

### Primary
- **Verde Ceibo** (verde-ceibo): color de la administración y de toda acción. Botón principal, chip de filtro activo, enlaces («Ver todo», «Atrás», «Ver estado de cuenta»), barra de progreso, borde del campo con foco, avatar «SC» de la Administración, etiquetas de categoría en mayúsculas («AVISO OFICIAL»), ícono de estado «Estás al día».
- **Verde Ceibo Claro** (verde-ceibo-claro): solo como segundo punto del degradado del bloque de fecha de convocatorias (de verde ceibo a verde ceibo claro, 132°).
- **Velo Ceibo** (verde-ceibo-velo): fondo de la pestaña activa en la barra de pestañas.

### Secondary
- **Ocre Puerta** (ocre-puerta): atención. Ícono relleno de «alícuota pendiente», avatar de categoría en el detalle de reclamo, iniciales «SC» sobre verde, mes («OCT») del bloque de fecha, punto de notificación sin leer.
- **Tinta Ocre** (ocre-tinta): texto sobre velo ocre: pastilla «En progreso», chip de categoría elegida.
- **Tinta Ocre Suave** (ocre-tinta-suave): texto secundario de montos pendientes o en revisión («Noviembre · por pagar»).
- **Velo Ocre** (ocre-velo): fondo de pastillas de estado activo y del chip de categoría (en el prototipo varía entre 0.28 y 0.30 de opacidad; usar 0.28). Con 0.45 de opacidad es el fondo del ícono «Pago en revisión».

### Tertiary
- **Verde Pagado** (verde-pagado): monto de alícuotas Pagadas en el estado de cuenta.
- **Velo Pagado** (verde-pagado-velo): fondo circular del check de alícuota pagada.
- **Verde Éxito** (verde-exito): círculo relleno con check blanco cuando un paso se cumplió (código válido, cuenta activada, filas del resumen). Solo lleva íconos, nunca texto: el texto de éxito va en verde pagado.
- **Velo Éxito** (verde-exito-velo): fondo de la tarjeta de confirmación de un paso («Código válido») y del chip de la villa en el registro. Con 15 % de opacidad es el halo del check grande de «¡Tu cuenta está lista!».
- **Rojo Ladrillo** (rojo-ladrillo): acciones destructivas o de salida («Cerrar sesión», «Eliminar mi cuenta»). No aparece como color de estado en las pantallas del residente.

### Neutral
- **Tinta** (tinta): texto principal, títulos, indicador de inicio.
- **Tinta Secundaria** (tinta-secundaria): fecha sobre el título, descripciones, metadatos («#1047 · Convivencia · 4 oct»), etiquetas de campo, nota de privacidad. Al 70 % de tinta (≈5,1:1 sobre blanco); el prototipo usa 60 % y 50 %, que no alcanzan 4,5:1, y este sistema los reemplaza.
- **Tinta Terciaria** (tinta-terciaria): texto deshabilitado («Comentarios desactivados»).
- **Separador** (separador): líneas de 0.5 px entre filas, con sangría que alinea con el texto.
- **Velo Salvia** (gris-salvia-velo): fondo de chips sin seleccionar, reacciones, avatar de ícono en listas, control segmentado y pastilla de estado cerrado.
- **Papel** (papel): superficies agrupadas: tarjeta de estado, lista de movimientos, campos de formulario, fila «Cerrar sesión», hilo de seguimiento.
- **Blanco** (blanco): fondo de pantalla y tarjetas de monto dentro de papel.
- **Tinta Toast** (tinta-toast): fondo del aviso flotante de confirmación.

### Named Rules
**La Regla de la Voz Oficial.** El verde ceibo significa «la administración» o «la acción». No se usa como decoración ni como fondo de grandes áreas fuera del botón principal y el bloque de fecha.

**La Regla del Subrayado Ocre.** El ocre solo marca algo pendiente o en curso (alícuota por pagar, reclamo en progreso, pago en revisión). Si nada está pendiente, no hay ocre en pantalla.

## Typography

**Fuente:** la del sistema. SF Pro en iOS y Roboto en Android (decisión registrada: no se empaqueta una fuente propia). En Flutter, no fijar `fontFamily`; usar la escala de abajo. Los valores de `letterSpacing` son los de SF Pro y se aplican solo en iOS; en Android el tracking es 0, porque Roboto ya viene espaciada para pantalla.

**Character:** neutra y muy legible, con la jerarquía de iOS. El peso hace el trabajo de jerarquía; no hay tipografía decorativa.

### Hierarchy
- **Large Title** (700, 34/41): título de cada pestaña («Noticias», «Reclamos»).
- **Title 1** (700, 28/34): título de un paso dentro de un flujo («Cuéntanos qué pasa»), título del detalle de reclamo.
- **Title 2** (700, 22/28): encabezado de sección («Mis reclamos», «Por mes»).
- **Title 3** (600, 20/25): título de la tarjeta de estado («Estás al día»); en 700 para el título de una convocatoria.
- **Headline** (600, 17/22): título de publicación, texto del botón principal, título de la barra de navegación, montos.
- **Body** (400, 17/22): título de fila, valor de campo, enlaces de texto, descripción bajo el título grande.
- **Subheadline** (400, 15/20): cuerpo de publicaciones, subtítulo de tarjetas, filas del estado de cuenta; en 600 para el nombre del autor.
- **Footnote** (400, 13): metadatos de fila, etiquetas de tarjetas de monto.
- **Label** (600, 13): etiquetas de campo en MAYÚSCULAS («ASUNTO», «PASO 2 DE 3»), texto de pastillas de estado y reacciones.
- **Caption** (600, 12): categoría en MAYÚSCULAS de la publicación («AVISO OFICIAL»), enlace «Factura · Ver pago», contador de fotos; en 400 para notas como la de privacidad.
- **Tab Label** (600 activa / 500 inactiva, 10): etiquetas de la barra de pestañas.

### Named Rules
**La Regla de la Letra Grande.** Todo texto escala con el tamaño de letra del teléfono (RNF-17). Ningún texto se fija con `textScaler` desactivado; las filas crecen en alto y los textos largos saltan de línea en lugar de cortarse, salvo títulos de fila en listas, que pueden truncarse con «…» porque el detalle muestra el texto completo. La única excepción es la marca «SC» del inicio de sesión: es un logo dentro de un círculo fijo de 84 px, se anuncia como imagen («Ciudadela Santa Cecilia») y no escala.

**La Regla de las Mayúsculas Pequeñas.** Las MAYÚSCULAS solo aparecen en etiquetas de 12–13 px (campo, categoría, paso). Nunca en títulos ni botones.

## Layout

- Pantalla base de 393 × 852 (iPhone 15). Margen lateral fijo de 20 px; contenido de 353 px de ancho.
- El contenido empieza bajo la barra de estado (54 px). Pantallas de pestaña: encabezado con fecha en mayúsculas sobre el título grande, ícono de notificaciones a la derecha. Pantallas internas: barra de navegación de 44–58 px con «‹ Atrás» (texto con el nombre de la pantalla anterior) y título centrado.
- Pantallas de pestaña terminan con la barra de pestañas flotante (inset 16 px, 64 px de alto) sobre un degradado blanco de 120 px. Pantallas de flujo terminan con la **barra inferior**: degradado blanco y el botón principal a 20 px de los bordes, 34 px sobre el borde inferior.
- Ritmo vertical: 2 / 4 / 8 / 12 / 16 / 20 / 32. Entre secciones, 32 px; entre etiqueta y campo, 8 px; entre campos, 18 px; entre publicaciones, 20 px más separador.
- Las listas usan filas de 12 px de relleno vertical con ícono circular de 36–40 px a la izquierda, texto en dos líneas y estado o monto a la derecha. El separador arranca alineado con el texto (sangría de 52–62 px).
- Flujos de varios pasos: barra de progreso segmentada de 4 px bajo la barra de navegación y la etiqueta «PASO N DE M» sobre el título.

## Elevation & Depth

El sistema es plano y agrupa con color, no con sombras. La profundidad aparece solo en lo que flota sobre el contenido.

### Shadow Vocabulary
- **Barra flotante** (`0 8px 32px rgba(0,0,0,0.08)` + borde 0.5 px `rgba(27,39,39,0.06)` + desenfoque 12 px sobre blanco al 82 %): solo la barra de pestañas.
- **Segmento elegido** (`0 3px 8px rgba(0,0,0,0.12)`): la opción activa del control segmentado.
- **Toast** (`0 16px 48px rgba(0,0,0,0.18)`): avisos de confirmación.
- **Brillo del botón** (`inset 0 1px 0 rgba(255,255,255,0.18)`): borde superior del botón principal.

### Named Rules
**La Regla del Papel sobre Blanco.** Para agrupar, poner papel (#F6F5F1) sobre blanco, o blanco sobre papel. No agregar sombras a tarjetas o filas.

## Shapes

Formas suaves y redondeadas, coherentes con iOS. Cuanto más interactivo y más grande el elemento, más redondo: cápsulas para botones, chips y pastillas; esquinas de 14 px para campos; 20–24 px para superficies agrupadas. Avatares, íconos de fila y el ícono de estado son círculos. El área de «Añadir foto» usa un borde punteado de 1.5 px en verde ceibo al 50 % con esquinas de 14 px. Las fotos de publicaciones van recortadas en cuadrado con esquinas de 16 px.

## Components

### Buttons
Firmes y amplios; uno solo por pantalla.
- **Primario:** cápsula a todo el ancho, verde ceibo, texto blanco 17/600, relleno 15 × 20 px (≈52 px de alto), ícono opcional de 18–20 px a la izquierda con 8 px de separación. Va en la barra inferior o justo debajo del texto introductorio («Hacer un reclamo»).
- **Enlace:** texto verde ceibo 17/400 sin fondo («Ver todo», «Atrás»), o 16/600 con chevron a la derecha dentro de tarjetas («Ver estado de cuenta ›»).
- **Destructivo:** fila papel con esquinas de 20 px y texto rojo ladrillo 17/400 centrado («Cerrar sesión»).
- **Estado presionado / deshabilitado:** el prototipo no los define. Ver Do's and Don'ts.

### Chips
- **Filtro:** cápsula de 18 px de radio, 7 × 14 px. Activo en verde ceibo con texto blanco 15/600; inactivo en velo salvia con texto tinta 15/500. Fila con desplazamiento horizontal.
- **Categoría elegida:** velo ocre, ícono de 16 px y texto tinta ocre 13/600.
- **Reacción:** velo salvia, ícono de 16 px y contador 13/600 en tinta al 70 %; el botón «añadir reacción» es un círculo de 32 px.

### Status Pills
Pastilla de 12 px de radio, 4 × 10 px, texto 13/600. **Activo** (Nuevo, Asignado, En progreso, En espera; Pendiente, En revisión): velo ocre + tinta ocre. **Cerrado** (Resuelto): velo salvia + tinta al 70 %. El prototipo del residente no muestra Rechazado ni Vencida con estilo propio.

### Cards / Containers
- **Tarjeta de estado de alícuota:** papel, esquinas de 24 px, relleno de 18 px. Ícono circular de 44 px (verde ceibo con check = al día; ocre al 45 % con reloj = en revisión; ocre con «!» = pendiente), título 20/600 y subtítulo 15/400. Debajo, dos **tarjetas de monto** blancas (16 px de radio, 12 px de relleno) con etiqueta, monto 17/600 y nota 12/400; separador y enlace «Ver estado de cuenta ›».
- **Lista agrupada:** papel con esquinas de 20 px, filas de 12 × 14–16 px, separadores con sangría.

### Inputs / Fields
- **Campo:** papel, sin borde, esquinas de 14 px, relleno 14 × 16 px, texto 17/400. Etiqueta en MAYÚSCULAS 13/600 en tinta secundaria, 4 px de sangría y 8 px sobre el campo.
- **Foco:** borde de 1.5 px en verde ceibo.
- **Campo de selección:** igual, con ícono de 20 px a la izquierda y chevron a la derecha.
- **Control segmentado:** velo salvia, 10 px de radio, 2 px de relleno; la opción elegida es blanca con sombra «segmento elegido» y texto 13/600.
- **Error:** el prototipo no lo define.

### Navigation
- **Barra de pestañas flotante:** cuatro pestañas (Noticias, Reclamos, Alícuotas, Perfil), íconos de línea de 24 px y etiqueta de 10 px. La activa lleva fondo velo ceibo en cápsula de 28 px, ícono y texto en verde ceibo; las inactivas, tinta al 85 %.
- **Barra de navegación:** blanco al 88–90 % con desenfoque de 10 px; «‹ Atrás» en verde ceibo y título 17/600.

### Seguimiento de reclamo
Línea de tiempo vertical dentro de una superficie papel. Cada paso cumplido es un círculo verde ceibo con check unido por una línea verde; el paso actual tiene halo ocre y título en verde ceibo; los pendientes son círculos vacíos con texto en tinta secundaria y la palabra «Pendiente» a la derecha. Cada paso muestra fecha y hora en 13 px a la derecha y una línea de detalle debajo.

### Publicación
Autor (avatar «SC» verde con iniciales ocre, «Administración», sello de verificado ocre, tiempo relativo), categoría en MAYÚSCULAS verde, título 17/600, cuerpo 15/400 en tinta secundaria, reacciones y enlace «N comentarios». Una publicación fijada lleva «📌 FIJADO · CATEGORÍA» y, si es convocatoria, el **bloque de fecha**: 58 × 64 px, degradado verde ceibo, mes en ocre 11/600 y día en blanco 22/700.

### Toast
Rectángulo tinta toast de 12 px de radio, texto blanco 14/400 empezando con «✓», sombra «toast». Confirma acciones cumplidas.

## Do's and Don'ts

### Do:
- **Do** usar el botón principal verde ceibo como única acción destacada de cada pantalla, a todo el ancho y anclado al pie en los flujos.
- **Do** mostrar cada estado del glosario como texto dentro de una pastilla (velo ocre si está activo, velo salvia si está cerrado), con los nombres exactos del glosario.
- **Do** agrupar con papel (#F6F5F1) sobre blanco y separadores de 0.5 px con sangría, en vez de sombras.
- **Do** mantener el margen de 20 px, la escala tipográfica de iOS y la fuente del sistema en ambos sistemas operativos.
- **Do** dejar que las filas y tarjetas crezcan con el tamaño de letra del sistema hasta el máximo (RNF-17).
- **Do** usar la tinta secundaria (70 %) para todo texto gris que el residente necesita leer; la tinta terciaria (40 %) queda solo para texto deshabilitado. Vigilar la pastilla ocre (tinta ocre sobre velo ocre ≈4,4:1) en la prueba con letra grande.
- **Do** definir los estados que el prototipo no dibuja (presionado, deshabilitado, error de campo, Rechazado, Vencida) a partir de esta paleta y validarlos con el cliente antes de darlos por cerrados.

### Don't:
- **Don't** usar ocre para decorar: solo marca lo pendiente o en curso.
- **Don't** agregar sombras a tarjetas, filas o campos; solo la barra de pestañas, el segmento elegido y el toast flotan.
- **Don't** empaquetar SF Pro en Android ni otra fuente sin preguntar.
- **Don't** usar componentes Material o Cupertino con su estilo por defecto cuando contradigan este sistema; el aspecto es el mismo en iOS y Android.
- **Don't** usar rojo ladrillo como color de estado sin acordarlo; en el prototipo solo marca acciones destructivas.
- **Don't** copiar estilos de las pantallas de «Fase 2 · App de administración» ni del «Sidebar · Web»; no pertenecen a esta app.
