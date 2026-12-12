<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mini Task Manager</title>
<meta name="description" content="Mini Task Manager - register, log in and manage your tasks with search, filters and due dates.">
<link rel="stylesheet" href="assets/style.css?v=20261212b-<?= @filemtime(__DIR__ . '/assets/style.css') ?: '1' ?>">
</head>
<body>

<!-- ===== Auth view ===== -->
<section id="authView" class="auth-wrap hidden">
  <div class="auth-card">
    <div class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg>
      </span>
      <div>
        <h1>Mini Task Manager</h1>
        <p>Plan your day. Finish your tasks.</p>
      </div>
    </div>

    <div class="tabs" role="tablist">
      <button type="button" id="tabLogin" class="tab active">Log in</button>
      <button type="button" id="tabRegister" class="tab">Register</button>
    </div>

    <div id="authAlert" class="alert hidden" role="alert"></div>

    <form id="loginForm" novalidate>
      <label>Email
        <input type="email" id="loginEmail" autocomplete="email" placeholder="you@example.com">
        <span class="field-error" data-error-for="loginEmail"></span>
      </label>
      <label>Password
        <input type="password" id="loginPassword" autocomplete="current-password" placeholder="Your password">
        <span class="field-error" data-error-for="loginPassword"></span>
      </label>
      <button type="submit" class="btn btn-primary btn-block" id="loginBtn">Log in</button>
      <div class="auth-divider" aria-hidden="true"><span>or</span></div>
      <button type="button" class="btn btn-demo btn-block" id="demoBtn">Try Demo Account</button>
      <p class="auth-hint">One click - no sign-up needed. Demo login: demo@taskmanager.test / demo1234</p>
    </form>

    <form id="registerForm" class="hidden" novalidate>
      <label>Full name
        <input type="text" id="regName" autocomplete="name" placeholder="Your name">
        <span class="field-error" data-error-for="regName"></span>
      </label>
      <label>Email
        <input type="email" id="regEmail" autocomplete="email" placeholder="you@example.com">
        <span class="field-error" data-error-for="regEmail"></span>
      </label>
      <label>Password
        <input type="password" id="regPassword" autocomplete="new-password" placeholder="At least 6 characters">
        <span class="field-error" data-error-for="regPassword"></span>
      </label>
      <button type="submit" class="btn btn-primary btn-block" id="registerBtn">Create account</button>
    </form>
  </div>
</section>

<!-- ===== Dashboard view ===== -->
<section id="appView" class="hidden">
  <header class="topbar">
    <div class="brand brand-small">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5 5L20 6.5"/></svg>
      </span>
      <strong>Mini Task Manager</strong>
    </div>
    <div class="topbar-user">
      <span id="userName" class="user-name"></span>
      <button type="button" id="logoutBtn" class="btn btn-ghost">Log out</button>
    </div>
  </header>

  <main class="container">
    <div class="page-head">
      <div>
        <h2 id="greeting">My Tasks</h2>
        <p class="muted">Create, track and complete your tasks.</p>
      </div>
      <button type="button" id="newTaskBtn" class="btn btn-primary">+ New Task</button>
    </div>

    <div class="stats">
      <div class="stat"><span class="stat-num" id="countTotal">0</span><span class="stat-label">Total</span></div>
      <div class="stat stat-pending"><span class="stat-num" id="countPending">0</span><span class="stat-label">Pending</span></div>
      <div class="stat stat-progress"><span class="stat-num" id="countProgress">0</span><span class="stat-label">In Progress</span></div>
      <div class="stat stat-completed"><span class="stat-num" id="countCompleted">0</span><span class="stat-label">Completed</span></div>
      <div class="stat stat-overdue"><span class="stat-num" id="countOverdue">0</span><span class="stat-label">Overdue</span></div>
    </div>

    <div class="toolbar">
      <input type="search" id="searchInput" placeholder="Search tasks by title or description..." aria-label="Search tasks">
      <select id="sortSelect" aria-label="Sort tasks">
        <option value="due">Sort: Due date</option>
        <option value="newest">Sort: Newest first</option>
        <option value="oldest">Sort: Oldest first</option>
        <option value="title">Sort: Title A-Z</option>
      </select>
    </div>

    <div class="filters" id="filters" role="group" aria-label="Filter tasks by status">
      <button type="button" class="chip active" data-filter="All">All</button>
      <button type="button" class="chip" data-filter="Pending">Pending</button>
      <button type="button" class="chip" data-filter="In Progress">In Progress</button>
      <button type="button" class="chip" data-filter="Completed">Completed</button>
    </div>

    <div id="appAlert" class="alert hidden" role="alert"></div>
    <div id="taskList" class="task-list"></div>
    <div id="emptyState" class="empty hidden">
      <h3 id="emptyTitle">No tasks here yet</h3>
      <p class="muted" id="emptyText">Click “+ New Task” to add your first task.</p>
    </div>
  </main>
</section>

<!-- ===== Task form modal ===== -->
<div id="taskModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="modalTitle">New Task</h3>
      <button type="button" id="modalClose" class="icon-btn" aria-label="Close">&times;</button>
    </div>
    <div id="modalAlert" class="alert hidden" role="alert"></div>
    <form id="taskForm" novalidate>
      <input type="hidden" id="taskId">
      <label>Title *
        <input type="text" id="taskTitle" maxlength="150" placeholder="e.g. Finish assignment">
        <span class="field-error" data-error-for="taskTitle"></span>
      </label>
      <label>Description
        <textarea id="taskDescription" rows="3" maxlength="1000" placeholder="Add some details (optional)"></textarea>
        <span class="field-error" data-error-for="taskDescription"></span>
      </label>
      <div class="form-row">
        <label>Status
          <select id="taskStatus">
            <option>Pending</option>
            <option>In Progress</option>
            <option>Completed</option>
          </select>
          <span class="field-error" data-error-for="taskStatus"></span>
        </label>
        <label>Due date
          <input type="date" id="taskDueDate">
          <span class="field-error" data-error-for="taskDueDate"></span>
        </label>
      </div>
      <div class="modal-actions">
        <button type="button" id="modalCancel" class="btn btn-ghost">Cancel</button>
        <button type="submit" class="btn btn-primary" id="taskSaveBtn">Save Task</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/app.js?v=20261212b-<?= @filemtime(__DIR__ . '/assets/app.js') ?: '1' ?>"></script>
</body>
</html>
