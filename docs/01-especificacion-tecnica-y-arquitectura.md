# 01 — Especificación Técnica y Arquitectura del Sistema

## 1. Contexto y Objetivo

La Dirección de Desarrollo de **Hoteles Decameron de Colombia** requiere una aplicación web desacoplada para el Gerente de Operaciones Hoteleras que permita:
1. Registrar y administrar los hoteles de la compañía (datos básicos y tributarios).
2. Asignar a cada hotel sus tipos de habitación, acomodaciones y cantidades bajo reglas estrictas de negocio.

---

## 2. Reglas de Negocio Obligatorias

### 2.1 Gestión de Hoteles
- Campos requeridos por hotel:
  - **Nombre** (`name`): obligatorio, único (validación insensible a mayúsculas/minúsculas y espacios sobrantes).
  - **Dirección** (`address`): obligatoria.
  - **Ciudad** (`city_id`): obligatoria, seleccionada del catálogo precargado.
  - **NIT** (`nit`): obligatorio, único (validación insensible a mayúsculas y espacios).
  - **Número máximo de habitaciones** (`max_rooms`): entero positivo (`> 0`).
- **No deben existir hoteles repetidos:** se valida unicidad tanto por `NIT` como por `Nombre`.
- **Protección en edición:** al actualizar `max_rooms`, el nuevo valor no puede ser menor a la suma de habitaciones ya configuradas para ese hotel.

### 2.2 Matriz de Compatibilidad (Tipo de Habitación → Acomodaciones)

| Tipo de Habitación | Acomodaciones Permitidas | Acomodaciones Prohibidas |
| :--- | :--- | :--- |
| **ESTÁNDAR** | Sencilla, Doble | Triple, Cuádruple |
| **JUNIOR** | Triple, Cuádruple | Sencilla, Doble |
| **SUITE** | Sencilla, Doble, Triple | Cuádruple |

### 2.3 Validaciones de Asignación de Habitaciones
1. **Tope máximo por hotel:** la suma de `quantity` de todas las configuraciones del hotel no puede superar `hotel.max_rooms`.
2. **Sin duplicados por hotel:** no pueden existir dos configuraciones con la misma combinación `(hotel_id, room_type_id, accommodation_id)`.
3. **Cantidad positiva:** `quantity` debe ser un número entero mayor a `0`.
4. **Integridad en edición:** al modificar la cantidad de una fila existente, el cálculo de cupo excluye la cantidad anterior de esa misma fila antes de sumar la nueva.
5. **Catálogos de solo lectura:** ciudades, tipos de habitación, acomodaciones y la matriz de compatibilidad se precargan mediante **Seeders** y en el **dump SQL**; no se crean módulos CRUD administrativos para estos catálogos.

### 2.4 Escenario de Referencia (Ejemplo Oficial)
- **Hotel:** `DECAMERON CARTAGENA`
- **Dirección:** `CALLE 23 58-25`
- **Ciudad:** `CARTAGENA`
- **NIT:** `12345678-9`
- **Número de habitaciones (máximo):** `42`

| Cantidad | Tipo Habitación | Acomodación |
| :---: | :--- | :--- |
| 25 | ESTÁNDAR | SENCILLA |
| 12 | JUNIOR | TRIPLE |
| 5 | ESTÁNDAR | DOBLE |
| **Total: 42** | **Disponible: 0** | **Cupo 100%** |

---

## 3. Arquitectura Desacoplada (2 Repositorios)

El sistema se divide estrictamente en dos repositorios independientes en GitHub que se comunican únicamente mediante HTTP/JSON siguiendo principios RESTful:

```text
GitHub (https://github.com/jacaskoy2020)
├── decameron-hotels-api   (Backend RESTful en Laravel 13 + Sanctum + PHP 8.3 + PostgreSQL 16 + DDEV)
└── decameron-hotels-web   (Frontend SPA en React 18 + Vite 8 + TypeScript + Tailwind CSS + DDEV)
```

### 3.1 Stack Tecnológico

