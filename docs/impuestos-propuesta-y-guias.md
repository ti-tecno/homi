# Impuestos en Homi: qué quedó, guías y propuesta para unir los sistemas

Fecha: 7 de diciembre de 2026.

## 1. Qué quedó hecho

El backoffice de Homi tiene una sección nueva, **Impuestos**, con seis pestañas:

| Pestaña | Para qué sirve |
|---|---|
| Resumen del año | Mes por mes: hospedaje, retenciones, IVA a pagar y estado de cada declaración. |
| Declarar un mes | Las cantidades exactas que se capturan en el formulario del SAT y una lista de revisión. |
| Facturas de gastos | Todas las facturas del año; aquí se marca cuáles se acreditan y a qué propiedad pertenecen. |
| Declaraciones y pagos | El control de lo presentado: número de operación, total, vigencia y si ya se pagó. |
| Reparto por propiedad | Lo que deja cada departamento ya sin impuestos (la tabla para tu papá). |
| Cargar datos | Subir el reporte de Airbnb y los XML de facturas, y ligar cada anuncio con su propiedad. |

Datos ya cargados en la base de Homi (cuenta "MarHost Admin", que es donde están Casa Blanca y Homi Boca del Río):

- 174 movimientos de Airbnb, del 30 de mayo al 6 de diciembre de 2026.
- 36 facturas de gastos de 2026 emitidas al régimen de plataformas. Las de septiembre y octubre quedaron marcadas como acreditadas (son las que declaramos); las de enero a agosto, desmarcadas; las 4 de noviembre, marcadas y pendientes de que las revises.
- 10 declaraciones presentadas (7 de plataformas y 3 de actividad empresarial), con las tres de hoy como pendientes de pago.
- Los dos anuncios ligados a su propiedad; Casa Blanca con "Papá" como persona a la que se le entrega.
- Tasa de ISR anual estimada: 34%.

Las cifras que muestra coinciden con lo que declaramos: $2,408 por pagar con vigencia al 9 de diciembre, y noviembre como siguiente declaración.

**Lo que falta para usarlo en homi.sofiai.com.mx:** subir los archivos al hosting (guía A). Los datos ya están en la base; lo que no está publicado es el código.

## 2. Guías

### A. Publicar el módulo en el hosting (una sola vez)

1. Entra a cPanel → Administrador de archivos → carpeta de `homi.sofiai.com.mx`.
2. Sube estos cuatro archivos de `homi-sofiai/php/`, reemplazando los que ya existen:
   - `backoffice.php`
   - `backoffice.en.php`
   - `api/taxes.php` (nuevo)
   - `api/taxes_lib.php` (nuevo)
3. No hace falta correr `migrate_taxes.sql`: las tablas ya se crearon al cargar los datos. Solo se usaría en una instalación nueva.
4. Abre `https://homi.sofiai.com.mx/backoffice.php`, inicia sesión y entra a **Impuestos**. Debes ver $2,408 por pagar.

No subas `api/config.local.php`.

### B. Cada mes: cargar el reporte de Airbnb

Cuándo: del día 1 al 10, cuando ya terminó el mes que vas a declarar.

1. En Airbnb: **Ingresos** → **Historial de transacciones** → pestaña "Pagados".
2. Fechas: del día 1 del mes que vas a declarar a hoy. Si el rango incluye meses ya cargados no pasa nada: lo repetido se omite.
3. **Descargar CSV**. El idioma de Airbnb debe estar en español.
4. En Homi: **Impuestos** → **Cargar datos** → **Subir CSV de Airbnb**.
5. Debe decir cuántos movimientos nuevos entraron. Revisa en "Resumen del año" que el mes aparezca.
6. Guarda el CSV en Drive, en `sat/2026/Plataformas/Airbnb reportes/`, como respaldo.

Si aparece un anuncio nuevo, lígalo con su propiedad en la tabla "Anuncios y propiedades" de la misma pestaña.

### C. Cada mes: cargar las facturas de gastos

Hay dos caminos; usa el que tengas a la mano.

**Camino 1: XML del portal del SAT (no necesita el sistema de descarga).**

