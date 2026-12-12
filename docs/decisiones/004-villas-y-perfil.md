# 004 · Asociar otra villa y editar el perfil

**Fecha:** 2026-12-12 · **Estado:** decisiones del equipo al comparar el front con los requisitos.

| Tema y fuentes | Decisión | Estado en la API |
|---|---|---|
| Quién asocia una villa · RF-US-19, HU-US-15 | Solo una cuenta cuyo correo o teléfono **verificado** coincide con el de la invitación. | Implementado. |
| Código de cuenta existente · RF-US-19, RNF-01 | La validación responde `existing_account: true` y solo la villa; el registro con ese código se rechaza. | Implementado. |
| Mensajes de error · HU-US-02, HU-US-15 | Cada error dice qué hacer; vencido, usado e inexistente se distinguen. | Implementado para el código de invitación. |
| Cambiar celular o correo · RF-US-10, HU-US-09 | Se pide la contraseña actual y el dato nuevo se verifica con un código antes de guardarlo. HU-US-09 debe actualizarse. | Implementado; migración pendiente de verificar en PostgreSQL. |
| Celular del perfil · RF-US-10 | Solo celulares ecuatorianos. El registro no cambia. | Implementado. |
| Contacto de emergencia · RF-US-10 | Opcional; si se registra, nombre y celular ecuatoriano obligatorios y parentesco opcional. | Implementado; migración pendiente de verificar en PostgreSQL. |
| Foto de perfil · RF-US-10, RNF-02 | JPG o PNG, máximo 5 MB, privada con enlace temporal; la anterior se borra. No se reprocesa. | Implementado; migración pendiente de verificar en PostgreSQL. |

Pendiente de despliegue: ejecutar `php artisan migrate`, subir `upload_max_filesize` de PHP a 5 MB o más (hoy 2 MB en desarrollo) y definir el almacenamiento privado del piloto.
