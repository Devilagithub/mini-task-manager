'use strict';

const $ = (id) => document.getElementById(id);
let currentFilter = 'All';
let currentSearch = '';
let currentSort = 'due';
let currentUser = null;

/* ---------- API helper ---------- */
async function api(path, options = {}) {
  const res = await fetch(path, {
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    cache: 'no-store',
    ...options,
  });
  let data = {};
  try { data = await res.json(); } catch (e) { /* non-JSON response */ }
  if (!res.ok) {
    const err = new Error(data.message || 'Something went wrong. Please try again.');
    err.status = res.status;
    err.fields = data.errors || {};
    throw err;
  }
  return data;
}

/* ---------- Small UI helpers ---------- */
function showAlert(el, message, type = 'error') {
  el.textContent = message;
  el.className = 'alert alert-' + type;
}
function hideAlert(el) { el.className = 'alert hidden'; el.textContent = ''; }

function clearFieldErrors(form) {
  form.querySelectorAll('.field-error').forEach((s) => { s.textContent = ''; });
}
// Map API field names to input ids, e.g. { email: 'loginEmail' }
function showFieldErrors(form, fields, map) {
  clearFieldErrors(form);
  Object.entries(fields).forEach(([field, message]) => {
    const inputId = map[field];
    if (!inputId) return;
    const span = form.querySelector(`[data-error-for="${inputId}"]`);
    if (span) span.textContent = message;
  });
}
function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text ?? '';
  return div.innerHTML;
}
function formatDueDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr + 'T00:00:00');
  return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}
function isDueToday(task) {
  if (!task.due_date || task.status === 'Completed') return false;
  const today = new Date(); today.setHours(0, 0, 0, 0);
  return new Date(task.due_date + 'T00:00:00').getTime() === today.getTime();
}
function isOverdue(task) {
  if (!task.due_date || task.status === 'Completed') return false;
  const today = new Date(); today.setHours(0, 0, 0, 0);
  return new Date(task.due_date + 'T00:00:00') < today;
}

/* ---------- Auth ---------- */
function setAuthTab(which) {
  const login = which === 'login';
  $('tabLogin').classList.toggle('active', login);
  $('tabRegister').classList.toggle('active', !login);
  $('loginForm').classList.toggle('hidden', !login);
  $('registerForm').classList.toggle('hidden', login);
  hideAlert($('authAlert'));
}
$('tabLogin').addEventListener('click', () => setAuthTab('login'));
$('tabRegister').addEventListener('click', () => setAuthTab('register'));

$('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  hideAlert($('authAlert')); clearFieldErrors(form);
  $('loginBtn').disabled = true;
  try {
    const data = await api('api/login.php', {
      method: 'POST',
      body: JSON.stringify({ email: $('loginEmail').value.trim(), password: $('loginPassword').value }),
    });
    currentUser = data.user;
    showApp();
  } catch (err) {
    showFieldErrors(form, err.fields, { email: 'loginEmail', password: 'loginPassword' });
    showAlert($('authAlert'), err.message);
  } finally {
    $('loginBtn').disabled = false;
  }
});

// One-click demo login: the server creates the demo account if needed.
$('demoBtn')?.addEventListener('click', async (e) => {
  e.preventDefault();
  hideAlert($('authAlert'));
  $('demoBtn').disabled = true;
  $('demoBtn').textContent = 'Opening demo...';
  try {
    const data = await api('api/demo.php', { method: 'POST', body: '{}' });
    currentUser = data.user;
    showApp();
  } catch (err) {
    showAlert($('authAlert'), err.message);
  } finally {
    $('demoBtn').disabled = false;
    $('demoBtn').textContent = 'Try Demo Account';
  }
});