1. Portal del SAT → **Factura electrónica** → **Consultar facturas recibidas**. Entra con RFC y contraseña.
2. Busca por fecha de emisión el mes completo.
3. Descarga el XML de cada factura de gastos de los departamentos.
4. En Homi: **Impuestos** → **Cargar datos** → **Subir XML de facturas**. Selecciona todos los XML juntos.
5. Si alguno no entra, el mensaje dice cuál y por qué (por ejemplo, notas de crédito o complementos de pago, que no se cargan).

**Camino 2: desde tn-sat (cuando la descarga masiva sí trajo el mes).**

1. Con tn-sat corriendo, abre una terminal en `c:\workspace\SAT\tn-sat\backend`.
2. Ejecuta, cambiando el mes: `node scripts/exportar-para-homi.cjs gastos-2026-12.json 2026-12`
3. En Homi: **Subir XML de facturas** y elige ese archivo `.json`.

Después, en cualquiera de los dos caminos:

1. Abre **Declarar un mes** y revisa la lista de facturas.
2. Desmarca "Acreditar" en lo que no sea gasto de los departamentos.
3. Asigna la propiedad a cada factura si quieres que el reparto la tome en cuenta.

Una factura nueva entra marcada como acreditable cuando viene al régimen 625 y trae IVA. Las de otro régimen entran desmarcadas y con una etiqueta de aviso.

### D. Cada mes: presentar la declaración

1. En Homi: **Impuestos** → **Declarar un mes**. Elige el mes.
2. Revisa "Antes de enviar". Los dos primeros puntos deben decir "Listo".
3. Compara los ingresos con la constancia de retenciones de Airbnb (portal del SAT → CFDI de retenciones recibidas, por mes de emisión; Airbnb la emite los primeros días del mes siguiente).
4. En el portal del SAT abre **Declaraciones de pago de plataformas tecnológicas** y captura las cantidades de "Lo que se captura en el SAT", en ese orden.
5. El IVA a cargo que calcule el SAT debe coincidir con el estimado de Homi. Si presentas tarde, el SAT agrega actualización y recargos.
6. Envía y descarga el acuse.

Fecha límite: el día 17 del mes siguiente.

### E. Registrar el acuse y el pago

1. En **Declarar un mes** pulsa **Registrar declaración presentada**. Ya trae el mes, los ingresos y el IVA.
2. Copia del acuse: número de operación, recargos, total a pagar y vigencia de la línea de captura.
3. Guarda. El mes pasa a "Por pagar".
4. Paga la línea de captura en tu banco.
5. En **Declaraciones y pagos** pulsa **Marcar pagada**.
6. Guarda el acuse y el recibo del banco en Drive, en `sat/2026/impuestos/Declaraciones/AAAA-MM Plataformas/`.

Para una complementaria, registra otra declaración del mismo mes con tipo "Complementaria".

### F. Saber cuánto mandarle a tu papá

1. **Impuestos** → **Reparto por propiedad** → elige Casa Blanca.
2. La columna **Para entregar** es el depósito de Airbnb menos el IVA que tú pagas al SAT.
3. La columna **Para entregar ya sin ISR** descuenta además el ISR anual estimado.
4. **CSV** descarga la tabla para compartirla.

La tasa de ISR se cambia ahí mismo. Es una estimación: 34% de tasa marginal menos el 4% ya retenido, sin deducciones.

### G. Corregir o volver a cargar

- Subir otra vez el mismo reporte o los mismos XML no duplica nada.
- Una declaración mal capturada se corrige con **Editar**, o se quita con **Quitar** (no cambia nada en el SAT).
- Una factura en el mes equivocado se mueve con el selector de mes en **Facturas de gastos**.
- Para una carga inicial en otra cuenta existe `carga-inicial.php` (se usó hoy; está en la carpeta temporal de la sesión, pídeme copiarlo al repositorio si lo quieres conservar).

## 3. Propuesta: cómo unir Homi con el sistema que descarga facturas

### Lo que hace cada sistema hoy

