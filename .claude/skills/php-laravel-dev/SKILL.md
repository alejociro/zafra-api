---
name: php-laravel-dev
description: Guía para desarrollar en cualquier proyecto PHP/Laravel (10–13) — endpoints, rutas, middleware, FormRequests, Actions/Services, Repositories, Eloquent y queries, API Resources, excepciones, jobs, traducciones y tests. Úsala al crear features, corregir bugs, refactorizar o escribir tests en código PHP/Laravel. Prioriza detectar y seguir las convenciones del proyecto en el que se está trabajando antes de aplicar cualquier default.
version: 2.0.0
---

# Desarrollo PHP / Laravel

Guía transversal para trabajar en cualquier proyecto Laravel. Combina la documentación oficial
(Laravel 13.x) con patrones de arquitectura por capas que ya están probados en producción.

---

## Regla cero: el proyecto manda

**Antes de escribir una sola línea, detectar cómo hace las cosas este repositorio.** Los defaults de
esta guía solo aplican cuando el proyecto no tiene una convención propia. Un archivo nuevo que no se
parece a sus vecinos es un error, aunque siga "las buenas prácticas".

```bash
# Versión de Laravel y PHP
grep -E '"(php|laravel/framework)"' composer.json

# ¿Skeleton slim (Laravel 11+) o legacy con Kernel?
ls bootstrap/app.php app/Http/Kernel.php 2>/dev/null

# ¿Se usa strict_types? ¿final? (contar, no asumir)
grep -rl "declare(strict_types" app | wc -l; find app -name '*.php' | wc -l

# Herramientas de estilo y análisis estático
ls .php-cs-fixer.php pint.json phpstan.neon* rector.php 2>/dev/null
sed -n '/"scripts"/,/}/p' composer.json

# Arquitectura: ¿Actions? ¿Services? ¿Repositories? ¿Eloquent o Entities?
ls app
```

Después, **leer el archivo hermano más cercano** al que se va a crear (el controlador del módulo de
al lado, su FormRequest, su test) y copiar su forma: nombres, orden de métodos, tipo de retorno,
estilo de aserciones.

Preguntas cuya respuesta cambia todo lo demás:

| Pregunta | Dónde se ve |
|---|---|
| ¿`declare(strict_types=1)` o no? | `grep -rl` sobre `app/` |
| ¿Eloquent o Entities + Query Builder? | `app/Models` vs `app/Entities` + `app/Repositories` |
| ¿Repositorios por interfaz o por helper estático? | `app/Contracts` + bindings en `AppServiceProvider` vs `RepositoryHelper::forX()` |
| ¿Respuesta estándar propia? | busca `ApiResponse`, `Status::quickOk`, macros en `ResponseServiceProvider` |
| ¿Nombres de test `testItCan…` o `snake_case` con `#[Test]`? | abrir cualquier test de `tests/Feature` |
| ¿Changelog obligatorio? | existencia de `changelog.md` / `CHANGELOG.md` con sección `Unreleased` |

---

## Versiones y estructura

| Laravel | PHP | Notas |
|---|---|---|
| 11 | 8.2 – 8.4 | Introduce el skeleton slim: `bootstrap/app.php`, sin `app/Http/Kernel.php` |
| 12 | 8.2 – 8.5 | Bugfixes hasta ago-2026 |
| 13 | 8.3 – 8.5 | Publicado 17-mar-2026. AI SDK, JSON:API resources, atributos PHP ampliados, `Queue::route`, `Cache::touch`, búsqueda vectorial |

En el skeleton slim, middleware y manejo de excepciones se configuran en `bootstrap/app.php`:

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php', api: __DIR__ . '/../routes/api.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['tenant' => EnsureTenant::class]);
        $middleware->appendToGroup('api', ThrottleRequests::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn (DomainException $e) => ApiResponse::quickFailed($e->getMessage()));
    })
    ->create();
