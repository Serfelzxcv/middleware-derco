# Internal API

API interna en Laravel para integracion con 3PD Tracking.

## Base URL

Publicamente, la API queda disponible en:

```text
https://internal-api.dercocenterroberts.pe/api
```

En el VPS tambien puede consultarse localmente por `http://127.0.0.1:8085/api`.

## Rutas

| Metodo | Ruta | Descripcion |
| --- | --- | --- |
| `GET` | `/health` | Verifica que la API este activa. |
| `POST` | `/login` | Genera token interno para consumir esta API. |
| `POST` | `/logout` | Revoca el token interno actual. |
| `POST` | `/3pd/login` | Autentica contra 3PD SSO y guarda el token JWT en cache. |
| `GET` | `/3pd/download` | Descarga leads desde 3PD usando filtros opcionales. |
| `POST` | `/3pd/digital-leads` | Envia leads digitales actualizados a 3PD. |
| `POST` | `/3pd/quotations` | Envia cotizaciones a 3PD. |
| `POST` | `/3pd/billings` | Envia informacion de facturacion a 3PD. |

## Health

### `GET /api/health`

Respuesta esperada:

```json
{
  "status": "ok",
  "app": "internal-api"
}
```

## 3PD

Todas las rutas `/api/3pd/*` requieren token interno:

```http
Authorization: Bearer {access_token}
Accept: application/json
```

## Autenticacion interna

### `POST /api/login`

Genera un token propio para consumir esta API. Usa el mismo usuario y password configurados para 3PD en `.env`:

```env
THREE_PD_EMAIL=
THREE_PD_PASSWORD=
```

Si el usuario no existe en la tabla `users`, se crea automaticamente. Si ya existe, se actualiza su password con el valor actual del `.env`.

Body:

```json
{
  "email": "usuario@example.com",
  "password": "password"
}
```

Respuesta:

```json
{
  "success": true,
  "token_type": "Bearer",
  "access_token": "1|...",
  "expires_at": "2026-05-09T12:00:00.000000Z"
}
```

Usar el token en Postman:

```http
Authorization: Bearer 1|...
```

### `POST /api/logout`

Revoca el token actual.

Requiere:

```http
Authorization: Bearer {access_token}
```

### `POST /api/3pd/login`

Obtiene un token JWT desde 3PD SSO usando las credenciales configuradas en `.env`.

No requiere body.

Respuesta esperada:

```json
{
  "message": "Token obtenido correctamente",
  "token_preview": "eyJ..."
}
```

### `GET /api/3pd/download`

Devuelve leads sincronizados desde Redis o base de datos local.

Este endpoint mantiene el formato de respuesta anterior, pero ya no debe llamar al proveedor 3PD en cada request. La descarga real hacia 3PD la ejecuta el scheduler mediante el comando `3pd:sync-leads`.

Query params opcionales:

| Parametro | Tipo | Descripcion |
| --- | --- | --- |
| `make` | `string` | Marca. Ejemplo: `Subaru`. |
| `start` | `string` | Fecha inicial. Ejemplo: `2025-01-01T00:00:00Z`. |
| `end` | `string` | Fecha final. Ejemplo: `2025-01-31T23:59:59Z`. |
| `branch_office` | `string` | Codigo o nombre de sucursal, segun lo esperado por 3PD. |

Ejemplo:

```http
GET /api/3pd/download?make=Subaru&start=2025-01-01T00:00:00Z&end=2025-01-31T23:59:59Z
```

Respuesta:

```json
{
  "success": true,
  "status": 200,
  "external_url": "https://...",
  "data": {}
}
```

### `POST /api/3pd/digital-leads`

Envia leads digitales a 3PD.

Body:

```json
{
  "digital_leads": [
    {
      "id_lead": 123,
      "status": "contacted",
      "loss_reason": "",
      "first_attention_date": "2025-01-02T10:00:00Z",
      "assignment_date": "2025-01-01T09:00:00Z",
      "sales_person_id": "VENDEDOR001"
    }
  ]
}
```

Campos requeridos por cada item:

| Campo | Tipo |
| --- | --- |
| `id_lead` | `integer` |
| `status` | `string` |
| `loss_reason` | `string` |
| `first_attention_date` | `string` |
| `assignment_date` | `string` |
| `sales_person_id` | `string` |

### `POST /api/3pd/quotations`

Envia cotizaciones a 3PD.

Body:

```json
{
  "quotations": [
    {
      "id_quotation": "COT-001",
      "id_lead": 123,
      "identification_type": "DNI",
      "identification_number": "12345678",
      "sales_person_id": "VENDEDOR001",
      "lead_source": "web",
      "campaign_source": "google",
      "pay_method": "cash",
      "make": "Subaru",
      "product_name": "Forester",
      "quotation_date": "2025-01-03T12:00:00Z",
      "unit_price": 30000,
      "accessories_price": 500,
      "total_discounts": 1000,
      "email_address": "cliente@example.com",
      "mobile_phone": "999999999",
      "first_name": "Juan",
      "last_name": "Perez",
      "company_name": "",
      "version": "2.0 AWD"
    }
  ]
}
```

Campos requeridos por cada item:

| Campo | Tipo |
| --- | --- |
| `id_quotation` | `string` |
| `identification_type` | `string` |
| `identification_number` | `string` |
| `sales_person_id` | `string` |
| `lead_source` | `string` |
| `campaign_source` | `string` |
| `pay_method` | `string` |
| `make` | `string` |
| `product_name` | `string` |
| `quotation_date` | `string` |
| `unit_price` | `mixed` |
| `accessories_price` | `mixed` |
| `total_discounts` | `mixed` |
| `email_address` | `email` |
| `mobile_phone` | `string` |
| `first_name` | `string` |
| `last_name` | `string` |
| `company_name` | `string` |

Campos opcionales o nullable:

| Campo | Tipo |
| --- | --- |
| `id_lead` | `integer|null` |
| `version` | `string|null` |

### `POST /api/3pd/billings`

Envia informacion de facturacion a 3PD.

Body:

```json
{
  "billings": [
    {
      "id_lead": 123,
      "id_quotation": 456,
      "closing_date": "2025-01-04T16:00:00Z",
      "sales_person_id": "VENDEDOR001",
      "vin": "JF1XXXXXXXXXXXXXX",
      "invoice_number": "F001-000001",
      "delivery_date": "2025-01-10T10:00:00Z",
      "email": "cliente@example.com",
      "phone": "999999999",
      "identification_number": "12345678",
      "identification_type": "DNI",
      "company_name": "",
      "first_name": "Juan",
      "last_name": "Perez",
      "plate": "ABC123"
    }
  ]
}
```

Campos requeridos por cada item:

| Campo | Tipo |
| --- | --- |
| `closing_date` | `string` |
| `sales_person_id` | `string` |
| `vin` | `string` |
| `invoice_number` | `string` |
| `identification_number` | `string` |
| `identification_type` | `string` |
| `company_name` | `string` |
| `first_name` | `string` |
| `last_name` | `string` |

Campos opcionales o nullable:

| Campo | Tipo |
| --- | --- |
| `id_lead` | `integer|null` |
| `id_quotation` | `integer|null` |
| `delivery_date` | `string|null` |
| `email` | `email|null` |
| `phone` | `string|null` |
| `plate` | `string|null` |

## Formato de respuesta de 3PD

Las rutas que llaman a 3PD responden con este formato:

```json
{
  "success": true,
  "status": 200,
  "external_url": "https://...",
  "data": {}
}
```

## Sincronizacion de leads

La sincronizacion de leads esta disenada para no descargar todos los registros cada vez que el frontend consulta la API.

Flujo:

1. En la primera ejecucion, si no existe data local sincronizada, se hace una carga inicial completa desde 3PD.
2. Los leads se guardan en la tabla `leads` usando `id_lead` como identificador unico.
3. Tambien se guardan en Redis para lectura rapida con claves como `lead:{id_lead}`.
4. Luego, el scheduler ejecuta sincronizaciones incrementales cada 5 segundos.
5. Cada sincronizacion incremental consulta una ventana de tiempo:

```text
desde = last_successful_sync - 30 segundos
hasta = now
```

La ventana considera:

```text
LeadDateTime entre desde y hasta
OR UploadedDate entre desde y hasta
```

`LeadDateTime` detecta leads nuevos. `UploadedDate` detecta leads modificados o procesados. Si `UploadedDate` viene `null`, se conserva `LeadDateTime` como referencia principal.

### Deduplicacion

La tabla local usa `id_lead` como valor unico. Cada ciclo usa upsert:

- Si el lead no existe, se inserta.
- Si el lead ya existe, se actualiza.
- Si el mismo lead vuelve a llegar por el margen de 30 segundos, no se duplica.

### Redis

Redis se usa como cache de lectura rapida, no como almacenamiento permanente.

