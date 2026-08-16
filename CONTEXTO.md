# PLATAFORMA DE GESTIÓN PARA COMERCIO DE TECNOLOGÍA
Documento de definición de producto — versión 2

> Nota: este documento es contexto inicial de referencia, no una especificación cerrada. Varios puntos quedan como decisiones pendientes (sección 13) y deben validarse antes de construir sobre ellos.

## 1 — RESUMEN EJECUTIVO
Se propone construir una plataforma web para comercios que venden productos tecnológicos (celulares, computadores, accesorios) en Colombia, que reemplace a POS Mobile y a las hojas de cálculo que hoy la complementan.

La oportunidad no es hacer otro POS. Es atender un nicho que ningún software colombiano resuelve bien: el comerciante que compra el mismo producto a costos distintos en cada compra, muchas veces en dólares, maneja equipos con número de serie o IMEI, vende a crédito con abonos y necesita saber su utilidad real por unidad y por mes.

Tres decisiones marcan este documento:

- El producto es 100% web y online. Se descarta el modo sin conexión.
- El diferenciador principal es la experiencia de uso, porque es la queja concreta de los usuarios actuales.
- La estrategia de entrada es la migración asistida desde POS Mobile con un precio de entrada menor.

## 2 — DIAGNÓSTICO: POR QUÉ EXISTE LA OPORTUNIDAD

### 2.1 Qué es POS Mobile hoy
POS Mobile es un sistema colombiano de administración y facturación desarrollado por ABSoft, disponible en Android, iOS y Windows. Cubre ventas, facturación electrónica DIAN, inventario, compras, cartera, caja, gastos y reportes. Su público son tiendas, restaurantes, salones de belleza y pymes en general.

Sus planes publicados son de USD 25 al mes hasta 500 facturas y USD 35 al mes hasta 2.000 facturas, con transacciones y usuarios ilimitados. A la tasa actual eso equivale aproximadamente a entre 100.000 y 145.000 pesos mensuales.

### 2.2 Qué dicen los usuarios
Las quejas recogidas no son sobre funcionalidad faltante, son sobre uso:

- La interfaz es precaria y se siente desactualizada.
- Hay que navegar demasiado para registrar una venta o una compra.
- El diligenciamiento no está facilitado: muchos campos, muchos pasos, poca ayuda.

Esto es una señal valiosa. Significa que el problema del mercado ya está resuelto en el papel pero mal resuelto en la práctica. Competir contra una funcionalidad faltante exige convencer; competir contra una mala experiencia solo exige mostrar.

### 2.3 El vacío que nadie cubre
Ningún software revisado en el mercado colombiano resuelve bien estos cuatro puntos juntos:

- Costo de compra variable por operación para el mismo producto.
- Compras en dólares con tasa de cambio distinta en cada operación.
- Inventario serializado por IMEI o número de serie, con trazabilidad individual.
- Venta a crédito con abonos y utilidad real calculada sobre el costo específico de esa unidad.

Ese es el espacio del producto. Todo lo demás (caja, gastos, reportes) es requisito de entrada, no diferencial.

## 3 — USUARIO OBJETIVO
Comercio de productos tecnológicos en Colombia, típicamente de 1 a 10 personas, con estas características:

- Compra a distribuidores nacionales, importadores o directamente en el exterior.
- El precio de compra del mismo modelo varía según el proveedor, el volumen negociado y la tasa del dólar.
- Vende de contado y a crédito, con abonos parciales frecuentes.
- Maneja equipos identificados por IMEI o serial, y accesorios sin identificar.
- Necesita saber, con certeza, cuánto ganó este mes.
- Hoy usa POS Mobile, un cuaderno, Excel, o una combinación de los tres.

Perfiles dentro del negocio: propietario, vendedor de mostrador, encargado de bodega o compras, y contador externo.

## 4 — ANÁLISIS DE COMPETENCIA

### 4.1 Competidores directos en Colombia

