/* JustSite Next-Gen Builder JS
   - Vanilla, no dependencies
   - Drag/drop sections, inline editing
   - 3D tilt and parallax
   - Save/Load/Publish via simple PHP API
*/
(function() {
  const $ = (s, root=document) => root.querySelector(s);
  const $$ = (s, root=document) => Array.from(root.querySelectorAll(s));

  const canvas = $('#canvas');
  const statusEl = $('#status');
  const preloader = $('#preloader');

  // Year in footer
  document.addEventListener('DOMContentLoaded', () => {
    const yearEl = $('#year');
    if (yearEl) yearEl.textContent = new Date().getFullYear();
  });

  // Preloader fade out
  window.addEventListener('load', () => {
    setTimeout(() => preloader.classList.add('hidden'), 650);
  });

  // Theme toggle
  $('#toggleTheme').addEventListener('click', () => {
    const current = canvas.getAttribute('data-theme') || 'dark';
    const next = current === 'dark' ? 'light' : 'dark';
    canvas.setAttribute('data-theme', next);
  });

  // Templates map
  const templates = {
    hero: () => $('#tpl-hero').content.cloneNode(true),
    featureGrid: () => $('#tpl-featureGrid').content.cloneNode(true),
    pricing: () => $('#tpl-pricing').content.cloneNode(true),
    cta: () => $('#tpl-cta').content.cloneNode(true),
    testimonial: () => $('#tpl-testimonial').content.cloneNode(true),
    footer: () => $('#tpl-footer').content.cloneNode(true)
  };

  function addSection(type) {
    const tpl = templates[type];
    if (!tpl) return;
    const frag = tpl();
    const sec = frag.querySelector('.section');
    canvas.appendChild(frag);
    enhanceEffects(sec);
    attachSectionDnD(sec);
    markDirty();
  }

  // Initial content if empty
  function ensureStarter() {
    if (!canvas.children.length) {
      addSection('hero');
      addSection('featureGrid');
      addSection('pricing');
      addSection('cta');
      addSection('footer');
    }
  }

  // Components sidebar buttons
  $$('#components .chip').forEach(btn => {
    btn.addEventListener('click', () => addSection(btn.dataset.template));
  });

  // Drag and drop for sections
  function attachSectionDnD(section) {
    section.setAttribute('draggable','true');
    section.addEventListener('dragstart', e => {
      section.classList.add('dragging');
      e.dataTransfer.setData('text/plain', 'drag');
      dragSrc = section;
    });
    section.addEventListener('dragend', () => section.classList.remove('dragging'));
  }
  let dragSrc = null;
  canvas.addEventListener('dragover', e => {
    e.preventDefault();
    const after = getDragAfterElement(canvas, e.clientY);
    if (after == null) canvas.appendChild(dragSrc);
    else canvas.insertBefore(dragSrc, after);
  });
  function getDragAfterElement(container, y) {
    const draggables = [...container.querySelectorAll('.section:not(.dragging)')];
    return draggables.reduce((closest, child) => {
      const box = child.getBoundingClientRect();
      const offset = y - box.top - box.height / 2;
      if (offset < 0 && offset > closest.offset) return { offset, element: child };
      else return closest;
    }, { offset: Number.NEGATIVE_INFINITY }).element;
  }

  // Inline edits -> dirty flag
  canvas.addEventListener('input', e => {
    if (e.target.matches('[contenteditable="true"]')) markDirty();
  });

  // Inspector interactions
  const bgPicker = $('#bgPicker');
  const accentPicker = $('#accentPicker');
  const fontSizeRange = $('#fontSize');
  const maxWidthRange = $('#maxWidth');
  let selectedSection = null;

  canvas.addEventListener('click', e => {
    const sec = e.target.closest('.section');
    if (sec) {
      selectSection(sec);
    }
  });

  function selectSection(sec) {
    if (selectedSection) selectedSection.classList.remove('selected');
    selectedSection = sec;
    selectedSection.classList.add('selected');
    const bg = getComputedStyle(sec).backgroundColor;
    // bgPicker expects hex; fallback to default if can't parse
    try { bgPicker.value = rgbToHex(bg); } catch { /* noop */ }
  }

  function rgbToHex(rgb) {
    const m = rgb.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
    if (!m) return '#0b0f1a';
    return '#' + [m[1], m[2], m[3]].map(n => ('0' + parseInt(n, 10).toString(16)).slice(-2)).join('');
  }

  bgPicker.addEventListener('input', () => {
    if (!selectedSection) return;
    selectedSection.style.background = bgPicker.value;
    markDirty();
  });
  accentPicker.addEventListener('input', () => {
    document.documentElement.style.setProperty('--accent', accentPicker.value);
    markDirty(true);
  });
  fontSizeRange.addEventListener('input', () => {
    canvas.style.setProperty('--fs-body', fontSizeRange.value + 'px');
    canvas.style.fontSize = `calc(var(--fs-body, 18px))`;
  });
  maxWidthRange.addEventListener('input', () => {
    $$('.section .container').forEach(c => c.style.maxWidth = maxWidthRange.value + 'px');
  });

  // Effects toggles
  const enableParallax = $('#enableParallax');
  const enableTilt = $('#enableTilt');
  const enableReveal = $('#enableReveal');

  enableParallax.addEventListener('change', () => toggleParallax(enableParallax.checked));
  enableTilt.addEventListener('change', () => toggleTilt(enableTilt.checked));
  enableReveal.addEventListener('change', () => toggleReveal(enableReveal.checked));

  function enhanceEffects(root=document) {
    // Tilt shimmer overlays
    $$('.tilt', root).forEach(el => {
      if (!el.querySelector('.shimmer')) {
        const s = document.createElement('div');
        s.className = 'shimmer';
        el.appendChild(s);
      }
    });
  }

  // Tilt effect
  let tiltOn = true;
  function toggleTilt(on) { tiltOn = on; }
  document.addEventListener('pointermove', e => {
    if (!tiltOn) return;
    const el = e.target.closest('.tilt');
    if (!el) return;
    const r = el.getBoundingClientRect();
    const cx = e.clientX - r.left; const cy = e.clientY - r.top;
    const rx = ((cy / r.height) - 0.5) * -10; // rotateX
    const ry = ((cx / r.width) - 0.5) * 10; // rotateY
    el.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
    el.style.setProperty('--mx', cx + 'px');
    el.style.setProperty('--my', cy + 'px');
    // Apply depth layers
    $$('[data-depth]', el).forEach(layer => {
      const d = parseFloat(layer.dataset.depth || '0.1');
      layer.style.transform = `translate3d(${(ry*2)*d}px, ${(rx*2)*d}px, 0)`;
    });
  });
  document.addEventListener('pointerleave', e => {
    const el = e.target.closest && e.target.closest('.tilt');
    if (el) el.style.transform = 'rotateX(0) rotateY(0)';
  }, true);

  // Parallax group on pointer move (subtle)
  let parallaxOn = true;
  function toggleParallax(on) { parallaxOn = on; }
  document.addEventListener('pointermove', (e) => {
    if (!parallaxOn) return;
    $$('.parallax-group').forEach(group => {
      const rect = group.getBoundingClientRect();
      const cx = (e.clientX - rect.left) / rect.width - 0.5;
      const cy = (e.clientY - rect.top) / rect.height - 0.5;
      const base = parseFloat(group.dataset.depthBase || '0.12');
      group.style.transform = `rotateX(${cy * -base * 10}deg) rotateY(${cx * base * 10}deg)`;
      $$('[data-depth]', group).forEach(layer => {
        const d = parseFloat(layer.dataset.depth || base);
        layer.style.transform = `translate3d(${cx * d * -40}px, ${cy * d * -40}px, 0)`;
      });
    });
  });

  // Reveal on scroll
  let revealOn = true;
  function toggleReveal(on) { revealOn = on; if (on) runReveal(); }
  function runReveal() {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) e.target.classList.add('visible');
      });
    }, { threshold: 0.12 });
    $$('.reveal').forEach(el => io.observe(el));
  }

  // Save/Load/Publish
  const projectName = $('#projectName');
  $('#save').addEventListener('click', saveProject);
  $('#load').addEventListener('click', loadProjectList);
  $('#publish').addEventListener('click', publishProject);
  $('#newSection').addEventListener('click', () => openAddMenu());

  function serialize() {
    // Save inner HTML of sections for simplicity
    const sections = $$('.section').map(sec => ({ html: sec.outerHTML }));
    return { v: 1, theme: canvas.getAttribute('data-theme'), accent: getComputedStyle(document.documentElement).getPropertyValue('--accent').trim(), sections };
  }
  function deserialize(data) {
    canvas.innerHTML = '';
    (data.sections || []).forEach(s => {
      const tmp = document.createElement('div');
      tmp.innerHTML = s.html;
      const sec = tmp.firstElementChild;
      canvas.appendChild(sec);
      enhanceEffects(sec);
      attachSectionDnD(sec);
    });
    if (data.theme) canvas.setAttribute('data-theme', data.theme);
    if (data.accent) document.documentElement.style.setProperty('--accent', data.accent);
  }

  function saveProject() {
    const id = (projectName.value || 'my-website').toLowerCase().replace(/[^a-z0-9\-]+/g,'-');
    const payload = { id, data: serialize() };
    setStatus('Saving…');
    fetch('/api/save.php', { method:'POST', headers: { 'Content-Type':'application/json' }, body: JSON.stringify(payload) })
      .then(r => r.json())
      .then(r => setStatus(r.ok ? 'Saved ✔' : 'Save failed'))
      .catch(() => setStatus('Save failed'));
    localStorage.setItem('justsite:lastId', id);
    localStorage.setItem('justsite:draft', JSON.stringify(payload.data));
  }

  function loadProjectList() {
    fetch('/api/load.php')
      .then(r => r.json())
      .then(list => {
        const id = prompt('Enter project to load (available):\n' + list.map(x => '• ' + x).join('\n'));
        if (!id) return;
        loadProject(id);
      })
      .catch(() => alert('No saved projects found.'));
  }
  function loadProject(id) {
    setStatus('Loading…');
    fetch('/api/load.php?id='+encodeURIComponent(id))
      .then(r => r.json())
      .then(d => { deserialize(d.data); setStatus('Loaded ✔'); })
      .catch(() => setStatus('Load failed'));
  }

  function publishProject() {
    const id = (projectName.value || 'my-website').toLowerCase().replace(/[^a-z0-9\-]+/g,'-');
    const payload = { id, data: serialize() };
    setStatus('Publishing…');
    fetch('/api/publish.php', { method:'POST', headers: { 'Content-Type':'application/json' }, body: JSON.stringify(payload) })
      .then(r => r.json())
      .then(r => {
        if (r.ok) {
          setStatus('Published ✔');
          alert('Published to '+ r.url + '\nOpen in a new tab.');
        } else setStatus('Publish failed');
      })
      .catch(() => setStatus('Publish failed'));
  }

  function openAddMenu() {
    const t = Object.keys(templates).map(k => k).join(', ');
    const sel = prompt('Add section type: ' + t, 'hero');
    if (sel && templates[sel]) addSection(sel);
  }

  function setStatus(msg) { statusEl.textContent = msg; clearTimeout(setStatus._t); setStatus._t = setTimeout(() => statusEl.textContent = 'Ready', 2200); }

  let dirty = false; let dirtyTimer;
  function markDirty(silent=false) { dirty = true; clearTimeout(dirtyTimer); dirtyTimer = setTimeout(() => { if (!silent) setStatus('Unsaved changes'); }, 500); }

  // Autosave draft to localStorage
  setInterval(() => { if (dirty) { localStorage.setItem('justsite:draft', JSON.stringify(serialize())); dirty = false; } }, 3000);

  // Restore last draft
  try {
    const draft = localStorage.getItem('justsite:draft');
    if (draft) { deserialize(JSON.parse(draft)); }
  } catch {}

  // Setup base
  ensureStarter();
  $$('section.section').forEach(attachSectionDnD);
  enhanceEffects();
  runReveal();

})();
