/* JustSite Builder runtime */
const componentsRaw = document.getElementById('justsite-components');
const configRaw = document.getElementById('justsite-config');
const components = JSON.parse(componentsRaw?.textContent || '[]');
const config = JSON.parse(configRaw?.textContent || '{}');

const state = {
  projectId: 'demo-project',
  theme: 'dark',
  page: {
    id: 'page-home',
    name: 'Главная',
    components: []
  },
  history: [],
  future: [],
  embed: Boolean(config.embed),
};

const refs = {
  preloader: document.getElementById('preloader'),
  libraryList: document.getElementById('libraryList'),
  canvasOutline: document.getElementById('canvasOutline'),
  previewFrame: document.getElementById('previewFrame'),
  inspectorBody: document.getElementById('inspectorBody'),
  inspectorHint: document.getElementById('inspectorHint'),
  jsonEditor: document.getElementById('jsonEditor'),
  status: document.getElementById('status'),
  projectId: document.getElementById('projectId'),
  pageSelect: document.getElementById('pageSelect'),
};

const componentIndex = new Map();
components.forEach((cmp) => componentIndex.set(cmp.id, cmp));

const deepClone = (input) => {
  if (typeof structuredClone === 'function') {
    return structuredClone(input);
  }
  return JSON.parse(JSON.stringify(input));
};

const uid = (prefix = 'cmp') => {
  if (typeof crypto !== 'undefined' && crypto.randomUUID) {
    return `${prefix}-${crypto.randomUUID().replace(/[^a-z0-9]/gi, '').slice(0, 12)}`;
  }
  return `${prefix}-${Math.random().toString(36).slice(2, 12)}`;
};

function ready() {
  setupPreloader();
  populateLibrary();
  setupPageSelect();
  attachActions();
  document.body.dataset.theme = state.theme;
  ensureDefaultPage();
  pushHistory();
  renderOutline();
  renderPreview();
}

document.addEventListener('DOMContentLoaded', ready);

function setupPreloader() {
  window.setTimeout(() => {
    refs.preloader?.classList.add('hidden');
  }, 650);
}

function populateLibrary() {
  const groups = new Map();
  components.forEach((cmp) => {
    if (!groups.has(cmp.category)) groups.set(cmp.category, []);
    groups.get(cmp.category).push(cmp);
  });
  refs.libraryList.innerHTML = '';
  groups.forEach((items, category) => {
    const group = document.createElement('div');
    group.className = 'library-group';
    const title = document.createElement('h3');
    title.textContent = category.toUpperCase();
    group.appendChild(title);

    const list = document.createElement('div');
    list.className = 'library-items';
    items.forEach((item) => {
      const card = document.createElement('button');
      card.type = 'button';
      card.className = 'library-item';
      card.setAttribute('draggable', 'true');
      card.dataset.component = item.id;
      card.innerHTML = `<strong>${item.name}</strong><span>${item.description}</span>`;
      card.addEventListener('click', () => addComponent(item.id));
      card.addEventListener('dragstart', (ev) => handleLibraryDrag(ev, item.id));
      list.appendChild(card);
    });
    group.appendChild(list);
    refs.libraryList.appendChild(group);
  });

  const search = document.getElementById('librarySearch');
  search?.addEventListener('input', () => filterLibrary(search.value));
  document.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      search?.focus();
    }
  });
}

function filterLibrary(value) {
  const term = value.trim().toLowerCase();
  const items = refs.libraryList.querySelectorAll('.library-item');
  items.forEach((item) => {
    const text = item.textContent?.toLowerCase() || '';
    item.style.display = term && !text.includes(term) ? 'none' : '';
  });
}

function handleLibraryDrag(event, componentId) {
  event.dataTransfer?.setData('application/x-component', componentId);
  event.dataTransfer?.setData('text/plain', componentId);
  event.dataTransfer?.effectAllowed = 'copy';
}

function setupPageSelect() {
  if (!refs.pageSelect) return;
  refs.pageSelect.innerHTML = '';
  const option = document.createElement('option');
  option.value = state.page.id;
  option.textContent = state.page.name;
  refs.pageSelect.append(option);
}

function ensureDefaultPage() {
  state.page = rehydratePage(state.page);
  if (state.page.components.length === 0) {
    ['card', 'button', 'modal'].forEach((id) => {
      if (componentIndex.has(id)) {
        addComponent(id, { silent: true });
      }
    });
    setStatus('Добавлены стартовые компоненты');
  }
}

