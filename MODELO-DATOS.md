# MODELO DE DATOS — MVP

> Complementa a `PLAN.md`. Diseña el modelo completo del MVP para no pintarnos en una
> esquina, marcando qué se construye en cada hito. Motor: MySQL 8 / InnoDB / utf8mb4.
> Última actualización: 2026-08-16.

---

## 1. Convenciones generales

| Tema | Regla |
|---|---|
| Idioma | **Todos los identificadores en inglés**: tablas, columnas, índices, valores de enumeración, claves de permiso. El español queda solo para textos de UI (vía `lang/`). |
| Nombres | Tablas en plural y snake_case. Llaves foráneas `<entity>_id`. |
| Llaves primarias | `BIGINT UNSIGNED AUTO_INCREMENT`. |
| Multiempresa | Toda tabla operativa lleva `merchant_id` con FK. Global scope de Eloquent lo filtra siempre. |
| Dinero (montos) | `DECIMAL(15,2)`. Nunca `FLOAT`/`DOUBLE`. |
| Dinero (costo unitario) | `DECIMAL(15,4)` — ver §5 sobre redondeo. |
| Tasa de cambio | `DECIMAL(12,4)`. |
| Cantidades | `DECIMAL(12,3)` (permite fracciones para productos por peso/metro a futuro). |
| Fechas | `DATETIME(3)` en UTC. Nunca `TIMESTAMP`. Fechas sin hora: `DATE`. |
| Enumeraciones | `VARCHAR` + `CHECK` constraint (MySQL 8.0.16+ los aplica). No usar el tipo `ENUM`: alterarlo requiere reescribir la tabla. |
| Borrado | No hay `DELETE` en tablas operativas. Anulación con `voided_at`, `voided_by`, `void_reason`. Los catálogos usan `active BOOLEAN`. |
| Auditoría de fila | `created_at`, `updated_at`, y `created_by` en documentos. |

---

## 2. Mapa de módulos

```
PLATFORM       platform_users · merchants
IDENTITY       users · sessions · audit_logs
CATALOG        product_categories · products · suppliers · customers
INVENTORY      batches · units · inventory_movements
PURCHASES      purchases · purchase_items · purchase_additional_costs
SALES          sales · sale_items · sale_item_batches · sale_payments
RECEIVABLES    receivables · receivable_payments · payables · payable_payments
EXPENSES       expense_categories · expenses
SUPPORT        sequences · idempotency_keys
```

---

## 3. Tablas

### 3.1 Plataforma — Hito 0

**`platform_users`** — administradores nuestros (el SaaS). Guard de autenticación separado
del de los comercios: un usuario de comercio no puede alcanzar rutas de plataforma ni por error.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(120) | |
| email | VARCHAR(180) UNIQUE | |
| password | VARCHAR(255) | hash |
| role | VARCHAR(20) | CHECK IN ('super_admin','admin') |
| active | BOOLEAN | default true |
| last_login_at | DATETIME(3) NULL | |
| created_at / updated_at | DATETIME(3) | |

> `super_admin` puede crear otros admins; `admin` gestiona comercios pero no administradores.

**`merchants`** — el inquilino (tenant), un comercio.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(160) | razón social / nombre interno |
| display_name | VARCHAR(120) | lo que se ve en el dashboard |
| document_number | VARCHAR(30) NULL | NIT/cédula, informativo |
| phone / email / address | VARCHAR NULL | |
| status | VARCHAR(20) | CHECK IN ('active','suspended') |
| timezone | VARCHAR(60) | default 'America/Bogota' |
| base_currency | CHAR(3) | default 'COP' |
| logo_path | VARCHAR(255) NULL | almacenamiento de objetos |
| primary_color | CHAR(7) NULL | hex, ej. '#1D4ED8' |
| created_by | BIGINT UNSIGNED FK→platform_users | |
| suspended_at | DATETIME(3) NULL | |
| created_at / updated_at | DATETIME(3) | |

> La suscripción en el MVP es este `status`, controlado a mano desde el panel. Un comercio
> suspendido no puede iniciar sesión ni operar; sus datos se conservan intactos.

### 3.2 Identidad — Hito 0

