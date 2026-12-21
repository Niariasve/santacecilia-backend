# Santa Cecilia — Backend

Backend Laravel para el panel web y la API REST de residentes de la fase 1. Flutter vive en un repositorio independiente. La [guía de integración](docs/integracion-flutter.md) detalla las operaciones disponibles y las pendientes.

## Desarrollo local

Usar PHP 8.5 (versión verificada con el lockfile), Composer y la extensión `pdo_sqlite`. Ejecutar desde la raíz:

```sh
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Generar la clave **solo al crear el entorno por primera vez**:

```sh
php artisan key:generate
```

Con `DB_CONNECTION=sqlite` y sin un `DB_URL` externo, preparar la base local e iniciar Laravel:

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --database=sqlite
php artisan serve
```

Abrir `http://127.0.0.1:8000/up` para comprobar el arranque. `.env`, el archivo SQLite y `vendor/` no se versionan. No conectar las pruebas a producción.

## Verificación

```sh
composer test
php vendor/bin/pint --test
```

Las pruebas usan SQLite en memoria. La prueba de humo comprueba `/up` y un flujo real de Sanctum con una ruta exclusiva de la prueba: rechaza solicitudes sin token y autentica un token creado en SQLite. Antes del piloto se requiere una verificación separada sobre PostgreSQL aislado.

## Laravel Boost y Codex

[Laravel Boost](https://laravel.com/docs/boost) está en las dependencias de desarrollo. En Codex, la configuración MCP del proyecto usa el siguiente bloque en `.codex/config.toml`; agregarlo sin reemplazar otra configuración local:

```toml
[mcp_servers.laravel-boost]
command = "php"
args = ["artisan", "boost:mcp"]
enabled_tools = ["database-schema", "search-docs"]
```

Abrir Codex desde la raíz del proyecto y verificar que reconozca `laravel-boost`. No registrar el MCP globalmente ni apuntarlo a un entorno real.

## Decisiones del proyecto

- [Documentos de contexto](docs/contexto/README.md) e [instrucciones para agentes](AGENTS.md)
- [Diseño del panel](DESIGN.md) y [primera unidad propuesta](docs/primera-unidad.md)

- [Correo con Brevo](docs/correo.md)
- [Entorno y autenticación](docs/decisiones/001-entorno-y-autenticacion.md)
- [Reglas operativas de fase 1](docs/decisiones/002-reglas-operativas-fase-1.md)
