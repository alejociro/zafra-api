# PLAN DE TRABAJO — MVP Plataforma de Gestión

> Complementa a `CONTEXTO.md` (documento de definición v2). Este plan recorta el alcance
> a un MVP operativo y registra las decisiones ya tomadas. Última actualización: 2026-08-15.

## 1. Alcance del MVP

Herramienta de gestión operativa que reemplaza el Excel/cuaderno del comercio,
vendida por suscripción a múltiples tiendas/negocios.

### Panel de plataforma (nosotros — super admin)
- Gestión de administradores de la plataforma (crear otros admins).
- Creación y gestión de comercios (alta, suspensión, datos básicos).
- Creación de usuarios para cada comercio y asignación de roles.
- Personalización por comercio: nombre visible en el dashboard, color/tema y logo.

### Panel del comercio
- **Compras**: registro con múltiples ítems, en pesos o dólares (tasa congelada por operación),
  costos adicionales prorrateados, de contado o a crédito.
- **Ventas**: de contado, a crédito o mixtas; abonos de clientes.
- **Inventario**: stock agregado por producto, calculado a partir de lotes/movimientos;
  inventario valorizado.
- **Saldos / cartera**: cuentas por cobrar (clientes) y por pagar (proveedores), con abonos
  y estado de cuenta.
- **Balance**: caja/bancos, inventario valorizado, por cobrar, por pagar, saldo resultante.
- **Proveedores**: CRUD completo (datos de contacto, historial de compras, saldo por pagar).
- **Gastos**: registro por categoría, con CRUD de categorías por comercio (arriendo,
  servicios, nómina, transporte, etc.), de contado o a crédito.
- **Reportes y exportes**: utilidad por venta y por período, ventas, compras, gastos,
  cartera; todo exportable a Excel.

### Fuera de alcance (fases futuras, no condicionan el MVP)
Facturación electrónica DIAN, validaciones legales de IMEI/CRC, IVA diferencial,
garantías, multisede, servicio técnico, apartados, cotizaciones, comisiones,
WhatsApp, impresión térmica. (El registro opcional de IMEI/serial como referencia
de texto SÍ entra en el MVP — ver decisiones.)

## 2. Decisiones tomadas

| Decisión | Elección |
|---|---|
| Modelo de inventario | **Costeo por lotes de compra (capas)**. Stock agregado por producto; cada ítem de compra crea un lote con cantidad, cantidad restante y costo unitario en COP congelado. |
| Consumo de lotes al vender | **PEPS/FIFO por defecto, con lote elegible**: el sistema preselecciona el lote más viejo, pero el usuario puede escoger otro lote al registrar la venta. La venta guarda el vínculo línea → lote(s) consumido(s) con cantidad, para que la utilidad por venta sea exacta. Una línea puede consumir varios lotes. |
| IMEI/serial opcional | Al comprar se puede registrar el serial/IMEI de cada unidad del lote (todas, algunas o ninguna). Al vender se puede indicar el serial vendido; si se indica, el lote se deduce automáticamente de esa unidad y ésta queda marcada como vendida. Sin validaciones legales — es solo una referencia de texto, única entre unidades activas del comercio. |
| Compras en dólares | Desde el inicio: la compra guarda moneda, tasa y costo en COP congelado. La tasa jamás se recalcula. |
| Usuarios | Dos niveles: **plataforma** (super admin y admins, gestionan comercios) y **comercio** (propietario, vendedor, con permiso de ver costos/utilidad). |
| Multiempresa | Desde el día 0: todo registro pertenece a un comercio, con filtrado obligatorio. Los admins de plataforma no ven datos operativos del comercio por defecto. |
| Branding por comercio | Nombre visible, color/tema y logo configurables; se aplican al dashboard del comercio. |
| Nombre | **Zafra**. Dos repositorios: `zafra-api` (Laravel) y `zafra-frontend` (React). |
| Stack | Laravel 13 + MySQL 8 (InnoDB, utf8mb4, strict mode) + Redis (colas, caché, sesiones) / React 19 + TypeScript + Vite + TanStack Query. API JSON versionada en `/api/v1`, sin Inertia. Monolito modular por el lado del backend. |
| Repositorios separados | Se descartó el monorepo (2026-08-16). El backend es una API JSON pura y la SPA se despliega aparte, así que cada uno tiene su ciclo de build, su CI y su historial. Costo aceptado: un cambio que toca ambos lados son dos PRs, y el contrato entre ellos se mantiene a mano — está documentado en el `CLAUDE.md` de cada repo. |
| Por qué MySQL y no PostgreSQL | Experiencia previa del equipo en sistemas transaccionales de pagos sobre MySQL. La brecha técnica con MySQL 8 (CTEs, funciones de ventana, CHECK) es menor y las diferencias restantes se compensan (ver convenciones). El riesgo del proyecto está en el costeo y la UX, no en el motor. |
| Dinero | `DECIMAL` con precisión definida, nunca punto flotante. |
| Fechas | Guardar siempre en UTC con `DATETIME(3)` (no `TIMESTAMP`, por el límite de 2038). Conversión a zona horaria del comercio en la capa de presentación. |
| Unicidad condicional | Reglas del tipo "único solo entre registros activos" (ej. serial de unidad disponible) se implementan con columna generada `STORED` que vale `NULL` cuando no aplica, más índice único — MySQL permite múltiples `NULL` en índice único. La regla la garantiza la base de datos, no el código. |
| Migraciones | Pequeñas y reversibles; separar cambios de estructura de rellenos de datos; probar en entorno de pruebas antes de producción (MySQL no tiene DDL transaccional). |
| Aislamiento multiempresa | En la capa de aplicación: global scopes de Eloquent + middleware que resuelve el comercio desde el usuario autenticado. Ninguna ruta del comercio recibe el ID de comercio por URL. |
| Borrado | Nada se borra: anulación con motivo, autor y fecha. Movimientos de inventario append-only. |
| Idempotencia | Clave de idempotencia en ventas, compras y abonos (doble clic / reintento no duplica). |

