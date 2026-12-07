# MarHost — Guía de instalación en Neubox (homi.sofiai.com.mx)

## Paso 1 — Crear la base de datos en cPanel

1. Entra a **cPanel** → sección **Bases de datos** → **MySQL Databases**
2. Crea una nueva base de datos, por ejemplo: `sofiai_marhost`
3. Crea un usuario MySQL con contraseña segura
4. Asigna el usuario a la base de datos con **Todos los privilegios**
5. Anota: nombre de BD, usuario y contraseña

---

## Paso 2 — Subir los archivos

1. En cPanel → **Administrador de Archivos** → entra a `public_html/homi/`
   (o la carpeta que corresponde a `homi.sofiai.com.mx`)
2. Sube **todos los archivos** de este proyecto manteniendo la estructura:

```
public_html/homi/
├── .htaccess
├── index.php
├── backoffice.php         ← panel de administración
├── registro.php           ← formulario de huéspedes
├── acceso-salida.php      ← instrucciones de acceso por reservación
├── r.php                  ← resolución de links cortos
├── api/
│   ├── config.php         ← ⚠️ configúralo primero
│   ├── auth.php
│   ├── properties.php
│   ├── guests.php
│   ├── documents.php
│   ├── dashboard.php
│   ├── bookings.php
│   ├── short_links.php
│   └── admin.php
├── install.sql
├── migrate_booking_access_codes.sql
├── migrate_short_links.sql
└── uploads/               ← créala si no existe (permisos 750)
```

---

## Paso 3 — Configurar `api/config.php`

Abre `api/config.php` con el editor de cPanel y cambia:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sofiai_marhost');   // ← nombre de tu BD
define('DB_USER', 'sofiai_usr');       // ← tu usuario MySQL
define('DB_PASS', 'TuPasswordSeguro'); // ← tu contraseña MySQL

// JWT — genera uno único:
// En cPanel → Terminal: php -r "echo bin2hex(random_bytes(32));"
define('JWT_SECRET', 'pega_aqui_64_caracteres_aleatorios');

// AWS S3 (para fotos de IDs)
define('AWS_KEY',    'TU_ACCESS_KEY_ID');
define('AWS_SECRET', 'TU_SECRET_ACCESS_KEY');
define('S3_BUCKET',  'marhost-documents');

define('APP_URL', 'https://homi.sofiai.com.mx');
```

---

## Paso 4 — Crear las tablas (install.sql)

1. En cPanel → **phpMyAdmin** → selecciona tu base de datos
2. Clic en pestaña **SQL**
3. Pega el contenido de `install.sql` y ejecuta
4. Verifica que se crearon las tablas: `tenants`, `properties`, `guests`, `bookings` y `short_links`

Si la base ya estaba instalada, ejecuta también `migrate_booking_access_codes.sql` y `migrate_short_links.sql` desde phpMyAdmin → SQL. Estas migraciones no eliminan reservaciones existentes.

---

## Paso 5 — Permisos de carpetas

En cPanel → Administrador de Archivos, asegura:
- `uploads/` → permisos **750**
- `api/config.php` → permisos **600** (solo lectura del servidor)

---

## Paso 6 — Cambiar el password del super admin

El script SQL crea un usuario administrador inicial:
- **Email:** `admin@homi.sofiai.com.mx`
- **Password:** `password`

⚠️ **Cámbialo inmediatamente** desde el backoffice → tu perfil.

---

## Paso 7 — Probar

Abre en el navegador:
- `https://homi.sofiai.com.mx/` → Página principal
- `https://homi.sofiai.com.mx/backoffice.php` → Panel admin
- `https://homi.sofiai.com.mx/registro.php?tenant=TU_UUID&prop=TU_PROP` → Formulario huésped

## Reservaciones y códigos de acceso

Desde `backoffice.php` → **Reservaciones** puedes capturar el número de reservación, el código de la puerta del edificio y el código de la puerta del departamento. El botón 🔑 de cada reservación permite actualizar ambos códigos después de guardarla.

La página de instrucciones busca directamente en la base de datos usando únicamente el número de reservación:

`https://homi.sofiai.com.mx/acceso-salida.php?reservation=NUMERO_DE_RESERVACION`

Ejemplo: `https://homi.sofiai.com.mx/acceso-salida.php?reservation=HM1234567890`