```

Muchos proyectos en producción siguen con `app/Http/Kernel.php` y `app/Exceptions/Handler.php`
aunque estén en Laravel 12/13: **no migrar el skeleton como efecto colateral de otra tarea.**

---

## Arquitectura: el flujo de una petición

```
routes/*.php
  → Middleware              (autenticación, contexto, throttling, idempotencia)
  → FormRequest             (validación + autorización)
  → Controller              (delgado: orquesta, no decide reglas de negocio)
      → Action              (una operación de negocio, método execute())
      → Service             (lógica multi-paso / integración externa, tras una interfaz)
      → Repository / Model  (acceso a datos)
  → API Resource            (forma de la respuesta)
  → Exception handler       (forma de los errores)
```

Cada capa hace una sola cosa. Regla práctica: el controlador no arma queries, la Action no toca
`Request`, el Resource no consulta la base de datos, el Repository no aplica reglas de negocio.

### Cuándo usar cada pieza

- **Action** — una operación discreta y nombrada (`CreateMerchantAction`, `LinkStoreAction`) con más
  de un paso, o reutilizable desde varios puntos de entrada (controller web + API + job).
  Punto de entrada `execute()`. Si el controlador resuelve en dos líneas, **no** crear una Action.
- **Service** — lógica compleja que coordina varios repositorios o sistemas externos, o que se
  necesita mockear por interfaz en tests. No envolver un CRUD simple en un Service.
- **Repository** — acceso a datos. Por interfaz (`CategoryRepository` ← `EloquentCategoryRepository`,
  ligados en `AppServiceProvider`) cuando se quiere sustituir la implementación en tests; directo al
  modelo cuando no aporta nada.
- **DTO / Data Object** — cuando un array asociativo viaja por tres capas y nadie sabe qué contiene.
- **Helper** — clase `abstract` con métodos estáticos, para utilidades sin estado.

---

## Convenciones de nombres

| Tipo | Patrón | Ejemplo |
|---|---|---|
| Controller | `{Entidad}Controller` | `CategoryController` |
| Single action controller | verbo + sustantivo, método `__invoke` | `ProvisionServer` |
| Action | `{Verbo}{Entidad}Action` o `{Entidad}{Verbo}Action` (seguir el repo) | `CreateMerchantAction`, `LinkStoreAction` |
| Service | interfaz `{Nombre}Service` + impl. `{Nombre}ServiceImpl` | `BillService` / `BillServiceImpl` |
| Repository | interfaz `{Nombre}Repository` + impl. `Eloquent{Entidad}Repository` | `CategoryRepository` / `EloquentCategoryRepository` |
| Form Request | `{Verbo}{Entidad}Request` | `StoreCategoryRequest`, `UpdateMerchantRequest` |
| API Resource | `{Entidad}Resource` / `{Entidad}Collection` | `LinkResource`, `CustomerCollection` |
| Helper | `{Tema}Helper`, `abstract`, métodos estáticos | `DateHelper`, `MoneyHelper` |
| Trait | `Has{Feature}` / `Uses{Feature}` | `HasQuickSearch`, `UsesTenantConnection` |
| DTO | sufijo `Data` | `EloquentSearchData`, `BillSettleData` |
| Excepción | `{Caso}Exception` + constructores estáticos `for…()` | `BadFormedRequestException::forInvalidToken()` |
| Enum | PascalCase, casos PascalCase | `BinType::BrandToken` |
| Job | `{Verbo}{Objeto}Job` / `{Verbo}{Objeto}` | `ProcessEbusSyncConciliationJob` |
| Test | `{Sujeto}Test`, en `tests/Feature/<ruta espejo del controlador>` | `MerchantApiTest` |

---

## Reglas de código

### Tipado

Parámetros y retornos **siempre** tipados. Nada de `mixed` cuando el tipo se conoce; `?Tipo` para
opcionales.

```php
public function execute(array $data): Customer
public function getById(int $id): ?Category
private function normalize(string $value): string
```

Promoción de constructor con `readonly` para dependencias inyectadas — es el idioma dominante:

```php
public function __construct(
    private readonly LinkRepository $links,
) {}
```

`declare(strict_types=1)` **solo si el proyecto ya lo usa de forma generalizada**. Añadirlo a un
archivo suelto de un codebase que no lo usa introduce incoherencias de tipo en tiempo de ejecución.
Lo mismo con `final`: si el repo casi no lo usa, no empezar a usarlo en un archivo aislado.

### Nombres de variables — el código debe leerse como lo que hace

El nombre comunica **qué representa el valor**, no su tipo técnico. Crítico en algoritmos de varios
pasos, criptografía o cualquier transformación encadenada.

```php
// MAL — ¿qué es $k? ¿$d? ¿$inner?
$k = self::decodeBase64($envelope['k'] ?? '');
$d = self::decodeBase64($envelope['d'] ?? '');
openssl_private_decrypt($k, $aesKey, $private, OPENSSL_PKCS1_OAEP_PADDING);
$inner = json_decode($plaintext, true);

// BIEN — cada nombre dice qué es en este contexto
$encryptedAesKey  = self::decodeBase64($envelope['k'] ?? '');
$encryptedPayload = self::decodeBase64($envelope['d'] ?? '');
openssl_private_decrypt($encryptedAesKey, $aesKey, $rsaPrivateKey, OPENSSL_PKCS1_OAEP_PADDING);
$payload = json_decode($decryptedJson, true);
```

El listón no es "funciona y tiene type hints", es: **¿alguien que no conoce la implementación
entiende cada paso solo leyéndolo?** Evitar variables de una letra, abreviaturas no universales y
nombres genéricos (`$data`, `$result`, `$item`, `$tmp`) cuando existe uno más preciso.

### Claridad lógica — early returns

```php
// MAL
if ($bill->isPaid()) {
    return false;
} else {
    return $this->settle($bill);
}

// BIEN
if ($bill->isPaid()) {
    return false;
}

return $this->settle($bill);
```

Guard clauses arriba, camino feliz sin anidar. Ternarios solo cuando aclaran, no para ahorrar líneas.

### Cada línea justifica su existencia

- Si una condición solo permite un resultado, sobra.
- Si una variable se asigna únicamente para retornarse en la línea siguiente, sobra.
- Si una validación protege de algo que no puede ocurrir en ese camino, sobra.
- La solución a "el token solo debe venir del header" no es validar que no vino del body: es no
  leerlo del body.

### Reutilizar antes de crear

Antes de escribir una función nueva, buscar:
un Helper existente, un trait, un scope o método de repositorio, o algo nativo
(`Str::`, `Arr::`, `collect()`, `Carbon`, `data_get()`, `firstOrCreate()`, `updateOrCreate()`).
Crear una abstracción nueva solo si se va a reutilizar o si mejora la claridad de verdad — tres
líneas explícitas son mejores que un helper prematuro llamado una sola vez.

---

## Controladores

Delgados, con tipo de retorno declarado, dependencias por constructor y FormRequest/Action por
parámetro.

```php
class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepository $categories,
    ) {}

    public function store(StoreCategoryRequest $request, CreateCategoryAction $action): JsonResponse
    {
        $category = $action->execute($request->validated());

        return ApiResponse::quickCreated(trans('categories.created'), [
            'data' => CategoryResource::make($category)->resolve(),
        ]);
    }

    public function index(SearchCategoryRequest $request): JsonResource
    {
        return CategoryCollection::make($this->categories->search($request->validated()));
    }
}
```

- Sin `try/catch` genéricos: dejar que el handler de excepciones dé forma al error. Capturar solo
  cuando hay una acción de recuperación concreta.
- Rutas REST estándar → `Route::resource` / `Route::apiResource`. Rutas RPC (`/x/search`, `/x/settle`)
  son legítimas si es la convención del proyecto.
- Autorización: `$this->authorize('update', $model)` en el controlador, o `authorize()` en el
  FormRequest, o el atributo `#[Authorize]` (Laravel 13). Una sola de las tres, coherente en el módulo.

Laravel 13 permite declarar middleware y autorización con atributos:

```php
use Illuminate\Routing\Attributes\Controllers\{Authorize, Middleware};

#[Middleware('auth')]
class CommentController
{
    #[Middleware('subscribed', except: ['index'])]
    #[Authorize('create', [Comment::class, 'post'])]
    public function store(Post $post) { /* ... */ }
}
```

En Laravel 11/12 el equivalente es implementar `HasMiddleware` con el método estático `middleware()`.
Usar atributos **solo si el proyecto ya los usa**; mezclar estilos dentro de un mismo repo es peor
que el estilo antiguo consistente.

---

## FormRequests

Toda validación de entrada vive aquí, nunca en el controlador.

```php
class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Category::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', Rule::unique('categories', 'slug')],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ];
    }

    protected function prepareForValidation(): void   // normalizar ANTES de validar
    {
        $this->merge(['slug' => Str::slug($this->input('slug') ?? $this->input('name'))]);
    }

    protected function passedValidation(): void       // derivar/resolver DESPUÉS de validar
    {
        $this->merge(['parent' => Category::find($this->input('parent_id'))]);
    }

    public function after(): array                    // validaciones cruzadas
    {
        return [function (Validator $validator): void {
            if ($this->overlapsExistingRange()) {
                $validator->errors()->add('range', trans('validation.range_overlap'));
            }
        }];
    }

    public function messages(): array { /* ... */ }
    public function attributes(): array { /* ... */ }
}
```

- Reglas como **array** (`['required', 'max:80']`), no string con pipes: componen mejor y aceptan
  objetos `Rule`.
- Jerarquía `Base{Entidad}Request` abstracta con reglas comunes + `Create`/`Update`/`Search` que
  añaden `required`, cuando varias operaciones comparten el mismo esquema.
- Consumir siempre `$request->validated()` (o `safe()->only([...])`), nunca `$request->all()`.
- Detener en el primer fallo: `#[StopOnFirstFailure]` (Laravel 13) o `protected $stopOnFirstFailure = true`.
- Reglas complejas: clase en `app/Rules` (`make:rule`) o closure `function ($attribute, $value, $fail)`.

