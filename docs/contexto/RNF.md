# Requerimientos no funcionales — App Ciudadela Santa Cecilia

Versión 1, 26 de noviembre de 2026. Clasificados según el modelo de calidad de producto de la norma ISO/IEC 25010:2023.

Los requerimientos RNF-01 a RNF-08 vienen de la Tabla 2.5 del Capítulo 2 y conservan su identificador. Los requerimientos RNF-09 a RNF-19 son nuevos.

## Seguridad

| ID | Característica | Requerimiento | Verificación | Fase |
|---|---|---|---|---|
| RNF-01 | Seguridad · Confidencialidad | El servidor deniega operaciones y acceso a registros cuando la identidad o los permisos no corresponden. | Pruebas de acceso directo y entre viviendas. | 1 |
| RNF-02 | Seguridad · Confidencialidad | Los archivos son privados. Los enlaces temporales, si se utilizan, expiran y no se emiten para recursos no autorizados. | Pruebas de acceso, denegación y expiración. | 1 |
| RNF-03 | Seguridad · Responsabilidad | Cada cambio de estado o decisión administrativa relevante conserva fecha, actor y resultado. | Comparación del historial con las acciones ejecutadas. | 1 |
| RNF-06 | Seguridad · Confidencialidad | Las contraseñas se almacenan mediante funciones de hash adecuadas; no aparecen en respuestas, registros ni texto plano. | Revisión de configuración y datos de prueba. | 1 |
| RNF-07 | Seguridad · Confidencialidad e integridad | Las comunicaciones con el backend y el almacenamiento en el entorno de piloto usan HTTPS válido. | Inspección de configuración y solicitudes. | 1 |
| RNF-13 | Seguridad · Autenticidad | Las contraseñas tienen al menos 8 caracteres e incluyen al menos una letra y un número. | Pruebas de registro y cambio de contraseña con valores que no cumplen la regla. | 1 |
| RNF-14 | Seguridad · Autenticidad | El acceso al panel web (administrador y contador) exige verificación en dos pasos con un código de un solo uso enviado por correo o SMS. | Pruebas de inicio de sesión en el panel con código correcto, incorrecto y vencido. | 1 |
| RNF-15 | Seguridad · Confidencialidad | La sesión del panel web se cierra tras 30 minutos de inactividad. La sesión de la app móvil no expira y termina solo cuando el usuario cierra sesión o la cuenta se desactiva. | Prueba de inactividad en el panel; prueba de cierre de sesión y de cuenta desactivada en la app. | 1 |

## Capacidad de interacción

| ID | Característica | Requerimiento | Verificación | Fase |
|---|---|---|---|---|
| RNF-04 | Capacidad de interacción · Autodescriptividad | Cada tarea principal presenta instrucciones, estados, confirmación de éxito y mensajes de error aplicables. | Lista de verificación por pantalla; pruebas con residentes. | 1 |
| RNF-16 | Capacidad de interacción · Aprendizaje | Al menos el 80 % de los residentes participantes completa sin ayuda las tareas principales: registrarse, registrar un reclamo, registrar un pago y consultar el estado de sus alícuotas. | Prueba de usabilidad con residentes y registro de tareas completadas sin ayuda. | 1 |
| RNF-17 | Capacidad de interacción · Inclusividad | Los textos tienen contraste suficiente con el fondo y la app respeta el tamaño de letra configurado en el teléfono sin cortar ni superponer contenido. | Revisión de contraste por pantalla y prueba con el tamaño de letra máximo del sistema. | 1 |

## Fiabilidad

| ID | Característica | Requerimiento | Verificación | Fase |
|---|---|---|---|---|
| RNF-08 | Fiabilidad · Recuperabilidad | Existe un procedimiento documentado de respaldo y restauración de datos y archivos privados. | Restaurar una copia de prueba y comprobar registros y archivos recuperados. | 1 |
| RNF-11 | Fiabilidad · Disponibilidad | El backend y el panel web están disponibles al menos el 99 % del tiempo en cada mes. | Monitoreo de disponibilidad durante el piloto y cálculo mensual. | 1 |
| RNF-12 | Fiabilidad · Recuperabilidad | La base de datos y los archivos privados se respaldan cada semana y cada respaldo se conserva 4 semanas. | Revisión de la programación de respaldos y de los respaldos disponibles. | 1 |

## Eficiencia de desempeño

| ID | Característica | Requerimiento | Verificación | Fase |
|---|---|---|---|---|
| RNF-09 | Eficiencia de desempeño · Comportamiento temporal | Las operaciones habituales (consultas, listados, registro de reclamos y pagos) responden en 2 segundos o menos en el percentil 95, sin contar el tiempo de transferencia de archivos. | Prueba de carga con la capacidad de RNF-10 y medición del percentil 95. | 1 |
| RNF-10 | Eficiencia de desempeño · Capacidad | El sistema atiende 300 usuarios registrados y 50 usuarios simultáneos sin incumplir RNF-09. | Prueba de carga con 50 usuarios simultáneos sobre una base con 300 cuentas. | 1 |

## Mantenibilidad

| ID | Característica | Requerimiento | Verificación | Fase |
|---|---|---|---|---|
| RNF-05 | Mantenibilidad · Modificabilidad | Panel y API aplican las mismas reglas; los cambios de contrato se versionan. | Pruebas de contrato e integración para ambos canales. | 1 |
| RNF-18 | Mantenibilidad · Capacidad de prueba | Las pruebas automatizadas cubren al menos el 70 % de la lógica de negocio del backend (reglas de reclamos, pagos, alícuotas y facturas). | Reporte de cobertura generado en cada integración. | 1 |
| RNF-19 | Mantenibilidad · Analizabilidad | El código del backend cumple PSR-12 (Laravel Pint) y el de la app cumple las reglas de flutter_lints. | Verificación automática en cada integración; la integración falla si hay incumplimientos. | 1 |

## Decisiones registradas

- No se bloquea la cuenta por intentos fallidos de inicio de sesión.
- No se fija una meta de puntaje SUS; la meta de usabilidad es la de RNF-16.
- La accesibilidad se limita a los criterios de RNF-17 y no exige conformidad con WCAG.

## Características de ISO/IEC 25010 no incluidas

Este documento cubre las cinco características principales para el proyecto. Adecuación funcional queda cubierta por el catálogo de requerimientos funcionales (RF.md). Compatibilidad, Flexibilidad y Seguridad física (safety) no tienen requerimientos en esta versión.
