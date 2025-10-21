<?php
declare(strict_types=1);

use JustSite\Security\Csrf;
use JustSite\Security\Csp;
use JustSite\Services\ComponentService;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'JustSite\\';
        if (str_starts_with($class, $prefix)) {
            $path = __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($path)) {
                require $path;
            }
        }
    });
}

Csrf::ensureSession();
Csrf::setCookie();
Csp::applyDefault([
    'script-src' => "'self'",
    'style-src' => "'self' 'unsafe-inline'",
    'connect-src' => "'self'",
    'frame-src' => "'self'",
]);

$componentService = new ComponentService();
$components = $componentService->list();
$config = [
    'csrfToken' => Csrf::token(),
    'embed' => isset($_GET['embed']) && $_GET['embed'] === '1',
];
?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>JustSite Builder · Make it simple.</title>
  <meta name="description" content="JustSite — визуальный конструктор с drag-and-drop (перетаскивание), JSON + HBS генератором и iframe (превью)." />
  <meta name="color-scheme" content="dark light" />
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><g fill='none' stroke='%2335ffd8' stroke-width='6'><rect x='16' y='16' width='68' height='68' rx='18'/><path d='M40 30h20l-8 40h-20z'/></g></svg>">
  <link rel="preload" href="/assets/css/builder.css" as="style" />
  <link rel="stylesheet" href="/assets/css/builder.css" />
  <script id="justsite-components" type="application/json"><?= json_encode($components, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
  <script id="justsite-config" type="application/json"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
</head>
<body class="js-builder" data-embed="<?= $config['embed'] ? '1' : '0'; ?>">
  <div id="preloader" class="builder-preloader" aria-live="polite" role="status">
    <div class="loader-card">
      <span class="glow"></span>
      <span class="brand">JustSite</span>
      <span class="tag">Make it simple.</span>
      <div class="bar" aria-hidden="true"><span></span></div>
    </div>
  </div>

  <header class="builder-header glass" data-role="toolbar">
    <div class="brand">
      <div class="glyph" aria-hidden="true"></div>
      <div class="stack">
        <span class="title">JustSite Builder</span>
        <span class="subtitle">JSON + HBS (шаблоны) → HTML</span>
      </div>
    </div>
    <div class="actions">
      <button type="button" class="btn ghost" data-action="new">Новый</button>
      <button type="button" class="btn" data-action="save">Сохранить</button>
      <button type="button" class="btn" data-action="load">Загрузить</button>
      <button type="button" class="btn" data-action="export">Экспорт ZIP</button>
      <button type="button" class="btn icon" data-action="theme" aria-label="Сменить тему">🌓</button>
    </div>
  </header>

  <main class="builder-layout" aria-label="Конструктор JustSite">
    <aside class="sidebar library glass" aria-label="Библиотека компонентов">
      <div class="sidebar-head">
        <h2>Библиотека</h2>
        <p>Перетащи компонент или кликни, чтобы вставить на канвас.</p>
        <label class="search">
          <input type="search" id="librarySearch" placeholder="Поиск" aria-label="Поиск компонентов" />
          <span>⌘K</span>
        </label>
      </div>
      <div class="library-groups" id="libraryList" role="list"></div>
    </aside>

    <section class="canvas-panel">
      <div class="canvas-toolbar glass">
        <div class="project-meta">
          <label class="field">
            <span>ID проекта</span>
            <input type="text" id="projectId" value="demo-project" spellcheck="false" autocomplete="off" />
          </label>
          <label class="field">
            <span>Страница</span>
            <select id="pageSelect"></select>
          </label>
        </div>
        <div class="canvas-actions">
          <button type="button" class="btn ghost" data-action="undo" aria-label="Отменить">↺</button>
          <button type="button" class="btn ghost" data-action="redo" aria-label="Повторить">↻</button>
          <button type="button" class="btn ghost" data-action="clear" aria-label="Очистить канвас">Очистить</button>
        </div>
      </div>
      <div class="canvas-wrapper">
        <div class="canvas-outline" id="canvasOutline" aria-label="Слои страницы" role="tree"></div>
        <iframe id="previewFrame" title="Превью страницы" sandbox="allow-scripts allow-same-origin" src="/preview/page.html" loading="lazy"></iframe>
      </div>
    </section>

    <aside class="sidebar inspector glass" aria-label="Инспектор" id="inspector">
      <div class="inspector-head">
        <h2>Инспектор</h2>
        <p id="inspectorHint">Выберите слой на канвасе для редактирования.</p>
      </div>
      <div class="inspector-body" id="inspectorBody"></div>
      <div class="inspector-json" aria-live="polite">
        <h3>JSON</h3>
        <textarea id="jsonEditor" spellcheck="false" aria-label="JSON компонента"></textarea>
        <button type="button" class="btn apply" data-action="apply-json">Применить JSON</button>
      </div>
    </aside>
  </main>

  <footer class="builder-footer glass" role="contentinfo">
    <div class="status" id="status">Готово</div>
    <div class="foot-note">drag-and-drop (перетаскивание) · component generator (генератор компонентов) · JSON + HBS (шаблоны) · iframe (превью)</div>
  </footer>

  <script type="module" src="/assets/js/builder.js"></script>
</body>
</html>
