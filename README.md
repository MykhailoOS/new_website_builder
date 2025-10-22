# JustSite — Make it simple.

A next-gen no-code (без кода) website builder with an award-level landing experience.

## What’s inside

- **Landing (`index.html`)** — Futuristic marketing page with Three.js hero, glassmorphism, parallax, inline CSS/JS and a live Library & Generator playground (JSON + HBS → iframe (превью)).
- **Builder (`public/`)** — PHP 8.1 + vanilla JS editor with drag-and-drop canvas, schema-driven inspector, sandbox preview and export ZIP pipeline.
- **Microservices** — LightnCandy for Handlebars compilation, HTMLPurifier sanitisation, SQLite persistence via PDO, CSRF + CSP guards.

## Tech stack

- PHP (no framework), SQLite, LightnCandy, HTMLPurifier
- Vanilla JS modules, Three.js, CSS Grid/Flexbox, glassmorphism design system
- Dark/light aware, respects `prefers-reduced-motion`

## Project structure

```
project-root/
├── index.html            # Landing (inline CSS/JS)
├── sections.json         # Inspector-friendly manifest of landing sections
├── assets-map.json       # External assets map (fonts, scripts, images)
├── public/
│   ├── index.php         # Builder UI shell
│   ├── api.php           # Single entry point API (Router by action)
│   └── assets/           # Builder CSS/JS + preview sandbox assets
├── app/                  # Core, Services, Security, DB wrappers
├── storage/              # SQLite database & Handlebars templates
└── docs/architecture.md  # High-level architecture notes
```

## Running locally

```bash
composer install
php -S localhost:8080
```

- Landing: <http://localhost:8080/index.html>
- Builder: <http://localhost:8080/public/index.php>
- API: <http://localhost:8080/public/api.php>

> Ensure the PHP process can write to `storage/` (SQLite database + uploads).

## API endpoints

All responses follow `{ ok: boolean, data?, error? }`.

| Endpoint | Method | Description |
| --- | --- | --- |
| `/public/api.php?action=csrf.token` | GET | Issue CSRF token (cookie + body) |
| `/public/api.php?action=components.list` | POST | Library of ready-to-use components |
| `/public/api.php?action=components.get` | POST | Single component metadata |
| `/public/api.php?action=compile` | POST | JSON + HBS → HTML (LightnCandy + HTMLPurifier) |
| `/public/api.php?action=projects.save` | POST | Persist project/pages/asset map |
| `/public/api.php?action=projects.list` | POST | List saved projects |
| `/public/api.php?action=projects.load` | POST | Load project payload |
| `/public/api.php?action=export.zip` | POST | Receive base64 ZIP (index.html + assets-map.json) |

## Fonts

- Primary display: **Bitcount Single** through Fontsource CDN.
- Fallback chain: `Inter`, `Segoe UI`, `Roboto`, `Helvetica Neue`, `Arial`, `sans-serif`.

## Security

- CSRF token (cookie `JUSTSITE_CSRF` + header `X-CSRF-Token`)
- CSP: `default-src 'self';` with sandboxed iframe preview
- HTML sanitisation via HTMLPurifier (allowlist for `data-*` / `aria-*` attributes)
- iframe `sandbox="allow-scripts allow-same-origin"`

## Export

`export.zip` bundles:

- `index.html` (self-contained, glass UI)
- `assets-map.json`
- Referenced static assets (if any)

Happy building — Make it simple.