---

## Eloquent y consultas

### Modelo

```php
class Category extends Model
{
    protected $fillable = ['name', 'slug', 'parent_id'];

    protected function casts(): array   // Laravel 11+; en repos antiguos: protected $casts = [...]
    {
        return [
            'published_at' => 'datetime',
            'settings' => 'array',
            'status' => CategoryStatus::class,
        ];
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
```

Preferir `$fillable` explícito sobre `$guarded = []`. Constantes de estado en el modelo
(`Category::STATUS_ACTIVE`) o un enum respaldado.

### Consultas

```php
// Solo las columnas necesarias
Category::query()->select(['id', 'name', 'slug'])->orderBy('name')->get();

// Eager loading para evitar N+1 (nunca consultar dentro de un loop)
Microsite::query()
    ->select(['id', 'name'])
    ->with(['categories:id,name,microsite_id'])
    ->get();

// Filtros opcionales sin cadenas de if
$query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status));

// Volúmenes grandes: no cargar todo en memoria
Payment::query()->where('status', 'PENDING')->chunkById(500, fn ($rows) => /* ... */);
foreach (Payment::query()->lazy() as $payment) { /* ... */ }
```

Query builders personalizados (`newEloquentBuilder`) o scopes locales para encapsular filtros
reutilizables. Escrituras que deben ser atómicas dentro de `DB::transaction(...)`.