- **POS Mobile (ABSoft).** Entre USD 25 y USD 35 mensuales. Cubre casi todo lo funcional. Debilidad: experiencia de uso y arquitectura de aplicaciones separadas por plataforma. Es el objetivo directo de migración.
- **Alegra.** Desde 69.900 pesos mensuales el plan Emprendedor, hasta 279.900 el plan superior. Contabilidad más facturación electrónica más POS básico. Muy fuerte en cumplimiento tributario y en marca. Débil en inventario serializado y sin costeo multimoneda por lote.
- **Siigo Nube.** Equivalente aproximado de 145.000 a 208.000 pesos mensuales, con facturación anual y módulos que se cobran aparte. Producto orientado al contador más que al vendedor. Curva de aprendizaje alta. El módulo POS es un agregado.
- **Loggro.** Entre 108.990 y 279.990 pesos mensuales. Orientado a punto de venta e inventario, con foco en restaurantes y retail.
- **World Office y Helisa.** Precio bajo cotización. ERP contables tradicionales, orientados a empresas medianas y a contadores.
- **Loyverse.** Gratuito en su base. POS simple y bien diseñado. No tiene facturación electrónica DIAN nativa, ni cartera, ni multimoneda, ni costeo por lote.
- **Treinta.** Gratuito, muy simple, orientado al tendero y al registro básico de ventas y fiados. No compite en inventario ni en facturación formal.
- **Bsale y Shopify POS.** Retail y comercio electrónico. No están construidos alrededor de la normativa colombiana.

### 4.2 Lectura del panorama

- Por debajo de 70.000 pesos mensuales solo hay productos gratuitos y muy simples, o POS Mobile.
- Por encima de 100.000 pesos hay software contable pesado, pensado para el contador.
- No hay nada especializado en comercio de tecnología con costeo por lote y serialización.
- La franja entre 45.000 y 90.000 pesos mensuales, con un producto especializado y bien diseñado, está desatendida.

## 5 — ESTRATEGIA DE ENTRADA

### 5.1 Propuesta de valor
Sepa exactamente cuánto ganó en cada equipo que vendió, sin pelear con el software.

### 5.2 Las tres palancas

**Migración sin fricción.** El usuario de POS Mobile exporta su información a Excel desde la propia aplicación. La plataforma debe importar ese archivo y dejar el negocio operando el mismo día: productos, existencias, clientes, proveedores y saldos de cartera. Un asistente de importación que muestre una vista previa, detecte errores y permita corregir en pantalla vale más que cinco módulos nuevos.

> Advertencia importante: la migración debe hacerse siempre con archivos que el propio usuario genere y descargue. No se debe extraer información directamente de los servidores o de la aplicación de un tercero.

**Precio de entrada menor.** Ubicarse por debajo de POS Mobile en el plan inicial. Una referencia razonable es un plan de entrada entre 45.000 y 59.000 pesos mensuales y uno superior entre 89.000 y 119.000 pesos.

> Dos advertencias sobre el precio. Primera: el precio no es el diferencial sostenible, es el argumento para la primera conversación; si el producto solo es más barato, cualquiera lo iguala. Segunda: hay que modelar el margen antes de fijar el precio, porque el proveedor tecnológico de facturación electrónica cobra por documento emitido y en Colombia el software como servicio está gravado con IVA del 19 por ciento.

**Especialización visible.** Que el producto se llame y se vea como algo hecho para vender tecnología, no como un POS genérico. Campos de IMEI, garantías y tasa de cambio en la pantalla principal comunican más que cualquier argumento de venta.

### 5.3 Riesgo de esta estrategia
Atraer usuarios por precio bajo trae clientes sensibles al precio, que se van igual de rápido. La retención tiene que venir de la información acumulada: historial de costos por proveedor, cartera y trazabilidad de equipos. Entre más historia tenga el negocio dentro de la plataforma, menos probable es que se cambie.

## 6 — ALCANCE FUNCIONAL

### 6.1 Núcleo: producto, unidad y costo
Esta es la pieza que define al producto y la que debe diseñarse primero. Si se equivoca aquí, todo lo demás queda mal.

**Dos tipos de artículo.**

- *Serializado:* cada unidad física existe por separado y tiene IMEI o número de serie. Un iPhone 17 no es tres unidades en stock, son tres unidades distintas, cada una con su costo, su proveedor y su fecha de ingreso.
- *No serializado:* accesorios, cables, vidrios templados. Se manejan por cantidad.

**Costeo.** Para artículos serializados el costo es específico por unidad: se conoce exactamente cuánto costó el equipo que se está vendiendo, y por lo tanto la utilidad de esa venta es un dato exacto, no una estimación. Para artículos no serializados se usa costo promedio ponderado móvil, recalculado en cada compra.

