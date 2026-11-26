# 001 · Entorno local y autenticación

**Fecha:** 2026-11-26 · **Estado:** alcance y herramientas confirmados; configuración pendiente.

Este repositorio se inicia desde cero y entrega **Laravel: panel web y API REST de la fase 1**. Flutter vive en su [repositorio independiente](https://github.com/mfalvarezzr/santacecilia-frontend); este backend no modifica ni presupone el estado de ese cliente.

| Decisión | Motivo y límite | Cómo cambiarla o verificarla |
|---|---|---|
| **SQLite para desarrollo local y la suite rápida. Supabase PostgreSQL para el piloto, según el stack del proyecto.** | SQLite simplifica el arranque. Un resultado verde en SQLite no verifica las migraciones, los bloqueos ni la concurrencia de PostgreSQL. | Cambiar la conexión por entorno sin poner credenciales en Git. Antes del piloto, ejecutar migraciones y pruebas focalizadas en PostgreSQL aislado, especialmente consumo simultáneo de invitaciones, unicidad de cargos y carreras entre registro de pago, revisión y desvinculación. No usar producción para pruebas. |
| **Laravel Sanctum para autenticar Flutter.** | Tokens revocables por dispositivo. La sesión móvil no tiene vencimiento automático en fase 1 (RNF-15). El cierre de sesión revoca el token usado; la desactivación revoca todos los tokens de la cuenta. | Para cambiar el mecanismo, documentar el impacto en OpenAPI, acordar la transición con Flutter y repetir las pruebas de revocación, aislamiento y compatibilidad. Un token no reemplaza las políticas de rol, villa y autoría. |
| **Sesión web nativa de Laravel para el panel.** | Cookie con protección CSRF, segundo paso obligatorio para administrador y contador, y cierre después de 30 minutos de inactividad (RNF-14/15). Panel y API comparten casos de uso y políticas, no credenciales ni reglas duplicadas. | Si se decide que el panel debe consumir REST literalmente, registrar el cambio de interfaz y comprobar la misma autorización y comportamiento en ambos canales antes de migrarlo. |
| **Laravel Boost como dependencia de desarrollo.** | Usar su MCP de Codex para consultar documentación compatible y revisar el contexto de la app, una vez que exista el proyecto. **No está instalado ni activo en el backend todavía.** | Después de crear Laravel, elegir una versión compatible, configurar Boost para este proyecto y verificar que Codex pueda invocar una herramienta de lectura. Revisar el diff de archivos generados y conservar las reglas del equipo y de Gentle AI. No modificar configuración global. |

**Referencias:** RNF-01, RNF-05, RNF-14/15; [Laravel Sanctum](https://laravel.com/docs/sanctum); [Laravel Boost](https://laravel.com/docs/boost).
