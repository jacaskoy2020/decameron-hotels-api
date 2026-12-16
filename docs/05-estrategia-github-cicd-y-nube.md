# 05 — Estrategia de GitHub, CI/CD y Despliegue en la Nube (100% Gratuito)

---

## 1. Estructura de Repositorios en GitHub

Se crearon **2 repositorios públicos independientes** en GitHub (`jacaskoy2020`) para demostrar desacoplamiento total entre Backend y Frontend:

1. **`decameron-hotels-api`** (`v1.1.0`) — https://github.com/jacaskoy2020/decameron-hotels-api (Laravel 13 + Sanctum + PHP 8.3 + PostgreSQL 16 + DDEV + Swagger + PHPUnit + `database/dump.sql` + `docs/`).
2. **`decameron-hotels-web`** (`v1.2.4`) — https://github.com/jacaskoy2020/decameron-hotels-web (React 18 + Vite 8 + TypeScript + Tailwind CSS + DDEV + Vitest + Cypress E2E).

---

## 2. Estrategia de Ramas (GitFlow Simplificado por Ambientes)

Aplica por igual en ambos repositorios:

| Rama | Rol | Reglas de Protección |
| :--- | :--- | :--- |
| **`main`** | Producción | Protegida: sin push directo, solo PR desde `qa` (o `hotfix/*`), requiere CI en verde. Lleva tags semánticos (`v1.0.0`). |
| **`qa`** | Pre-producción / QA | Protegida: recibe PR desde `develop` al cierre de cada Épica para pruebas E2E y cross-browser (Chrome/Firefox). |
| **`develop`** | Integración diaria | Rama base de desarrollo; recibe PRs de las historias de usuario (`feature/*` y `fix/*`) con CI en verde. |
| **`feature/<ID>-<slug>`** | Historia de Usuario | Sale de `develop` y hace PR a `develop`. Ej.: `feature/BE-HU-06-create-hotel`, `feature/FE-HU-04-hotel-form`. |
| **`fix/<ID>-<slug>`** | Corrección | Sale de `develop` o `qa` para resolver defectos detectados. |
| **`hotfix/<slug>`** | Emergencia | Sale de `main` y se retro-integra en `main`, `qa` y `develop`. |

---

## 3. Estándares de Commits y Pull Requests

### Conventional Commits
Formato: `<tipo>(<alcance>): <descripción en imperativo>`
- `feat(hotels): implementar endpoint de creación de hoteles`
- `fix(rooms): recalcular cupo disponible al actualizar cantidad`
- `test(rooms): agregar dataProvider de matriz tipo-acomodación`
- `docs(uml): agregar diagramas de secuencia y clases`
- `ci(actions): configurar workflow con PostgreSQL 16`
- `chore(ddev): configurar entorno local con postgres 16`

### Plantilla de Pull Request (`.github/PULL_REQUEST_TEMPLATE.md`)
Cada PR incluirá:
- Historia de Usuario relacionada (`BE-HU-XX` / `FE-HU-XX`).
- Descripción breve del cambio.
- Checklist de criterios de aceptación, pruebas unitarias/integración y verificación de estilo.

---

## 4. Integración Continua (CI) con GitHub Actions

En repositorios públicos **GitHub Actions es 100% gratuito**.

### 4.1 Workflow Backend (`decameron-hotels-api/.github/workflows/ci.yml`)
Disparado en `push` y `pull_request` hacia `develop`, `qa` y `main`:
1. Levanta contenedor de servicio **`postgres:16`** efímero.
2. Instala **PHP 8.3** (`pdo_pgsql`, `pgsql`, `mbstring`) y dependencias Composer (con caché).
3. Ejecuta **`./vendor/bin/pint --test`** (estilo PSR-12).
4. Ejecuta **`./vendor/bin/phpstan analyse`** (análisis estático con Larastan).
5. Ejecuta **`php artisan migrate --force`** y **`php artisan db:seed --force`** sobre PostgreSQL 16 real.
6. Ejecuta **`php artisan test`** (Unit + Feature tests).
7. En PRs hacia `qa` y `main`, verifica `docker build .` para garantizar que el contenedor de producción compila sin errores.

