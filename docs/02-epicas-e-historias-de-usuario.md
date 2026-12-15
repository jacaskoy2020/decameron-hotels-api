# 02 — Épicas e Historias de Usuario (Backlog Completo)

Este backlog organiza todo el desarrollo en **5 Épicas** y **25 Historias de Usuario**, estrictamente separadas entre **Backend (`decameron-hotels-api`)**, **Frontend (`decameron-hotels-web`)** y **Documentación**.

Cada historia corresponde a una rama `feature/<ID>-<slug>` que parte de `develop` y se integra mediante Pull Request con CI en verde.

---

## Resumen de Épicas

| Épica | Nombre | Historias Backend | Historias Frontend | Docs |
| :---: | :--- | :---: | :---: | :---: |
| **E1** | Configuración Base, Entorno, BD y CI/CD | BE-HU-00 a BE-HU-03 | FE-HU-00, FE-HU-01 | — |
| **E2** | Consulta de Catálogos (Solo Lectura) | BE-HU-04 | FE-HU-02 | — |
| **E3** | Gestión de Hoteles (CRUD y Unicidad) | BE-HU-05 a BE-HU-07 | FE-HU-03 a FE-HU-05 | — |
| **E4** | Configuración de Habitaciones y Acomodaciones | BE-HU-08 a BE-HU-10 | FE-HU-06, FE-HU-07 | — |
| **E5** | Calidad, Documentación, Dump SQL y Nube | BE-HU-11 a BE-HU-13 | FE-HU-08, FE-HU-09 | DOC-HU-01 |

---

## ÉPICA 1: Configuración Base, Entorno, Base de Datos y CI/CD

> **Objetivo:** Dejar operativos ambos repositorios desacoplados en GitHub con estrategia de ramas (`main`, `qa`, `develop`), DDEV + PostgreSQL 16, migraciones, seeders y pipelines de integración continua.

### Backend (`decameron-hotels-api`)

#### `BE-HU-00` — Configuración de GitHub, Ramas y Pipeline CI Backend
- **Rama:** `feature/BE-HU-00-github-ci-setup`
- **Historia:** Como desarrollador, quiero configurar las ramas estándar (`main`, `qa`, `develop`), plantilla de PR, Pint, Larastan y GitHub Actions con PostgreSQL 16 para garantizar la calidad de cada entrega.
- **Criterios de aceptación:**
  - Existen ramas `main`, `qa` y `develop` en GitHub.
  - `.github/PULL_REQUEST_TEMPLATE.md` configurado.
  - `.github/workflows/ci.yml` ejecuta Pint, PHPStan, migraciones, seeders y PHPUnit sobre PostgreSQL 16.

#### `BE-HU-01` — Inicialización de Laravel 11 + DDEV + PostgreSQL + Estructura SOLID
- **Rama:** `feature/BE-HU-01-laravel-ddev-setup`
- **Historia:** Como desarrollador, quiero inicializar Laravel 11 sobre DDEV con PostgreSQL 16, CORS y la estructura base de capas (DTOs, Services, Repositories, Resources) para trabajar de forma desacoplada y mantenible.
- **Criterios de aceptación:**
  - `ddev start` levanta PHP 8.3 + PostgreSQL 16 sin errores.
  - `GET /api/v1/health` responde `200 OK` verificando conexión activa con PostgreSQL.
  - `RepositoryServiceProvider` registrado y CORS configurado vía variables de entorno.
- **Pruebas:** `HealthApiTest` (Feature).

#### `BE-HU-02` — Migraciones y Restricciones de Integridad en PostgreSQL
- **Rama:** `feature/BE-HU-02-database-migrations`
- **Historia:** Como sistema, quiero crear las tablas y restricciones en PostgreSQL para asegurar integridad referencial, unicidad de hoteles, unicidad de configuraciones y matriz válida Tipo–Acomodación a nivel de BD.
- **Criterios de aceptación:**
  - Tablas creadas: `cities`, `room_types`, `accommodations`, `room_type_accommodations`, `hotels`, `hotel_rooms`.
  - Índices únicos case-insensitive sobre `LOWER(TRIM(name))` y `LOWER(TRIM(nit))` en `hotels`.
  - Constraints `CHECK (max_rooms > 0)` y `CHECK (quantity > 0)`.
  - `UNIQUE (hotel_id, room_type_id, accommodation_id)` y FK compuesta hacia `room_type_accommodations`.
  - `ddev artisan migrate:fresh` ejecuta limpio sin advertencias.