Esto resuelve directamente el problema planteado: el mismo iPhone 17 comprado a distintos costos en distintas operaciones convive en el inventario, cada unidad con su costo real.

**Atributos de la unidad serializada.** IMEI o serial, condición (nuevo, usado, reacondicionado, demostración), capacidad y color, estado (disponible, apartado, vendido, devuelto, en garantía, dado de baja), compra de origen, costo total, proveedor, fecha de ingreso, ubicación o sede, y venta de salida cuando aplique.

**Validaciones.** IMEI único en el sistema, con formato validado. Alerta al intentar ingresar un IMEI ya registrado. Historial completo e inmutable de cada unidad, desde que entra hasta que sale.

### 6.2 Compras, proveedores y costo puesto en bodega

- Registro de compra con múltiples ítems, y captura de IMEI en serie para los serializados: escanear o digitar uno tras otro sin salir de la pantalla.
- Moneda de la compra. Si es en dólares, se registra la tasa de cambio aplicada a esa operación y el sistema congela el costo en pesos en ese momento. La tasa se guarda como dato histórico de la compra, no se recalcula nunca después.
- Costos adicionales de la compra: flete, nacionalización, impuestos, comisiones. El sistema los distribuye entre las unidades de la compra para obtener el costo real puesto en bodega. Sin esto, la utilidad reportada siempre será más alta que la real.
- Compra de contado o a crédito, con plazo, y generación automática de la cuenta por pagar.
- Abonos a proveedores y estado de cuenta por proveedor.
- Historial de precios de compra por producto y por proveedor, para negociar con datos.
- Devolución a proveedor.

### 6.3 Ventas y caja

- Venta de contado, a crédito, o mixta.
- Métodos de pago combinables en una misma venta: efectivo, transferencia, datáfono, crédito. En Colombia es muy común pagar una parte en efectivo y otra por transferencia, y casi ningún POS lo permite bien.
- Posibilidad de adjuntar el comprobante de la transferencia como imagen.
- Listas de precio: mostrador y mayorista, como mínimo.
- Control de margen en tiempo real: el sistema muestra la utilidad de la venta mientras se está haciendo, y un rol sin permiso no puede vender por debajo del margen mínimo definido.
- Recepción de equipo usado como parte de pago: el equipo entrante ingresa al inventario como unidad usada, con costo igual al valor reconocido al cliente.
- Apartado o separado: el cliente abona y la unidad queda reservada, saliendo del stock disponible pero sin registrarse como venta.
- Cotizaciones convertibles en venta.
- Devoluciones y notas crédito.
- Caja: apertura con base, movimientos, arqueo y cierre con registro de descuadre. El cierre de caja es donde se detecta el problema, así que debe ser rápido y claro.

### 6.4 Cartera, crédito y abonos

- Venta a crédito con plazo y cuotas.
- Registro de abonos con aplicación automática al saldo.
- Estado de cuenta por cliente, exportable y enviable por WhatsApp o correo.
- Antigüedad de cartera y alertas de mora.
- Cupo de crédito por cliente y bloqueo al superarlo.
- Cuentas por pagar a proveedores con la misma lógica.

### 6.5 Gastos

- Registro de gasto diario por categoría: arriendo, servicios, nómina, transporte, publicidad, otros.
- Gasto de contado o a crédito.
- Afectación inmediata a caja o a cuentas por pagar.
- Separación entre gasto operativo y costo de mercancía, porque mezclarlos es la causa más común de que un comerciante crea que gana más de lo que gana.
- Adjuntar soporte fotográfico.

### 6.6 Reportes e indicadores
El reporte central es la utilidad, y debe existir en tres niveles:

- Utilidad por venta: precio de venta menos costo específico de la unidad.
- Utilidad bruta del período: ventas menos costo de mercancía vendida.
- Utilidad neta del período: utilidad bruta menos gastos operativos.

**Reportes complementarios:**