### 4.2 Workflow CD Backend (`decameron-hotels-api/.github/workflows/cd.yml`)
- Se ejecuta únicamente cuando el workflow de **CI pasa en verde** sobre `main` (y opcionalmente `qa`).
- Realiza una llamada `POST` segura al secreto `RENDER_DEPLOY_HOOK_PROD`, asegurando que nunca se despliegue código que no haya pasado pruebas.

### 4.3 Workflow Frontend (`decameron-hotels-web/.github/workflows/ci.yml`)
Disparado en `push` y `pull_request` hacia `develop`, `qa` y `main`:
1. Instala **Node 22** + `npm ci` (con caché).
2. Ejecuta **`npm run lint`** (ESLint) y verificación Prettier.
3. Ejecuta **`npx tsc --noEmit`** (chequeo estricto de TypeScript).
4. Ejecuta **`npm run test`** (Vitest 5 + React Testing Library — 15 pruebas).
5. Ejecuta **`npm run build`** (compilación de producción Vite 8).
6. Ejecuta **`npm run test:e2e`** (**Cypress 16 E2E** headless validando 5 resoluciones: `390×844`, `768×1024`, `1280×720`, `1366×768` y `1440×900`).

---

## 5. Arquitectura en la Nube (100% Gratuita — Solo con Cuenta GitHub)

Los 3 servicios permiten registro en 1 clic con **"Continue with GitHub"** y **ninguno solicita tarjeta de crédito**.

| Capa | Proveedor | Plan | Por qué se eligió |
| :--- | :--- | :--- | :--- |
| **Base de Datos** | **Neon** | Free (`$0/mes`) | PostgreSQL 16 permanente (no borra BD a los 30 días como Render DB ni pausa permanentemente como Supabase). Despierta en < 1 s y ofrece **ramas de BD** (`main` y `qa`) gratis. |
| **Backend API** | **Render** | Free Web Service (`$0/mes`) | Ejecuta nuestro `Dockerfile` (Nginx + PHP-FPM 8.3), SSL automático, Deploy Hook integrable con GitHub Actions, 750 horas gratis/mes. |
| **Frontend SPA** | **Vercel** | Hobby (`$0/mes`) | CDN global sin cold starts, SSL automático, deploy automático en `main` y Preview URLs automáticas para `qa` y cada PR. |

### 5.1 Variables de Entorno en Producción

#### Render (`decameron-hotels-api`)
```env
APP_NAME="Decameron Hoteles API"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GENERAR_CON_ARTISAN
APP_URL=https://decameron-hotels-api.onrender.com

DB_CONNECTION=pgsql
DB_HOST=ep-xxxxx-pooler.us-east-2.aws.neon.tech
DB_PORT=5432
DB_DATABASE=neondb
DB_USERNAME=neondb_owner
DB_PASSWORD=SECRETO_NEON
DB_SSLMODE=require

CORS_ALLOWED_ORIGINS=https://decameron-hotels-web.vercel.app
```

#### Vercel (`decameron-hotels-web`)
```env
VITE_API_URL=https://decameron-hotels-api.onrender.com/api/v1
```

#### GitHub Repository Secrets (`decameron-hotels-api`)
- `RENDER_DEPLOY_HOOK_PROD`: URL del Deploy Hook generada en Render.

### 5.2 Consideraciones Técnicas Clave en Nube Gratuita
1. **Cold start de Render Free:** tras 15 min sin tráfico el contenedor duerme (~30–50 s en la primera petición). El frontend contempla un estado de carga amigable y botón de reintento suave usando `/api/v1/health`.
2. **Proxy inverso y HTTPS en Laravel:** se configurará `TrustProxies` (`*`) para que Laravel genere URLs HTTPS válidas detrás del balanceador de Render.
3. **Rutas SPA en Vercel:** `vercel.json` incluirá rewrite `/(.*) -> /index.html` para evitar errores `404` al recargar rutas como `/hotels/1`.
4. **Seeders idempotentes en arranque:** el entrypoint del contenedor ejecuta `php artisan migrate --force` y `php artisan db:seed --force` usando `firstOrCreate`/`upsert` para que re-despliegues nunca dupliquen ni borren datos.
5. **Seguridad:** cero credenciales versionadas en Git; solo archivos `.env.example` documentados.
