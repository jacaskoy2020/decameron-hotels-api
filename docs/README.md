# Documentación del Proyecto — Sistema de Gestión Hotelera Decameron

**Cliente:** Hoteles Decameron de Colombia — Dirección de Desarrollo  
**Stack:** Laravel 13 (PHP 8.3 + Sanctum) · React 18 (Vite 8 + TypeScript + Tailwind CSS) · PostgreSQL 16 · DDEV  
**Arquitectura:** 2 Repositorios desacoplados en GitHub:
- Backend (`v1.1.0`): https://github.com/jacaskoy2020/decameron-hotels-api
- Frontend (`v1.2.4`): https://github.com/jacaskoy2020/decameron-hotels-web

**Nube (100% Gratuita):** GitHub Actions (CI/CD) · Neon (PostgreSQL 16) · Render (Docker API) · Vercel (Frontend SPA)

---

## Índice de Documentos

| # | Documento | Contenido principal |
| :--- | :--- | :--- |
| 01 | [01-especificacion-tecnica-y-arquitectura.md](./01-especificacion-tecnica-y-arquitectura.md) | Objetivos, reglas de negocio, arquitectura desacoplada, SOLID, patrones de diseño, entorno DDEV y criterios UX (13"/15"). |
| 02 | [02-epicas-e-historias-de-usuario.md](./02-epicas-e-historias-de-usuario.md) | Backlog completo organizado por 5 Épicas e Historias de Usuario separadas en Backend, Frontend, CI/CD y Documentación. |
| 03 | [03-modelo-de-datos-y-contratos-api.md](./03-modelo-de-datos-y-contratos-api.md) | Esquema PostgreSQL 16, restricciones SQL, Seeders, estrategia de dump SQL y especificación completa de endpoints REST `/api/v1`. |
| 04 | [04-diagramas-uml.md](./04-diagramas-uml.md) | Diagramas UML en Mermaid: Arquitectura, Entidad-Relación (ERD), Clases (SOLID), Secuencia, Casos de Uso y flujo GitFlow/CI-CD. |
| 05 | [05-estrategia-github-cicd-y-nube.md](./05-estrategia-github-cicd-y-nube.md) | Estrategia de 2 repositorios, ramas (`develop`, `qa`, `main`), Conventional Commits, GitHub Actions y arquitectura cloud gratuita. |
| 06 | [06-estrategia-de-pruebas.md](./06-estrategia-de-pruebas.md) | Plan de pruebas unitarias e integración en PHPUnit (Backend) y Vitest + Testing Library (Frontend), incluyendo matriz de casos. |

---

## Cómo visualizar los diagramas UML

Todos los diagramas en `04-diagramas-uml.md` están escritos en **Mermaid**, por lo que se renderizan automáticamente en:
- **GitHub** (al abrir el archivo `.md` en el repositorio).
- **VS Code** (con la extensión *Markdown Preview Mermaid Support*).
- **Mermaid Live Editor** (https://mermaid.live) para exportar a PNG o SVG si deseas incluirlos en una presentación o PDF.
