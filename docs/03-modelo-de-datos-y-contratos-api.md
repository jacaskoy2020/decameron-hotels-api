# 03 — Modelo de Datos (PostgreSQL 16), Seeders y Contratos API REST

---

## 1. Diccionario de Datos (PostgreSQL 16)

### 1.1 Tabla `cities` (Catálogo)
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | Identificador único |
| `name` | `VARCHAR(120)` | `NOT NULL`, `UNIQUE` | Nombre de la ciudad (ej. `CARTAGENA`) |
| `created_at` | `TIMESTAMP` | `NULL` | Fecha de creación |
| `updated_at` | `TIMESTAMP` | `NULL` | Fecha de actualización |

### 1.2 Tabla `room_types` (Catálogo)
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | Identificador único |
| `name` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | `ESTANDAR`, `JUNIOR`, `SUITE` |
| `created_at` | `TIMESTAMP` | `NULL` | Fecha de creación |
| `updated_at` | `TIMESTAMP` | `NULL` | Fecha de actualización |

### 1.3 Tabla `accommodations` (Catálogo)
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | Identificador único |
| `name` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | `SENCILLA`, `DOBLE`, `TRIPLE`, `CUADRUPLE` |
| `created_at` | `TIMESTAMP` | `NULL` | Fecha de creación |
| `updated_at` | `TIMESTAMP` | `NULL` | Fecha de actualización |

### 1.4 Tabla `room_type_accommodations` (Matriz de Reglas Permitidas)
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `room_type_id` | `BIGINT` | `PK`, `FK -> room_types(id) ON DELETE CASCADE` | Tipo de habitación |
| `accommodation_id` | `BIGINT` | `PK`, `FK -> accommodations(id) ON DELETE CASCADE` | Acomodación permitida |

**Filas precargadas (7 combinaciones válidas):**
- `(ESTANDAR, SENCILLA)`, `(ESTANDAR, DOBLE)`
- `(JUNIOR, TRIPLE)`, `(JUNIOR, CUADRUPLE)`
- `(SUITE, SENCILLA)`, `(SUITE, DOBLE)`, `(SUITE, TRIPLE)`

### 1.5 Tabla `hotels`
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | Identificador único |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nombre del hotel |
| `address` | `VARCHAR(255)` | `NOT NULL` | Dirección física |
| `city_id` | `BIGINT` | `NOT NULL`, `FK -> cities(id) ON DELETE RESTRICT` | Ciudad del hotel |
| `nit` | `VARCHAR(30)` | `NOT NULL` | Número de Identificación Tributaria |
| `max_rooms` | `INTEGER` | `NOT NULL`, `CHECK (max_rooms > 0)` | Tope máximo de habitaciones |
| `created_at` | `TIMESTAMP` | `NULL` | Fecha de creación |
| `updated_at` | `TIMESTAMP` | `NULL` | Fecha de actualización |

**Índices únicos funcionales en PostgreSQL:**
```sql
CREATE UNIQUE INDEX hotels_name_normalized_unique ON hotels (LOWER(TRIM(name)));
CREATE UNIQUE INDEX hotels_nit_normalized_unique  ON hotels (LOWER(TRIM(nit)));
```

### 1.6 Tabla `hotel_rooms`
| Columna | Tipo PostgreSQL | Restricciones | Descripción |
| :--- | :--- | :--- | :--- |
| `id` | `BIGSERIAL` | `PRIMARY KEY` | Identificador único |
| `hotel_id` | `BIGINT` | `NOT NULL`, `FK -> hotels(id) ON DELETE CASCADE` | Hotel propietario |
| `room_type_id` | `BIGINT` | `NOT NULL`, `FK -> room_types(id)` | Tipo de habitación |
| `accommodation_id` | `BIGINT` | `NOT NULL`, `FK -> accommodations(id)` | Acomodación |
| `quantity` | `INTEGER` | `NOT NULL`, `CHECK (quantity > 0)` | Cantidad asignada |
| `created_at` | `TIMESTAMP` | `NULL` | Fecha de creación |
| `updated_at` | `TIMESTAMP` | `NULL` | Fecha de actualización |

**Restricciones compuestas de integridad:**
```sql
ALTER TABLE hotel_rooms
  ADD CONSTRAINT hotel_rooms_unique_combination
  UNIQUE (hotel_id, room_type_id, accommodation_id);

ALTER TABLE hotel_rooms
  ADD CONSTRAINT hotel_rooms_valid_type_accommodation_fk
  FOREIGN KEY (room_type_id, accommodation_id)
  REFERENCES room_type_accommodations (room_type_id, accommodation_id);
```