#### `BE-HU-03` — Seeders de Catálogos y Datos de Demostración
- **Rama:** `feature/BE-HU-03-catalog-and-demo-seeders`
- **Historia:** Como evaluador, quiero que los seeders carguen automáticamente las ciudades, tipos de habitación, acomodaciones, matriz de compatibilidad y el ejemplo oficial `DECAMERON CARTAGENA`.
- **Criterios de aceptación:**
  - Seeders separados: `CitySeeder`, `RoomTypeSeeder`, `AccommodationSeeder`, `RoomTypeAccommodationSeeder`, `DemoHotelSeeder`.
  - Todos los seeders son **idempotentes** (ejecutar `db:seed` varias veces no genera errores ni duplicados).
  - Tras ejecutar `migrate:fresh --seed`, existe `DECAMERON CARTAGENA` con sus 42 habitaciones configuradas (25 Estándar-Sencilla, 12 Junior-Triple, 5 Estándar-Doble).

### Frontend (`decameron-hotels-web`)

#### `FE-HU-00` — Configuración de GitHub, Ramas y Pipeline CI Frontend
- **Rama:** `feature/FE-HU-00-github-ci-setup`
- **Historia:** Como desarrollador, quiero configurar las ramas (`main`, `qa`, `develop`), plantilla de PR, ESLint, Prettier, Vitest y GitHub Actions en el repositorio frontend.
- **Criterios de aceptación:**
  - `.github/workflows/ci.yml` corre `lint`, `tsc --noEmit`, `vitest run` y `npm run build` en cada PR.

#### `FE-HU-01` — Inicialización de React + Vite + TypeScript + Tailwind + Layout 13"/15"
- **Rama:** `feature/FE-HU-01-react-base-layout`
- **Historia:** Como desarrollador, quiero crear la SPA base con enrutamiento, cliente Axios centralizado (`VITE_API_URL`), sistema de notificaciones (toasts) y layout optimizado para pantallas de 13" y 15".
- **Criterios de aceptación:**
  - Cliente HTTP configurado con manejo global de errores y aviso de *cold start*.
  - Layout responsive probado en `1280×720` y `1366×768` sin scroll horizontal.
  - `vercel.json` incluido para reescritura de rutas SPA.

---

## ÉPICA 2: Consulta de Catálogos (Solo Lectura)

> **Objetivo:** Proveer los catálogos maestros desde la API para poblar los formularios del frontend sin crear módulos administrativos de catálogos.

### Backend

#### `BE-HU-04` — Endpoint Consolidado de Catálogos (`GET /api/v1/catalogs`)
- **Rama:** `feature/BE-HU-04-catalogs-endpoint`
- **Historia:** Como frontend, quiero consultar en una sola petición las ciudades, los tipos de habitación y las acomodaciones permitidas por cada tipo.
- **Criterios de aceptación:**
  - `GET /api/v1/catalogs` devuelve `200 OK` con `cities` y `room_types` (cada tipo incluye su arreglo `accommodations` permitidas).
  - No existen endpoints `POST/PUT/DELETE` para catálogos.
- **Pruebas:** `CatalogApiTest` verificando exactamente las 7 combinaciones válidas de la matriz.

### Frontend

#### `FE-HU-02` — Hook y Estado de Catálogos en Cliente
- **Rama:** `feature/FE-HU-02-catalogs-hook`
- **Historia:** Como usuario, quiero que las listas desplegables de ciudades, tipos y acomodaciones se carguen desde la API con indicadores claros de carga y recuperación ante errores.
- **Criterios de aceptación:**
  - Hook `useCatalogs` consume `/api/v1/catalogs` y expone helper `getAllowedAccommodations(roomTypeId)`.
- **Pruebas:** prueba unitaria de `getAllowedAccommodations` para Estándar, Junior y Suite.

---

## ÉPICA 3: Gestión de Hoteles

> **Objetivo:** Permitir crear, listar, buscar, editar y eliminar hoteles respetando unicidad de datos tributarios y cupo de habitaciones.

### Backend

#### `BE-HU-05` — Listado y Detalle de Hoteles con Resumen de Cupo
- **Rama:** `feature/BE-HU-05-hotels-list-detail`
- **Historia:** Como gerente de operaciones, quiero consultar los hoteles registrados y el detalle de cada uno viendo cuántas habitaciones están configuradas y cuántas siguen disponibles.
- **Criterios de aceptación:**
  - `GET /api/v1/hotels` soporta filtro por texto (`?search=`) en nombre, NIT o ciudad.
  - Cada hotel incluye `max_rooms`, `assigned_rooms` y `available_rooms`.
  - `GET /api/v1/hotels/{id}` incluye además el listado `rooms` configuradas; retorna `404` si no existe.