Activar el modo estricto de Eloquent en desarrollo detecta N+1 y asignaciones silenciosas:

```php
// AppServiceProvider::boot()
Model::preventLazyLoading(! $this->app->isProduction());
Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
```

---

## API Resources

```php
class LinkResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'amount' => $this->amount,
            'microsite' => MicrositeResource::make($this->whenLoaded('microsite')),
            'internal_notes' => $this->when($request->user()->isAdmin(), fn () => $this->notes),
        ];
    }
}
```

- `whenLoaded()` para relaciones (nunca disparar una consulta desde el Resource), `when()` para
  campos condicionales.
- Colecciones: `class LinkCollection extends ResourceCollection` — Laravel resuelve el Resource por
  convención de nombre; usar `$collects` si el nombre no coincide.
- La estructura del Resource debe ser **espejo** de la que valida el FormRequest: mismos nombres,
  mismo anidamiento.
- Metadatos/paginación: sobrescribir `toArray()` de la colección o `with()`. Si el proyecto tiene una
  colección base (`SearchBaseCollection`), extenderla en vez de repetir el bloque de paginación.

---

## Errores y excepciones

Excepciones de dominio propias, con **constructores estáticos que nombran el caso**:

```php
class BadFormedRequestException extends DomainException
{
    public static function forInvalidDateRange(int $max, int $diff): self
    {
        return new self(trans('errors.bad_date_range', ['max' => $max, 'days' => $diff]), 400);
    }
}

throw BadFormedRequestException::forInvalidDateRange(90, $diff);
```

Ventajas: el `throw` se lee como la regla de negocio y el mensaje no se duplica por el código.

La respuesta de error se centraliza en un solo sitio — `bootstrap/app.php` (`withExceptions`), el
`Handler`, o una cadena de clases "behaviour" que resuelven formato y código HTTP. Nunca construir la
respuesta de error a mano en cada controlador.

Mensajes siempre vía `trans()`, y la clave nueva se agrega **en todos los idiomas** que tenga el
proyecto (`lang/{en,es,…}`), no solo en el propio.

---

## Middleware, jobs y colas

```php
class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! $request->tenant()?->isActive()) {
            throw ServiceUnavailableException::forInactiveTenant();
        }

        return $next($request);
    }
}
```

- Enriquecer la petición con `$request->merge([...])`; lanzar excepciones de dominio en vez de armar
  respuestas.
- `terminate()` para trabajo posterior al envío de la respuesta.
- Registrar el alias donde corresponda al skeleton (`bootstrap/app.php` o `Kernel::$middlewareAliases`).

