# 06 — Estrategia de Pruebas Unitarias, Integración y Calidad

---

## 1. Principios de Pruebas del Proyecto

1. **Pruebas por Historia de Usuario:** ninguna historia se cierra ni se integra a `develop` sin sus pruebas automatizadas pasando en verde.
2. **Pirámide equilibrada:** pruebas unitarias rápidas con mocks (validando lógica de negocio y principio SOLID DIP) + pruebas de integración contra **PostgreSQL 16 real** + pruebas de componentes en React.
3. **Bloqueo en CI:** si una sola prueba falla en GitHub Actions, el Pull Request queda bloqueado hasta corregirse.

---

## 2. Backend (`decameron-hotels-api`) — PHPUnit

### 2.1 Pruebas Unitarias (`tests/Unit/`)
Prueban los **Services** de forma aislada utilizando mocks de `HotelRepositoryInterface`, `HotelRoomRepositoryInterface` y `CatalogRepositoryInterface`:

| Suite | Caso de Prueba | Resultado Esperado |
| :--- | :--- | :--- |
| `HotelServiceTest` | Crear hotel con datos válidos y únicos | Llama a `create()` con nombre y NIT normalizados |
| `HotelServiceTest` | Crear hotel con nombre repetido (distintas mayúsculas/espacios) | Lanza `DomainValidationException` |
| `HotelServiceTest` | Crear hotel con NIT repetido | Lanza `DomainValidationException` |
| `HotelServiceTest` | Actualizar `max_rooms` a un valor `< assigned_rooms` | Lanza `DomainValidationException` |
| `HotelServiceTest` | Actualizar `max_rooms` a un valor `>= assigned_rooms` | Permite la actualización |
| `HotelRoomServiceTest` | Matriz Tipo–Acomodación (`@dataProvider` de 12 casos) | Aprueba las 7 válidas; rechaza las 5 inválidas |
| `HotelRoomServiceTest` | Asignar cantidad cuando `assigned + quantity > max_rooms` | Lanza `DomainValidationException` indicando disponibles |
| `HotelRoomServiceTest` | Asignar combinación ya existente en el mismo hotel | Lanza `DomainValidationException` |
| `HotelRoomServiceTest` | Editar cantidad de una fila existente dentro del cupo | Recalcula excluyendo su valor previo y actualiza |
| `HotelRoomServiceTest` | Asignar `quantity <= 0` | Lanza excepción de validación |

#### Matriz Completa de Pruebas Tipo–Acomodación (`@dataProvider` — 12 casos)

| # | Tipo Habitación | Acomodación | ¿Permitida? |
| :---: | :--- | :--- | :---: |
| 1 | ESTÁNDAR | SENCILLA | ✅ Sí |
| 2 | ESTÁNDAR | DOBLE | ✅ Sí |
| 3 | ESTÁNDAR | TRIPLE | ❌ No (`422`) |
| 4 | ESTÁNDAR | CUÁDRUPLE | ❌ No (`422`) |
| 5 | JUNIOR | SENCILLA | ❌ No (`422`) |
| 6 | JUNIOR | DOBLE | ❌ No (`422`) |
| 7 | JUNIOR | TRIPLE | ✅ Sí |
| 8 | JUNIOR | CUÁDRUPLE | ✅ Sí |
| 9 | SUITE | SENCILLA | ✅ Sí |
| 10 | SUITE | DOBLE | ✅ Sí |
| 11 | SUITE | TRIPLE | ✅ Sí |
| 12 | SUITE | CUÁDRUPLE | ❌ No (`422`) |

### 2.2 Pruebas de Integración / Feature (`tests/Feature/`) — **38 pruebas / 235 aserciones PASS**
Ejecutadas contra **PostgreSQL 16 real** (`RefreshDatabase` + Seeders de catálogos y usuario gerente):
- **`AuthApiTest`:**
  - `POST /api/v1/auth/login` válido emite Bearer Token (`200`) y permite consultar `GET /api/v1/auth/me`.
  - `POST /api/v1/auth/login` con contraseña inválida → `401 Unauthorized`.
  - Acceso sin token a `/api/v1/hotels` o `/api/v1/catalogs` (con o sin cabecera `Accept: application/json`) → siempre `401` JSON.
  - `POST /api/v1/auth/logout` revoca el token (`204`) e invalida peticiones posteriores (`401`).
- **`HealthApiTest`:** `GET /api/v1/health` (público) retorna `200` y `database: connected`.
- **`CatalogApiTest`:** `GET /api/v1/catalogs` retorna ciudades, los 3 tipos y exactamente las 7 combinaciones válidas.
- **`HotelApiTest`:**
  - `POST /api/v1/hotels` → `201 Created`.
  - `POST` duplicado por NIT o nombre (`"decameron cartagena"` vs `"DECAMERON CARTAGENA"`) → `422`.
  - `GET /api/v1/hotels` y filtro `?search=` → `200`.
  - `GET /api/v1/hotels/99999` → `404`.
  - `PUT /api/v1/hotels/{id}` reduciendo `max_rooms` por debajo de asignadas → `422`.
  - `DELETE /api/v1/hotels/{id}` → `204` y confirma eliminación en cascada de `hotel_rooms`.