| Capa | Tecnología | Justificación |
| :--- | :--- | :--- |
| **Backend** | PHP 8.3 + Laravel 13 + Sanctum | Cumple requisito PHP sin vulnerabilidades conocidas, contenedor IoC nativo para SOLID, autenticación Bearer Token, migraciones/seeders robustos, FormRequests, Resources y PHPUnit 12. |
| **Base de Datos** | PostgreSQL 16 | Requisito obligatorio; permite índices únicos funcionales (`LOWER(TRIM(...))`), `CHECK` y llaves foráneas compuestas. |
| **Frontend** | React 18 + Vite 8 + TypeScript + Tailwind CSS | SPA totalmente desacoplada con identidad visual corporativa Decameron, tipado fuerte y adaptable a móvil, tablet y portátiles 13"/15". |
| **Entorno Local** | DDEV (independiente en Back y Front) | Estandariza PHP 8.3 + Nginx + PostgreSQL 16 + Node 22 con HTTPS local sin fricción en Windows/macOS/Linux. |
| **Calidad Backend** | Laravel Pint + Larastan (nivel 6) + PHPUnit 12 | Estilo PSR-12, análisis estático (0 errores) y 38 pruebas unitarias/integración automatizadas. |
| **Calidad Frontend** | ESLint + Prettier + TypeScript + Vitest 5 + RTL + Cypress 16 | Linting, formato uniforme, 15 pruebas unitarias/componentes y 4 suites E2E en 5 resoluciones. |
| **Documentación API** | OpenAPI 3 / Swagger UI (`/api/docs`) | Documentación interactiva con soporte `bearerAuth` para todos los endpoints REST. |

---

## 4. Principios SOLID y Patrones de Diseño

### 4.1 Backend (`decameron-hotels-api`)

Estructura de carpetas propuesta dentro de `app/`:

```text
app/
├── DTOs/
│   ├── CreateHotelDTO.php
│   ├── LoginDTO.php
│   ├── UpdateHotelDTO.php
│   └── UpsertHotelRoomDTO.php
├── Exceptions/
│   ├── DomainValidationException.php
│   └── InvalidCredentialsException.php
├── Http/
│   ├── Controllers/Api/V1/
│   │   ├── AuthController.php
│   │   ├── HealthController.php
│   │   ├── CatalogController.php
│   │   ├── HotelController.php
│   │   └── HotelRoomController.php
│   ├── Requests/
│   │   ├── LoginRequest.php
│   │   ├── StoreHotelRequest.php
│   │   ├── UpdateHotelRequest.php
│   │   ├── StoreHotelRoomRequest.php
│   │   └── UpdateHotelRoomRequest.php
│   └── Resources/
│       ├── CityResource.php
│       ├── RoomTypeResource.php
│       ├── AccommodationResource.php
│       ├── HotelResource.php
│       ├── HotelRoomResource.php
│       └── UserResource.php
├── Models/
│   ├── User.php
│   ├── City.php
│   ├── RoomType.php
│   ├── Accommodation.php
│   ├── Hotel.php
│   └── HotelRoom.php
├── Providers/
│   └── RepositoryServiceProvider.php
├── Repositories/
│   ├── Contracts/
│   │   ├── CatalogRepositoryInterface.php
│   │   ├── HotelRepositoryInterface.php
│   │   └── HotelRoomRepositoryInterface.php
│   └── Eloquent/
│       ├── EloquentCatalogRepository.php
│       ├── EloquentHotelRepository.php
│       └── EloquentHotelRoomRepository.php
└── Services/
    ├── AuthService.php
    ├── CatalogService.php
    ├── HotelService.php
    └── HotelRoomService.php
```

#### Aplicación explícita de SOLID y Patrones
- **S — Single Responsibility Principle:** cada clase tiene una sola razón de cambio (Controllers manejan HTTP, FormRequests validan entrada, Services aplican reglas de negocio, Repositories acceden a BD, Resources serializan JSON).
- **O — Open/Closed Principle:** las combinaciones válidas de Tipo–Acomodación residen en BD (`room_type_accommodations`) y no quemadas en condicionales `if/else` rígidos; agregar un nuevo tipo o acomodación en el futuro no exige reescribir el código de validación.
- **L — Liskov Substitution Principle:** cualquier implementación de `HotelRepositoryInterface` o `HotelRoomRepositoryInterface` (Eloquent o Fake/Mock en pruebas unitarias) cumple exactamente el mismo contrato sin alterar el comportamiento de los Services.
- **I — Interface Segregation Principle:** contratos pequeños y específicos por dominio (`CatalogRepositoryInterface`, `HotelRepositoryInterface`, `HotelRoomRepositoryInterface`) en lugar de un repositorio genérico monolítico.
- **D — Dependency Inversion Principle:** `HotelService` y `HotelRoomService` dependen de interfaces (`Contracts`), inyectadas automáticamente mediante `RepositoryServiceProvider`.
- **Patrones aplicados:** Repository Pattern, Service Layer, DTO (`readonly class` PHP 8.3), Dependency Injection, API Resource Transformer.

