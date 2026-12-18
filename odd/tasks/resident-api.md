# Resident REST API
Branch: `codex/resident-api` · Delivery: local changes only, ask-on-risk if publishing is requested later.
Runner: SQLite in memory, `composer test`, Pint, OpenAPI validation. Working estimate: over 400 authored lines across all cuts. Deployment and Flutter changes are excluded.

## Specs

- S1. «Conservar `validate`, `challenge` y `complete` como rutas compatibles y exponer el mismo flujo bajo `/api/v1`». Verify both prefixes, a shared throttle and the full invitation/OTP/legal flow (HU-US-02; RF-US-03/04/06/15; RNF-05/06/13).
- S2. «Implementar bajo `/api/v1` login, logout, recuperación por OTP, `GET /me` y `GET /villas`». «Login por correo o teléfono normalizado y único entre residentes activos; recuperación solo por correo verificado». Verify real Sanctum tokens and current/all-token revocation (HU-US-03/13/14/15; RF-US-05/11/17/20/21; RNF-01/05/13/15).
- S3. «Los controladores REST y el panel reutilizan casos de uso y políticas de Laravel. El servidor verifica rol, vínculo vigente con la villa y autoría según la operación. Una cuenta de administrador o contador no obtiene acceso móvil» (HU-US-10; RF-US-11/20; RNF-01/05).
- S4. «Edición de perfil, asociación de otra villa sin crear una cuenta, publicaciones, reacciones, comentarios, reportes y “Enterado”» (HU-US-09/15, HU-FN-01/04 and related RF).
- S5. «Creación privada con hasta tres fotos, plazo fijado al crear, historial, conversación y calificación. Consultar no cambia el estado y un reclamo final no se reabre» (HU-TK-01–07 and related RF).
- S6. «Estado de cuenta por villa, comprobantes para cargos completos elegibles del más antiguo al más nuevo, y facturas privadas. El nuevo titular no hereda el historial ni los saldos del anterior» (HU-AL-01–10 and related RF, RNF-01/02).
- S7. «Historial y lectura de avisos, exportación personal y solicitudes a administración. Incorporar la bitácora desde el primer corte que genere eventos auditables» (HU-NT-01–03, HU-AU-01/02/04 and related RF, RNF-03).
- S8. «Cada corte se vincula a sus HU, RF y RNF y se entrega con pruebas locales en SQLite, `composer test`, Pint y OpenAPI actualizado». Supply a local guide for Flutter with synthetic data, available/pending operations and no credentials.
- S9. «Los cambios de esquema requieren autorización separada». Local backend results are not evidence of Flutter integration or pilot readiness.

## Tasks

- T1 · S1/S8 · inline: shared versioned routes and contract regression · locally verified, no commit.
- T2 · S2/S3/S8 · inline: existing-schema API authorization, `/me`, `/villas`, current-device logout · locally verified; independent runtime unavailable, native review approved and acknowledged.
- T3a · S2/S3/S8/S9 · inline: authentication schema, legacy phone backfill and rollback · locally verified in `2634498`; independent static verification, isolated independent runtime unavailable.
- T3b · S2/S3/S8 · inline: sign-in and persist normalized phones at registration · `ac47678`; native review approved and acknowledged.
- T3c · S2/S3/S8 · inline: resident email OTP recovery · partial, local checks passed but independent review did not finish.
- T3d · S2/S3/S7/S8/S9 · inline: auditable account deactivation and last-villa unlink, including all-token revocation · resumed on request 2026-12-17; no schema needed (the audit trail exists); see docs/decisiones/010-vinculos.md.
- T4 · S3/S4/S7/S8/S9 · pending: resident profile, villa association, publications and applicable audit hooks.
- T5 · S3/S5/S7/S8/S9 · pending: claims and their shared panel transitions.
- T6 · S3/S6/S7/S8/S9 · pending: statements, payments, invoices and shared panel operations.
- T7 · S3/S7/S8/S9 · pending: notifications, privacy and audit views.

## Log

### L1 — Original request

PLEASE IMPLEMENT THIS PLAN:
# API de residentes de Santa Cecilia

**Alcance registrado en Engram:** me concentro en la arquitectura, construcción, pruebas y documentación de la API Laravel. **Vos te encargás del hosting y del despliegue** cuando la API esté lista. Flutter es solo para residentes; administración y contabilidad quedan en el panel web. No voy a modificar el repositorio Flutter.

## Arquitectura y primer corte

- **Partir del registro existente.** Conservar `validate`, `challenge` y `complete` como rutas compatibles y exponer el mismo flujo bajo `/api/v1`. Documentar lo que Flutter debe ajustar: invitación de 24 caracteres, OTP de 6 dígitos enviado al correo de la invitación, aceptación legal versionada y registro sin inicio de sesión automático.
- **Agregar sesión y villas.** Implementar bajo `/api/v1` login, logout, recuperación por OTP, `GET /me` y `GET /villas`. Login por correo o teléfono normalizado y único entre residentes activos; recuperación solo por correo verificado. Sanctum emite un token por dispositivo: logout revoca el presentado y desactivar la cuenta o desvincular su última villa revoca todos.
- **Compartir reglas, no interfaces.** Los controladores REST y el panel reutilizan casos de uso y políticas de Laravel. El servidor verifica rol, vínculo vigente con la villa y autoría según la operación. Una cuenta de administrador o contador no obtiene acceso móvil.