$('registerForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  hideAlert($('authAlert')); clearFieldErrors(form);
  $('registerBtn').disabled = true;
  try {
    const data = await api('api/register.php', {
      method: 'POST',
      body: JSON.stringify({
        name: $('regName').value.trim(),
        email: $('regEmail').value.trim(),
        password: $('regPassword').value,
      }),
    });
    currentUser = data.user;
    showApp();
  } catch (err) {
    showFieldErrors(form, err.fields, { name: 'regName', email: 'regEmail', password: 'regPassword' });
    showAlert($('authAlert'), err.message);
  } finally {
    $('registerBtn').disabled = false;
  }
});

$('logoutBtn').addEventListener('click', async () => {
  try { await api('api/logout.php', { method: 'POST', body: '{}' }); } catch (e) { /* ignore */ }
  currentUser = null;
  currentSearch = ''; $('searchInput').value = '';
  $('appView').classList.add('hidden');
  $('authView').classList.remove('hidden');
  setAuthTab('login');
});

/* ---------- Dashboard ---------- */
function showApp() {
  $('authView').classList.add('hidden');
  $('appView').classList.remove('hidden');
  $('userName').textContent = currentUser ? currentUser.name : '';
  $('greeting').textContent = currentUser ? `Hello, ${currentUser.name.split(' ')[0]}` : 'My Tasks';
  loadTasks();
}

async function loadTasks() {
  hideAlert($('appAlert'));
  try {
    const params = new URLSearchParams({ status: currentFilter, sort: currentSort });
    if (currentSearch) params.set('q', currentSearch);
    const data = await api('api/tasks.php?' + params.toString());
    renderTasks(data.tasks);
    renderCounts(data.counts);
  } catch (err) {
    if (err.status === 401) { location.reload(); return; }
    showAlert($('appAlert'), err.message);
  }
}

function renderCounts(counts) {
  const total = counts.Pending + counts['In Progress'] + counts.Completed;
  $('countTotal').textContent = total;
  $('countPending').textContent = counts.Pending;
  $('countProgress').textContent = counts['In Progress'];
  $('countCompleted').textContent = counts.Completed;
  $('countOverdue').textContent = counts.Overdue ?? 0;
}

function renderTasks(tasks) {
  const list = $('taskList');
  list.innerHTML = '';
  $('emptyState').classList.toggle('hidden', tasks.length > 0);
  if (tasks.length === 0) {
    const searching = currentSearch !== '' || currentFilter !== 'All';
    $('emptyTitle').textContent = searching ? 'No matching tasks' : 'No tasks here yet';
    $('emptyText').textContent = searching
      ? 'Try a different search or filter.'
      : 'Click \u201c+ New Task\u201d to add your first task.';
  }

  tasks.forEach((task) => {
    const card = document.createElement('article');
    card.className = 'task-card';
    const badgeClass = 'badge-' + task.status.replace(' ', '');
    const due = task.due_date
      ? `<span class="${isOverdue(task) ? 'due-overdue' : isDueToday(task) ? 'due-today' : ''}">Due: ${formatDueDate(task.due_date)}${isOverdue(task) ? ' (overdue)' : isDueToday(task) ? ' (today)' : ''}</span>`
      : '<span>No due date</span>';
    card.innerHTML = `
      <div class="task-main">
        <div class="task-title ${task.status === 'Completed' ? 'done' : ''}">${escapeHtml(task.title)}</div>
        ${task.description ? `<p class="task-desc">${escapeHtml(task.description)}</p>` : ''}
        <div class="task-meta">
          <span class="badge ${badgeClass}">${escapeHtml(task.status)}</span>
          ${due}
        </div>
      </div>
      <div class="task-actions">
        <button type="button" class="btn btn-ghost btn-sm" data-action="toggle">${task.status === 'Completed' ? 'Reopen' : 'Complete'}</button>
        <button type="button" class="btn btn-ghost btn-sm" data-action="edit">Edit</button>
        <button type="button" class="btn btn-danger-ghost btn-sm" data-action="delete">Delete</button>
      </div>`;
    card.querySelector('[data-action="toggle"]').addEventListener('click', () => toggleTask(task));
    card.querySelector('[data-action="edit"]').addEventListener('click', () => openTaskModal(task));
    card.querySelector('[data-action="delete"]').addEventListener('click', () => deleteTask(task));
    list.appendChild(card);
  });
}