### 4.2 Frontend (`decameron-hotels-web`)

Estructura modular por dominio (*Feature-based architecture*):

```text
src/
├── api/
│   ├── httpClient.ts          # Instancia Axios, Bearer Token interceptor, manejo 401 y errores 422
│   ├── authApi.ts
│   ├── catalogsApi.ts
│   ├── hotelsApi.ts
│   └── hotelRoomsApi.ts
├── components/
│   ├── layout/                # AppLayout con cabecera corporativa Decameron y sesión activa
│   └── ui/                    # DecameronLogo SVG, ToastContext, ConfirmDialog
├── features/
│   ├── auth/
│   │   ├── AuthContext.tsx
│   │   ├── LoginPage.tsx      # Login corporativo en una columna (sin credenciales visibles)
│   │   └── ProtectedRoute.tsx
│   ├── catalogs/
│   │   └── useCatalogs.ts
│   ├── hotels/
│   │   ├── HotelsPage.tsx     # Tarjetas en móvil + tabla en tablet/escritorio + KPIs
│   │   ├── HotelFormModal.tsx
│   │   └── useHotels.ts
│   └── rooms/
│       ├── HotelDetailPage.tsx
│       └── HotelRoomForm.tsx
├── types/
│   └── domain.ts              # Interfaces TypeScript alineadas al contrato API
├── utils/
│   └── catalogs.ts            # Filtrado dinámico de acomodaciones y helpers puros
└── App.tsx
```

---

## 5. Criterios UX/UI (Móvil, Tablet, Portátiles 13"/15" + Chrome y Firefox)

El documento especifica que los gerentes utilizan **portátiles de 15" y en algunos casos 13"** con navegadores **Firefox y Chrome**; adicionalmente se optimizó la interfaz para tablet y móvil:

1. **Identidad visual corporativa Decameron:** paleta azul marino (`#003B73` / `#005DAA`), cielo (`#0095D9`), dorado/naranja (`#F58220` / `#FDB913`), logotipo vectorial SVG y textos concisos orientados a productividad.
2. **Resoluciones validadas automáticamente (Cypress E2E):** móvil (`390×844`), tablet (`768×1024`), portátil 13" (`1280×720`, `1366×768`) y portátil 15" (`1440×900`) con cero desbordamiento horizontal (`scrollWidth <= clientWidth`).
3. **Vistas adaptativas:** tarjetas estructuradas en pantallas móviles y tablas limpias con `overflow-x-auto` en tablet/escritorio.
4. **Acceso autenticado limpio:** pantalla de inicio de sesión centrada en una sola columna sin credenciales expuestas en la interfaz.
5. **Visibilidad inmediata del cupo:** cada hotel muestra una barra visual `Asignadas / Máximo` (ej. `42 / 42`) y las habitaciones disponibles restantes.
6. **Prevención activa de errores:** filtrado dinámico de acomodaciones según tipo de habitación y bloqueo visual al alcanzar el 100% de capacidad.
7. **Compatibilidad cross-browser:** CSS estándar soportado nativamente en Google Chrome y Mozilla Firefox.

---

## 6. Entorno Local con DDEV

- **Backend (`decameron-hotels-api`):**
  - Tipo de proyecto DDEV: `laravel` · PHP `8.3` · PostgreSQL `16` · Node `22`.
  - URL local HTTPS: `https://decameron-hotels-api.ddev.site` (Swagger UI en `/api/docs`).
  - Exportación del dump oficial: `ddev exec pg_dump -U db -d db --clean --if-exists --no-owner --no-privileges > database/dump.sql`
- **Frontend (`decameron-hotels-web`):**
  - Proyecto DDEV independiente (`generic`, Node `22`, Vite `8`) en `https://decameron-hotels-web.ddev.site` apuntando mediante `.env` (`VITE_API_URL=https://decameron-hotels-api.ddev.site/api/v1`).
  - CORS configurado en Laravel para permitir `https://decameron-hotels-web.ddev.site`, `http://localhost:5173` y el dominio de Vercel en producción.