**`users`** — usuarios de comercio.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK→merchants | obligatorio |
| name | VARCHAR(120) | |
| email | VARCHAR(180) UNIQUE | único global: el login no necesita saber el comercio |
| password | VARCHAR(255) | |
| role_id | FK→roles | rol del comercio, definible por el cliente |
| max_discount_percentage | DECIMAL(5,2) NULL | límite parametrizado, no es un permiso |
| active | BOOLEAN | |
| last_login_at | DATETIME(3) NULL | |
| created_at / updated_at | DATETIME(3) | |

> Invariante: `users.role.merchant_id == users.merchant_id`. Un usuario nunca puede tener
> un rol de otro comercio.
>
> Limitación aceptada: un mismo correo no puede pertenecer a dos comercios.

#### Roles y permisos — ver §8.

**`audit_logs`** — registro inmutable. Solo INSERT.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK NULL | null en acciones de plataforma |
| actor_type | VARCHAR(20) | 'platform_user' / 'user' / 'system' |
| actor_id | BIGINT UNSIGNED NULL | |
| action | VARCHAR(60) | 'sale.voided', 'product.price_changed', … |
| entity_type | VARCHAR(60) | |
| entity_id | BIGINT UNSIGNED NULL | |
| old_values | JSON NULL | |
| new_values | JSON NULL | |
| ip | VARCHAR(45) NULL | |
| created_at | DATETIME(3) | |

Índices: `(merchant_id, created_at)`, `(entity_type, entity_id)`.

### 3.3 Catálogo — Hito 0 (productos) / Hito 1 (proveedores) / Hito 2 (clientes)

**`product_categories`**: id, merchant_id, name, active, timestamps.
Único: `(merchant_id, name)`.

**`products`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK | |
| category_id | FK NULL | |
| code | VARCHAR(60) NULL | SKU o código de barras |
| name | VARCHAR(180) | |
| description | TEXT NULL | |
| sale_price | DECIMAL(15,2) NULL | sugerido, editable en la venta |
| minimum_stock | DECIMAL(12,3) | default 0, para alertas |
| tracks_serials | BOOLEAN | default false — solo sugiere capturar serial en la UI |
| active | BOOLEAN | |
| created_at / updated_at | DATETIME(3) | |

Único: `(merchant_id, code)` cuando `code` no es nulo.

> **No hay columna `stock`.** El stock es `SUM(batches.remaining_quantity)` del producto.
> Si algún día el volumen lo exige, se agrega una columna de caché escrita únicamente
> por el servicio de inventario dentro de la misma transacción — jamás editable a mano.

**`suppliers`**: id, merchant_id, name, document_number, phone, email, address, notes,
active, timestamps.

**`customers`**: id, merchant_id, name, document_number, phone, email, address,
credit_limit `DECIMAL(15,2)` (0 = sin crédito), notes, active, timestamps.
Índice de búsqueda por nombre y documento.

### 3.4 Inventario — Hito 0

**`batches`** — una capa de costo (lote de compra). Es la tabla `specific_product` de la idea original.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK | |
| product_id | FK | |
| source | VARCHAR(20) | CHECK IN ('purchase','opening_balance','adjustment','customer_return') |
| purchase_item_id | FK NULL | presente si source='purchase' |
| supplier_id | FK NULL | denormalizado para reportes de costo por proveedor |
| received_at | DATETIME(3) | define el orden PEPS |
| initial_quantity | DECIMAL(12,3) | |
| remaining_quantity | DECIMAL(12,3) | **único campo mutable**; CHECK >= 0 |
| total_cost_cop | DECIMAL(15,2) | costo puesto en bodega, ya prorrateado |
| unit_cost_cop | DECIMAL(15,4) | = total_cost_cop / initial_quantity |
| source_currency | CHAR(3) | 'COP' o 'USD' |
| exchange_rate | DECIMAL(12,4) | 1 si COP. **Histórica, nunca se recalcula** |
| source_unit_cost | DECIMAL(15,4) | en la moneda de compra, informativo |
| voided_at | DATETIME(3) NULL | |
| created_at / updated_at | DATETIME(3) | |

Índices: `(merchant_id, product_id, received_at)` — es la consulta de PEPS y de stock.

