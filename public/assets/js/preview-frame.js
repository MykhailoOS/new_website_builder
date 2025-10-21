const root = document.getElementById('root');
const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)');

window.parent.postMessage({ type: 'ready' }, '*');

window.addEventListener('message', (event) => {
  const data = event.data;
  if (!data || data.type !== 'render') return;
  renderSections(data);
});

prefersReduced.addEventListener('change', () => {
  document.body.dataset.reduced = prefersReduced.matches ? '1' : '0';
});

document.body.dataset.reduced = prefersReduced.matches ? '1' : '0';

function renderSections(payload) {
  const { sections = [], theme = 'dark' } = payload;
  document.body.dataset.theme = theme;
  root.innerHTML = '';
  sections.forEach((section) => {
    const wrapper = document.createElement('section');
    wrapper.className = 'section';
    wrapper.dataset.id = section.id;
    wrapper.innerHTML = section.html;

    const focusable = document.createElement('button');
    focusable.className = 'preview-focusable';
    focusable.type = 'button';
    focusable.setAttribute('aria-label', `Выбрать компонент ${section.component || ''}`);
    focusable.addEventListener('click', () => {
      window.parent.postMessage({ type: 'select', id: section.id }, '*');
    });

    wrapper.appendChild(focusable);
    root.appendChild(wrapper);
  });
}
