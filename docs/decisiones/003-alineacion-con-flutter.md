# 003 · Alineación con el front Flutter

**Fecha:** 2026-12-12 · **Estado:** decisiones del equipo al comparar el front con los requisitos.

| Tema y fuentes | Decisión | Estado en la API |
|---|---|---|
| Código de invitación · RF-US-15, HU-US-01 | 6 caracteres, como lo usa el front, con límite de intentos fallidos. | Implementado. |
| Datos de la invitación · RF-US-03, HU-US-02 | Validar el código devuelve nombre, teléfono, correo y villa para precargar el registro. | Implementado. |
| Cédula · RF-US-03, HU-US-02 | El registro pide la cédula ecuatoriana; es válida y única entre cuentas. Se actualizan RF, HU y glosario. | Implementado; migración pendiente de verificar en PostgreSQL. |
| OTP por SMS y correo · RF-US-03/05, RNF-14 | Registro y recuperación admiten ambos canales; reemplaza el «solo correo» de 002. Basta un canal verificado para entrar. El panel sigue por correo. | Implementado con simulador; **falta elegir proveedor SMS**. |
| Sesión al registrarse · RF-US-06 | Con `device_name`, finalizar el registro entrega un token. | Implementado. |

Las copias de estos requisitos en el repositorio del front deben actualizarse allí.