**`units`** — serial/IMEI **opcional**. Anota unidades individuales de un lote.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK | |
| product_id | FK | |
| batch_id | FK | |
| serial | VARCHAR(64) | IMEI o número de serie, texto libre |
| status | VARCHAR(24) | CHECK IN ('available','sold','returned_to_supplier','written_off','voided') |
| sale_item_id | FK NULL | cuando se vendió |
| notes | VARCHAR(255) NULL | condición, color, capacidad |
| created_at / updated_at | DATETIME(3) | |

Unicidad condicional (solo entre unidades disponibles), con la técnica acordada para MySQL:

```sql
active_serial VARCHAR(64) GENERATED ALWAYS AS
  (IF(status = 'available', serial, NULL)) STORED,
UNIQUE KEY uk_units_active_serial (merchant_id, active_serial)
```

> Permite que un mismo IMEI reingrese (recompra de un usado, devolución) sin romper la
> validación, y bloquea el error de digitar dos veces el mismo serial en existencias.
> Sin validación de formato ni verificación legal — es una referencia de texto.

**`inventory_movements`** — libro mayor de existencias. Solo INSERT, nunca UPDATE.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK | |
| product_id | FK | |
| batch_id | FK | |
| type | VARCHAR(24) | CHECK IN ('purchase_entry','opening_balance','sale_exit','customer_return','supplier_return','positive_adjustment','negative_adjustment','void') |
| quantity | DECIMAL(12,3) | con signo: positiva entra, negativa sale |
| unit_cost_cop | DECIMAL(15,4) | del lote al momento del movimiento |
| reference_type | VARCHAR(40) | 'purchase','sale','adjustment' |
| reference_id | BIGINT UNSIGNED NULL | |
| reason | VARCHAR(255) NULL | obligatorio en ajustes y anulaciones |
| created_by | FK→users NULL | |
| created_at | DATETIME(3) | |

> `batches.remaining_quantity` es la fuente operativa (rápida) e `inventory_movements` es
> el libro inmutable. Ambos se escriben **en la misma transacción**. Un comando de
> conciliación verifica que `SUM(inventory_movements.quantity) por lote == batch.remaining_quantity`;
> se ejecuta en las pruebas y como tarea programada.

### 3.5 Compras — Hito 1

**`purchases`**

| Columna | Tipo | Notas |
|---|---|---|
| id, merchant_id, supplier_id | | |
| number | INT UNSIGNED | consecutivo por comercio, único `(merchant_id, number)` |
| date | DATE | |
| currency | CHAR(3) | 'COP' / 'USD' |
| exchange_rate | DECIMAL(12,4) | 1 si COP |
| source_subtotal | DECIMAL(15,2) | en moneda de compra |
| subtotal_cop | DECIMAL(15,2) | congelado a la tasa |
| additional_costs_cop | DECIMAL(15,2) | suma de fletes, nacionalización, etc. |
| total_cop | DECIMAL(15,2) | subtotal + adicionales |
| payment_terms | VARCHAR(10) | CHECK IN ('cash','credit') |
| credit_days | SMALLINT NULL | |
| due_date | DATE NULL | |
| status | VARCHAR(12) | CHECK IN ('recorded','voided') |
| notes | TEXT NULL | |
| idempotency_key | VARCHAR(64) NULL | |
| created_by, created_at, updated_at, voided_at, voided_by, void_reason | | |

**`purchase_items`**: id, purchase_id, product_id, quantity, source_unit_cost,
unit_cost_cop, subtotal_cop, allocated_additional_costs_cop, final_total_cost_cop.
Cada ítem genera exactamente un lote (`batch`).

**`purchase_additional_costs`**: id, purchase_id, concept (VARCHAR: 'freight', 'customs',
'tax', 'commission', 'other'), source_amount, amount_cop.

### 3.6 Ventas — Hito 2

**`sales`**

| Columna | Tipo | Notas |
|---|---|---|
| id, merchant_id, customer_id (NULL = mostrador) | | |
| number | INT UNSIGNED | único `(merchant_id, number)` |
| date | DATETIME(3) | |
| subtotal / discount / total | DECIMAL(15,2) | |
| total_cost | DECIMAL(15,2) | **fotografía** al momento de vender |
| profit | DECIMAL(15,2) | = total - total_cost, almacenada |
| payment_terms | VARCHAR(10) | CHECK IN ('cash','credit','mixed') |
| status | VARCHAR(12) | CHECK IN ('recorded','voided') |
| seller_id | FK→users | |
| idempotency_key | VARCHAR(64) NULL | |
| created_at, updated_at, voided_at, voided_by, void_reason | | |

