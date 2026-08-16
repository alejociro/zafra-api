# Zafra — API

Backend de Zafra: plataforma SaaS multiempresa de gestión para comercios de tecnología en
Colombia. API JSON pura sobre Laravel 13.

La interfaz de usuario está en el repositorio [`zafra-frontend`](https://github.com/alejociro/zafra-frontend).

## Requisitos

| | |
|---|---|
| PHP | 8.4 (con `pdo_mysql`, `bcmath`, `intl`) |
| Composer | 2.x |
| MySQL | 8.0+ |
| Redis | 7+ (colas, caché y sesiones) |

## Puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate

mysql -uroot -e "CREATE DATABASE zafra CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
mysql -uroot -e "CREATE DATABASE zafra_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"

php artisan migrate
php artisan serve      # http://localhost:8000
```

Comprobar que todo quedó conectado:

```bash
curl http://localhost:8000/api/v1/health
# {"status":"ok","app":"Zafra","environment":"local","checks":{"database":true,"redis":true}}
```

Si `status` es `degraded`, el campo `checks` dice cuál de las dos dependencias está caída.

## Calidad

```bash
composer check      # pint --test + phpstan (nivel 6) + phpunit
composer fix        # formatea con Pint
php artisan test
```

La suite corre contra **MySQL real** (`zafra_testing`), no SQLite: el modelo depende de CHECK
constraints, columnas generadas STORED y de la semántica de `DECIMAL` de MySQL.

## Autenticación

Sanctum en modo SPA: la sesión viaja por cookie, no por token Bearer. La SPA debe llamar
`GET /sanctum/csrf-cookie` antes del primer método que muta, y enviar todas las peticiones
con `credentials: 'include'`.

Dos guards separados por diseño: `platform` (administradores del SaaS) y `web` (usuarios de
un comercio). Se declaran en `config/auth.php` durante el Hito 0, junto con sus modelos.

## Documentación

- `CONTEXTO.md` — definición de producto.
- `PLAN.md` — alcance del MVP, decisiones tomadas e hitos.
- `MODELO-DATOS.md` — esquema completo, invariantes y casos de prueba del costeo.
- `CLAUDE.md` — convenciones de código que este repositorio da por sentadas.

## Estado

Base de infraestructura lista: rutas versionadas (`/api/v1`), CORS y Sanctum configurados,
catálogo de permisos, Pint + PHPStan + PHPUnit en verde. El Hito 0 (identidad, multiempresa,
inventario y costeo) todavía no empieza.