function addComponent(componentId, options = {}) {
  const definition = componentIndex.get(componentId);
  if (!definition) {
    setStatus('Компонент не найден');
    return;
  }
  const instance = {
    id: uid('cmp'),
    component: componentId,
    name: definition.name,
    data: deepClone(definition.json ?? {}),
    hbs: definition.hbs,
    schema: definition.schema,
    html: '',
    wrapperClass: `${componentId}-section glass-block`,
  };
  state.page.components.push(instance);
  compileInstance(instance).then(() => {
    renderOutline();
    renderPreview();
    if (!options.silent) {
      pushHistory();
      focusOutline(instance.id);
    }
  }).catch((error) => {
    console.error(error);
    setStatus('Ошибка компиляции');
  });
}

function compileInstance(instance) {
  return callApi('compile', {
    component: instance.component,
    json: instance.data,
    hbs: instance.hbs,
    options: { sanitize: true }
  }).then((res) => {
    instance.html = res.html;
    instance.warnings = res.warnings;
  });
}

function callApi(action, payload = {}, method = 'POST') {
  const headers = { 'Content-Type': 'application/json' };
  if (config.csrfToken) {
    headers['X-CSRF-Token'] = config.csrfToken;
  }
  return fetch(`/api.php?action=${encodeURIComponent(action)}`, {
    method,
    headers,
    body: method === 'POST' ? JSON.stringify(payload) : undefined,
    credentials: 'same-origin',
  })
    .then((response) => response.json())
    .then((json) => {
      if (!json.ok) {
        const message = json.error?.message || 'API error';
        throw new Error(message);
      }
      return json.data;
    });
}

function renderOutline() {
  refs.canvasOutline.innerHTML = '';
  state.page.components.forEach((instance, index) => {
    const item = document.createElement('button');
    item.type = 'button';
    item.className = 'outline-item';
    item.dataset.id = instance.id;
    item.setAttribute('role', 'treeitem');
    item.setAttribute('draggable', 'true');
    item.innerHTML = `<strong>${instance.name}</strong><span class="meta">${instance.component} · #${index + 1}</span>`;
    item.addEventListener('click', () => focusOutline(instance.id));
    item.addEventListener('dragstart', (ev) => handleOutlineDrag(ev, instance.id));
    item.addEventListener('dragover', (ev) => ev.preventDefault());
    item.addEventListener('drop', (ev) => handleOutlineDrop(ev, instance.id));
    refs.canvasOutline.appendChild(item);
  });
  refs.canvasOutline.addEventListener('dragover', handleOutlineContainerDrag);
  refs.canvasOutline.addEventListener('drop', handleOutlineContainerDrop);
}

let draggedInstanceId = null;
function handleOutlineDrag(event, instanceId) {
  draggedInstanceId = instanceId;
  event.dataTransfer?.setData('application/x-instance', instanceId);
  event.dataTransfer?.setData('text/plain', instanceId);
  event.dataTransfer?.effectAllowed = 'move';
}

function handleOutlineDrop(event, targetId) {
  event.preventDefault();
  const sourceId = draggedInstanceId || event.dataTransfer?.getData('application/x-instance');
  if (!sourceId || sourceId === targetId) return;
  reorderInstances(sourceId, targetId);
}

function handleOutlineContainerDrag(event) {
  event.preventDefault();
  event.dataTransfer!.dropEffect = 'copy';
}

function handleOutlineContainerDrop(event) {
  event.preventDefault();
  const componentId = event.dataTransfer?.getData('application/x-component');
  const instanceId = event.dataTransfer?.getData('application/x-instance');
  if (componentId) {
    addComponent(componentId);
  } else if (instanceId) {
    reorderInstances(instanceId, null);
  }
}

function reorderInstances(sourceId, targetId) {
  const list = state.page.components;
  const fromIndex = list.findIndex((item) => item.id === sourceId);
  if (fromIndex === -1) return;
  const [item] = list.splice(fromIndex, 1);
  if (!targetId) {
    list.push(item);
  } else {
    const toIndex = list.findIndex((cmp) => cmp.id === targetId);
    list.splice(toIndex, 0, item);
  }
  pushHistory();
  renderOutline();
  renderPreview();
  focusOutline(item.id);
}

function focusOutline(instanceId) {
  const buttons = refs.canvasOutline.querySelectorAll('.outline-item');
  buttons.forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.id === instanceId);
  });
  const instance = state.page.components.find((cmp) => cmp.id === instanceId);
  if (instance) {
    loadInspector(instance);
  }
}