### Reglas del costeo que no se negocian
- El stock es un dato derivado (suma de lotes restantes / movimientos), nunca un campo editable.
- Al prorratear costos adicionales entre unidades, la suma de los costos unitarios debe ser
  exactamente igual al total (el residuo de redondeo se asigna a un lote).
- Devolución de venta reingresa al lote de origen; devolución a proveedor descuenta del lote.
- El módulo de costeo se desarrolla con suite de pruebas automatizadas escrita ANTES del código
  (casos: multi-lote, redondeo, devoluciones, compra en USD con prorrateo).

## 3. Hitos

**Hito 0 — Fundación y plataforma**
Monorepo, entornos, CI básico. Modelo de datos núcleo: comercio (multiempresa), usuarios y
roles en dos niveles, productos, lotes, movimientos de inventario. Módulo de costeo con su
suite de pruebas. Auditoría básica. Panel de plataforma: gestión de admins, creación de
comercios y sus usuarios, branding (nombre, color, logo).

**Hito 1 — Compras e inventario**
CRUD de proveedores, registro de compra (COP/USD, prorrateo, contado/crédito → cuenta por pagar),
vista de inventario con stock y valorización, historial de compras por producto/proveedor.

**Hito 2 — Ventas y cartera**
Clientes, venta de contado/crédito/mixta con consumo FIFO de lotes y utilidad visible,
abonos de clientes y a proveedores, estados de cuenta, saldos.

**Hito 3 — Gastos, balance, reportes y exportes**
Gastos con CRUD de categorías, tablero (venta del día, utilidad del día/mes, caja, cartera),
balance de situación, reportes de utilidad en 3 niveles, exportación a Excel.

**Regla de avance:** cada hito termina con el flujo usable de punta a punta y probado,
no con endpoints sueltos.

## 4. Pendientes por definir
- Manejo de la suscripción en el MVP: ¿solo un estado activo/suspendido que controla el
  admin manualmente, o cobro recurrente automatizado? (recomendado: manual al inicio).
- ¿Caja con apertura/cierre formal, o solo saldo de caja/bancos como cuentas? (recomendado
  empezar con saldos simples y dejar el cierre de caja formal para después).
- Quiénes desarrollan y dónde se despliega.
