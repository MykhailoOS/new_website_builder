# JustSite Builder Architecture

## Overview

JustSite — визуальный конструктор лендингов и компонентов. Интерфейс редактора работает поверх API без фреймворков, рендерит страницу-превью в `iframe` и компилирует Handlebars-шаблоны в HTML на сервере.

## Directory Layout

```
project-root/
├── index.html                # Маркетинговый лендинг (Part 1)
├── sections.json             # Манифест секций лендинга
├── assets-map.json           # Карту подключённых внешних ассетов
├── public/
│   ├── index.php             # UI визуального конструктора
│   ├── api.php               # Точка входа API (Router по action)
│   ├── assets/
│   │   ├── css/
│   │   │   ├── builder.css   # Стили редактора (glass/parallax)
│   │   │   └── preview.css   # Стили sandbox-превью
│   │   └── js/
│   │       ├── builder.js    # Логика редактора (drag & drop, history, API)
│   │       └── preview-frame.js # Скрипт iframe-превью
│   └── preview/
│       └── page.html         # Шаблон обёртки для sandbox iframe
├── app/
│   ├── Core/                 # Request/Response и Router
│   ├── Services/             # CompileService, ComponentService, ProjectService
│   ├── Security/             # Csrf, Csp
│   ├── DB/                   # PDO обёртка + миграции SQLite
│   └── Exceptions/           # HttpException
├── storage/
│   ├── app.db                # SQLite база (создаётся автоматически)
│   ├── templates/            # Handlebars-шаблоны компонентов
│   └── uploads/              # Пользовательские ассеты (white-list)
└── docs/
    └── architecture.md       # Описание
```

## Request Flow

1. **UI** (`public/index.php`) загружает библиотеку компонентов (`ComponentService`), выдаёт CSRF токен и подключает модуль `builder.js`.
2. **Интерактивность**: drag-and-drop (перетаскивание) добавляет компонент на холст, инспектор управляет JSON-данными через schema-driven формы.
3. **Компиляция**: каждый апдейт вызывает `/api.php?action=compile`, где `CompileService`:
   - компилирует Handlebars (LightnCandy, FLAG_EXTHELPER + partials),
   - запускает HTMLPurifier c allowlist для `data-*`/`aria-*`,
   - возвращает HTML + предупреждения.
4. **Превью**: результат отправляется в sandbox `iframe` (`preview-frame.js`), который перерисовывает секции и уведомляет родителя о выборах.
5. **Persist**: `projects.save` пишет JSON в SQLite (`ProjectService`), `projects.list/load` читают обратно, `export.zip` строит self-contained HTML + assets-map.

## API Contracts

Все ответы имеют вид `{ ok: boolean, data?, error? }`.

| action            | method | body                                    | data                                  |
|-------------------|--------|-----------------------------------------|---------------------------------------|
| `csrf.token`      | GET    | –                                       | `{ token }`
| `components.list` | POST   | `{ category? }`                         | `{ items: [...] }`
| `components.get`  | POST   | `{ id }`                                | `{ item }`
| `compile`         | POST   | `{ component, json, hbs, options? }`    | `{ html, warnings }`
| `projects.save`   | POST   | `{ projectId?, name, pages, assets }`   | `{ projectId }`
| `projects.list`   | POST   | `{}`                                    | `{ items: [...] }`
| `projects.load`   | POST   | `{ projectId }`                         | saved payload
| `export.zip`      | POST   | `{ projectId }`                         | `{ filename, base64 }`

## Security

- **CSRF**: cookie `JUSTSITE_CSRF` + заголовок `X-CSRF-Token` (обязателен для state-changing запросов).
- **CSP**: `Content-Security-Policy` с self-only src, `frame-src 'self'`, запрет `object-src`.
- **Sandbox**: превью в `<iframe sandbox="allow-scripts allow-same-origin">` без доступа к parent DOM.
- **Sanitization**: HTMLPurifier позволяет `data-*`, `aria-*`, `style`, `target="_blank"` (с предупреждением о `rel="noopener"`).

## Persistence

SQLite (`storage/app.db`) с таблицами:

- `projects(id, name, created_at, updated_at, data)` — основная сущность.
- `pages(id, project_id, name, data, created_at, updated_at)` — слои страниц.
- `assets`, `components` зарезервированы для будущих расширений.

`ProjectService` синхронизирует страницы после `projects.save`, а `export.zip` компилирует компоненты заново для чистого HTML.

## Extensibility

- Добавление компонента = новый `.hbs` + описание в `ComponentService`.
- Добавление секции лендинга — правка `index.html` и `sections.json`.
- Для кастомных helpers можно расширить `CompileService::helpers()`.

## Deployment Notes

- Требуется PHP ≥ 8.1, расширения `pdo_sqlite`, `mbstring`, `zip`.
- `composer install` подтянет `zordius/lightncandy` и `ezyang/htmlpurifier`.
- Продакшн: выставить `APP_ENV=production`, прогреть SQLite с правами записи в `storage/`.
