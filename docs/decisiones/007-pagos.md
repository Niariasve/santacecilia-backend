# 007 — Alícuotas, pagos y facturas

Estado: implementado en la API; las acciones de administración y contaduría son servicios sin rutas (panel pendiente). Complementa la [002](002-interpretaciones-fase-1.md).

| Tema | Decisión |
|---|---|
| Saldo pendiente | Incluye lo que está «En revisión» y se informa aparte en `en_revision`. |
| Factura | La vista previa es el PDF cargado; la API no desglosa subtotal, IVA ni autorización. |
| Próximo cargo | La API estima el primer mes sin generar, con `estimado: true`. |
| Deuda anterior | La administración registra meses pasados por villa; quedan «Vencida». |
| Valor inicial | Alícuota general de $85,00; una villa puede tener un valor propio. Cambiarlo solo afecta cargos futuros. |
| Cuentas bancarias | Arrancan vacías; las carga la administración. |
| Titular nuevo | No ve ni paga cargos generados antes de la salida del titular anterior. |
| Orden de pago | Por fecha de generación e identificador, cargos completos. |
| Comprobante repetido | Huella exacta del archivo; no alerta si es el mismo propietario en villas distintas. |
| Archivos | Disco privado y enlaces de 5 minutos. Las facturas reemplazadas se conservan por la bitácora. |
| XML | Se lee número y fecha del comprobante del SRI; se rechaza cualquier `DOCTYPE`. |
| Plazo de validación | Cada pago guarda el plazo vigente al enviarse; un cambio solo afecta pagos posteriores. |

La generación corre con `php artisan alicuotas:generar`, programada cada hora: el servidor del piloto necesita `php artisan schedule:run` cada minuto.

## Pendiente

- Correo con la factura (RF-NT-07). Los recordatorios y el aviso de mora ya están en la [009](009-notificaciones.md).
- Exportar la cartera a Excel o PDF (panel).
- Al desvincular una villa, rechazar los pagos «En revisión».
- Verificar en PostgreSQL el índice parcial de alícuotas y los bloqueos con concurrencia real.