### 1.7 Tablas de Autenticación (`users` y `personal_access_tokens` — Laravel Sanctum)
- **`users`**: almacena los usuarios gerenciales autorizados (`id`, `name`, `email` `UNIQUE`, `password` hasheada con Bcrypt, `created_at`, `updated_at`).
- **`personal_access_tokens`**: gestiona los Bearer Tokens emitidos por Laravel Sanctum (`tokenable_type`, `tokenable_id`, `name`, `token` SHA-256 `UNIQUE`, `abilities`, `last_used_at`, `expires_at`).

---

## 2. Especificación de Seeders y Dump SQL

### Orden de ejecución en `DatabaseSeeder.php`
1. `UserSeeder`: crea el usuario gerente operativo (`gerente@decameron.com` / `Decameron2026*`) mediante `updateOrCreate` para mantener idempotencia.
2. `CitySeeder`: Cartagena, Santa Marta, San Andrés, Bogotá, Medellín, Cali, Barranquilla, Pereira, Armenia, Barú, Bucaramanga, Manizales.
3. `RoomTypeSeeder`: `ESTANDAR`, `JUNIOR`, `SUITE`.
4. `AccommodationSeeder`: `SENCILLA`, `DOBLE`, `TRIPLE`, `CUADRUPLE`.
5. `RoomTypeAccommodationSeeder`: inserta las 7 combinaciones permitidas usando `upsert` / `insertOrIgnore`.
6. `DemoHotelSeeder`: inserta el ejemplo oficial del documento (`DECAMERON CARTAGENA`, NIT `12345678-9`, Dirección `CALLE 23 58-25`, Ciudad `CARTAGENA`, 42 habitaciones: 25 Estándar-Sencilla, 12 Junior-Triple, 5 Estándar-Doble) usando `firstOrCreate` para mantener idempotencia.

### Generación del Dump SQL (`database/dump.sql`)
Desde DDEV tras ejecutar `ddev artisan migrate:fresh --seed`:
```bash
ddev exec pg_dump -U db -d db --clean --if-exists --no-owner --no-privileges > database/dump.sql
```
Esto produce un archivo SQL limpio y portable que cualquier evaluador puede importar en cualquier instancia de PostgreSQL (`psql -U postgres -d decameron_db -f database/dump.sql`).

---

## 3. Contratos de la API RESTful (`/api/v1`)

### Convenciones Generales
- **Content-Type:** `application/json`
- **Accept:** `application/json`
- **Autenticación:** `Authorization: Bearer <token>` (Laravel Sanctum). Obligatorio en todos los endpoints de negocio (`/catalogs`, `/hotels`, `/hotels/{id}/rooms`, `/auth/me`, `/auth/logout`). Únicamente `GET /api/v1/health` y `POST /api/v1/auth/login` son públicos.
- **Códigos HTTP:**
  - `200 OK` — Lectura o actualización exitosa.
  - `201 Created` — Recurso creado.
  - `204 No Content` — Recurso eliminado o sesión cerrada.
  - `401 Unauthorized` — Token ausente, inválido, revocado o credenciales incorrectas (siempre responde JSON, incluso sin cabecera `Accept`).
  - `404 Not Found` — Recurso no encontrado.
  - `422 Unprocessable Entity` — Error de validación de entrada o de regla de negocio.
  - `500 Internal Server Error` — Error inesperado (sin exponer stack trace en producción).

#### Formato estándar de error de validación (`422`)
```json
{
  "message": "La cantidad supera el máximo permitido para el hotel. Disponibles: 5.",
  "errors": {
    "quantity": [
      "La cantidad supera el máximo permitido para el hotel. Disponibles: 5."
    ]
  }
}
```

---

### 3.1 Salud del Servicio (Público)
#### `GET /api/v1/health`
**Respuesta `200 OK`:**
```json
{
  "status": "ok",
  "database": "connected",
  "timestamp": "2026-12-15T15:00:00Z"
}
```

---

### 3.1.1 Autenticación (Laravel Sanctum)

#### `POST /api/v1/auth/login` (Público)
**Body:**
```json
{
  "email": "gerente@decameron.com",
  "password": "Decameron2026*"
}
```
**Respuesta `200 OK`:**
```json
{
  "data": {
    "token": "1|sanctum_bearer_token...",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Gerente de Operaciones",
      "email": "gerente@decameron.com"
    }
  }
}
```
- Credenciales inválidas → `401 Unauthorized` (`{"message": "Credenciales inválidas."}`).

#### `GET /api/v1/auth/me` (Protegido — `Bearer`)
Retorna el perfil del usuario autenticado (`200 OK`).

#### `POST /api/v1/auth/logout` (Protegido — `Bearer`)
Revoca el token actual en `personal_access_tokens` y retorna `204 No Content`.

---