- Ventas por día, mes, producto, categoría, vendedor y cliente.
- Compras por día, mes, proveedor y producto.
- Inventario valorizado, con antigüedad de las unidades. Un equipo que lleva 90 días sin venderse es capital detenido y debe verse.
- Rotación por producto y por modelo.
- Cartera por cobrar y por pagar, con antigüedad.
- Flujo de caja y movimientos de bancos.
- Balance de situación: caja, bancos, inventario valorizado, cuentas por cobrar, cuentas por pagar, y el saldo resultante.
- Comisiones por vendedor calculadas sobre utilidad, no sobre venta. Comisionar sobre venta incentiva a regalar el margen.
- Exportación a Excel de todos los reportes.

**Tablero principal del propietario:** venta del día, utilidad del día, utilidad acumulada del mes, efectivo en caja, cartera vencida, equipos sin rotación y stock bajo mínimo.

### 6.7 Usuarios, roles y control

- Roles: propietario, administrador, vendedor, bodega, contador.
- Permisos granulares: quién ve costos, quién ve utilidad, quién puede dar descuento y hasta cuánto, quién anula ventas, quién ajusta inventario.
- Registro de auditoría inmutable: quién cambió un precio, quién modificó un costo, quién anuló una venta, quién ajustó existencias, con fecha y valor anterior. En este rubro, con productos de alto valor unitario, el fraude interno es un riesgo real y este registro es una de las razones por las que un propietario paga.
- Anulación en vez de borrado. Nada se elimina físicamente.

### 6.8 Facturación electrónica
Se mantiene la decisión de no ser proveedor tecnológico ante la DIAN e integrarse con un proveedor autorizado. Es la decisión correcta y no debe reconsiderarse hasta tener volumen y capacidad de cumplimiento.

**Alcance:** factura electrónica de venta, nota crédito y débito, documento equivalente POS electrónico, y a futuro documento soporte y nómina electrónica.

**Consideraciones de implementación:** la emisión debe ser asíncrona, en segundo plano, de forma que si el proveedor o la DIAN están caídos la venta se registre igual y el documento se envíe después. Se necesita una bandeja de documentos pendientes, rechazados y aceptados, con posibilidad de reenvío. El costo por documento del proveedor debe modelarse en el precio de los planes.

### 6.9 Funciones que conviene considerar y no estaban mapeadas

- Garantías y servicio posventa. Registro de la garantía por unidad vendida, con fecha de vencimiento consultable por IMEI. Proceso de equipo devuelto por falla, su envío al proveedor y su reingreso o reposición. En venta de tecnología esto ocurre todas las semanas y es donde se pierde dinero silenciosamente.
- Órdenes de servicio técnico, si el negocio también repara: equipo recibido, diagnóstico, repuestos usados descontados del inventario, y cobro.
- Múltiples sedes y bodegas, con traslados entre ellas y trazabilidad del movimiento.
- Consulta rápida por IMEI: escribir un IMEI y ver toda la historia de ese equipo, a quién se le vendió, cuánto costó y si está en garantía.
- Metas de venta y utilidad por vendedor y por mes.
- Alertas configurables: stock bajo, cartera vencida, equipo sin rotación, margen por debajo del umbral.
- Portal o vista para el contador, con exportaciones en el formato que su software necesita.
- Recordatorios de cobro automáticos por WhatsApp para cartera vencida.

## 7 — EXPERIENCIA DE USO: EL DIFERENCIADOR
La queja de los usuarios actuales es de navegación y diligenciamiento. Por lo tanto la experiencia no es un aspecto estético del proyecto, es el requisito funcional principal y debe tratarse con el mismo rigor que el modelo de datos.

### 7.1 Principios

- Una tarea, una pantalla. Registrar una venta o una compra no debe requerir cambiar de pantalla.
- Sin ventanas apiladas. Nada de un modal que abre otro modal.
- Escribir menos. Búsqueda que filtra mientras se escribe, lector de código de barras y cámara para IMEI, valores recordados de la última operación.
- El teclado manda en computador. Atajos para las acciones frecuentes.
- El dedo manda en celular. Botones grandes, una columna, acciones principales al alcance del pulgar.
- Inicio según el rol. El vendedor entra directo a Nueva venta. El propietario entra al tablero. El contador entra a documentos y exportaciones.
- Mostrar el resultado mientras se trabaja. La utilidad de la venta visible mientras se arma.
- Errores que enseñan. Nunca un error al guardar sin explicación.

### 7.2 Metas medibles
Estas metas deben verificarse con usuarios reales cronómetro en mano, no por opinión:

- Venta de contado de un equipo, de principio a fin: menos de 20 segundos.
- Venta con cliente nuevo y pago mixto: menos de 45 segundos.
- Registro de una compra de 20 equipos con captura de IMEI: menos de 3 minutos.
- Registro de un gasto: menos de 10 segundos.
- Consulta del saldo de un cliente: menos de 5 segundos.
- Cierre de caja: menos de 60 segundos.
- Un vendedor nuevo debe poder facturar sin capacitación formal, solo explorando.

### 7.3 Hardware
Aunque el producto sea web, opera en un mostrador. Hay que definir desde el inicio:

- Impresión de tirilla en impresora térmica: impresora de red por protocolo ESC/POS, o impresión estándar del navegador sobre un formato de 80 mm. La impresión por Bluetooth desde el navegador funciona en Chrome sobre Android y computador, pero no existe en Safari de iPhone.
- Lector de código de barras USB: funciona como teclado, no requiere desarrollo especial.
- Lectura de IMEI con la cámara del celular.
- Envío del comprobante por WhatsApp o correo como alternativa a imprimir.

## 8 — DECISIONES TÉCNICAS

### 8.1 Modo de operación: 100% online
Decisión tomada: la plataforma opera siempre en línea y cada operación se persiste en la base de datos en el momento.

**Justificación:** el modo sin conexión no es una funcionalidad, es una condición que atraviesa todo el modelo de datos e implica identificadores generados en el cliente, resolución de conflictos, numeración de documentos sin servidor y sincronización diferida. En un comercio de tecnología, con local fijo, conexión fija y respaldo de datos móviles, esa complejidad no se justifica.

**Lo que sí hay que resolver aunque sea online, y es barato:**

- Indicador de estado de conexión siempre visible.
- Reintento automático de la operación cuando la conexión se restablece, sin perder lo que el usuario ya digitó.
- Clave de idempotencia en cada operación de venta y de pago, para que un reintento o un doble clic no genere dos ventas ni dos abonos. Obligatorio.
- Guardado de borrador local de la venta en curso, para que un refresco accidental del navegador no borre el trabajo.

### 8.2 Tecnologías

- **Backend:** PHP con Laravel. Sanctum para autenticación, Redis con Horizon para colas, colas obligatorias para facturación electrónica, envío de mensajes y reportes pesados.
- **Base de datos:** PostgreSQL, preferible a MySQL por manejo de tipos, restricciones de integridad y consultas analíticas.
- **Frontend:** React con TypeScript y Vite. TanStack Query para estado de servidor, y una biblioteca de componentes sobre la que construir.
- **No usar Inertia.js.** Mantener una API JSON y un cliente independiente, para no acoplar la vista al servidor y dejar la puerta abierta a una app móvil futura.
- **Aplicación instalable:** PWA basta para instalarse como aplicación. Si más adelante se requiere acceso a hardware nativo, empaquetar el mismo código de React con Capacitor.

### 8.3 Arquitectura: monolito modular en un solo repositorio
Decisión: un repositorio único que contiene backend y frontend, con un backend monolítico organizado por módulos de dominio y una API donde cada recurso expone sus propios endpoints.

**Por qué monolito y no microservicios:**

- Una venta debe descontar inventario, afectar caja, generar cartera y disparar la facturación. Eso exige una sola transacción de base de datos.
- Con equipo pequeño, el costo de operar varios servicios consume el tiempo que debería ir al producto.
- La infraestructura de un monolito es un servidor. La de microservicios es una plataforma.

**Modularidad interna:** organizar el código por dominios con fronteras explícitas — Catálogo, Inventario, Compras, Ventas, Cartera, Caja, Gastos, Facturación, Reportes e Identidad. Cada módulo expone una interfaz y no consulta directamente las tablas de otro.

Lo único que conviene aislar desde el principio es el trabajo asíncrono: la emisión de documentos electrónicos y los envíos de mensajería van por cola, con reintentos y visibilidad de fallas.

### 8.4 Modelo de datos: reglas que no se negocian

- Nunca usar números de punto flotante para dinero. Usar tipo decimal con precisión definida, o enteros en la unidad mínima.
- Guardar la tasa de cambio como dato histórico de la operación. Jamás recalcular el costo de una compra pasada con la tasa de hoy.
- Multiempresa desde el primer día. Cada registro pertenece a un negocio, con filtrado automático y obligatorio.
- Movimientos de inventario como registros de solo agregar. Las existencias son el resultado de los movimientos, no un número que se edita.
- Documentos numerados con secuencia por negocio, controlada en base de datos.
- Fechas con zona horaria explícita.
- Nada se borra. Anulación con motivo, autor y fecha.

