<?php
// Simple PHP Bootstrap for JustSite Next-Gen Builder
// No framework, just PHP/JS/CSS
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>JustSite – Make it simple</title>
  <meta name="description" content="JustSite — конструктор сайтов нового поколения: просто, быстро, с 3D эффектами, параллаксом и анимациями. Make it simple." />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/style.css" />
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='48' fill='%23000'/><text x='50' y='60' font-size='46' text-anchor='middle' fill='%23fff' font-family='Arial, sans-serif'>J</text></svg>">
</head>
<body>
  <!-- Preloader -->
  <div id="preloader" class="preloader">
    <div class="preloader-inner">
      <div class="logo3d">
        <span class="layer" data-depth="0.15">J</span>
        <span class="layer" data-depth="0.30">S</span>
      </div>
      <div class="bar"><span></span></div>
      <p>Loading builder…</p>
    </div>
  </div>

  <!-- App Shell -->
  <header class="app-header glass">
    <div class="brand">
      <div class="cube" aria-hidden="true"></div>
      <span class="logo-text">JustSite</span>
      <span class="tagline">Make it simple</span>
    </div>
    <div class="header-actions">
      <input id="projectName" class="input clean" value="my-website" />
      <button id="newSection" class="btn primary">+ Section</button>
      <button id="publish" class="btn success">Publish</button>
      <button id="save" class="btn">Save</button>
      <button id="load" class="btn">Load</button>
      <button id="toggleTheme" class="btn icon" title="Toggle theme">🌓</button>
    </div>
  </header>

  <main class="app-main">
    <!-- Left: Components -->
    <aside class="sidebar left glass" id="components">
      <h3>Blocks</h3>
      <div class="component-list">
        <button class="chip" data-template="hero">Hero 3D</button>
        <button class="chip" data-template="featureGrid">Features</button>
        <button class="chip" data-template="pricing">Pricing</button>
        <button class="chip" data-template="cta">CTA</button>
        <button class="chip" data-template="testimonial">Testimonial</button>
        <button class="chip" data-template="footer">Footer</button>
      </div>
      <h3>Effects</h3>
      <div class="toggles">
        <label class="toggle"><input type="checkbox" id="enableParallax" checked> Parallax</label>
        <label class="toggle"><input type="checkbox" id="enableTilt" checked> 3D Tilt</label>
        <label class="toggle"><input type="checkbox" id="enableReveal" checked> Reveal on Scroll</label>
      </div>
    </aside>

    <!-- Center: Canvas -->
    <section id="canvas" class="canvas" data-theme="dark">
      <!-- Starter hero inserted by JS on first run -->
    </section>

    <!-- Right: Inspector -->
    <aside class="sidebar right glass" id="inspector">
      <h3>Inspector</h3>
      <div id="inspectorContent" class="inspector-content">
        <p>Select an element to edit its content and styles.</p>
        <div class="group">
          <label>Section background</label>
          <input id="bgPicker" type="color" value="#0b0f1a" />
        </div>
        <div class="group">
          <label>Accent</label>
          <input id="accentPicker" type="color" value="#33ffd2" />
        </div>
        <div class="group">
          <label>Font size</label>
          <input id="fontSize" type="range" min="12" max="64" value="18" />
        </div>
        <div class="group">
          <label>Max width</label>
          <input id="maxWidth" type="range" min="480" max="1200" value="960" />
        </div>
      </div>
    </aside>
  </main>

  <footer class="app-footer glass">
    <div class="status" id="status">Ready</div>
    <div class="credit">JustSite — конструктор сайтов нового поколения. Make it simple.</div>
  </footer>

  <template id="tpl-hero">
    <section class="section hero" draggable="true">
      <div class="hero-inner parallax-group" data-depth-base="0.12">
        <div class="stars" aria-hidden="true"></div>
        <div class="grid" aria-hidden="true"></div>
        <div class="hero-text reveal">
          <h1 contenteditable="true">Build lightning-fast sites with 3D flair</h1>
          <p contenteditable="true">JustSite — просто, быстро и мощно. Редактируй текст прямо на странице, добавляй блоки, включай 3D и параллакс — и публикуй одним кликом.</p>
          <div class="actions">
            <a class="btn primary tilt" href="#" contenteditable="false">Get Started</a>
            <a class="btn" href="#" contenteditable="false">Live Demo</a>
          </div>
        </div>
        <div class="hero-3d">
          <div class="card tilt" style="--hue:180">
            <div class="card-layer d1" data-depth="0.10"></div>
            <div class="card-layer d2" data-depth="0.25"></div>
            <div class="card-layer d3" data-depth="0.40"></div>
            <div class="card-face">
              <span>JS</span>
            </div>
          </div>
          <div class="orb tilt" data-depth="0.3"></div>
        </div>
      </div>
    </section>
  </template>

  <template id="tpl-featureGrid">
    <section class="section features grid-3" draggable="true">
      <div class="container">
        <div class="feature reveal tilt">
          <h3 contenteditable="true">Drag & Drop</h3>
          <p contenteditable="true">Простое управление блоками: перетаскивай, редактируй, меняй порядок.</p>
        </div>
        <div class="feature reveal tilt">
          <h3 contenteditable="true">3D & Parallax</h3>
          <p contenteditable="true">Современные эффекты без перегруза: глубина, объем, скорость.</p>
        </div>
        <div class="feature reveal tilt">
          <h3 contenteditable="true">Blazing Fast</h3>
          <p contenteditable="true">Оптимизированные стили и скрипты обеспечивают высокую производительность.</p>
        </div>
      </div>
    </section>
  </template>

  <template id="tpl-pricing">
    <section class="section pricing" draggable="true">
      <div class="container">
        <div class="price-card tilt reveal">
          <h3 contenteditable="true">Starter</h3>
          <p contenteditable="true">Для MVP и быстрых лендингов</p>
          <div class="price" contenteditable="true">$0</div>
          <a class="btn primary" href="#">Use free</a>
        </div>
        <div class="price-card tilt reveal popular">
          <h3 contenteditable="true">Pro</h3>
          <p contenteditable="true">Для роста и продаж</p>
          <div class="price" contenteditable="true">$19</div>
          <a class="btn success" href="#">Upgrade</a>
        </div>
        <div class="price-card tilt reveal">
          <h3 contenteditable="true">Business</h3>
          <p contenteditable="true">Для команд и агентств</p>
          <div class="price" contenteditable="true">$49</div>
          <a class="btn" href="#">Contact</a>
        </div>
      </div>
    </section>
  </template>

  <template id="tpl-cta">
    <section class="section cta" draggable="true">
      <div class="container reveal">
        <h2 contenteditable="true">Готовы сделать просто?</h2>
        <p contenteditable="true">JustSite помогает запускать сайты быстро и красиво. Без кода. Make it simple.</p>
        <a class="btn primary tilt" href="#">Начать</a>
      </div>
    </section>
  </template>

  <template id="tpl-testimonial">
    <section class="section testimonial" draggable="true">
      <div class="container reveal">
        <blockquote contenteditable="true">“Мы запустили лендинг за вечер и получили первые заявки на следующий день.”</blockquote>
        <div class="author" contenteditable="true">— Анна, предприниматель</div>
      </div>
    </section>
  </template>

  <template id="tpl-footer">
    <section class="section footer" draggable="true">
      <div class="container">
        <div class="cols">
          <div>
            <div class="logo-text">JustSite</div>
            <div class="small">Make it simple</div>
          </div>
          <nav class="links">
            <a href="#">Features</a>
            <a href="#">Pricing</a>
            <a href="#">Docs</a>
            <a href="#">Support</a>
          </nav>
        </div>
        <div class="small muted">© <span id="year"></span> JustSite. All rights reserved.</div>
      </div>
    </section>
  </template>

  <script src="/assets/js/app.js"></script>
</body>
</html>