| | Homi | tn-sat |
|---|---|---|
| Qué es | Panel del anfitrión: propiedades, reservaciones, huéspedes | Descarga masiva de facturas del SAT y clasificación |
| Tecnología | PHP y MySQL en hosting compartido (Neubox) | NestJS, React y DynamoDB, corre en tu PC |
| Qué necesita | Usuario y contraseña | Tu e.firma |
| Dónde corre | En internet, siempre encendido | Solo cuando lo arrancas |

### Recomendación

No fusionar el código. Dejar a **Homi como el lugar donde se ve y se decide**, y a **tn-sat como el recolector que corre en tu PC** y le manda facturas a Homi.

Razones:

- **La e.firma no debe vivir en un hosting compartido.** Para descargar facturas desde Homi habría que subir tu llave y su contraseña a Neubox. Si alguien entra al hosting, puede firmar por ti ante el SAT.
- **Homi no tiene procesos de fondo.** La descarga del SAT tarda horas o días y hay que preguntar varias veces; tn-sat ya resuelve eso con su revisor periódico. En el hosting habría que rehacerlo con tareas programadas.
- **Homi no usa librerías externas.** El servicio del SAT pide firmar XML con la e.firma; escribir eso a mano en PHP es mucho trabajo y riesgo.
- **Pasar Homi a la tecnología de tn-sat** sería rehacer un sistema que ya está en producción con otro cliente.

Lo que sí conviene unir son los datos, y eso ya empezó: Homi recibe el archivo que exporta tn-sat.

### Fases

**Fase 1 (hecha hoy).** Módulo de Impuestos en Homi, con carga manual del reporte de Airbnb y de las facturas (XML o archivo de tn-sat).

**Fase 2: que tn-sat le mande las facturas a Homi sin archivos.**

- En Homi: una llave de acceso por cuenta, solo para recibir facturas.
- En tn-sat: al terminar de procesar un paquete del SAT, enviar a Homi las facturas del régimen 625.
- Resultado: la guía C desaparece cuando la descarga masiva funciona. El camino de los XML queda como respaldo para cuando el SAT falle, como pasó con noviembre.

**Fase 3: cerrar el ciclo dentro de Homi.**

- Ligar cada movimiento de Airbnb con su reservación en Homi (el código de confirmación de Airbnb es el mismo que el número de reservación), para ver la ganancia por estancia.
- Recordatorios: día 5, cargar datos; día 15, declarar; un día antes de que venza la línea de captura.
- Guardar el PDF del acuse y el recibo de pago junto a cada declaración.
- Resumen para la declaración anual, incluida la nota de no contar dos veces los $9,476 de hospedaje de agosto.

**Fase 4 (opcional): ofrecerlo a otros anfitriones** como parte del plan Pro. El módulo ya separa los datos por cuenta.

### Lo que Homi no debe hacer

- Guardar la e.firma o la contraseña del SAT.
- Presentar declaraciones. Homi prepara las cifras; tú las capturas y envías en el portal.

## 4. Pendientes y límites

- **Publicar en el hosting** (guía A). Sin eso, la sección solo existe en tu máquina.
- **Revisar las 4 facturas de noviembre** antes de declarar. "Ornamento Grinch" de Chedraui ($68.69 de IVA) quedó marcada; desmárcala si no es gasto del departamento. Con las 4, el IVA de noviembre sale en $1,015; sin ninguna, en $1,235.
- **Quién ve los impuestos:** solo los usuarios con rol de dueño. Hoy la cuenta tiene dos dueños y ambos los ven.
- **Los datos fiscales quedan en la base del hosting.** No incluyen tu RFC ni datos de huéspedes, pero sí montos y proveedores.
- **Solo lee el reporte de Airbnb en español.** Otra plataforma (Booking, directo) necesitaría su propio lector.
- **El movimiento de "Cobro de la resolución" de septiembre ($400)** aparece como "otros" y no está en los ingresos declarados. Sigue pendiente de consultar con tu contadora.
- **Actividad empresarial** solo tiene el registro de declaraciones; Homi no calcula ese régimen.
- **Probado en una base de prueba local**, con los mismos datos. En el hosting todavía no se ha abierto la pantalla.
- **Sin commit.** Los cambios están en el repositorio `homi-sofiai` sin confirmar; el exportador nuevo está en `tn-sat/backend/scripts/`.
