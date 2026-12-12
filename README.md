# Mini Task Manager

A small full-stack web application built for the **LogicFast Full Stack Development Internship** seat-confirmation task.

Users can register, log in, and manage their own tasks — create, view, update, delete, search, sort, and filter tasks by status (Pending / In Progress / Completed). The frontend is clean and responsive, and it talks to a proper JSON backend API connected to an SQLite database.

**Live demo:** https://minitaskmanager.infinityfree.me — click **Try Demo Account** for one-click demo login (no sign-up needed), or register your own account.

## Tech Stack

| Layer    | Technology |
|----------|------------|
| Frontend | HTML, CSS, JavaScript (vanilla, no framework) |
| Backend  | PHP 8.3 (plain PHP, PDO) |
| Database | SQLite (auto-created, zero setup) |
| Auth     | PHP sessions + `password_hash()` / `password_verify()` |

I chose PHP because it is the backend language I am currently learning (along with Laravel and MySQL), and SQLite so the project runs anywhere with a single command — no database server setup needed.

## How to Run

**Requirements:** PHP 8.0 or newer (with the `pdo_sqlite` extension, included in standard PHP builds).

```bash
# 1. Go into the project folder
cd logicfast_task_manager

# 2. (Optional) create a demo account with sample tasks
#    (the Try Demo Account button also creates it automatically)
php seed_demo.php

# 3. Start the built-in PHP server
php -S localhost:8000 -t public
```

Then open **http://localhost:8000** in your browser.

The SQLite database file (`database/task_manager.sqlite`) and its tables are created automatically on first use. Nothing else needs to be installed or configured.

### Demo Account

Click **Try Demo Account** on the login page — it logs you straight into the demo account (creating it with sample tasks on first use). Manual demo login, after running `php seed_demo.php` or clicking the button once:

- **Email:** `demo@taskmanager.test`
- **Password:** `demo1234`

Or simply register a new account from the Register tab.

## Features

- One-click **Try Demo Account** button on the login page (demo account + sample tasks are created automatically on first click)
- User registration and login with validation (empty fields, invalid email, short password, duplicate email, wrong login details all show clear errors)
- Create, view, update, and delete tasks (title, description, status, due date)
- Filter tasks by status: All / Pending / In Progress / Completed
- Search tasks by title or description, and sort by due date, newest, oldest, or title
- One-click Complete / Reopen button on every task card
- Dashboard summary cards (total + count per status + overdue count)
- Overdue tasks are highlighted, and tasks due today are marked "(today)"
- Each user only sees and manages their own tasks
- Responsive design — works on mobile and desktop

## Project Structure

```
logicfast_task_manager/
├── public/
│   ├── index.php          # Frontend page (login, register, dashboard)
│   ├── assets/
│   │   ├── style.css      # All styling (responsive)
│   │   └── app.js         # Frontend logic, calls the API with fetch()
│   └── api/
│       ├── register.php   # POST  create account
│       ├── login.php      # POST  log in
│       ├── demo.php       # POST  one-click demo login
│       ├── logout.php     # POST  log out
│       ├── me.php         # GET   current logged-in user
│       └── tasks.php      # GET / POST / PUT / DELETE  task CRUD + filter
├── src/
│   ├── db.php             # PDO SQLite connection + auto schema
│   ├── demo_account.php   # Demo account + sample tasks (shared)
│   └── helpers.php        # JSON responses, session helpers
├── database/              # SQLite file is created here (git-ignored)
├── screenshots/           # App screenshots
├── seed_demo.php          # Optional demo account + sample tasks
└── README.md
```

## API Endpoints

All endpoints return JSON. Task endpoints require login (session cookie).

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register.php` | Register. Body: `{ "name", "email", "password" }` |
| POST | `/api/login.php` | Log in. Body: `{ "email", "password" }` |
| POST | `/api/demo.php` | One-click demo login (creates demo account + samples if missing) |
| POST | `/api/logout.php` | Log out |
| GET | `/api/me.php` | Current logged-in user |
| GET | `/api/tasks.php` | List my tasks (+ status counts) |
| GET | `/api/tasks.php?status=Pending` | List filtered by status (`Pending`, `In Progress`, `Completed`, `All`) |
| GET | `/api/tasks.php?q=report&sort=due` | Search title/description; sort by `due`, `newest`, `oldest`, or `title` |
| POST | `/api/tasks.php` | Create task. Body: `{ "title", "description", "status", "due_date" }` |
| PUT | `/api/tasks.php` | Update task. Body: `{ "id", "title", "description", "status", "due_date" }` |
| DELETE | `/api/tasks.php` | Delete task. Body: `{ "id" }` |

Example response:

```json
{
  "success": true,
  "tasks": [
    {
      "id": 1,
      "title": "Prepare LogicFast task submission",
      "description": "Push the code to GitHub with README and screenshots.",
      "status": "In Progress",
      "due_date": "2026-12-13"
    }
  ],
  "counts": { "Pending": 2, "In Progress": 1, "Completed": 2, "Overdue": 1 }
}
```

Validation errors return HTTP 422 with per-field messages, for example:

```json
{
  "success": false,
  "message": "Please fix the highlighted fields.",
  "errors": { "title": "Title is required." }
}
```

## Screenshots

| Login | Dashboard |
|-------|-----------|
| ![Login](screenshots/login.png) | ![Dashboard](screenshots/dashboard.png) |

| Task list (filtered) | Mobile view |
|----------------------|-------------|
| ![Task list](screenshots/task-list.png) | ![Mobile dashboard](screenshots/dashboard-mobile.png) |

## My Approach

I am a 2nd-year IT student at Aptech (Karachi) learning full-stack development step by step, so I kept the stack simple and close to what I know: plain PHP with PDO on the backend and vanilla HTML/CSS/JavaScript on the frontend, instead of jumping into a big framework I have not fully learned yet.

My approach was:

1. **Database first** — two tables (`users`, `tasks`) with a foreign key so every task belongs to one user. SQLite keeps setup at zero; the same PDO code pattern works with MySQL later.
2. **API before UI** — I built the JSON endpoints first (auth + task CRUD + status filter) and tested each one, then built the frontend on top with `fetch()`.
3. **Security basics** — passwords are hashed with `password_hash()`, all queries use PDO prepared statements, sessions use HttpOnly cookies, and every task query is scoped to the logged-in user so nobody can view or edit another user's tasks.
4. **Validation on both sides** — the frontend checks fields for quick feedback, and the backend validates again and returns clear per-field error messages.

## Challenges I Faced

- **Keeping tasks private per user:** my first version fetched tasks by id only. I fixed this by adding `AND user_id = ?` to every task query and returning 404 for tasks that are not yours.
- **Status filter + counts together:** the dashboard cards need total counts even when a filter is applied, so the list endpoint returns both the filtered tasks and the full per-status counts in one response.
- **Responsive layout:** the stats cards and task cards needed different layouts on mobile, which I handled with CSS grid and a media query instead of a CSS framework, to keep the project dependency-free.
- **Error handling:** making the frontend show backend validation errors next to the correct input field took some care; the API returns an `errors` object keyed by field name, and the JavaScript maps those to the form inputs.

## Author

**Junaid Khan** — Aspiring Full-Stack Developer, IT student at Aptech Gulshan-e-Maymar, Karachi.
GitHub: https://github.com/Devilagithub · LinkedIn: https://www.linkedin.com/in/junaid-khan-karachi
