# Hoteles Decameron de Colombia — Backend API RESTful

API RESTful 100% desacoplada construida en **PHP 8.3 + Laravel 13 + PostgreSQL 16**, diseñada bajo **principios SOLID**, Repository Pattern, Service Layer, DTOs (`readonly class`), FormRequests, API Resources y pruebas automatizadas con **PHPUnit**.

- **Repositorio Backend (este repo):** https://github.com/jacaskoy2020/decameron-hotels-api
- **Repositorio Frontend (React + TypeScript + Cypress):** https://github.com/jacaskoy2020/decameron-hotels-web
- **Aplicación Web en Producción (Vercel):** https://decameron-hotels-web-seven.vercel.app
- **API REST en Producción (Render):** https://decameron-hotels-api.onrender.com/api/v1
- **Swagger UI en Producción:** https://decameron-hotels-api.onrender.com/api/docs
- **Swagger UI (local DDEV):** https://decameron-hotels-api.ddev.site/api/docs
- **Diagramas UML y especificaciones:** carpeta [`docs/`](./docs/)
- **Dump PostgreSQL listo para instalar:** [`database/dump.sql`](./database/dump.sql)

---

## Guía paso a paso para ejecutar en local ("nivel abuelita")

### Opción A — Con DDEV (la más fácil: instala PHP 8.3 y PostgreSQL 16 por ti)