> `total_cost` y `profit` se guardan, no se recalculan. Un reporte de hace seis meses debe
> dar siempre el mismo número, sin depender del estado actual de los lotes.

**`sale_items`**: id, sale_id, product_id, quantity, unit_price, discount,
subtotal, total_cost (suma de sus consumos).

**`sale_item_batches`** — el vínculo que hace exacta la utilidad:

| Columna | Tipo |
|---|---|
| id, sale_item_id, batch_id | |
| quantity | DECIMAL(12,3) |
| unit_cost_cop | DECIMAL(15,4) — copiado del lote |
| total_cost_cop | DECIMAL(15,2) |

**`sale_payments`**: id, sale_id, method (CHECK IN 'cash','transfer','card_terminal'),
amount, reference, receipt_path, date, created_by.

> Solo registra dinero recibido. El saldo a crédito es `sale.total − SUM(sale_payments)`
> y genera la cuenta por cobrar. Así los pagos mixtos salen naturalmente.

### 3.7 Cartera — Hito 2

**`receivables`**: id, merchant_id, customer_id, sale_id, original_amount, balance,
issue_date, due_date, status (CHECK IN 'pending','paid','voided').

**`receivable_payments`**: id, receivable_id, date, amount, method, reference, receipt_path,
idempotency_key, created_by, voided_at.

**`payables`** / **`payable_payments`**: misma estructura, referidas a `purchase_id` o
`expense_id` y a `supplier_id`.

### 3.8 Gastos — Hito 3

**`expense_categories`**: id, merchant_id, name, active. Único `(merchant_id, name)`.
Se siembran por defecto al crear el comercio: arriendo, servicios públicos, nómina,
transporte, publicidad, impuestos, otros (los nombres sembrados son datos visibles al
usuario: van en español).

**`expenses`**: id, merchant_id, category_id, supplier_id (NULL), date, description, amount,
payment_terms (cash/credit), payment_method, receipt_path, created_by, voided_at.

> El costo de mercancía **nunca** entra por aquí: viene de las ventas vía lotes. Mantener
> esa separación es lo que hace creíble la utilidad neta.

### 3.9 Soporte — Hito 0

**`sequences`**: merchant_id, type ('sale','purchase'), last_number.
Único `(merchant_id, type)`. Se incrementa con `SELECT ... FOR UPDATE` dentro de la
transacción del documento.

**`idempotency_keys`**: id, merchant_id, key, endpoint, request_hash, response_status,
response_body (JSON), created_at. Único `(merchant_id, key)`.
Si llega una clave repetida con el mismo hash, se devuelve la respuesta guardada sin
volver a ejecutar. Si llega con hash distinto → 409.

---

## 4. Invariantes del modelo

Estas condiciones deben cumplirse siempre; cada una tiene su prueba automatizada.

1. `batches.remaining_quantity` entre 0 e `initial_quantity`.
2. Por lote: `SUM(inventory_movements.quantity) == remaining_quantity`.
3. Por lote: `COUNT(units disponibles) <= remaining_quantity`.
   (Los seriales son opcionales: puede haber menos unidades anotadas que existencias.)
4. Por ítem de venta: `SUM(sale_item_batches.quantity) == sale_items.quantity`.
5. `sales.total_cost == SUM(sale_items.total_cost)`.
6. Por compra: `SUM(purchase_items.allocated_additional_costs_cop) == purchases.additional_costs_cop` (exacto, sin residuo).
7. `receivables.balance == original_amount − SUM(abonos vigentes)` y nunca negativo.
8. Ningún registro operativo sin `merchant_id`.
9. Un `serial` no se repite entre unidades en estado `available` del mismo comercio.

---

## 5. Reglas de costeo

### 5.1 Redondeo y precisión

- Los montos de documentos van en `DECIMAL(15,2)`.
- El **costo unitario del lote** va en `DECIMAL(15,4)`: al dividir el costo total entre las
  unidades, dos decimales acumularían deriva.