function loadInspector(instance) {
  refs.inspectorHint.textContent = `${instance.name}`;
  refs.inspectorBody.innerHTML = '';
  if (Array.isArray(instance.schema)) {
    instance.schema.forEach((field) => {
      const group = renderField(instance, field);
      refs.inspectorBody.appendChild(group);
    });
  }
  refs.jsonEditor.value = JSON.stringify(instance.data, null, 2);
  if (instance.warnings?.length) {
    const warning = document.createElement('div');
    warning.className = 'inspector-warning';
    warning.textContent = instance.warnings.join(' · ');
    refs.inspectorBody.appendChild(warning);
  }
  refs.currentInstanceId = instance.id;
}

function renderField(instance, field) {
  const wrapper = document.createElement('div');
  wrapper.className = 'form-group';
  const label = document.createElement('label');
  label.textContent = field.label || field.name;
  wrapper.appendChild(label);

  const path = field.name;
  const value = getByPath(instance.data, path);

  if (field.type === 'textarea') {
    const textarea = document.createElement('textarea');
    textarea.value = value ?? '';
    textarea.addEventListener('input', () => updateField(instance, path, textarea.value));
    wrapper.appendChild(textarea);
    return wrapper;
  }

  if (field.type === 'checkbox') {
    const input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = Boolean(value);
    input.addEventListener('change', () => updateField(instance, path, input.checked));
    wrapper.appendChild(input);
    return wrapper;
  }

  if (field.type === 'select') {
    const select = document.createElement('select');
    (field.options || []).forEach((option) => {
      const opt = document.createElement('option');
      opt.value = option;
      opt.textContent = option;
      if (value === option) opt.selected = true;
      select.appendChild(opt);
    });
    select.addEventListener('change', () => updateField(instance, path, select.value));
    wrapper.appendChild(select);
    return wrapper;
  }

  if (field.type === 'list') {
    const listWrapper = document.createElement('div');
    listWrapper.className = 'list-editor';
    const list = Array.isArray(value) ? value : [];
    list.forEach((itemValue, index) => {
      const item = document.createElement('div');
      item.className = 'list-item';
      (field.fields || []).forEach((subField) => {
        const sg = document.createElement('div');
        sg.className = 'form-group';
        const sl = document.createElement('label');
        sl.textContent = subField.label;
        sg.appendChild(sl);
        const sv = getByPath(itemValue, subField.name);
        const input = document.createElement(subField.type === 'textarea' ? 'textarea' : 'input');
        if (subField.type === 'textarea') {
          input.value = sv ?? '';
        } else {
          input.type = subField.type === 'url' ? 'url' : 'text';
          input.value = sv ?? '';
        }
        input.addEventListener('input', () => {
          const clone = deepClone(instance.data);
          if (!Array.isArray(clone[path])) clone[path] = [];
          setByPath(clone[path][index], subField.name, input.value);
          instance.data = clone;
          scheduleRecompile(instance);
        });
        sg.appendChild(input);
        item.appendChild(sg);
      });
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn list-remove';
      remove.textContent = 'Удалить';
      remove.addEventListener('click', () => {
        const clone = deepClone(instance.data);
        clone[path].splice(index, 1);
        instance.data = clone;
        loadInspector(instance);
        scheduleRecompile(instance);
      });
      item.appendChild(remove);
      listWrapper.appendChild(item);
    });
    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'btn ghost list-add';
    add.textContent = 'Добавить';
    add.addEventListener('click', () => {
      const clone = deepClone(instance.data);
      if (!Array.isArray(clone[path])) clone[path] = [];
      const newItem = {};
      (field.fields || []).forEach((subField) => setByPath(newItem, subField.name, ''));
      clone[path].push(newItem);
      instance.data = clone;
      loadInspector(instance);
      scheduleRecompile(instance);
    });
    listWrapper.appendChild(add);
    wrapper.appendChild(listWrapper);
    return wrapper;
  }

  const input = document.createElement('input');
  input.type = field.type === 'url' ? 'url' : 'text';
  input.value = value ?? '';
  if (field.placeholder) input.placeholder = field.placeholder;
  input.addEventListener('input', () => updateField(instance, path, input.value));
  wrapper.appendChild(input);
  return wrapper;
}

let recompileTimer;
function scheduleRecompile(instance) {
  clearTimeout(recompileTimer);
  recompileTimer = window.setTimeout(() => {
    compileInstance(instance).then(() => {
      renderPreview();
      refs.jsonEditor.value = JSON.stringify(instance.data, null, 2);
      pushHistory();
    }).catch((error) => {
      console.error(error);
      setStatus('Ошибка компиляции');
    });
  }, 200);
}

