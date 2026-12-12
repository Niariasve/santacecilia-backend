# Santa Cecilia — Instrucciones del repositorio

## Comunicación

- Responder de forma precisa y concisa: empezar por el resultado o la acción necesaria y ampliar solo cuando haga falta para entender una decisión, un riesgo o una limitación.

## Alcance

- Implementar solo la fase 1: panel web y API REST en Laravel. Flutter se mantiene en otro repositorio; no modificarlo ni asumir qué funcionalidades ya consume.
- Antes de editar, revisar `git status`, preservar cambios ajenos y vincular la tarea con su HU, RF y RNF. Los commits de bloques completados están autorizados (ver Commits). No hacer push, despliegues ni cambios de esquema o dependencias sin autorización.

## Fuentes

- [RF](docs/contexto/RF.md): alcance y fase. [RNF](docs/contexto/RNF.md): calidad y cómo verificarla. [HU](docs/contexto/HU.md): criterios de aceptación.
- [Glosario](docs/contexto/GLOSARIO.md): términos y estados. Usar identificadores de dominio en español sin tildes ni ñ, manteniendo las convenciones nativas de Laravel.
- [CLAUDE.md](docs/contexto/CLAUDE.md): restricciones y decisiones originales. [DESIGN.md](docs/contexto/DESIGN.md): diseño del residente en Flutter, no del panel.
- [Decisiones](docs/decisiones/): consultar las reglas acordadas de entorno y las interpretaciones de fase 1. No editar los originales para resolver discrepancias. Si una discrepancia sin resolver afecta alcance, seguridad, datos o contratos, señalarla antes de implementar.

## Desarrollo y seguridad

- Compartir casos de uso y políticas entre panel y API. Autorizar en servidor por rol, vínculo vigente con la villa y autoría cuando aplique. No confiar en la villa seleccionada por el cliente.
- SQLite para desarrollo y pruebas rápidas; Supabase PostgreSQL para el piloto. Verificar migraciones, restricciones y concurrencia en PostgreSQL aislado antes del piloto. Nunca ejecutar pruebas contra producción ni usar secretos o datos personales reales en código, pruebas, logs o memoria.
- Usar Sanctum para la API móvil; para el panel, sesión web con OTP e inactividad de 30 minutos. Mantener archivos privados y emitir enlaces temporales solo después de autorizar. No duplicar reglas de negocio entre canales.
- Usar Laravel Boost local para contexto y documentación compatible. Seguir ODD y las herramientas de revisión disponibles sin cambiar la configuración global. Recuperar al inicio y resumir al cierre en Engram si el proyecto está correctamente vinculado; los acuerdos compartidos van en Git.

## Subagentes de Gentle AI

El proyecto solicita delegación explícita cuando se cumplan los criterios ODD. En tareas de implementación, identificar antes de escribir qué trabajo requiere exploración, implementación delegada o verificación independiente:

| Rol | Cuándo delegar | Modelo y esfuerzo |
| --- | --- | --- |
| `odd-explorer` | Hace falta mapear código o dependencias más allá de una inspección breve. | `gpt-6.1-luna`, `high` |
| `odd-worker` | Hay unidades de implementación independientes que justifican trabajo paralelo o se alcanza el límite de contexto de ODD. | `gpt-6.1-luna`, `high` |
| `odd-verify` | El cambio toca un riesgo concreto de ODD, después de las pruebas del implementador. | `gpt-6.1-sol`, `medium` |

Usar las asignaciones del orquestador instalado si se actualizan. Si el modelo indicado no está disponible, informar el bloqueo sin sustituirlo automáticamente. Coordinar superficies de edición disjuntas y esperar los resultados antes de continuar. Los cambios pequeños sin criterio de delegación se hacen directamente.

## Commits

- Hacer commit al completar cada bloque lógico, con su mensaje correspondiente y después de verificarlo, sin esperar a que se pida.
- Agrupar en cada bloque solo cambios lógicamente relacionados: dividir la funcionalidad en unidades pequeñas, coherentes y verificables. Ajustar el tamaño a la funcionalidad, sin un límite fijo de líneas: cada commit debe tener un propósito y poder revisarse o revertirse por separado.
- Mantener en el mismo commit el comportamiento, sus pruebas y la documentación que cambia. No mezclar cambios ajenos ni dividir una unidad solo por tipo de archivo. Usar Conventional Commits, sin atribución a IA.

## TDD y cierre

1. Convertir cada criterio de aceptación en una prueba; observar RED por falta del comportamiento, no por un error de entorno.
2. Implementar lo mínimo, observar GREEN y refactorizar sin debilitar pruebas. Cubrir accesos denegados, límites y transiciones inválidas que correspondan.
3. Ejecutar `composer test` y `php vendor/bin/pint --test`. Revisar el cambio, actualizar OpenAPI si afecta un contrato y registrar evidencia por criterio. Mantener la meta de cobertura de lógica de negocio definida en RNF-18.
4. Distinguir backend verificado de historia integrada con Flutter. Informar verificaciones pendientes; no declarar cumplido un RNF sin evidencia.
