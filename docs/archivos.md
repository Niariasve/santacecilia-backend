# Archivos privados

Las fotos de perfil, de reclamos y de publicaciones, los comprobantes y las facturas se guardan en un solo disco privado (RNF-02). La API autoriza primero y después entrega un enlace firmado de 5 minutos.

- **Desarrollo y pruebas:** `PRIVATE_FILES_DRIVER=local`, en `storage/app/private`.
- **Producción:** `PRIVATE_FILES_DRIVER=s3`, en un bucket privado de Supabase Storage. El disco de Railway se borra en cada despliegue.

## Configurar Supabase Storage

1. En **Storage**, crear el bucket `santacecilia-privado` con la opción **Public bucket** desactivada.
2. En **Storage → S3**, activar la conexión por protocolo S3 y copiar el endpoint y la región.
3. Crear una clave de acceso S3. Da acceso a todos los buckets y omite las reglas RLS: solo va en las variables del servidor, nunca en la app ni en Git.
4. Agregar las variables en Railway y desplegar:

| Variable | Valor |
|---|---|
| `PRIVATE_FILES_DRIVER` | `s3` |
| `AWS_ENDPOINT` | `https://<proyecto>.storage.supabase.co/storage/v1/s3` |
| `AWS_DEFAULT_REGION` | La región que muestra Supabase |
| `AWS_BUCKET` | `santacecilia-privado` |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` |
| `AWS_ACCESS_KEY_ID` | Clave de acceso S3 |
| `AWS_SECRET_ACCESS_KEY` | Secreto de la clave S3 |

Para comprobarlo, subir una foto de perfil, volver a desplegar y confirmar que la foto sigue visible. Si una subida falla, la API responde 503 y el motivo queda en el log.

Los archivos guardados antes en el disco del servidor no se copian al bucket.