function updateField(instance, path, value) {
  const clone = deepClone(instance.data);
  setByPath(clone, path, value);
  instance.data = clone;
  scheduleRecompile(instance);
}

function getByPath(object, path) {
  if (!path) return object;
  const parts = path.split('.');
  return parts.reduce((acc, key) => (acc && typeof acc === 'object' ? acc[key] : undefined), object);
}

function setByPath(object, path, value) {
  const parts = path.split('.');
  let current = object;
  parts.forEach((key, index) => {
    if (index === parts.length - 1) {
      current[key] = value;
    } else {
      if (typeof current[key] !== 'object' || current[key] === null) {
        current[key] = {};
      }
      current = current[key];
    }
  });
  return object;
}

function rehydratePage(page) {
  if (!page) return { id: 'page-home', name: 'Главная', components: [] };
  page.components = (page.components || []).map((instance) => {
    const definition = componentIndex.get(instance.component);
    const hydrated = {
      id: instance.id || uid('cmp'),
      component: instance.component,
      name: instance.name || definition?.name || instance.component,
      data: deepClone(instance.data || definition?.json || {}),
      hbs: instance.hbs || definition?.hbs || '',
      schema: instance.schema || definition?.schema || [],
      html: instance.html || '',
      wrapperClass: instance.wrapperClass || `${instance.component}-section glass-block`,
    };
    return hydrated;
  });
  return page;
}

function renderPreview() {
  const sections = state.page.components.map((instance) => ({
    id: instance.id,
    component: instance.component,
    html: instance.html,
  }));
  const payload = {
    type: 'render',
    sections,
    theme: state.theme,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
  };
  refs.previewFrame?.contentWindow?.postMessage(payload, '*');
}

window.addEventListener('message', (event) => {
  if (event.data?.type === 'ready') {
    renderPreview();
  }
  if (event.data?.type === 'select') {
    focusOutline(event.data.id);
  }
});

function pushHistory() {
  const snapshot = JSON.stringify({
    projectId: state.projectId,
    theme: state.theme,
    page: state.page,
  });
  state.history.push(snapshot);
  if (state.history.length > 20) state.history.shift();
  state.future = [];
}

function restoreFromSnapshot(snapshot) {
  const data = JSON.parse(snapshot);
  state.projectId = data.projectId;
  state.theme = data.theme;
  state.page = rehydratePage(data.page);
  refs.projectId.value = state.projectId;
  document.body.dataset.theme = state.theme;
  renderOutline();
  Promise.all(state.page.components.map((instance) => compileInstance(instance))).then(() => {
    renderPreview();
  });
}

function undo() {
  if (state.history.length <= 1) return;
  const current = state.history.pop();
  state.future.push(current);
  const previous = state.history[state.history.length - 1];
  restoreFromSnapshot(previous);
}

function redo() {
  if (!state.future.length) return;
  const next = state.future.pop();
  state.history.push(next);
  restoreFromSnapshot(next);
}

function attachActions() {
  document.querySelectorAll('[data-action="undo"]').forEach((btn) => btn.addEventListener('click', undo));
  document.querySelectorAll('[data-action="redo"]').forEach((btn) => btn.addEventListener('click', redo));
  document.querySelectorAll('[data-action="clear"]').forEach((btn) => btn.addEventListener('click', clearCanvas));
  document.querySelectorAll('[data-action="save"]').forEach((btn) => btn.addEventListener('click', saveProject));
  document.querySelectorAll('[data-action="load"]').forEach((btn) => btn.addEventListener('click', loadProject));
  document.querySelectorAll('[data-action="export"]').forEach((btn) => btn.addEventListener('click', exportProject));
  document.querySelectorAll('[data-action="new"]').forEach((btn) => btn.addEventListener('click', newProject));
  document.querySelectorAll('[data-action="theme"]').forEach((btn) => btn.addEventListener('click', toggleTheme));
  document.querySelector('[data-action="apply-json"]').addEventListener('click', applyJsonEditor);
  refs.projectId?.addEventListener('change', () => {
    state.projectId = refs.projectId.value.trim() || 'project';
    pushHistory();
  });
}

function clearCanvas() {
  if (!confirm('Очистить текущую страницу?')) return;
  state.page.components = [];
  refs.inspectorBody.innerHTML = '';
  refs.jsonEditor.value = '';
  pushHistory();
  renderOutline();
  renderPreview();
}