- El costo de un consumo es `ROUND(quantity × unit_cost_cop, 2)`.
- El **prorrateo de costos adicionales** se reparte entre los ítems de la compra en proporción
  al subtotal de cada uno, redondeando a 2 decimales, y **el residuo se asigna al ítem de mayor
  subtotal**, de modo que la suma repartida sea exactamente igual al total de costos adicionales
  (invariante 6).

### 5.2 Compra en moneda extranjera

`unit_cost_cop = ROUND(source_unit_cost × exchange_rate, 4)`, calculado una sola vez
al registrar la compra. La tasa queda guardada en la compra y en el lote. **Jamás se recalcula**,
aunque la tasa cambie después.

### 5.3 Consumo de lotes al vender

1. Se listan los lotes del producto con `remaining_quantity > 0`, ordenados por `received_at`.
2. **PEPS es la propuesta por defecto**; el usuario puede elegir otro lote explícitamente.
3. Si se indica un `serial`, el lote se deduce de esa unidad y la unidad pasa a `sold`.
4. Se consumen lotes hasta cubrir la cantidad; una línea puede tocar varios lotes y cada
   consumo queda registrado en `sale_item_batches`.
5. Todo ocurre en una transacción con bloqueo de fila (`SELECT ... FOR UPDATE`) sobre los
   lotes, para que dos ventas simultáneas no consuman la misma existencia.

### 5.4 Anulaciones y devoluciones

- **Anular una venta**: devuelve las cantidades a los lotes originales, inserta movimientos
  de tipo `void`, libera las unidades a `available` y anula la cuenta por cobrar.
- **Devolución de cliente** (parcial): reingresa al lote original, con su costo original.
- **Devolución a proveedor**: descuenta del lote y reduce la cuenta por pagar.
- **Anular una compra**: solo se permite si todos sus lotes están intactos
  (`remaining_quantity == initial_quantity`). Si ya se vendió algo, hay que devolver primero.

---

## 6. Casos de prueba del costeo

Se escriben **antes** del código. Números concretos, verificables a mano.

**C1 — Consumo simple.**
Lote A: 10 u. a $1.200.000. Se venden 3 a $2.000.000 c/u.
→ costo 3.600.000, utilidad 2.400.000, `remaining_quantity` = 7.

**C2 — Consumo multi-lote (PEPS).**
Lote A: 10 u. a $1.200.000 (enero). Lote B: 30 u. a $1.600.000 (marzo). Se venden 15 a $2.000.000.
→ 10 del A + 5 del B. Costo 12.000.000 + 8.000.000 = 20.000.000. Venta 30.000.000.
Utilidad 10.000.000. A queda en 0, B en 25. Dos filas en `sale_item_batches`.

**C3 — Lote elegido manualmente.**
Mismo inventario que C2, se venden 5 eligiendo el lote B.
→ costo 8.000.000; lote A intacto en 10, B en 25.

**C4 — Compra en dólares con prorrateo.**
Compra USD, tasa 4.000. Ítem 1: 10 u. × USD 300 = USD 3.000 → $12.000.000.
Ítem 2: 5 u. × USD 100 = USD 500 → $2.000.000. Subtotal $14.000.000.
Flete $1.000.000 (COP).
→ Reparto proporcional: ítem 1 = 857.142,86 ; ítem 2 = 142.857,14. Suma exacta = 1.000.000.
→ Lote 1: costo total 12.857.142,86 → unitario 1.285.714,2860.
→ Lote 2: costo total 2.142.857,14 → unitario 428.571,4280.

**C5 — Residuo de redondeo.**
Compra de 3 ítems con subtotales iguales de $1.000.000 y costo adicional de $100.000.
→ 33.333,33 × 3 = 99.999,99. El residuo de $0,01 se asigna al primer ítem (mayor subtotal,
desempate por id). Suma repartida = $100.000,00 exacta.

**C6 — Venta con serial.**
Lote B tiene la unidad con serial `356938035643809`. Se vende indicando ese serial.
→ El sistema consume del lote B aunque el A sea más viejo; la unidad queda `sold`
con su `sale_item_id`.

**C7 — Serial repetido.**
Se intenta registrar en una compra un serial que ya existe en una unidad `available`.
→ Error de validación (lo bloquea el índice único de base de datos).

