# 04 — Diagramas UML del Sistema

Todos los diagramas están escritos en **Mermaid** para renderizado nativo en GitHub, VS Code y herramientas de documentación técnica.

---

## 1. Diagrama de Arquitectura del Sistema (Desacoplada — Nube y Local)

```mermaid
flowchart LR
    User["Gerente Hotelero (Chrome / Firefox - Móvil, Tablet, 13 y 15 pulgadas)"]

    subgraph Cloud["Arquitectura en la Nube (100% Gratuita)"]
        FE["Vercel: Frontend SPA (React 18 + Vite 8 + TypeScript)"]
        BE["Render: Backend REST API (Docker + Nginx + Laravel 13 + Sanctum / PHP 8.3)"]
        DB[("Neon: PostgreSQL 16 Serverless (Ramas main y qa)")]
    end

    subgraph GitHub["GitHub (2 Repositorios + CI/CD)"]
        RepoFE["Repo: decameron-hotels-web (v1.2.4)"]
        RepoBE["Repo: decameron-hotels-api (v1.1.0)"]
        Actions["GitHub Actions (CI/CD: Pint, Larastan, PHPUnit, ESLint, Vitest, Cypress)"]
    end

    User -->|"HTTPS"| FE
    FE -->|"HTTPS REST JSON + Bearer Token"| BE
    BE -->|"PostgreSQL SSL (sslmode=require)"| DB

    RepoFE -->|"PR / Push"| Actions
    RepoBE -->|"PR / Push"| Actions
    RepoFE -->|"Auto-Deploy main y Previews"| FE
    Actions -->|"Deploy Hook si CI Verde"| BE
```

---

## 2. Diagrama de Casos de Uso

```mermaid
flowchart LR
    Actor(["Gerente de Operaciones Hoteleras"])

    subgraph Sistema["Sistema de Gestión Hotelera Decameron"]
        UC0["Iniciar / Cerrar Sesión (Sanctum Bearer)"]
        UC1["Consultar Listado y Detalle de Hoteles"]
        UC2["Registrar Nuevo Hotel (Datos Básicos y NIT)"]
        UC3["Editar Datos y Capacidad del Hotel"]
        UC4["Eliminar Hotel"]
        UC5["Consultar Catálogos (Ciudades, Tipos, Acomodaciones)"]
        UC6["Asignar Tipo de Habitación y Acomodación a un Hotel"]
        UC7["Editar o Eliminar Configuración de Habitaciones"]
        UC8["Validar Matriz Tipo-Acomodación y Tope Máximo"]
    end

    Actor --> UC0
    Actor --> UC1
    Actor --> UC2
    Actor --> UC3
    Actor --> UC4
    Actor --> UC6
    Actor --> UC7

    UC2 -.->|"«include»"| UC5
    UC6 -.->|"«include»"| UC5
    UC6 -.->|"«include»"| UC8
    UC7 -.->|"«include»"| UC8
```

---

## 3. Diagrama Entidad-Relación (PostgreSQL 16)

```mermaid
erDiagram
    CITIES {
        bigint id PK
        varchar name UK "NOT NULL"
        timestamp created_at
        timestamp updated_at
    }

    ROOM_TYPES {
        bigint id PK
        varchar name UK "ESTANDAR, JUNIOR, SUITE"
        timestamp created_at
        timestamp updated_at
    }

    ACCOMMODATIONS {
        bigint id PK
        varchar name UK "SENCILLA, DOBLE, TRIPLE, CUADRUPLE"
        timestamp created_at
        timestamp updated_at
    }

    ROOM_TYPE_ACCOMMODATIONS {
        bigint room_type_id PK,FK
        bigint accommodation_id PK,FK
    }

    HOTELS {
        bigint id PK
        varchar name UK "UNICO sin mayusculas/espacios"
        varchar address "NOT NULL"
        bigint city_id FK "NOT NULL"
        varchar nit UK "UNICO sin mayusculas/espacios"
        int max_rooms "CHECK mayor a 0"
        timestamp created_at
        timestamp updated_at
    }

    HOTEL_ROOMS {
        bigint id PK
        bigint hotel_id FK "ON DELETE CASCADE"
        bigint room_type_id FK "FK matriz"
        bigint accommodation_id FK "FK matriz"
        int quantity "CHECK mayor a 0"
        timestamp created_at
        timestamp updated_at
    }

    CITIES ||--o{ HOTELS : "ubica"
    HOTELS ||--o{ HOTEL_ROOMS : "configura"
    ROOM_TYPES ||--o{ ROOM_TYPE_ACCOMMODATIONS : "permite"
    ACCOMMODATIONS ||--o{ ROOM_TYPE_ACCOMMODATIONS : "aplica_a"
    ROOM_TYPES ||--o{ HOTEL_ROOMS : "clasifica"
    ACCOMMODATIONS ||--o{ HOTEL_ROOMS : "define_acomodacion"
```