1. Instala **Docker** y **DDEV** en tu computador (https://ddev.readthedocs.io).
2. Abre una terminal y descarga el proyecto:
   ```bash
   git clone https://github.com/jacaskoy2020/decameron-hotels-api.git
   cd decameron-hotels-api
   ```
3. Crea tu archivo de variables de entorno copiando el ejemplo:
   ```bash
   cp .env.example .env
   ```
4. Enciende el servidor y PostgreSQL 16:
   ```bash
   ddev start
   ```
5. Instala las librerías de PHP y genera la llave de seguridad:
   ```bash
   ddev composer install
   ddev artisan key:generate
   ```
6. Crea las tablas y carga los catálogos + el ejemplo oficial **DECAMERON CARTAGENA (42 hab.)**:
   ```bash
   ddev artisan migrate --seed
   ```
7. ¡Listo! Abre en tu navegador:
   - **Estado del API:** https://decameron-hotels-api.ddev.site/api/v1/health
   - **Listado de hoteles:** https://decameron-hotels-api.ddev.site/api/v1/hotels
   - **Documentación interactiva Swagger UI:** https://decameron-hotels-api.ddev.site/api/docs

---

### Opción B — Manual sin DDEV (requiere PHP 8.3+, Composer y PostgreSQL 16)

1. Crea una base de datos vacía en PostgreSQL llamada `decameron_db`:
   ```bash
   createdb -U postgres decameron_db
   ```
2. Clona el proyecto, instala dependencias y configura `.env`:
   ```bash
   git clone https://github.com/jacaskoy2020/decameron-hotels-api.git
   cd decameron-hotels-api
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. Edita `.env` con tus datos de PostgreSQL (`DB_HOST=127.0.0.1`, `DB_DATABASE=decameron_db`, `DB_USERNAME=postgres`, `DB_PASSWORD=...`).
4. Carga la base de datos con cualquiera de estas dos formas:
   - **Forma 1 (Migraciones + Seeders):**
     ```bash
     php artisan migrate --seed
     ```
   - **Forma 2 (Importando el dump incluido `database/dump.sql`):**
     ```bash
     psql -U postgres -d decameron_db -f database/dump.sql
     ```
5. Arranca el servidor:
   ```bash
   php artisan serve
   ```
6. Abre http://127.0.0.1:8000/api/docs en tu navegador.

---

## Cómo ejecutar las pruebas automatizadas y calidad de código

Con DDEV:
```bash
# Crear la BD de pruebas una única vez (si no existe)
ddev exec -s db psql -U db -d postgres -c "CREATE DATABASE testing;"

# Suite completa PHPUnit (35 pruebas: Unit + Feature sobre PostgreSQL 16 real)
ddev artisan test

# Verificar estilo PSR-12 (Laravel Pint)
ddev exec ./vendor/bin/pint --test

# Análisis estático (Larastan / PHPStan nivel 6)
ddev exec ./vendor/bin/phpstan analyse --memory-limit=512M
```

---

---

## Autenticación (Laravel Sanctum — Bearer Token)

Todos los endpoints de `/api/v1/catalogs`, `/api/v1/hotels` y `/api/v1/hotels/{id}/rooms` están protegidos con **Bearer Token** (`auth:sanctum`).

- **Usuario gerente precargado por Seeder:**
  - **Email:** `gerente@decameron.com`
  - **Contraseña:** `Decameron2026*`
- **Endpoints de sesión:**
  - `POST /api/v1/auth/login` → devuelve `{ token, token_type: "Bearer", user }`
  - `GET /api/v1/auth/me` → perfil del usuario autenticado
  - `POST /api/v1/auth/logout` → revoca el token actual

## Endpoints principales (`/api/v1`)

| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `GET` | `/api/v1/health` | Estado de salud de la API y conexión PostgreSQL |
| `GET` | `/api/v1/catalogs` | Ciudades, tipos de habitación y acomodaciones permitidas (solo lectura) |
| `GET` | `/api/v1/hotels?search=` | Lista hoteles con `max_rooms`, `assigned_rooms`, `available_rooms` |
| `POST` | `/api/v1/hotels` | Crea hotel validando unicidad normalizada de Nombre y NIT |
| `GET` | `/api/v1/hotels/{id}` | Detalle de hotel + habitaciones configuradas |
| `PUT` | `/api/v1/hotels/{id}` | Actualiza hotel (impide bajar `max_rooms < assigned_rooms`) |
| `DELETE` | `/api/v1/hotels/{id}` | Elimina hotel y sus habitaciones en cascada |
| `GET` | `/api/v1/hotels/{id}/rooms` | Lista habitaciones configuradas y cupo del hotel |
| `POST` | `/api/v1/hotels/{id}/rooms` | Asigna habitación validando matriz, duplicidad y tope máximo |
| `PUT` | `/api/v1/hotels/{id}/rooms/{roomId}` | Actualiza configuración recalculando cupo disponible |
| `DELETE` | `/api/v1/hotels/{id}/rooms/{roomId}` | Elimina configuración liberando cupo |

---

## Documentación técnica y UML incluida (`docs/`)

- [01 — Especificación Técnica y Arquitectura](./docs/01-especificacion-tecnica-y-arquitectura.md)
- [02 — Épicas e Historias de Usuario](./docs/02-epicas-e-historias-de-usuario.md)
- [03 — Modelo de Datos y Contratos API](./docs/03-modelo-de-datos-y-contratos-api.md)
- [04 — Diagramas UML (Arquitectura, Casos de Uso, ER, Clases SOLID, Secuencia, GitFlow)](./docs/04-diagramas-uml.md)
- [05 — Estrategia GitHub, CI/CD y Nube](./docs/05-estrategia-github-cicd-y-nube.md)
- [06 — Estrategia de Pruebas](./docs/06-estrategia-de-pruebas.md)

---

## Cómo desplegar GRATIS en la nube (Neon + Render — 5 minutos)

### Paso 1: Base de datos PostgreSQL 16 en Neon (`$0/mes`)
1. Entra a https://neon.tech y selecciona **Continue with GitHub**.
2. Crea un proyecto llamado `decameron-hotels` (PostgreSQL 16).
3. Copia los datos de conexión (**Host**, **Database**, **User**, **Password**).

### Paso 2: API Laravel en Render (`$0/mes`)
1. Entra a https://render.com y selecciona **Continue with GitHub**.
2. Clic en **New + → Web Service** → elige **`jacaskoy2020/decameron-hotels-api`**.
3. Rama: **`main`**, Runtime: **Docker**, Plan: **Free**.
4. Agrega estas variables de entorno en Render:
   - `APP_NAME` = `Decameron Hoteles API`
   - `APP_ENV` = `production`
   - `APP_DEBUG` = `false`
   - `APP_KEY` = *(genera una con `ddev artisan key:generate --show`)*
   - `DB_CONNECTION` = `pgsql`
   - `DB_HOST` = *(tu host de Neon)*
   - `DB_PORT` = `5432`
   - `DB_DATABASE` = `neondb`
   - `DB_USERNAME` = *(tu usuario de Neon)*
   - `DB_PASSWORD` = *(tu password de Neon)*
   - `DB_SSLMODE` = `require`
   - `RUN_MIGRATIONS` = `true`
   - `RUN_SEEDERS` = `true`
   - `CORS_ALLOWED_ORIGINS` = `https://<tu-frontend>.vercel.app`
5. Haz clic en **Create Web Service**. Al arrancar, el contenedor ejecutará automáticamente las migraciones y seeders idempotentes sobre Neon.
