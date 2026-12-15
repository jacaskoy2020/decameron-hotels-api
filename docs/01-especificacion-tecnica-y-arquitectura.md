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
GitHub
├── decameron-hotels-api   (Backend RESTful en Laravel 11 + PHP 8.3 + PostgreSQL 16 + DDEV)
└── decameron-hotels-web   (Frontend SPA en React 18 + Vite + TypeScript + Tailwind CSS)
```

### 3.1 Stack Tecnológico

| Capa | Tecnología | Justificación |
| :--- | :--- | :--- |
| **Backend** | PHP 8.3 + Laravel 11 | Cumple requisito PHP, contenedor IoC nativo para SOLID, migraciones/seeders robustos, FormRequests, Resources y PHPUnit. |
| **Base de Datos** | PostgreSQL 16 | Requisito obligatorio; permite índices únicos funcionales (`LOWER(TRIM(...))`), `CHECK` y llaves foráneas compuestas. |
| **Frontend** | React 18 + Vite + TypeScript + Tailwind CSS | SPA totalmente desacoplada, tipado fuerte para evitar errores en contratos API, rápida y adaptable a pantallas de 13"/15". |
| **Entorno Local** | DDEV | Estandariza PHP 8.3 + Nginx + PostgreSQL 16 con HTTPS local sin fricción en Windows/macOS/Linux. |
| **Calidad Backend** | Laravel Pint + Larastan (PHPStan) + PHPUnit | Estilo PSR-12, análisis estático y pruebas unitarias/integración automatizadas. |
| **Calidad Frontend** | ESLint + Prettier + TypeScript + Vitest + RTL | Linting, formato uniforme, verificación de tipos y pruebas de componentes. |
| **Documentación API** | OpenAPI 3 / Swagger (L5-Swagger o Scramble) | Documentación interactiva de todos los endpoints REST. |

---

## 4. Principios SOLID y Patrones de Diseño

### 4.1 Backend (`decameron-hotels-api`)

Estructura de carpetas propuesta dentro de `app/`:

```text
app/
├── DTOs/
│   ├── CreateHotelDTO.php
│   ├── UpdateHotelDTO.php
│   └── UpsertHotelRoomDTO.php
├── Exceptions/
│   └── DomainValidationException.php
├── Http/
│   ├── Controllers/Api/V1/
│   │   ├── HealthController.php
│   │   ├── CatalogController.php
│   │   ├── HotelController.php
│   │   └── HotelRoomController.php
│   ├── Requests/
│   │   ├── StoreHotelRequest.php
│   │   ├── UpdateHotelRequest.php
│   │   ├── StoreHotelRoomRequest.php
│   │   └── UpdateHotelRoomRequest.php
│   └── Resources/
│       ├── CityResource.php
│       ├── RoomTypeResource.php
│       ├── AccommodationResource.php
│       ├── HotelResource.php
│       └── HotelRoomResource.php
├── Models/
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
│   ├── httpClient.ts          # Instancia Axios, baseURL, manejo de errores y timeout/cold start
│   ├── catalogsApi.ts
│   ├── hotelsApi.ts
│   └── hotelRoomsApi.ts
├── components/
│   ├── layout/                # Header, Container optimizado 13"/15"
│   └── ui/                    # Button, Modal, Input, Select, ProgressBar, Toast, ConfirmDialog
├── features/
│   ├── catalogs/
│   │   └── useCatalogs.ts
│   ├── hotels/
│   │   ├── HotelsPage.tsx
│   │   ├── HotelFormModal.tsx
│   │   └── useHotels.ts
│   └── rooms/
│       ├── HotelDetailPage.tsx
│       ├── HotelRoomForm.tsx
│       └── useHotelRooms.ts
├── types/
│   └── domain.ts              # Interfaces TypeScript alineadas al contrato API
├── utils/
│   └── validation.ts          # Helpers puros de validación y errores 422
└── App.tsx
```

---

## 5. Criterios UX/UI (Portátiles 13" y 15" + Chrome y Firefox)

El documento especifica que los gerentes utilizan **portátiles de 15" y en algunos casos 13"** con navegadores **Firefox y Chrome**:

1. **Resoluciones objetivo prioritarias:** `1280×720`, `1366×768`, `1440×900` y `1920×1080` (considerando escalado de Windows del 125% y 150%).
2. **Diseño sin scroll horizontal:** tablas compactas con columnas equilibradas y acciones claras (íconos con tooltip + etiquetas concisas).
3. **Visibilidad inmediata del cupo:** cada hotel muestra un badge/barra visual `Asignadas / Máximo` (ej. `42 / 42`) y las habitaciones disponibles restantes.
4. **Prevención activa de errores:**
   - Al elegir un Tipo de Habitación, el selector de Acomodación se filtra dinámicamente mostrando solo opciones permitidas.
   - Si el hotel alcanza el 100% de su capacidad, el formulario informa que no hay cupo disponible y deshabilita el botón de agregar.
5. **Compatibilidad cross-browser:** evitar propiedades CSS experimentales sin soporte en Firefox; pruebas manuales en Chrome y Firefox antes de promocionar a `main`.
6. **Manejo amigable de *cold start* en nube gratuita:** si la API en Render está despertando (> 4 segundos de espera inicial), mostrar un indicador claro (*"Conectando con el servidor, esto puede tardar unos segundos en la primera carga..."*) en lugar de un error genérico.

---

## 6. Entorno Local con DDEV

- **Backend (`decameron-hotels-api`):**
  - Tipo de proyecto DDEV: `laravel`
  - PHP: `8.3`
  - Base de datos: `postgres:16`
  - URL local HTTPS: `https://decameron-hotels-api.ddev.site`
  - Exportación del dump oficial: `ddev exec pg_dump -U db -d db --no-owner --no-privileges > database/dump.sql`
- **Frontend (`decameron-hotels-web`):**
  - Vite dev server en `http://localhost:5173` apuntando mediante `.env` (`VITE_API_URL=https://decameron-hotels-api.ddev.site/api/v1`).
  - CORS configurado en Laravel para permitir `http://localhost:5173` en desarrollo y el dominio de Vercel en producción.
