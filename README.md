JustSite — Next‑Gen Website Builder (PHP/JS/CSS)

Make it simple.

Overview
- Simple, fast, no‑code website builder with modern 3D effects, parallax, and smooth animations.
- Built with: PHP (no framework), vanilla JS, and CSS.
- Inspired by next‑gen design trends (Cursor, Trae AI, Futuristic Behance references).

Features
- Drag & drop sections: Hero, Features, Pricing, CTA, Testimonial, Footer
- Inline text editing (contenteditable)
- 3D tilt, pointer‑parallax, reveal‑on‑scroll
- Autosave draft (localStorage), Save/Load via PHP API, One‑click Publish to static HTML
- Glassmorphism UI with accent theme and light/dark toggle

Font
- Uses the Bitcount Single font style if available.
- To enable: add your licensed font file to assets/fonts/ as BitcountSingle.woff2 and uncomment the @font-face block in assets/css/style.css.
- Falls back to JetBrains Mono/Inter if the font is not present.

Run locally
- Any PHP 8+ environment works.
- From the project root, start a PHP server:
  php -S localhost:8080
- Open http://localhost:8080 in your browser.

API endpoints
- POST /api/save.php  { id, data }
- GET  /api/load.php  -> [ids]
- GET  /api/load.php?id={id} -> { savedAt, data }
- POST /api/publish.php { id, data } -> publishes to /public/sites/{id}/index.html

Notes
- Published pages reference /assets/... via absolute paths and do not include the builder UI.
- The repo ignores data/projects and public/sites outputs.