Claves usadas:

| Clave | Uso |
| --- | --- |
| `lead:{id_lead}` | JSON del lead por ID. |
| `leads:ids` | Set de IDs disponibles en Redis. |
| `sync:last_successful_sync` | Fecha usada para la siguiente ventana incremental. |
| `sync:last_success_at` | Fecha/hora de la ultima sincronizacion exitosa. |
| `sync:is_running` | Marca informativa de sincronizacion en curso. |
| `sync:next_retry_at` | Fecha/hora hasta la cual se respeta backoff. |
| `sync:error_count` | Cantidad consecutiva de errores. |

Si Redis se pierde, la data historica sigue en base de datos. Se puede reconstruir Redis con:

```bash
php artisan 3pd:rebuild-leads-redis
```

### Comandos

Ejecutar sincronizacion manual:

```bash
php artisan 3pd:sync-leads
```

Forzar sincronizacion ignorando backoff:

```bash
php artisan 3pd:sync-leads --force
```

Reconstruir Redis desde base de datos:

```bash
php artisan 3pd:rebuild-leads-redis
```

### Scheduler

El scheduler esta configurado en `routes/console.php`:

```php
Schedule::command('3pd:sync-leads')
    ->everyFiveSeconds()
    ->withoutOverlapping();
```

En Docker existe el servicio `internal_api_scheduler`, que ejecuta:

```bash
php artisan schedule:work
```

Despues de actualizar el proyecto, reconstruir los contenedores y ejecutar migraciones:

```bash
docker compose up -d --build
docker exec internal_api_app php artisan migrate
```

### Backoff ante errores

Si el proveedor responde con error o timeout, no se borra Redis ni base de datos. Se conserva la ultima data valida.

Backoff progresivo:

| Error consecutivo | Espera |
| --- | --- |
| 1 | 1 minuto |
| 2 | 3 minutos |
| 3 | 5 minutos |
| 4 o mas | 10 minutos |

Los logs registran endpoint, status code cuando existe, cantidad de leads recibidos, duracion y error.

Si ocurre un error interno:

```json
{
  "success": false,
  "message": "Descripcion del error"
}
```

## Git Ignore

Este proyecto debe subir al repositorio solo codigo fuente, configuracion base y archivos necesarios para construir la aplicacion.

No subir al repo:

| Archivo o carpeta | Motivo |
| --- | --- |
| `.env` | Contiene credenciales reales, URLs internas y secretos. |
| `.env.*` | Puede contener configuraciones locales, staging o produccion. |
| `vendor/` | Dependencias PHP generadas por Composer. Se regeneran con `composer install`. |
| `node_modules/` | Dependencias JS generadas por npm. Se regeneran con `npm install`. |
| `storage/logs/` | Logs locales de Laravel. |
| `storage/framework/cache/` | Cache generado por Laravel. |
| `storage/framework/sessions/` | Sesiones locales generadas por Laravel. |
| `storage/framework/views/` | Vistas compiladas generadas por Laravel. |
| `bootstrap/cache/*.php` | Cache generado por comandos de Laravel. |
| `public/build/` | Build generado por Vite. |
| `public/hot` | Archivo temporal del dev server de Vite. |
| `public/storage` | Symlink generado por `php artisan storage:link`. |
| `docker-compose.override.yml` | Overrides locales de Docker. |
| `.idea/`, `.vscode/`, `.cursor/`, `.zed/` | Configuracion local del editor. |
| `.phpunit.result.cache`, `.phpunit.cache/` | Cache local de pruebas. |

Si se necesita compartir variables de entorno, actualizar `.env.example` con nombres de variables y valores de ejemplo, nunca con credenciales reales.

Archivos que si deben subirse:

| Archivo o carpeta | Motivo |
| --- | --- |
| `.env.example` | Plantilla de variables de entorno sin secretos reales. |
| `.gitignore` | Reglas para evitar subir archivos locales o sensibles. |
| `.dockerignore` | Reglas para no copiar archivos innecesarios al build de Docker. |
| `Dockerfile` | Definicion de la imagen de la aplicacion. |
| `docker-compose.yml` | Servicios base para ejecutar el proyecto. |
| `composer.json` y `composer.lock` | Definen y bloquean dependencias PHP. |
| `package.json` y archivos lock de npm si existen | Definen y bloquean dependencias JS. |
| `app/`, `routes/`, `config/`, `database/`, `resources/`, `tests/` | Codigo fuente y estructura del proyecto. |