function newProject() {
  if (!confirm('Начать новый проект? Текущее состояние будет потеряно.')) return;
  state.projectId = uid('project');
  refs.projectId.value = state.projectId;
  state.page = { id: 'page-home', name: 'Главная', components: [] };
  ensureDefaultPage();
  pushHistory();
  renderOutline();
  renderPreview();
}

function saveProject() {
  const payload = serializeProject();
  callApi('projects.save', payload)
    .then((res) => {
      setStatus('Проект сохранён');
      state.projectId = res.projectId;
      refs.projectId.value = res.projectId;
    })
    .catch((err) => setStatus(err.message));
}

function loadProject() {
  callApi('projects.list', {})
    .then((res) => {
      const items = res.items || [];
      if (!items.length) {
        alert('Нет сохранённых проектов');
        return;
      }
      const list = items.map((item) => `${item.id} — ${item.name}`).join('\n');
      const chosen = prompt('Введите ID проекта:\n' + list, items[0].id);
      if (!chosen) return;
      return callApi('projects.load', { projectId: chosen });
    })
    .then((data) => {
      if (!data) return;
      state.projectId = data.projectId || data.name || 'project';
      refs.projectId.value = state.projectId;
      state.page = rehydratePage(data.pages?.[0] || { id: 'page-home', name: 'Главная', components: [] });
      pushHistory();
      renderOutline();
      Promise.all(state.page.components.map((instance) => compileInstance(instance))).then(() => {
        renderPreview();
      });
      setStatus('Проект загружен');
    })
    .catch((err) => setStatus(err.message));
}

function exportProject() {
  const payload = serializeProject();
  callApi('projects.save', payload)
    .then(() => callApi('export.zip', { projectId: payload.projectId }))
    .then((res) => {
      const link = document.createElement('a');
      link.href = `data:application/zip;base64,${res.base64}`;
      link.download = res.filename || `${payload.projectId}.zip`;
      document.body.appendChild(link);
      link.click();
      link.remove();
      setStatus('Экспорт готов');
    })
    .catch((err) => setStatus(err.message));
}

function serializeProject() {
  const projectId = state.projectId.trim() || 'project';
  const page = {
    id: state.page.id,
    name: state.page.name,
    components: state.page.components.map((instance) => ({
      id: instance.id,
      component: instance.component,
      data: instance.data,
      hbs: instance.hbs,
      wrapperClass: instance.wrapperClass,
    })),
  };
  return {
    projectId,
    name: projectId,
    pages: [page],
    assets: {},
  };
}

function toggleTheme() {
  state.theme = state.theme === 'dark' ? 'light' : 'dark';
  document.body.dataset.theme = state.theme;
  renderPreview();
  pushHistory();
}

function applyJsonEditor() {
  const id = refs.currentInstanceId;
  if (!id) return;
  let parsed;
  try {
    parsed = JSON.parse(refs.jsonEditor.value);
  } catch (error) {
    alert('Неверный JSON: ' + error.message);
    return;
  }
  const instance = state.page.components.find((cmp) => cmp.id === id);
  if (!instance) return;
  instance.data = parsed;
  compileInstance(instance).then(() => {
    loadInspector(instance);
    renderPreview();
    pushHistory();
  });
}

function setStatus(message) {
  refs.status.textContent = message;
  window.clearTimeout(setStatus.timer);
  setStatus.timer = window.setTimeout(() => {
    refs.status.textContent = 'Готово';
  }, 3200);
}

/* Keyboard shortcuts */
document.addEventListener('keydown', (event) => {
  if ((event.metaKey || event.ctrlKey) && event.key === 'z') {
    event.preventDefault();
    if (event.shiftKey) redo(); else undo();
  }
  if ((event.metaKey || event.ctrlKey) && event.key === 's') {
    event.preventDefault();
    saveProject();
  }
});

/* Drag & drop from library to preview */
if (refs.previewFrame) {
  refs.previewFrame.addEventListener('load', () => {
    const doc = refs.previewFrame.contentDocument;
    if (!doc) return;
    doc.addEventListener('dragover', (ev) => ev.preventDefault());
    doc.addEventListener('drop', (ev) => {
      ev.preventDefault();
      const componentId = ev.dataTransfer?.getData('application/x-component');
      if (componentId) addComponent(componentId);
    });
  });
}

/* Handle embed mode */
if (state.embed) {
  document.body.classList.add('embed');
  state.theme = 'dark';
}
