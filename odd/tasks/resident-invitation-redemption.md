# Resident invitation redemption
Branch: `codex/resident-invitation-redemption` · Delivery: local commit, no push · Runner: SQLite in memory, `composer test`, Pint.
Scope: HU-US-02, RF-US-03/04/06 and invitation single use under RF-US-15.

## Specs

- S1: «rechazar códigos inválidos, vencidos o ya usados» without creating an account or consuming the invitation.
- S2: «consumir el código solo al completar el registro» with verified email OTP, current terms/privacy acceptance, account, and ownership in one transaction.
- S3: «Pedí aprobación antes de cambiar el esquema o agregar dependencias.» Approved scope: `resident_registration_challenges`, `user_legal_acceptances`, `users.phone`; no new dependencies.
- S4: «Usá SQLite aislado y dejá un commit local sin push.» Document the REST contract; real SMTP, PostgreSQL concurrency and Flutter integration remain separate.

## Tasks

- T1 — S1–S4 · inline · implemented and verified in SQLite; native review pending · risk 1/2/4 (schema, registration, concurrent redemption).

## Log

- L1: «Recuperá Engram para `santacecilia-backend`, leé `AGENTS.md` y revisá `773091a`. Definí el canje de la invitación para HU-US-02: rechazar códigos inválidos, vencidos o ya usados, y consumir el código solo al completar el registro. Pedí aprobación antes de cambiar el esquema o agregar dependencias. Usá SQLite aislado y dejá un commit local sin push.»
- L2: «Esta perfecto entonces continua con la implementación»
- Legal document versions and publication URLs are deployment inputs; no placeholder document or version enables registration.
- RED: three missing-endpoint failures. GREEN: 13 focused tests, 60 suite tests / 349 assertions, Pint passed. OpenAPI YAML parsed and local references resolved. Independent static verification found no blocker; independent runtime, PostgreSQL and real SMTP were not executed.
- The HTTP contract, migrations, transactional service and regression tests are delivered together because account creation must not be enabled without verification and recorded acceptance.