---

## 4. Diagrama de Clases UML — Backend Laravel (Principios SOLID)

```mermaid
classDiagram
    direction TB
    class HotelController {
        -HotelService hotelService
        +index(request) JsonResponse
        +store(request) JsonResponse
        +show(id) JsonResponse
        +update(request, id) JsonResponse
        +destroy(id) Response
    }

    class HotelRoomController {
        -HotelRoomService roomService
        +index(hotelId) JsonResponse
        +store(request, hotelId) JsonResponse
        +update(request, hotelId, roomId) JsonResponse
        +destroy(hotelId, roomId) Response
    }

    class CatalogController {
        -CatalogService catalogService
        +index() JsonResponse
    }

    class HotelService {
        -HotelRepositoryInterface hotelRepo
        +listHotels(search) Collection
        +getHotelDetail(id) Hotel
        +createHotel(dto) Hotel
        +updateHotel(id, dto) Hotel
        +deleteHotel(id) void
    }

    class HotelRoomService {
        -HotelRepositoryInterface hotelRepo
        -HotelRoomRepositoryInterface roomRepo
        -CatalogRepositoryInterface catalogRepo
        +listByHotel(hotelId) Collection
        +assignRoom(hotelId, dto) HotelRoom
        +updateRoom(hotelId, roomId, dto) HotelRoom
        +removeRoom(hotelId, roomId) void
    }

    class CatalogService {
        -CatalogRepositoryInterface catalogRepo
        +getAllCatalogs() array
    }

    class HotelRepositoryInterface {
        <<interface>>
        +all(search) Collection
        +findOrFail(id) Hotel
        +existsByNormalizedName(name, ignoreId) bool
        +existsByNormalizedNit(nit, ignoreId) bool
        +getAssignedRoomsSum(hotelId) int
        +create(data) Hotel
        +update(hotel, data) Hotel
        +delete(hotel) void
    }

    class HotelRoomRepositoryInterface {
        <<interface>>
        +getByHotel(hotelId) Collection
        +findForHotelOrFail(hotelId, roomId) HotelRoom
        +existsCombination(hotelId, typeId, accId, ignoreId) bool
        +sumAssignedExcluding(hotelId, ignoreId) int
        +create(hotelId, data) HotelRoom
        +update(room, data) HotelRoom
        +delete(room) void
    }

    class CatalogRepositoryInterface {
        <<interface>>
        +getCities() Collection
        +getRoomTypesWithAccommodations() Collection
        +isValidCombination(typeId, accId) bool
    }

    class EloquentHotelRepository
    class EloquentHotelRoomRepository
    class EloquentCatalogRepository

    HotelController --> HotelService : usa
    HotelRoomController --> HotelRoomService : usa
    CatalogController --> CatalogService : usa

    HotelService --> HotelRepositoryInterface : DIP
    HotelRoomService --> HotelRepositoryInterface : DIP
    HotelRoomService --> HotelRoomRepositoryInterface : DIP
    HotelRoomService --> CatalogRepositoryInterface : DIP
    CatalogService --> CatalogRepositoryInterface : DIP

    EloquentHotelRepository ..|> HotelRepositoryInterface : implementa
    EloquentHotelRoomRepository ..|> HotelRoomRepositoryInterface : implementa
    EloquentCatalogRepository ..|> CatalogRepositoryInterface : implementa
```

---

## 5. Diagrama de Secuencia — Creación de Hotel (Validación de Duplicados)

