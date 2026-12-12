# Alícuotas, pagos y facturas: API (HU-AL, RF-AL fase 1)

Rama `main`, sin push. Commits por bloque. Pruebas: `composer test`, `php vendor/bin/pint --test`.

## Specs
- S1. RF-AL-02/21/22, HU-AL-06: cargo «Pendiente» por villa el día 1, vence el 15 (hora de Ecuador), sin duplicados; «Vencida» al pasar la fecha; «En revisión» no vence. Valor general $85,00 o propio de la villa, en centavos.
- S2. RF-AL-04/05: estado de cuenta con saldo que incluye «En revisión» desglosado, próximo cargo estimado y cuentas bancarias (arrancan vacías). Un titular nuevo no ve cargos anteriores a la salida del previo (decisión 002).
- S3. RF-AL-06/23/24: pago de una villa, transferencia o depósito, cargos completos del más antiguo al más nuevo (fecha de generación e id), comprobante JPG/PNG 5 MB privado; pasan a «En revisión».
- S4. RF-AL-07/08/25, HU-AL-03: aprobar o rechazar entero con motivo; alerta de comprobante repetido por huella exacta, salvo mismo propietario en villas distintas.
- S5. RF-AL-01/03/12/26: configuración, cuentas, cuotas especiales con vencimiento, meses pasados, cartera filtrable. Como servicios, sin panel.
- S6. RF-AL-09/10/27/28: el contador carga PDF y XML (número y fecha desde el XML), una factura vigente por cargo, reemplazable; el residente la ve y descarga; la vista previa es el PDF.
- S7. Bitácora de pagos y decisiones; mensajes de error que dicen qué hacer.

## Tasks
- T1 (S1) esquema y generación. inline. Hecho
- T2 (S2) estado de cuenta. inline. Hecho
- T3 (S3) pagos. inline. Hecho
- T4 (S4, S5) administración. inline. Hecho
- T5 (S6) facturas. inline. Hecho
- T6 OpenAPI, decisión 007, correcciones. inline
- T7 verificación independiente. delegada

## Log
- L1 (2026-12-12): "Sí, pagos". Decidido: saldo incluye «En revisión»; vista previa = PDF; API estima el próximo cargo; registro de meses pasados; $85,00 y sin cuentas. Esquema: "si".
- L2 commit: abc5902 feat(invoices): let the accountant upload invoices per charge
- L2 commit: 333dc50 feat(payments): add administration of charges, payments and accounts
- L2 commit: b8e8a0f feat(payments): let residents see their account and register payments
- L2 commit: bc24438 feat(payments): add schema and monthly charge generation
- L3: composer test 202 aprobadas, Pint en verde. RED observado antes de administración y facturas (0/11) y de pagos (1/7).