Jobs: todo lo lento o poco fiable (llamadas externas, archivos, correos) va a cola.
Deben ser idempotentes; declarar `$tries`/`$backoff`/`$timeout` (o los atributos `#[Tries]`,
`#[Backoff]`, `#[Timeout]` en Laravel 13). En Laravel 13 el enrutamiento por clase se centraliza:

```php
Queue::route(ProcessPodcast::class, connection: 'redis', queue: 'podcasts');
```

---

## Tests

Toda feature o corrección lleva test. **Leer un test existente del área antes de escribir uno nuevo**
y replicar su estructura: misma clase base, mismo estilo de nombres, mismas aserciones.

```php
class CategoryApiTest extends DatabaseTestCase
{
    public function testItCreatesACategory(): void            // o: #[Test] public function it_creates_a_category()
    {
        $payload = Category::factory()->make()->toArray();

        $this->actingAs($this->user)
            ->postJson(route('categories.store'), $payload)
            ->assertStatus(Response::HTTP_CREATED);

        $this->assertDatabaseHas('categories', ['slug' => $payload['slug']]);
    }

    #[DataProvider('invalidPayloadProvider')]
    public function testItRejectsInvalidPayloads(array $payload, string $field): void
    {
        $this->actingAs($this->user)
            ->postJson(route('categories.store'), $payload)
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([$field]);
    }

    public static function invalidPayloadProvider(): array
    {
        return [
            'sin nombre' => [['slug' => 'x'], 'name'],
            'slug duplicado' => [['name' => 'X', 'slug' => 'existente'], 'slug'],
        ];
    }
}
```

Reglas:

- Tests que tocan base de datos → la clase base con `RefreshDatabase` del proyecto
  (`DatabaseTestCase` o similar); el resto → `TestCase`.
- Atributos PHP de PHPUnit 10/11 (`#[Test]`, `#[DataProvider]`), no anotaciones docblock.
- Rutas por `route('nombre')`, códigos por constantes (`Response::HTTP_*`), mensajes esperados por
  `trans(...)` — nunca literales duplicados.
- Nada de red real: `Http::fake()` / `Http::preventStrayRequests()`, `Storage::fake()`,
  `Queue::fake()`, `Mail::fake()`, o los fakes de servicio que ya existan en `tests/Support`.
- Verificar el **efecto**, no solo el código HTTP: `assertDatabaseHas`, releer desde el repositorio,
  `Queue::assertPushed`, `Mail::assertSent`.
- Qué cubrir: camino feliz, validación fallida, autorización denegada, y cada rama de una Action con
  condicionales. Qué no: detalles de implementación, internals de Laravel.

```bash
php artisan test --filter=CategoryApiTest
php artisan test --parallel
```

---

## Herramientas y cierre

```bash
vendor/bin/pint                 # o: composer phpcs  /  vendor/bin/php-cs-fixer fix
vendor/bin/phpstan analyse      # larastan, si el proyecto lo tiene
php artisan test
```

Antes de dar por terminado:

- [ ] Convenciones del proyecto respetadas (tipado, `final`/`strict_types` solo si aplica al repo)
- [ ] Sin lógica de negocio en el controlador
- [ ] Entrada validada en un FormRequest; se consume `validated()`, no `all()`
- [ ] Queries con `select` acotado, relaciones eager-loaded, ninguna consulta dentro de un loop
- [ ] Errores como excepciones de dominio; formato centralizado
- [ ] Textos por `trans()` y claves creadas en todos los idiomas
- [ ] Nada hardcodeado que debería ser `config()`/`.env`
- [ ] Tests de éxito + de fallo, siguiendo la estructura existente, en verde
- [ ] Estilo y análisis estático en verde
- [ ] Entrada en el changelog si el repo lo mantiene
- [ ] Sin `dd()`, `dump()`, `var_dump()` ni logs de depuración

## Qué evitar

- `mixed` cuando el tipo se conoce; `$request->all()` hacia una capa de negocio
- Lógica de negocio en controladores, o consultas en Resources
- Cargar modelos completos para leer una o dos columnas; N+1 dentro de bucles
- Crear Action/Service/Repository "porque toca", para una operación de dos líneas
- Manejo de errores para escenarios imposibles en ese camino de código
- Bucles que reimplementan `collect()`, `array_map()` o `array_filter()`
- Migrar el skeleton, cambiar el estilo de rutas o introducir atributos nuevos como efecto colateral
  de otra tarea
- Omitir tests porque el cambio "es obvio"