- **`HotelRoomApiTest`:**
  - Escenario oficial `DECAMERON CARTAGENA` (max `42`): agrega `25 Estándar-Sencilla` (`201`), `12 Junior-Triple` (`201`), `5 Estándar-Doble` (`201`) → total `42 / 42`, disponibles `0`.
  - Intentar agregar `1 Suite-Sencilla` adicional → `422` (supera el máximo).
  - Intentar duplicar `Estándar-Sencilla` en el mismo hotel → `422`.
  - Intentar asignar `Junior-Sencilla` o `Suite-Cuádruple` → `422`.
  - Editar fila de `25` a `20` → `200` y disponibles pasa a `5`.
  - Eliminar fila → `204` y libera cupo correctamente.

### Comandos de Ejecución Backend
```bash
# En local con DDEV
ddev artisan test

# Solo unitarias
ddev artisan test --testsuite=Unit

# Solo integración (Feature)
ddev artisan test --testsuite=Feature

# Estilo y análisis estático
ddev exec ./vendor/bin/pint --test
ddev exec ./vendor/bin/phpstan analyse
```

---

## 3. Frontend (`decameron-hotels-web`) — Vitest 5 + React Testing Library + Cypress 16 (E2E)

### 3.1 Pruebas Unitarias (`src/**/*.test.ts`)
- **`catalogs.test.ts`:**
  - Filtrado de acomodaciones permitidas por tipo de habitación (`ESTANDAR`, `JUNIOR`, `SUITE`).
  - Validación de utilidades puras del catálogo.
- **`useCatalogs.test.tsx`:**
  - Carga, caché y manejo de errores del hook de catálogos.

### 3.2 Pruebas de Componentes (`src/**/*.test.tsx`) — **15 pruebas PASS · 0 vulnerabilidades (`npm audit`)**
- **`LoginPage.test.tsx`:** valida inicio de sesión contra `authApi` y despliegue limpio en una columna.
- **`App.test.tsx`:** valida renderizado autenticado y navegación principal.
- **`HotelsPage.test.tsx`:**
  - Renderiza listado de hoteles (tarjetas móvil + tabla escritorio) con NIT, ciudad y barra de ocupación (`42 / 42`).
  - Filtra hoteles por búsqueda y muestra estado vacío cuando no hay registros.
- **`HotelFormModal.test.tsx`:**
  - Valida campos obligatorios antes de enviar y renderiza errores `422` del servidor debajo del campo correspondiente (ej. NIT duplicado).
- **`HotelRoomForm.test.tsx`:**
  - Al elegir `ESTANDAR`, ofrece únicamente `SENCILLA` y `DOBLE`.
  - Al cambiar de `ESTANDAR` a `JUNIOR`, limpia la acomodación y ofrece únicamente `TRIPLE` y `CUADRUPLE`.
  - Al elegir `SUITE`, ofrece `SENCILLA`, `DOBLE` y `TRIPLE`.
  - Bloquea envío si la cantidad supera el cupo restante o si `available_rooms === 0`.

### 3.3 Pruebas End-to-End en Navegador (`cypress/e2e/*.cy.ts`) — **4 suites Cypress PASS**
Pruebas completas en navegador real validando **5 resoluciones**: móvil (`390×844`), tablet (`768×1024`), portátil 13" (`1280×720`, `1366×768`) y portátil 15" (`1440×900`):
- **`app-smoke.cy.ts`:** auditoría responsive de `/login`, `/` y `/hotels/1` comprobando `scrollWidth <= clientWidth` en las 5 resoluciones.
- **`auth-login.cy.ts`:** protección de rutas privadas, redirección a `/login` ante `401`, inicio de sesión con Bearer Token y cierre de sesión.
- **`hotels-crud.cy.ts`:** flujo completo de creación, bloqueo por error `422` (NIT duplicado) y eliminación con diálogo de confirmación.
- **`hotel-rooms.cy.ts`:** flujo oficial `DECAMERON CARTAGENA` (42 habitaciones), filtrado dinámico de acomodaciones según tipo (`ESTANDAR`, `JUNIOR`, `SUITE`), bloqueo al superar el tope máximo y edición/eliminación de asignaciones.

### Comandos de Ejecución Frontend
```bash
npm run test            # Unitarias y componentes (Vitest)
npm run test:coverage   # Cobertura Vitest
npm run test:e2e        # Cypress E2E headless (Chrome/Electron)
npm run cypress:open    # Interfaz visual interactiva de Cypress
npm run lint
npx tsc --noEmit
npm run build
```

---

## 4. Checklist de Validación Manual Pre-Release (`qa` → `main`)

Antes de aprobar el Pull Request de `qa` hacia `main`:
1. Probar flujo completo en **Google Chrome** y **Mozilla Firefox**.
2. Verificar diseño sin scroll horizontal en resoluciones de laptop **13"** (`1280×720`, `1366×768`) y **15"** (`1440×900`, `1920×1080`).
3. Importar `database/dump.sql` en una base de datos PostgreSQL vacía y confirmar que levanta sin errores.
4. Confirmar todos los workflows de GitHub Actions en verde en ambos repositorios.