- **Pruebas:** `HotelApiTest` (listado, búsqueda, detalle, `404`).

#### `BE-HU-06` — Creación de Hotel con Validación de Unicidad
- **Rama:** `feature/BE-HU-06-create-hotel`
- **Historia:** Como gerente de operaciones, quiero registrar un hotel con sus datos básicos y tributarios (NIT) impidiendo que se dupliquen hoteles existentes.
- **Criterios de aceptación:**
  - `POST /api/v1/hotels` crea el hotel y responde `201 Created`.
  - Valida campos obligatorios, `city_id` existente y `max_rooms >= 1`.
  - Rechaza con `422` si ya existe un hotel con el mismo `nit` o el mismo `name` (ignorando mayúsculas/minúsculas y espacios extra).
- **Pruebas:** `HotelServiceTest` (Unit) y `HotelApiTest` (Feature).

#### `BE-HU-07` — Edición y Eliminación de Hoteles
- **Rama:** `feature/BE-HU-07-update-delete-hotel`
- **Historia:** Como gerente de operaciones, quiero actualizar los datos de un hotel o eliminarlo sin dejar inconsistencias en el cupo de habitaciones.
- **Criterios de aceptación:**
  - `PUT /api/v1/hotels/{id}` valida unicidad de `name` y `nit` excluyendo el propio hotel.
  - Rechaza con `422` si el nuevo `max_rooms` es menor a `assigned_rooms`.
  - `DELETE /api/v1/hotels/{id}` elimina el hotel y sus habitaciones en cascada, retornando `204 No Content`.
- **Pruebas:** `HotelServiceTest` (Unit) y `HotelApiTest` (Feature).

### Frontend

#### `FE-HU-03` — Vista Principal de Hoteles (Optimizada 13" y 15")
- **Rama:** `feature/FE-HU-03-hotels-dashboard`
- **Historia:** Como gerente, quiero visualizar el listado de hoteles con su NIT, ciudad, dirección y barra visual de ocupación (`asignadas / máximo`), además de buscar por nombre/NIT/ciudad.
- **Criterios de aceptación:**
  - Tabla legible sin scroll horizontal en `1280×720` y `1366×768`.
  - Muestra estado vacío cuando no hay hoteles y skeleton/spinner mientras carga.
  - Acciones claras por fila: "Habitaciones", "Editar" y "Eliminar".
- **Pruebas:** `HotelsPage.test.tsx`.

#### `FE-HU-04` — Modal/Formulario de Creación y Edición de Hotel
- **Rama:** `feature/FE-HU-04-hotel-form`
- **Historia:** Como gerente, quiero un formulario claro para registrar o editar un hotel que me muestre inmediatamente los errores de validación (incluyendo NIT o nombre duplicado).
- **Criterios de aceptación:**
  - Validación en cliente antes de enviar + despliegue de mensajes `422` del servidor debajo de cada campo afectado.
  - Selector de ciudad alimentado por `useCatalogs`.
- **Pruebas:** `HotelFormModal.test.tsx`.

#### `FE-HU-05` — Eliminación Confirmada de Hotel
- **Rama:** `feature/FE-HU-05-delete-hotel`
- **Historia:** Como gerente, quiero confirmar antes de eliminar un hotel para evitar borrar por error un hotel con habitaciones configuradas.
- **Criterios de aceptación:**
  - Diálogo de confirmación muestra el nombre del hotel y advierte que se eliminarán sus habitaciones configuradas.
  - Refresca la lista y muestra notificación de éxito.

---

## ÉPICA 4: Configuración de Tipos de Habitación y Acomodaciones

> **Objetivo:** Implementar el corazón de reglas de negocio para asignar, editar y eliminar configuraciones de habitaciones por hotel.

### Backend

#### `BE-HU-08` — Consulta de Habitaciones Configuradas por Hotel
- **Rama:** `feature/BE-HU-08-list-hotel-rooms`
- **Historia:** Como gerente, quiero consultar todas las habitaciones configuradas de un hotel junto con el resumen de capacidad.
- **Criterios de aceptación:**
  - `GET /api/v1/hotels/{id}/rooms` devuelve `200 OK` con las asignaciones y los totales (`max_rooms`, `assigned_rooms`, `available_rooms`).