Cada vez que se abre la página consulta los códigos actuales, por lo que no es necesario regenerar el enlace cuando cambie un código. Sin un número válido muestra `No disponible`.

## Impuestos

Desde `backoffice.php` → **Impuestos** se carga el reporte de transacciones de Airbnb y las facturas de gastos, se ve qué capturar en la declaración mensual de plataformas del SAT, se registran las declaraciones presentadas y su pago, y se calcula el reparto por propiedad. Si la base ya estaba instalada, ejecuta `migrate_taxes.sql` desde phpMyAdmin → SQL (solo crea tablas nuevas `tax_*`) y sube `api/taxes.php`, `api/taxes_lib.php`, `backoffice.php` y `backoffice.en.php`.

---

## Cómo funciona el sistema multi-tenant (SaaS)

```
Arrendador A  →  tenant_uuid: aaa-111  →  propiedades A1, A2
Arrendador B  →  tenant_uuid: bbb-222  →  propiedades B1
Tú (admin)    →  role: superadmin       →  ves y gestionas TODOS
```

Cada arrendador:
1. Se registra en `backoffice.php`
2. Agrega sus propiedades
3. Crea una reservación con su número de reservación
4. Genera el link de registro desde la reservación
5. Envía el link de registro y las instrucciones de acceso al huésped

---

## Endpoints de la API

| Método | URL                              | Descripción                  |
|--------|----------------------------------|------------------------------|
| POST   | `/api/auth.php?action=register`  | Registro de arrendador       |
| POST   | `/api/auth.php?action=login`     | Login                        |
| GET    | `/api/auth.php?action=me`        | Perfil actual                |
| GET    | `/api/properties.php`            | Listar propiedades           |
| POST   | `/api/properties.php`            | Crear propiedad              |
| PATCH  | `/api/properties.php?id=X`       | Editar propiedad             |
| DELETE | `/api/properties.php?id=X`       | Eliminar propiedad           |
| GET    | `/api/properties.php?id=X&action=link` | Generar link de registro |
| GET    | `/api/properties.php?action=public&tenant=X&prop=Y` | Datos públicos |
| POST   | `/api/guests.php?action=register`| Registro público de huésped  |
| GET    | `/api/guests.php`                | Listar huéspedes             |
| GET    | `/api/guests.php?id=X`           | Detalle de huésped           |
| PATCH  | `/api/guests.php?id=X`           | Actualizar / verificar       |
| DELETE | `/api/guests.php?id=X`           | Eliminar huésped             |
| POST   | `/api/documents.php?guestId=X`   | Subir documento              |
| GET    | `/api/documents.php?guestId=X`   | Listar documentos            |
| POST   | `/api/track.php`                 | Registrar visita a una guía (público, lo llama `track.js`) |
| GET    | `/api/analytics.php?page=X&days=30` | Visitas, lugares y tiempo por zona de una guía |
| GET    | `/api/dashboard.php`             | Estadísticas                 |
| GET    | `/api/bookings.php`              | Reservaciones                |
| POST   | `/api/bookings.php`              | Nueva reservación            |
| PATCH  | `/api/bookings.php?id=X`         | Actualizar reservación       |
| POST   | `/api/short_links.php?action=create` | Crear link corto de registro |
| GET    | `/api/admin.php`                 | (superadmin) Listar clientes |
| PATCH  | `/api/admin.php?id=X`            | (superadmin) Cambiar plan    |
| GET    | `/api/taxes.php?year=AAAA`       | Impuestos: resumen del año   |
| POST   | `/api/taxes.php?action=import-airbnb` | Cargar reporte de Airbnb (CSV) |
| POST   | `/api/taxes.php?action=import-cfdi`   | Cargar facturas de gastos (XML) |
| POST   | `/api/taxes.php?action=return`  | Registrar declaración presentada |

---

## Requisitos de Neubox / cPanel

- PHP **8.1+** (cPanel → Seleccionar Versión PHP)
- Extensiones PHP: `pdo_mysql`, `curl`, `json`, `mbstring` (todas vienen activadas por defecto)
- MySQL 5.7+ o MariaDB 10.3+
- HTTPS activo (Let's Encrypt gratuito desde cPanel → SSL/TLS)

---

## Soporte

Homi © 2026 · homi.sofiai.com.mx