$('filters').addEventListener('click', (e) => {
  const chip = e.target.closest('.chip');
  if (!chip) return;
  document.querySelectorAll('.chip').forEach((c) => c.classList.remove('active'));
  chip.classList.add('active');
  currentFilter = chip.dataset.filter;
  loadTasks();
});

async function toggleTask(task) {
  const next = task.status === 'Completed' ? 'Pending' : 'Completed';
  try {
    await api('api/tasks.php', {
      method: 'PUT',
      body: JSON.stringify({
        id: task.id, title: task.title, description: task.description || '',
        status: next, due_date: task.due_date || '',
      }),
    });
    loadTasks();
  } catch (err) {
    showAlert($('appAlert'), err.message);
  }
}

let searchTimer = null;
$('searchInput').addEventListener('input', (e) => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { currentSearch = e.target.value.trim(); loadTasks(); }, 300);
});
$('sortSelect').addEventListener('change', (e) => { currentSort = e.target.value; loadTasks(); });

async function deleteTask(task) {
  if (!confirm(`Delete task "${task.title}"?`)) return;
  try {
    await api('api/tasks.php', { method: 'DELETE', body: JSON.stringify({ id: task.id }) });
    loadTasks();
  } catch (err) {
    showAlert($('appAlert'), err.message);
  }
}

/* ---------- Task modal (create / edit) ---------- */
function openTaskModal(task = null) {
  const form = $('taskForm');
  form.reset();
  clearFieldErrors(form);
  hideAlert($('modalAlert'));
  $('modalTitle').textContent = task ? 'Edit Task' : 'New Task';
  $('taskSaveBtn').textContent = task ? 'Update Task' : 'Save Task';
  $('taskId').value = task ? task.id : '';
  if (task) {
    $('taskTitle').value = task.title;
    $('taskDescription').value = task.description || '';
    $('taskStatus').value = task.status;
    $('taskDueDate').value = task.due_date || '';
  }
  $('taskModal').classList.remove('hidden');
  $('taskTitle').focus();
}
function closeTaskModal() { $('taskModal').classList.add('hidden'); }

$('newTaskBtn').addEventListener('click', () => openTaskModal());
$('modalClose').addEventListener('click', closeTaskModal);
$('modalCancel').addEventListener('click', closeTaskModal);
$('taskModal').addEventListener('click', (e) => { if (e.target === $('taskModal')) closeTaskModal(); });
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && !$('taskModal').classList.contains('hidden')) closeTaskModal();
});

$('taskForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  hideAlert($('modalAlert')); clearFieldErrors(form);

  const payload = {
    title: $('taskTitle').value.trim(),
    description: $('taskDescription').value.trim(),
    status: $('taskStatus').value,
    due_date: $('taskDueDate').value,
  };
  // Basic client-side validation (server validates again).
  if (!payload.title) {
    showFieldErrors(form, { title: 'Title is required.' }, { title: 'taskTitle' });
    return;
  }

  const id = $('taskId').value;
  $('taskSaveBtn').disabled = true;
  try {
    if (id) {
      await api('api/tasks.php', { method: 'PUT', body: JSON.stringify({ id: Number(id), ...payload }) });
    } else {
      await api('api/tasks.php', { method: 'POST', body: JSON.stringify(payload) });
    }
    closeTaskModal();
    loadTasks();
  } catch (err) {
    showFieldErrors(form, err.fields, {
      title: 'taskTitle', description: 'taskDescription',
      status: 'taskStatus', due_date: 'taskDueDate',
    });
    showAlert($('modalAlert'), err.message);
  } finally {
    $('taskSaveBtn').disabled = false;
  }
});

/* ---------- Boot: restore session if already logged in ---------- */
(async function init() {
  try {
    const data = await api('api/me.php');
    currentUser = data.user;
    showApp();
  } catch (e) {
    $('authView').classList.remove('hidden');
  }
})();