#### `BE-HU-09` — Asignación de Habitaciones con Validación de Reglas de Negocio
- **Rama:** `feature/BE-HU-09-assign-hotel-rooms`
- **Historia:** Como gerente, quiero asignar una cantidad de habitaciones de un tipo y acomodación a un hotel asegurando cumplimiento estricto de las reglas de negocio.
- **Criterios de aceptación:**
  - `POST /api/v1/hotels/{id}/rooms` ejecuta en transacción de BD:
    1. Valida que `quantity` sea entero `> 0`.
    2. Valida que `(room_type_id, accommodation_id)` exista en la matriz permitida.
    3. Valida que `(hotel_id, room_type_id, accommodation_id)` no exista previamente para ese hotel.
    4. Valida que `assigned_rooms + quantity <= hotel.max_rooms`.
  - Devuelve `201 Created` con la configuración creada y totales actualizados, o `422` con mensaje explícito.
- **Pruebas:** `HotelRoomServiceTest` (Unit con `@dataProvider` de las 12 combinaciones) y `HotelRoomApiTest` (Feature).

#### `BE-HU-10` — Edición y Eliminación de Configuraciones de Habitación
- **Rama:** `feature/BE-HU-10-update-delete-hotel-rooms`
- **Historia:** Como gerente, quiero modificar o eliminar una configuración de habitación existente para ajustar la distribución de mi hotel.
- **Criterios de aceptación:**
  - `PUT /api/v1/hotels/{id}/rooms/{roomId}` revalida matriz, unicidad (excluyendo `roomId`) y cupo máximo (restando la cantidad previa de `roomId`).
  - `DELETE /api/v1/hotels/{id}/rooms/{roomId}` elimina la fila, libera cupo y retorna `204 No Content`.
  - Verifica que `roomId` pertenezca realmente al `hotelId` indicado (si no, `404`).
- **Pruebas:** `HotelRoomServiceTest` y `HotelRoomApiTest`.

### Frontend

#### `FE-HU-06` — Pantalla de Detalle del Hotel y Tabla de Habitaciones
- **Rama:** `feature/FE-HU-06-hotel-detail-rooms-table`
- **Historia:** Como gerente, quiero ver la ficha completa del hotel (nombre, NIT, dirección, ciudad, barra de ocupación) y la tabla de habitaciones configuradas igual al modelo del negocio.
- **Criterios de aceptación:**
  - Tabla con columnas `Cantidad | Tipo Habitación | Acomodación | Acciones` y fila de total (`Configuradas / Máximo / Disponibles`).
  - Navegación fluida de regreso al listado de hoteles.

#### `FE-HU-07` — Formulario Dinámico de Asignación y Edición de Habitaciones
- **Rama:** `feature/FE-HU-07-dynamic-room-form`
- **Historia:** Como gerente, quiero agregar o editar habitaciones donde las acomodaciones se filtren automáticamente según el tipo elegido y se me informe el cupo disponible.
- **Criterios de aceptación:**
  - Al cambiar de Tipo de Habitación, la lista de Acomodación se actualiza al instante y resetea una selección incompatible.
  - Valida en tiempo real `quantity > 0` y `quantity <= available_rooms`.
  - Cuando `available_rooms === 0`, deshabilita la creación mostrando aviso *"Este hotel alcanzó el máximo de habitaciones permitidas"*.
  - Permite editar inline/modal y eliminar cualquier fila con confirmación.
- **Pruebas:** `HotelRoomForm.test.tsx` (cubre Estándar, Junior, Suite y bloqueo por cupo).

---

## ÉPICA 5: Pruebas Integrales, Documentación, Dump SQL y Despliegue en la Nube

> **Objetivo:** Asegurar calidad total, generar todos los entregables exigidos por Decameron y publicar la aplicación funcional en la nube gratuita.

### Backend

#### `BE-HU-11` — Consolidación de Pruebas Automatizadas y Cobertura
- **Rama:** `feature/BE-HU-11-test-suite-hardening`
- **Historia:** Como equipo de calidad, quiero verificar cobertura completa de todas las reglas de negocio y casos borde en PHPUnit.
- **Criterios de aceptación:**
  - 100% de tests Unit y Feature en verde tanto en DDEV como en GitHub Actions.