### 3.2 Catálogos (Solo Lectura — Protegido `Bearer`)
#### `GET /api/v1/catalogs`
**Respuesta `200 OK`:**
```json
{
  "data": {
    "cities": [
      { "id": 1, "name": "CARTAGENA" },
      { "id": 2, "name": "SANTA MARTA" }
    ],
    "room_types": [
      {
        "id": 1,
        "name": "ESTANDAR",
        "accommodations": [
          { "id": 1, "name": "SENCILLA" },
          { "id": 2, "name": "DOBLE" }
        ]
      },
      {
        "id": 2,
        "name": "JUNIOR",
        "accommodations": [
          { "id": 3, "name": "TRIPLE" },
          { "id": 4, "name": "CUADRUPLE" }
        ]
      },
      {
        "id": 3,
        "name": "SUITE",
        "accommodations": [
          { "id": 1, "name": "SENCILLA" },
          { "id": 2, "name": "DOBLE" },
          { "id": 3, "name": "TRIPLE" }
        ]
      }
    ]
  }
}
```

---

### 3.3 Gestión de Hoteles

#### `GET /api/v1/hotels?search=cartagena`
**Respuesta `200 OK`:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "DECAMERON CARTAGENA",
      "address": "CALLE 23 58-25",
      "nit": "12345678-9",
      "city": { "id": 1, "name": "CARTAGENA" },
      "max_rooms": 42,
      "assigned_rooms": 42,
      "available_rooms": 0,
      "created_at": "2026-12-15T15:00:00Z",
      "updated_at": "2026-12-15T15:00:00Z"
    }
  ]
}
```

#### `POST /api/v1/hotels`
**Request Body:**
```json
{
  "name": "DECAMERON BARU",
  "address": "KM 7 PLAYA BLANCA",
  "city_id": 1,
  "nit": "900123456-7",
  "max_rooms": 60
}
```
**Respuesta `201 Created`:** devuelve el objeto hotel recién creado con `assigned_rooms: 0` y `available_rooms: 60`.

#### `GET /api/v1/hotels/{hotelId}`
**Respuesta `200 OK`:**
```json
{
  "data": {
    "id": 1,
    "name": "DECAMERON CARTAGENA",
    "address": "CALLE 23 58-25",
    "nit": "12345678-9",
    "city": { "id": 1, "name": "CARTAGENA" },
    "max_rooms": 42,
    "assigned_rooms": 42,
    "available_rooms": 0,
    "rooms": [
      {
        "id": 1,
        "quantity": 25,
        "room_type": { "id": 1, "name": "ESTANDAR" },
        "accommodation": { "id": 1, "name": "SENCILLA" }
      },
      {
        "id": 2,
        "quantity": 12,
        "room_type": { "id": 2, "name": "JUNIOR" },
        "accommodation": { "id": 3, "name": "TRIPLE" }
      },
      {
        "id": 3,
        "quantity": 5,
        "room_type": { "id": 1, "name": "ESTANDAR" },
        "accommodation": { "id": 2, "name": "DOBLE" }
      }
    ]
  }
}
```

#### `PUT /api/v1/hotels/{hotelId}`
- Actualiza `name`, `address`, `city_id`, `nit`, `max_rooms`.
- Retorna `200 OK` o `422` si se intenta duplicar nombre/NIT o reducir `max_rooms < assigned_rooms`.

#### `DELETE /api/v1/hotels/{hotelId}`
- Elimina el hotel y sus habitaciones en cascada.
- Retorna `204 No Content` (o `404` si no existe).

---

### 3.4 Configuración de Habitaciones por Hotel

#### `GET /api/v1/hotels/{hotelId}/rooms`
- Retorna `200 OK` con la lista `data` de habitaciones configuradas y el bloque `meta` (`max_rooms`, `assigned_rooms`, `available_rooms`).

#### `POST /api/v1/hotels/{hotelId}/rooms`
**Request Body:**
```json
{
  "room_type_id": 1,
  "accommodation_id": 1,
  "quantity": 25
}
```
**Respuesta `201 Created`:**
```json
{
  "data": {
    "id": 1,
    "hotel_id": 1,
    "quantity": 25,
    "room_type": { "id": 1, "name": "ESTANDAR" },
    "accommodation": { "id": 1, "name": "SENCILLA" }
  },
  "meta": {
    "max_rooms": 42,
    "assigned_rooms": 25,
    "available_rooms": 17
  }
}
```

#### `PUT /api/v1/hotels/{hotelId}/rooms/{roomId}`
- Actualiza `room_type_id`, `accommodation_id` y/o `quantity` aplicando todas las validaciones de matriz, duplicidad y cupo disponible.
- Retorna `200 OK` con el recurso actualizado y `meta` recalculado.

#### `DELETE /api/v1/hotels/{hotelId}/rooms/{roomId}`
- Elimina la configuración y retorna `204 No Content`.
