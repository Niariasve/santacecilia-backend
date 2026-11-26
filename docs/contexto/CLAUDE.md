# CLAUDE.md — App Ciudadela Santa Cecilia

Instrucciones para trabajar en este repositorio. Leer antes de cualquier cambio.

**Regla de trabajo:** no asumir requerimientos. Si una regla no está en este archivo, en [RF.md](RF.md), en [RNF.md](RNF.md) o en [GLOSARIO.md](GLOSARIO.md), preguntar antes de implementarla.

## 1. Dominio

Aplicación para la administración de la Ciudadela Santa Cecilia (puerta 4, Los Ceibos, Guayaquil). Reemplaza la gestión por WhatsApp con un registro único y con trazabilidad de:

- **Reclamos:** solicitudes privadas del residente a la administración, con estados, plazo de atención, hilo de comentarios y evidencia de solución.
- **Publicaciones:** comunicados oficiales para todos los usuarios, con vigencia, comentarios, reacciones y acuse «Enterado».
- **Alícuotas, pagos y facturas:** el cargo mensual de cada villa, el registro del pago con comprobante, la validación por la administración y la factura que carga el contador.
- **Notificaciones:** push, centro de notificaciones y correo.
- **Auditoría y privacidad:** bitácora de cambios y solicitudes sobre datos personales.
- **Usuarios, villas y roles:** invitaciones con código, cuentas con una o varias villas, desvinculación y desactivación.

La unidad del dominio es la **villa** (etapa, manzana y número). Las alícuotas, los pagos, las facturas y los reclamos pertenecen siempre a una villa, no a la persona.

La aplicación **no procesa dinero ni emite facturas**. El residente paga por transferencia o depósito fuera de la app; el contador emite la factura fuera de la app y la carga.

Las definiciones exactas de cada término están en [GLOSARIO.md](GLOSARIO.md). Usar esos nombres en el código, la interfaz y los mensajes.

## 2. Actores y roles

| Actor | Canal | Qué puede hacer |
|---|---|---|
| Residente (propietario) | App móvil | Crear y seguir sus reclamos, leer, comentar y reaccionar en publicaciones, registrar pagos de sus villas, ver su estado de cuenta y descargar sus facturas, editar su perfil, enviar solicitudes sobre sus datos. |
| Administrador | Panel web | Gestionar villas, invitaciones, cuentas y roles; gestionar reclamos; publicar; aprobar o rechazar pagos; configurar alícuotas, cuotas especiales, plazos y categorías; enviar recordatorios; consultar cartera y bitácora. |
| Contador | Panel web | Cargar y reemplazar la factura (PDF y XML) de cada alícuota o cuota especial; ver qué alícuotas del mes no tienen factura. No valida pagos. |
| Sistema | Procesos automáticos | Generar alícuotas cada mes, marcar vencidas, enviar recordatorios, avisos de mora y notificaciones, y escribir la bitácora. |

Reglas de roles:

- En la fase 1 el residente es siempre el propietario. Una villa tiene como máximo un propietario y un propietario puede tener varias villas en una sola cuenta. Con varias villas, todo lo que hace corresponde a la **villa seleccionada**.
- El administrador asigna y revoca los roles de administrador y contador.
- No existe el rol de tesorero.
- Familiares, inquilinos y personal operativo son de la fase 2: no crear sus roles ni permisos.

## 3. Restricciones globales

### Alcance

- Implementar solo requerimientos de la **fase 1** de [RF.md](RF.md) (columna Fase = 1).
- No implementar nada de la fase 2 sin que se pida: pagos parciales o adelantados, pasarela de pago, facturación con el SRI, lectura automática de comprobantes, personal operativo, escalamiento, avisos emergentes, horas de silencio, métricas y paneles de indicadores.
- Fuera del proyecto, no implementar: reservas de áreas comunes, eventos y deportes, repositorio de documentos, control físico de accesos (QR, garita, visitas), multas y recargos por mora.

### Reglas de negocio invariantes

**Reclamos**
- Un reclamo es privado: solo lo ven quien lo creó y la administración. No hay opción de hacerlo público, ni de agruparlo o vincularlo con otros.
- Estados: Nuevo, Asignado, En progreso, En espera, Resuelto, Rechazado. Pasa de Nuevo a Asignado cuando la administración lo abre por primera vez.
- En espera y Rechazado exigen un motivo. Resuelto exige foto de evidencia y respuesta.
- Resuelto y Rechazado son finales. Un reclamo no se reabre: si el problema persiste, se crea uno nuevo.
- La calificación (1 a 5) es opcional y sin plazo. No hay cierre automático.