### 8.5 Infraestructura

- Un servidor virtual con contenedores, más base de datos gestionada con copias de seguridad automáticas y punto de recuperación en el tiempo.
- Almacenamiento de objetos para imágenes y soportes.
- Ambientes separados de desarrollo, pruebas y producción.
- Despliegue automatizado desde el repositorio, con migraciones versionadas.
- Monitoreo de errores y alertas.
- Restauración de respaldo probada al menos una vez antes de tener el primer cliente real.
- Nada de orquestadores de contenedores en esta etapa.

## 9 — PLAN DE TRABAJO POR ENTREGABLES
Se plantea por hitos verificables, no por tiempos.

- **Hito 0 — Fundación.** Modelo de datos del núcleo (producto, unidad serializada, movimiento de inventario, costeo), multiempresa, autenticación, roles y auditoría.
- **Hito 1 — Operación mínima vendible.** Compras con captura de IMEI y costo en moneda extranjera, catálogo, inventario, venta de contado y a crédito, pagos mixtos, caja, gastos y tablero con utilidad.
- **Hito 2 — Migración e incorporación.** Importador desde Excel con vista previa y validación, carga inicial de saldos, flujo de configuración inicial guiado.
- **Hito 3 — Cartera y posventa.** Abonos, estados de cuenta, antigüedad, alertas de mora, garantías por IMEI y devoluciones.
- **Hito 4 — Facturación electrónica.** Integración con proveedor autorizado, bandeja de documentos, notas crédito y contingencia.
- **Hito 5 — Escala.** Multisede, traslados, comisiones, metas, reportes avanzados y recordatorios automáticos.
- **Hito 6 — Integraciones.** Datáfonos y pasarelas, WhatsApp, exportación contable y API pública.

**Regla de avance:** no pasar al siguiente hito sin que el anterior esté en uso por comercios reales.

## 10 — MARCO LEGAL Y REGULATORIO
Mapa de referencia, no concepto jurídico. Validar con abogado y contador antes de lanzar.

### 10.1 Protección de datos personales

- Marco: Ley 1581 de 2012 y Decreto 1074 de 2015 (compiló el Decreto 1377 de 2013).
- Roles: comercio = responsable del tratamiento; empresa de software = encargado. Debe quedar escrito en el contrato.
- Contrato de encargo del tratamiento obligatorio con cada cliente.
- Política de tratamiento de datos y aviso de privacidad publicados en el sitio.
- Autorización del titular y mecanismo de atención de consultas y reclamos.
- Registro Nacional de Bases de Datos ante la SIC, cuando aplique.
- Deber de seguridad e informe de incidentes.
- Transferencia internacional: verificar nivel adecuado de protección o usar cláusulas contractuales si la infraestructura está fuera de Colombia.

### 10.2 Facturación electrónica

- Marco: artículo 616-1 del Estatuto Tributario y Resolución DIAN 000165 de 2023 (derogó la Resolución 000042 de 2020 desde febrero de 2024).
- Ruta recomendada: integrarse con un proveedor tecnológico autorizado, no ser proveedor tecnológico propio hasta tener volumen y capacidad de cumplimiento.
- Documentos: factura electrónica de venta, notas crédito y débito, documento equivalente POS electrónico, documento soporte, nómina electrónica.
- Documento equivalente POS: con Resolución 165, cuando identifica al adquiriente, sirve como soporte de costos, deducciones e impuestos descontables. Confirmar con contador.
- Numeración autorizada por la DIAN; la plataforma debe administrar rangos, vigencias y alertas de agotamiento.
- Plan de contingencia para facturar cuando falla el sistema.
- Conservación de documentos según artículo 632 del Estatuto Tributario.
- RADIAN: relevante si se ofrece financiamiento o negociación de cartera.

### 10.3 Obligaciones como empresa de software

- Constitución: sociedad, RUT, matrícula mercantil.
- IVA del 19% sobre el software como servicio: afecta el precio y debe comunicarse con claridad.
- Facturación propia a los clientes por la suscripción.
- Retenciones: verificar con contador.