#### `BE-HU-12` — Documentación UML, Swagger/OpenAPI y Dump PostgreSQL
- **Rama:** `feature/BE-HU-12-docs-swagger-dump`
- **Historia:** Como evaluador, quiero acceder a los diagramas UML, documentación interactiva de la API y un `database/dump.sql` listo para importar en cualquier PostgreSQL.
- **Criterios de aceptación:**
  - Swagger/OpenAPI accesible y actualizado.
  - Carpeta `docs/` con los diagramas UML.
  - `database/dump.sql` generado desde PostgreSQL 16 y verificado importándolo en una BD limpia.

#### `BE-HU-13` — Dockerfile de Producción y Despliegue en Render + Neon
- **Rama:** `feature/BE-HU-13-docker-cloud-deploy`
- **Historia:** Como evaluador, quiero consumir la API pública en HTTPS respaldada por PostgreSQL en Neon con los datos iniciales cargados.
- **Criterios de aceptación:**
  - `Dockerfile` y `docker-entrypoint.sh` probados localmente y en CI.
  - Workflow `.github/workflows/cd.yml` dispara el Deploy Hook de Render solo cuando CI pasa verde en `main`.
  - `/api/v1/health` y `/api/v1/hotels` responden correctamente en producción.

### Frontend

#### `FE-HU-08` — Validación Cross-Browser (Chrome/Firefox) y Pantallas 13"/15"
- **Rama:** `feature/FE-HU-08-cross-browser-polish`
- **Historia:** Como gerente, quiero que toda la interfaz se vea y opere correctamente en Chrome y Firefox en portátiles de 13" y 15".
- **Criterios de aceptación:**
  - Verificación visual en `1280×720`, `1366×768` y `1920×1080` en Chrome y Firefox.
  - Manejo verificado de *cold start* del backend en Render.

#### `FE-HU-09` — Despliegue en Vercel y Pruebas End-to-End en Producción
- **Rama:** `feature/FE-HU-09-vercel-deploy-e2e`
- **Historia:** Como evaluador, quiero abrir un enlace público y probar el flujo completo de creación de hoteles y asignación de habitaciones.
- **Criterios de aceptación:**
  - Frontend desplegado en Vercel apuntando al API de Render.
  - Pruebas E2E manuales aprobadas en producción (crear, duplicar bloqueado, asignar, sobrepasar tope bloqueado, editar, eliminar).

### Documentación Final

#### `DOC-HU-01` — Guías Paso a Paso ("Nivel Abuelita") en Ambos Repositorios
- **Rama:** `feature/DOC-HU-01-readme-guides`
- **Historia:** Como evaluador, quiero un `README.md` extremadamente claro en ambos repositorios para levantar el sistema en local (con DDEV y manual), importar el `dump.sql` y desplegar en la nube.
- **Criterios de aceptación:**
  - Pasos numerados, comandos copiables, requisitos previos explícitos y enlaces cruzados entre ambos repositorios + link en producción.

---

## Matriz de Trazabilidad con Criterios de Decameron

| Criterio del PDF de Decameron | Historias que lo cumplen |
| :--- | :--- |
| Ingresar hoteles con datos básicos y tributarios (NIT) | `BE-HU-02`, `BE-HU-06`, `FE-HU-04` |
| Asignar tipos (Estándar, Junior, Suite) validando acomodaciones | `BE-HU-02`, `BE-HU-03`, `BE-HU-09`, `FE-HU-07` |
| Cantidad configurada no supera el máximo por hotel | `BE-HU-07`, `BE-HU-09`, `BE-HU-10`, `FE-HU-07` |
| No deben existir hoteles repetidos | `BE-HU-02`, `BE-HU-06`, `BE-HU-07` |
| No deben existir tipos y acomodaciones repetidas por hotel | `BE-HU-02`, `BE-HU-09`, `BE-HU-10` |
| Sin administradores para catálogos | `BE-HU-03`, `BE-HU-04`, `FE-HU-02` |
| Portátiles de 15" y 13" + Chrome y Firefox | `FE-HU-01`, `FE-HU-03`, `FE-HU-06`, `FE-HU-08` |
| Totalmente RESTful + Back/Front desacoplados + PHP + PostgreSQL | `BE-HU-01`, `BE-HU-02`, `FE-HU-01` |
| SOLID, patrones de diseño, código documentado | `BE-HU-01`, `BE-HU-11`, `BE-HU-12` |
| Documentación UML + Dump BD + Guía paso a paso + Despliegue nube | `BE-HU-12`, `BE-HU-13`, `FE-HU-09`, `DOC-HU-01` |