**Alícuotas y pagos**
- Estados de la alícuota: Pendiente, En revisión, Pagada, Vencida. Todas las villas pagan, sin recargo por mora.
- Una alícuota Pendiente pasa a Vencida al pasar su fecha de vencimiento. Una alícuota En revisión no vence.
- Un pago es de una sola villa y cubre alícuotas completas, empezando por la más antigua. Solo se marcan alícuotas Pendientes o Vencidas ya generadas.
- Al enviar el pago, sus alícuotas pasan a En revisión. Al aprobarse pasan a Pagada. Al rechazarse vuelven a Pendiente, o a Vencida si ya pasó su vencimiento.
- El administrador aprueba o rechaza el pago completo. El rechazo exige motivo.
- El mismo comprobante se permite en pagos de varias villas del mismo propietario. En cualquier otro caso, alertar a la administración.
- Valores configurables con sus valores por defecto: generación del cargo el día 1, vencimiento el día 15, plazo de validación de 48 horas y recordatorio 3 días antes del vencimiento.

**Facturas**
- La factura no depende del pago: el contador la carga esté pagada o no la alícuota.
- Cada alícuota o cuota especial tiene una sola factura vigente. Reemplazar una factura sustituye a la anterior.

**Villas y cuentas**
- El código de invitación es de un solo uso y vale 7 días. Una villa con propietario registrado no admite otra invitación.
- Al desvincular una villa, sus reclamos abiertos y sus pagos En revisión pasan a Rechazado con el motivo «Villa desvinculada», y sus alícuotas vuelven a Pendiente o Vencida.
- Al desactivar una cuenta se desvinculan todas sus villas con el motivo «Cuenta desactivada». Al desvincularse la última villa, la cuenta se desactiva.

**Publicaciones**
- Se dirigen a todos los usuarios, sin segmentar por etapa, manzana ni villa.
- Al cumplirse su vigencia, el residente deja de verlas y pasan al archivo de la administración.
- Editar o retirar una publicación conserva la versión original en la bitácora.

### Seguridad y requerimientos no funcionales

- La autorización se valida siempre en el servidor, por rol y por villa. Un usuario nunca accede a datos de una villa que no es suya (RNF-01).
- Los archivos (fotos, comprobantes y facturas) están en un bucket privado y se entregan solo con URL firmadas de corta duración a quien tiene permiso (RNF-02).
- Todo cambio de estado y toda decisión administrativa se registra en la bitácora con usuario, fecha, valor anterior y valor nuevo. La bitácora solo admite inserciones (RNF-03).
- La app y el panel aplican las mismas reglas desde la misma API. Los cambios de contrato de la API se versionan (RNF-05).
- Contraseñas con hash; nunca en respuestas, logs ni texto plano. Mínimo 8 caracteres con al menos una letra y un número. Sin bloqueo por intentos fallidos (RNF-06, RNF-13).
- Solo HTTPS (RNF-07).
- Verificación en dos pasos obligatoria en el panel web. La sesión del panel expira tras 30 minutos de inactividad; la de la app no expira (RNF-14, RNF-15).
- Operaciones habituales en 2 s o menos (p95), con 300 usuarios registrados y 50 simultáneos (RNF-09, RNF-10).
- Cobertura de pruebas de al menos 70 % en la lógica de negocio del backend (RNF-18).

### Stack y arquitectura

- **App móvil (residente):** Flutter. Estilo con `flutter_lints`.
- **Backend:** Laravel, desplegado en Laravel Cloud. Expone la API que usan la app y el panel web. Estilo PSR-12 con Laravel Pint.
- **Panel web:** administrador y contador.
- **Datos:** Supabase PostgreSQL.
- **Archivos:** Supabase Storage, bucket privado con URL firmadas.
- **Notificaciones push:** Firebase Cloud Messaging (FCM).
- **Correo:** SMTP.
- No agregar dependencias, servicios externos ni cambios de esquema de base de datos sin preguntar.

### Convenciones de código

- Los nombres del dominio van en español, igual que en [GLOSARIO.md](GLOSARIO.md): clases, tablas, columnas, rutas y variables (por ejemplo, `Reclamo`, `alicuotas`, `/api/pagos`).
- En los identificadores se escriben sin tildes ni ñ (`Alicuota`, `anio`), porque Dart no las admite. Los textos de la interfaz sí llevan tildes.
- Los estados se guardan con los mismos nombres del glosario (Nuevo, En revisión, Pagada…).

## Documentos de referencia

- [README.md](README.md): descripción, alcance y dominio.
- [GLOSARIO.md](GLOSARIO.md): definiciones del dominio.
- [RF.md](RF.md): requerimientos funcionales con su fase.
- [RNF.md](RNF.md): requerimientos no funcionales (ISO/IEC 25010:2023).