```mermaid
sequenceDiagram
    actor Gerente
    participant React as Frontend React
    participant Ctrl as HotelController
    participant Req as StoreHotelRequest
    participant Svc as HotelService
    participant Repo as HotelRepository
    participant DB as PostgreSQL 16

    Gerente->>React: Completa formulario y presiona Guardar
    React->>Ctrl: POST /api/v1/hotels (JSON)
    Ctrl->>Req: Valida campos requeridos, tipos y city_id
    alt Validación de formato falla
        Req-->>React: 422 Unprocessable Entity (errores por campo)
        React-->>Gerente: Muestra errores en formulario
    else Formato válido
        Ctrl->>Svc: createHotel(CreateHotelDTO)
        Svc->>Repo: existsByNormalizedName(name) y existsByNormalizedNit(nit)
        Repo->>DB: SELECT EXISTS (... LOWER(TRIM(...)))
        DB-->>Repo: resultado
        alt Nombre o NIT duplicado
            Svc-->>React: 422 DomainValidationException ("Hotel o NIT ya existe")
            React-->>Gerente: Muestra alerta en campo duplicado
        else Hotel único
            Svc->>Repo: create(datos normalizados)
            Repo->>DB: INSERT INTO hotels
            DB-->>Repo: Hotel creado
            Repo-->>Svc: Hotel
            Svc-->>Ctrl: Hotel
            Ctrl-->>React: 201 Created (HotelResource)
            React-->>Gerente: Actualiza lista y muestra notificación de éxito
        end
    end
```

---

## 6. Diagrama de Secuencia — Asignación de Habitaciones por Hotel

```mermaid
sequenceDiagram
    actor Gerente
    participant React as Frontend React
    participant Ctrl as HotelRoomController
    participant Svc as HotelRoomService
    participant CatRepo as CatalogRepository
    participant RoomRepo as HotelRoomRepository
    participant DB as PostgreSQL 16

    Gerente->>React: Elige Tipo de Habitación (ej. ESTANDAR)
    React-->>Gerente: Filtra Acomodaciones válidas (SENCILLA, DOBLE)
    Gerente->>React: Ingresa Cantidad y envía formulario
    React->>Ctrl: POST /api/v1/hotels/{id}/rooms

    Ctrl->>Svc: assignRoom(hotelId, UpsertHotelRoomDTO)
    Svc->>DB: BEGIN TRANSACTION
    Svc->>CatRepo: isValidCombination(roomTypeId, accommodationId)
    CatRepo->>DB: SELECT EXISTS en room_type_accommodations
    alt Combinación inválida
        Svc->>DB: ROLLBACK
        Svc-->>React: 422 ("Acomodación no permitida para este tipo")
    else Combinación válida
        Svc->>RoomRepo: existsCombination(hotelId, roomTypeId, accommodationId)
        alt Combinación duplicada en el hotel
            Svc->>DB: ROLLBACK
            Svc-->>React: 422 ("Ya existe esta combinación para el hotel")
        else Sin duplicados
            Svc->>RoomRepo: sumAssignedExcluding(hotelId, null)
            alt assigned + quantity > hotel.max_rooms
                Svc->>DB: ROLLBACK
                Svc-->>React: 422 ("Supera el máximo del hotel. Disponibles: X")
            else Cupo suficiente
                Svc->>RoomRepo: create(hotelId, dto)
                RoomRepo->>DB: INSERT INTO hotel_rooms
                Svc->>DB: COMMIT
                Ctrl-->>React: 201 Created (HotelRoomResource + meta totales)
                React-->>Gerente: Actualiza tabla y barra de cupo
            end
        end
    end
```

---

## 7. Diagrama de Flujo GitFlow y CI/CD

```mermaid
flowchart LR
    Feat["feature/BE-HU-XX o FE-HU-XX"] -->|"Pull Request + CI Verde"| Dev["develop (Integración)"]
    Dev -->|"PR al cerrar Épica + CI Verde"| QA["qa (Staging / Pruebas Integrales)"]
    QA -->|"PR + Validación Chrome/Firefox + CI Verde"| Main["main (Producción + Tag v1.x.x)"]

    QA -.->|"Vercel Preview QA"| VQA["Frontend Preview QA"]
    Main -->|"Deploy Hook tras CI"| RProd["Render Backend Prod"]
    Main -->|"Auto-Deploy"| VProd["Vercel Frontend Prod"]
    RProd --> NProd[("Neon PostgreSQL main")]
```