**C8 — Reingreso de serial.**
El serial de C6 (unidad `sold`) se registra en una compra nueva.
→ Permitido: crea una unidad `available` nueva; la vendida conserva su historia.

**C9 — Anulación de venta.**
Se anula la venta de C2.
→ Lote A vuelve a 10, B a 30. Se insertan movimientos de anulación (no se borra nada).
La venta queda `voided` conservando su `total_cost` y `profit` originales; los reportes
la excluyen.

**C10 — Venta concurrente sobre el último lote.**
Quedan 1 u. en el lote A y dos ventas simultáneas la piden.
→ Una completa, la otra falla con "existencia insuficiente". `remaining_quantity` nunca < 0.

**C11 — Stock derivado.**
Producto con lote A (7 restantes) y lote B (25 restantes) → stock = 32.
Valorización = 7 × 1.200.000 + 25 × 1.600.000 = 48.400.000.

---

## 7. Alcance del Hito 0

**Se construye:**
- Migraciones de: `platform_users`, `merchants`, `users`, `roles`, `role_permissions`,
  `audit_logs`, `product_categories`, `products`, `batches`, `units`,
  `inventory_movements`, `sequences`, `idempotency_keys`.
- Autenticación con dos guards (plataforma y comercio) vía Sanctum SPA.
- Global scope de comercio + middleware de resolución de inquilino.
- Catálogo de permisos, roles por comercio con sus tres plantillas sembradas, y CRUD de roles
  con todas sus protecciones (§8).
- Panel de plataforma: CRUD de admins, CRUD de comercios con branding, creación de usuarios.
- **Servicio de inventario y costeo** (entrada de lote, consumo PEPS/elegido, reversión) con
  toda la suite de pruebas de §6 en verde.
- Comando de conciliación de invariantes (§4).

**No se construye todavía:** compras, ventas, cartera, gastos, reportes. El servicio de costeo
se prueba directamente contra el modelo, sin necesidad de las pantallas.

---

## 8. Roles y permisos

**Cada comercio define sus propios roles.** Nosotros definimos el catálogo de permisos
disponibles; el cliente los agrupa en los roles que necesite (contador, bodeguero, cajero…).

**Decisión: implementación propia con Gates de Laravel. No usamos Spatie.**

Motivo, ahora que los roles sí viven en base de datos:

1. Spatie guarda **los permisos** en una tabla; para nosotros el catálogo vive en código porque
   cada permiso corresponde a una validación programada. Habría que sembrarlo y mantenerlo
   sincronizado en todos los comercios, y un permiso nuevo sin sembrar falla en silencio.
2. Su modo *teams* (necesario para multiempresa) exige fijar el contexto del inquilino en cada
   petición e interactúa con su caché global. Con tabla propia, `roles.merchant_id` se filtra
   con el mismo global scope que el resto del sistema: un solo mecanismo de aislamiento.
3. Usaríamos ~20% de la librería: no necesitamos permisos directos al usuario, ni varios roles
   por usuario, ni múltiples guards sobre el mismo modelo.

Se acepta el costo: Spatie está más probado y es conocido por cualquier desarrollador Laravel.
La implementación propia son dos tablas y ~150 líneas.

### 8.1 Catálogo de permisos (en código)

`config/permissions.php`, agrupado por módulo para poder pintar la pantalla de armado de roles.
Claves en inglés; la etiqueta visible sale de `lang/`:

```php
'sales' => [
    'sales.view'   => 'Ver ventas',
    'sales.create' => 'Registrar ventas',
    'sales.void'   => 'Anular ventas',
],
'costs' => [
    'costs.view'  => 'Ver costos de compra',
    'profit.view' => 'Ver utilidad y márgenes',
],
'inventory' => [
    'inventory.view'   => 'Ver existencias',
    'inventory.adjust' => 'Ajustar existencias',
],
// purchases, customers, suppliers, receivables, expenses, reports, settings, users…
```

El cliente **no puede crear permisos**, solo componerlos en roles.

### 8.2 Tablas — Hito 0

