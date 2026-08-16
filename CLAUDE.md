# Zafra — API (convenciones del proyecto)

Plataforma SaaS multiempresa de gestión para comercios de tecnología en Colombia.
Este repositorio es **solo el backend**: API JSON pura. La SPA vive en `zafra-frontend`.

Documentos de referencia (en este repo, porque el modelo se implementa aquí):
`CONTEXTO.md` (producto), `PLAN.md` (alcance y decisiones), `MODELO-DATOS.md` (esquema
completo, invariantes y casos de prueba del costeo).

La skill `php-laravel-dev` (`.claude/skills/php-laravel-dev/SKILL.md`) define **cómo se
escribe Laravel** (arquitectura por capas, FormRequests, Resources, tests). Este archivo fija
las decisiones propias de Zafra. Al ser un proyecto greenfield, lo que dice aquí ES la
convención: no hay código previo que detectar.

## Stack

- **Laravel 13** (PHP 8.4), skeleton slim (`bootstrap/app.php`, sin Kernel).
- **MySQL 8** (InnoDB, utf8mb4, strict mode) — decisión razonada en `PLAN.md`, no cambiar.
- **Redis** para colas, caché y sesiones.
- API JSON pura bajo el prefijo `/api/v1` (sin Inertia, sin Blade). Auth: Sanctum SPA,
  dos guards separados: `platform` (platform_users) y `web`/comercio (users).
- Sin build de assets: este repo no tiene `package.json` ni Vite.

## Comandos

```bash
composer setup      # instalar, .env, key, migrar
php artisan serve   # http://localhost:8000
composer check      # pint --test + phpstan + phpunit  ← antes de cada commit
composer fix        # pint (formatea)
php artisan test
```

PHP 8.4 no es el `php` por defecto de la máquina de desarrollo; anteponer
`PATH="/opt/homebrew/opt/php@8.4/bin:$PATH"` si `php -v` reporta otra versión.

## Idioma

- **Todos los identificadores en inglés**: clases, métodos, variables, tablas, columnas,
  rutas, claves de permiso, claves de traducción, enums.
- **Español solo para textos visibles al usuario**, siempre vía `trans()` con claves en
  inglés (`lang/es` es el idioma base del MVP; agregar la clave en todos los idiomas
  existentes).
- Datos sembrados visibles al usuario (nombres de roles plantilla, categorías de gasto)
  van en español.
- Documentación del repo (`*.md`) y mensajes de commit: en español está bien.

## Decisiones de estilo (cierran las opciones abiertas de la skill)

- `declare(strict_types=1)` en **todos** los archivos PHP desde el día 0 (Pint lo aplica).
- Inyección por constructor con promoted properties `private readonly`.
- **Actions** (`app/Actions`, método `execute()`) como capa principal de negocio.
  Services solo para integraciones externas o lógica que exige mock por interfaz.
  Repositories solo donde aporten (consultas complejas reutilizadas); CRUD simple va
  directo al modelo.
- Tests con atributos de PHPUnit (`#[Test]`, `#[DataProvider]`) y métodos en
  `snake_case`: `it_creates_a_sale()`. Feature tests en `tests/Feature/<módulo>`.
  Los que tocan base de datos extienden `Tests\DatabaseTestCase`.
- La suite corre contra **MySQL real** (`zafra_testing`), nunca SQLite: el modelo depende
  de CHECK constraints, columnas generadas STORED y de la semántica de DECIMAL de MySQL.
- Autorización con Gates propios (NO Spatie — ver `MODELO-DATOS.md` §8) y el atributo
  `#[Authorize]` de Laravel 13 o `authorize()` en el FormRequest, uno solo por módulo.
- Enums PHP respaldados (`string`) para estados; sus valores coinciden con los CHECK de la BD.

## Reglas que no se negocian

1. **Multiempresa**: toda tabla operativa lleva `merchant_id`; global scope de Eloquent
   siempre activo + middleware que resuelve el comercio desde el usuario autenticado.
   Ninguna ruta de comercio recibe `merchant_id` por URL ni por payload.
2. **Nada se borra**: anulación con `voided_at`, `voided_by`, `void_reason`.
   `inventory_movements` y `audit_logs` son append-only (solo INSERT).
3. **El stock es derivado**: `SUM(batches.remaining_quantity)`. Jamás un campo editable.
4. **Dinero en `DECIMAL`** (15,2 montos; 15,4 costos unitarios; 12,4 tasas). Nunca float.
   Reglas de redondeo y prorrateo en `MODELO-DATOS.md` §5 — el residuo del prorrateo se
   asigna al ítem de mayor subtotal, la suma debe ser exacta.
5. **Fechas en UTC con `DATETIME(3)`** (nunca `TIMESTAMP`). Conversión a la zona del
   comercio solo en presentación.
6. **Tasas de cambio congeladas**: se guardan en la compra y el lote, jamás se recalculan.
   `total_cost` y `profit` de una venta son fotografías, no se recalculan.
7. **Idempotencia** en ventas, compras y abonos vía `idempotency_keys`
   (misma clave + mismo hash → respuesta guardada; hash distinto → 409).
8. **Escrituras de inventario atómicas**: lote + movimiento en la misma transacción,
   consumo de lotes con `SELECT ... FOR UPDATE`.
9. **Autorización por permiso, nunca por rol**: `$user->can('sales.void')`, jamás
   preguntar por el nombre del rol. Campos de costo/utilidad se OMITEN del JSON
   (en el Resource) si el usuario no tiene `costs.view`/`profit.view`.
10. **Unicidad condicional en la BD**, no en código: columna generada `STORED` que vale
    `NULL` cuando no aplica + índice único (ej. `active_serial` en `units`).
11. **Migraciones pequeñas y reversibles**; estructura separada de rellenos de datos
    (MySQL no tiene DDL transaccional).
12. Los **invariantes** de `MODELO-DATOS.md` §4 y los casos C1–C11 (§6) y P1–P9 (§8.7)
    tienen prueba automatizada; el costeo se escribe test-first contra esos números.

## Contrato con la SPA

Cambiar cualquiera de estos puntos rompe `zafra-frontend`; se coordina en ambos repos:

- Prefijo `/api/v1`. Errores con `{ message, code, errors }`.
- Los `DECIMAL` se serializan como **string**, nunca como número.
- Los campos de costo y utilidad **no se envían** cuando falta el permiso (no se envían
  ocultos: se omiten del JSON).
- Fechas en UTC ISO-8601.
- `Idempotency-Key` obligatorio en ventas, compras y abonos; hash distinto → 409.
- El `merchant_id` nunca viaja por URL ni por payload: se resuelve desde la sesión.

## Estado actual

Base de infraestructura lista y verificada (`/api/v1/health` responde con MySQL y Redis en
verde). **El Hito 0 aún no empieza**: no hay migraciones de negocio, ni guards declarados en
`config/auth.php`, ni modelos. Ver `PLAN.md` §3 para el orden de trabajo.