## Resto de la fase 1

| Corte | Qué entrega la API |
|---|---|
| Perfil, varias villas y Noticias | Edición de perfil, asociación de otra villa sin crear una cuenta, publicaciones, reacciones, comentarios, reportes y «Enterado». |
| Reclamos | Creación privada con hasta tres fotos, plazo fijado al crear, historial, conversación y calificación. Consultar no cambia el estado y un reclamo final no se reabre. |
| Alícuotas, pagos y facturas | Estado de cuenta por villa, comprobantes para cargos completos elegibles del más antiguo al más nuevo, y facturas privadas. El nuevo titular no hereda el historial ni los saldos del anterior. |
| Notificaciones y privacidad | Historial y lectura de avisos, exportación personal y solicitudes a administración. Incorporar la bitácora desde el primer corte que genere eventos auditables. |

## Verificación y entrega

- **Cada corte** se vincula a sus HU, RF y RNF y se entrega con pruebas locales en SQLite, `composer test`, Pint y [OpenAPI](C:/Users/VICTUS/Documents/Espol/integradora/santacecilia-backend/docs/openapi.yaml) actualizado. El primer recorrido debe demostrar **invitación → registro → login → villas → logout → `401` con el token revocado**, además de denegar acceso a otra villa y a roles del panel.
- **Para tu compañero y su IA:** entregar una guía con configuración local, datos sintéticos, ejemplos de solicitudes y errores, y una lista de operaciones listas y pendientes. OpenAPI manda sobre los mocks. La entrega no incluye credenciales reales ni requiere elegir un proveedor.
- **Separar la evidencia:** una API verificada localmente no equivale a Flutter integrado ni a piloto validado. Laravel Cloud, PostgreSQL y las verificaciones de piloto no bloquean esta entrega. Los cambios de esquema requieren autorización separada; todavía no se inició la implementación.

### L2 — Registration aliases

- `php artisan test --filter=ResidentRegistrationTest`: RED (five missing-route `404`s, legacy scenarios succeeded); GREEN (10 tests / 177 assertions). Both prefixes dispatch the same handlers, persisted challenge and throttle buckets.

### L3 — Protected resident routes and local handoff

- `php artisan test --filter=ResidentMobileAccessTest`: RED (five missing-route `404`s); GREEN including the independent verifier's regression probe (6 tests / 20 assertions). Real SQLite personal access tokens; panel roles, browser sessions, wrong token scope and unverified accounts denied; per-device logout revokes only the presented token.
- `composer test`: 77 tests / 513 assertions on SQLite in memory. Pint passed. Existing YAML parser resolved OpenAPI references and matched all 9 documented methods against Laravel's routes. `git diff --check` passed.
- Risk item 2 (authentication and current villa authorization). Independent static verification found no candidate-caused blocker; isolated independent runtime probes did not run because the scratch directory became inaccessible between executions. Native assessment high; consent pending for the local candidate. No source normalization after preflight.
- No schema changes, dependency changes, commits, hosting, or Flutter edits. Public login, phone uniqueness, recovery and revocation on deactivation are not implemented; T3 needs separate schema authorization before proceeding. The full sign-in flow and Flutter integration are unverified.
- L4: User granted native review. Security, readability and reliability found no blockers; approval acknowledged and the review authority consumed. No candidate changes required.
- L5: «Antes que nada has commit de los cambios que hemos hecho hasta ahora. Solamente ahí continua con los cambios propuestos.» Saved T1/T2 in `3e11dab` before starting T3. Added the approved schema only; login, account-state transitions, and recovery handlers are still pending. SQLite RED confirmed missing schema; GREEN: 2 focused tests, 79 suite tests / 515 assertions, Pint passed. PostgreSQL and migration against existing data remain unverified.
- L6: «Listo, has lo que falta y no olvides hacer uno varios commits para representar representar unidades más pequeñas y no avances gigantes. Si puedes añade eso en el AGENTS, que los commits deben ser relativamente pequeños dependiendo del tamaño de la funcionalidad esto para mantener los cambios mas atomaticos y con mejor tracking». Commit conventions documented in `38bdf7f`. Added SQLite legacy data, rollback, and duplicate checks; 4 focused tests / 8 assertions. Independent static check found no blocker; its runtime could not bootstrap vendor. PostgreSQL remains unverified.
- L7: Login and post-registration phone persistence. Login RED: endpoint absent; GREEN: real tokens issued and accepted. Independent review found that disabled phone login returned 401; reproduced and fixed, giving active matches precedence over historical ones. Focused 2 tests / 14 assertions; suite 83 tests / 538 assertions; Pint and all 10 OpenAPI route matches passed. Recovery and account state transitions are separate follow-up units.
- L8: Native review of login/schema approved and acknowledged. Duplicate phone already mapped to 422; regression proved it and is recorded in `4ef0b34`. Clarified login input in OpenAPI. Timing equivalence and duplicated normalization remain advisories. Recovery RED 404; GREEN 1/13, complete suite 85/557, Pint and 12 route-contract matches. Uses an encrypted mail job and SQLite replay/attempt checks. Independent reviewer did not complete; no review claim. Deactivation, all-token revocation and audit storage are not delivered.
- L9: «Por ahora deja esa última tarea como pendiente, que quede registrado para poder retomarla más tarde.» Deferred T3d only; no implementation or audit migration authorized.