**`roles`**

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| merchant_id | FK→merchants | |
| name | VARCHAR(60) | único `(merchant_id, name)` |
| description | VARCHAR(255) NULL | |
| is_system | BOOLEAN | sembrado al crear el comercio; no se puede eliminar |
| full_access | BOOLEAN | salta la lista de permisos: lo puede todo |
| active | BOOLEAN | |
| created_at / updated_at | DATETIME(3) | |

**`role_permissions`**: id, role_id FK, permission VARCHAR(60). Único `(role_id, permission)`.
El valor se valida contra el catálogo del código al guardar. Si un permiso desaparece del
catálogo, las filas huérfanas se ignoran y un comando de mantenimiento las reporta.

> **`full_access` es la pieza clave.** El rol de propietario lo tiene, así que cuando agreguemos
> un permiso nuevo al sistema, los dueños de comercios existentes lo obtienen automáticamente.
> Sin esta bandera, cada permiso nuevo exigiría una migración sobre todos los comercios.

Los usuarios de plataforma (`platform_users`) conservan su enum simple
(`super_admin` / `admin`): la plataforma no necesita roles personalizables.

### 8.3 Roles sembrados al crear un comercio

Los **nombres** de los roles sembrados son datos visibles al usuario final: van en español.

| Rol (name) | full_access | Contenido |
|---|---|---|
| Propietario | sí | todo |
| Vendedor | no | ventas, clientes, consulta de inventario y abonos. **Sin** `costs.view` ni `profit.view` |
| Contador | no | reportes, cartera, gastos y exportaciones. Sin vender ni tocar inventario |

Son plantillas: el cliente los edita o crea los suyos.

### 8.4 Reglas que no se negocian

1. **El código nunca pregunta por el rol, solo por el permiso.** Prohibido
   `if ($user->role->name === 'Propietario')`; siempre `$user->can('sales.void')`.
2. **La autorización se aplica en la API.** El frontend oculta botones según los permisos que
   devuelve `GET /auth/me`, pero eso es comodidad visual. Cada endpoint valida por su cuenta.
3. **Los campos de costo y utilidad se omiten de la respuesta JSON** cuando el usuario no tiene
   `costs.view` / `profit.view`. No basta con no pintarlos: enviarlos y ocultarlos expone el
   margen de todo el inventario a cualquiera que abra las herramientas del navegador.
   Se implementa en los API Resources.
4. **Un comercio nunca se queda sin dueño**: no se puede eliminar, desactivar ni degradar el
   último rol con `full_access`, ni al último usuario activo que lo tenga.
5. **Nadie edita su propio rol** (evita auto-escalada de privilegios).
6. **Nadie otorga permisos que no posee** al crear o editar un rol.
7. Un rol con usuarios asignados no se puede eliminar; primero se reasignan.
8. Todo cambio de rol, de permisos o de asignación queda en `audit_logs`.

### 8.5 Resolución y caché

Los permisos del usuario se resuelven una vez por petición y se memorizan en el modelo.
Opcionalmente se cachean en Redis con clave por `role_id`, invalidada al guardar el rol.
`full_access` cortocircuita antes de consultar la lista.

### 8.6 Endpoints — Hito 0

```
GET    /api/v1/permissions       → catálogo agrupado, para armar la pantalla de roles
GET    /api/v1/roles
POST   /api/v1/roles
PATCH  /api/v1/roles/{id}
DELETE /api/v1/roles/{id}        → solo si no es de sistema y no tiene usuarios
```

### 8.7 Casos de prueba

- **P1** Vendedor pide `GET /sales/{id}`: la respuesta **no incluye** `total_cost` ni `profit`.
- **P2** Vendedor llama `POST /sales/{id}/void` directamente por API → 403.
- **P3** Se elimina el permiso `costs.view` de un rol → los usuarios de ese rol dejan de verlo
  en la siguiente petición (caché invalidada).
- **P4** Intento de borrar el último rol con `full_access` → error.
- **P5** Intento de desactivar al último usuario con acceso total → error.
- **P6** Un usuario intenta editar su propio rol → 403.
- **P7** Un usuario sin `costs.view` crea un rol otorgando `costs.view` → 403.
- **P8** Se asigna a un usuario un rol de otro comercio → error de validación.
- **P9** Se agrega un permiso nuevo al catálogo → el rol con `full_access` lo tiene sin migración.