### 10.4 Contratos con el cliente

- Términos y condiciones, política de uso aceptable.
- Propiedad de los datos: expreso que la información es del comercio, exportable en cualquier momento incluso al cancelar.
- Niveles de servicio, ventanas de mantenimiento, política de respaldo.
- Política de cancelación, reembolso y retención de datos tras la baja.
- Limitación de responsabilidad frente a decisiones tributarias del cliente.
- Estatuto del Consumidor (Ley 1480 de 2011), si aplica con personas naturales.

### 10.5 Propiedad intelectual

- Cesión de derechos patrimoniales por escrito de cada desarrollador, antes de la primera línea de código. Punto más descuidado y más peligroso.
- Registro del software ante la Dirección Nacional de Derecho de Autor (no obligatorio, da fecha cierta).
- Registro de marca ante la SIC, con búsqueda de antecedentes.
- Revisión de licencias de bibliotecas de terceros.
- Acuerdos de confidencialidad con desarrolladores y aliados.

### 10.6 Precauciones específicas de la estrategia de migración

- Importar únicamente archivos que el propio usuario exporte, con su consentimiento explícito. Nunca acceder a sistemas de terceros ni hacer ingeniería inversa.
- No usar la marca del competidor de forma que induzca a confusión o lo denigre. Comparación objetiva y veraz sí; publicidad engañosa o desleal no (Ley 256 de 1996).
- No contactar usuarios del competidor usando bases de datos obtenidas sin autorización.

### 10.7 Sectoriales

- Garantía legal (Ley 1480): el software debe permitir registrar y consultar la garantía por unidad.
- Prevención de lavado de activos: verificar obligaciones de reporte en operaciones de alto valor.
- Si se llega a intermediar pagos, entra en el ámbito de la regulación financiera.

## 11 — RIESGOS PRINCIPALES

- Errores de costeo: requiere pruebas automatizadas exhaustivas sobre el módulo de costeo.
- Dependencia del proveedor de facturación electrónica: mitigar con emisión asíncrona, bandeja de reintentos y evaluación de un segundo proveedor.
- Subestimar la migración: datos reales llegan sucios, incompletos y duplicados.
- Alcance creciente: la disciplina de hitos protege el proyecto.
- Distribución: definir el canal desde ahora — referidos, aliados que venden equipos, contadores, grupos del sector.
- Competir por precio: atrae a los clientes menos fieles; la retención debe venir del historial acumulado.
- Seguridad: se custodian datos de clientes y de dinero; un incidente temprano es difícil de sobrevivir reputacionalmente.

## 12 — MÉTRICAS DE ÉXITO

- Comercios usando la plataforma al menos cinco días por semana.
- Porcentaje de ventas del negocio registradas en la plataforma.
- Tiempo mediano real de registro de venta y de compra, medido en producción.
- Tasa de finalización de la migración inicial.
- Retención a 30, 60 y 90 días.
- Número de tiquetes de soporte por comercio y por mes (debe bajar con el tiempo).
- Porcentaje de documentos electrónicos aceptados por la DIAN al primer intento.

## 13 — DECISIONES PENDIENTES

- Nombre y marca, con búsqueda de antecedentes.
- Selección del proveedor tecnológico de facturación electrónica, con su costo por documento.
- Precio definitivo de los planes y qué límite los diferencia.
- Decisión sobre impresión térmica, que condiciona el diseño desde el inicio.
- Alcance del módulo de servicio técnico: si entra o no.
- Si se soporta multisede desde el hito 1 o después.
- Modelo de costeo para artículos no serializados: promedio ponderado o PEPS.
- Cinco a diez comercios reales dispuestos a probar y a ser cronometrados.

## 14 — FUENTES CONSULTADAS

- posmobile.com.co, sitio oficial y planes de POS Mobile.
- Ficha de POS Mobile de ABSoft en Google Play y App Store.
- Comparativos de precios de software contable y de facturación en Colombia, 2026.
- Resolución DIAN 000165 de 2023, sistema de facturación electrónica.
- Ley 1581 de 2012 y normas reglamentarias sobre protección de datos personales.
- Ley 1480 de 2011, Estatuto del Consumidor.
- Artículos 616-1 y 632 del Estatuto Tributario.
