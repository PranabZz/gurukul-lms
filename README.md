<p align="center">
  <img src="./public/img/logo.svg" alt="Gurukul LMS Logo" width="96" height="96">
</p>

<h1 align="center">Gurukul LMS</h1>

<p align="center">
  A full-featured, admin- and teacher-controlled Learning Management System built with <strong>S-PHP 3</strong> — featuring dynamic Markdown courses, a custom <strong>Rough.js</strong> hand-drawn diagram DSL, live classes &amp; attendance, assignments, auto-graded quizzes &amp; exams, analytics dashboards, and a fluent parameterised SQL query builder.
</p>

<p align="center">
  <a href="#screenshots">Screenshots</a> &middot;
  <a href="#quick-start">Quick Start</a> &middot;
  <a href="#features">Features</a> &middot;
  <a href="#roughjs-markdown-dsl">Rough.js DSL</a> &middot;
  <a href="#query-builder">Query Builder</a> &middot;
  <a href="#cli-commands">CLI</a> &middot;
  <a href="#testing">Testing</a>
</p>

---

## Screenshots

### Teacher Interactive Analytics Dashboard (Dark Mode)
<p align="center">
  <img src="./docs/screenshots/teacher-dashboard.png" alt="Teacher Interactive Analytics Dashboard (Dark Mode)" width="100%">
</p>

### Teacher Dashboard — Course Engagement &amp; Attendance Breakdown (Light Mode)
<p align="center">
  <img src="./docs/screenshots/teacher-dashboard-light.png" alt="Teacher Dashboard Light Mode" width="100%">
</p>

### Student Interactive Learning Dashboard
<p align="center">
  <img src="./docs/screenshots/student-dashboard.png" alt="Student Interactive Learning Dashboard" width="100%">
</p>

### Course Player with Custom Rough.js Diagram DSL
<p align="center">
  <img src="./docs/screenshots/course-player-roughjs.png" alt="Course Player with Rough.js Diagram" width="100%">
</p>

### Split-Pane Markdown &amp; Rough.js Live Lesson Editor
<p align="center">
  <img src="./docs/screenshots/lesson-editor-roughjs.png" alt="Markdown and Rough.js Live Editor" width="100%">
</p>

### Quizzes &amp; Exams / Assignments
| Quizzes &amp; Exams | Assignments |
| :---: | :---: |
| ![Quizzes and Exams](./docs/screenshots/quizzes.png) | ![Assignments](./docs/screenshots/assignments.png) |

### Lesson Sticky Notes
<p align="center">
  <img src="./docs/screenshots/sticky-notes.png" alt="Lesson Sticky Notes" width="100%">
</p>

### Course Notes &amp; Full-Screen Ruled Notebook
| Course Notes Index | Full-Screen Ruled Notebook |
| :---: | :---: |
| ![Course Notes Index](./docs/screenshots/course-notes-index.png) | ![Full-Screen Ruled Notebook](./docs/screenshots/course-notes-notebook.png) |

---

## Features

### Role-Based Access Control
Strict server-side authorization (`App\Services\Access`) across three roles:
- **Admin** — Manages users and roles (`/admin/users`), views platform-wide totals and activity charts (deliberately isolated from course content and student grades).
- **Teacher** — Creates and manages courses, lessons, classes, attendance rosters, assignments, quizzes/exams, announcements, grading, and student analytics.
- **Student** — Browses public courses, enrolls, tracks lesson progress, submits assignments, takes timed quizzes/exams, and views grades, attendance history, and notifications.

### Dynamic Courses, Markdown & Rough.js Diagrams
- **Split-Pane Lesson Studio** — Write lessons in Markdown with live server-rendered preview, 1-click diagram snippets, and a coordinate grid overlay.
- **Custom Rough.js Markdown DSL** — Draw hand-drawn architecture diagrams, flowcharts, and decision trees directly inside ```` ```rough ```` fenced blocks, complete with **Download SVG** export.
- **Student Course Player** — Module/week sidebar, completion checkmarks, progress bars, Table of Contents, and **Complete & Next** flow.

### Classroom Modules
- **Classes & Attendance** — Schedule sessions, run draft/finalise attendance rosters with an immutable change audit log (`lms_attendance_log`), track absence streaks, and export formula-safe CSV reports.
- **Assignments & Grading** — Support PDF uploads, GitHub repository links, or both; server-clock lateness detection, revision returns, rubrics, and one-click batch grade publishing.
- **Quizzes, Proctoring & Exams** — 6 question types (`mcq`, `multi`, `tf`, `short`, `fill`, `long`), automatic grading with optional negative marking, server-enforced timers with autosave, question/option shuffling, reusable question bank, paste-in / AI question importer, configurable per-quiz proctoring (fullscreen lock, tab-switch blocking, copy/paste blocking, violation threshold with auto-submit), 100% course-completion quizzes (with guest lesson progress synced on sign-in), and teacher manual review.
- **Interactive Analytics Dashboards & Notifications** — Dedicated Teacher, Student, and Admin Chart.js dashboards with dark/light live theme syncing, course filters, timeframe & chart-type switchers, hover crosshairs, live doughnut center readouts, clickable drill-down bars/points, and an in-app notifications inbox.

### Built on S-PHP 3
- Zero-config **SQLite** out of the box (with **MySQL** & **PostgreSQL** support) and plain SQL migrations (`php do migrate`).
- **Fluent Parameterised `QueryBuilder`** — Joins, correlated subqueries (`selectSub`, `whereExists` / `whereNotExists`), conditional sums (`selectSumWhere`), `COALESCE` ordering, bulk writes, and strict identifier validation.
- **Security** — Automatic CSRF verification on web routes, bcrypt password hashing, login rate limiting (`LoginThrottle`), XSS escaping, and safe PDF upload guards.
- **Queues, Mail & Dev Dashboard** — DB-backed queue workers, `MAIL_MAILER=log` local mail logging, Bearer API tokens, and `php do up` live terminal dashboard.

---

## Requirements

- **PHP 8.1+** (`ext-pdo`, `ext-mbstring`)
- **Composer**

---

## Quick Start

```bash
git clone https://github.com/PranabZz/gurukul-lms.git
cd gurukul-lms
composer install
cp .env.example .env
php do migrate
```

Set up the default admin and teacher accounts (and optionally seed demo classroom data):

```bash
php app/Database/setup_accounts.php      # Creates admin@lms.local + teacher account
php app/Database/seed_workshop_demo.php  # Optional: seeds 12 demo students, classes, assignments & quizzes
```

Start the development server, queue worker, and live log dashboard:

```bash
php do up
```

Open **`http://127.0.0.1:8000`** in your browser.

---

## Rough.js Markdown DSL

Inside any lesson's Markdown content, embed hand-drawn diagrams using a fenced ```` ```rough ```` block:

````markdown
```rough System Architecture
title: Request Lifecycle
canvas 720x230
group "Backend" at 210,20 size 480,185 color #52525b
box web "Browser" at 30,80 size 130,60 color #ff2d20
circle cache "Cache" at 300,110 r 36 color #f59e0b
box db "SQLite\nPrimary" at 460,80 size 150,60 color #10b981
arrow web -> cache "Lookup"
arrow cache -> db "Fallback"
```
````

Quick one-line flowcharts are also supported:

````markdown
```rough
title: Checkout Pipeline
flow: Cart -> Validate -> Charge -> Email
```
````

Supported primitives: `title:`, `canvas WxH`, `flow:`, `group`, `box`, `circle`, `diamond`, `arrow`, `line`, `note`, and `text`.

---

## Query Builder

All application queries use the fluent, parameterised `Sphp\Core\QueryBuilder` (with `Model::create()` returning the inserted row's `int` ID):

```php
// Joins, OR groups, NOT EXISTS, and COALESCE ordering
$quizzes = LmsQuiz::query('q')
    ->select('q.*', 'c.title AS course_title')
    ->join('lms_courses c', 'c.id', '=', 'q.course_id')
    ->whereIn('q.course_id', $courseIds)
    ->where('q.status', 'published')
    ->whereAny(fn ($w) => $w->whereNull('q.closes_at')->where('q.closes_at', '>=', $now))
    ->whereNotExists(
        LmsQuizAttempt::query('t')
            ->whereColumn('t.quiz_id', '=', 'q.id')
            ->where('t.user_id', $userId)
            ->where('t.status', '!=', 'in_progress')
    )
    ->orderByCoalesce(['q.closes_at', 'q.opens_at', 'q.created_at'])
    ->limit(5)->get();

// Correlated subqueries & ANSI conditional sums
$work = LmsSubmission::query('s')
    ->selectSumWhere(fn ($w) => $w->where('s.status', 'graded'), 'graded')
    ->selectSumWhere(fn ($w) => $w->where('s.status', 'submitted'), 'waiting')
    ->first();
```

---

## Project Structure

```text
gurukul-lms/
├── Sphp/
│   ├── Auth/           # Session Auth & PersonalAccessToken (Bearer API auth)
│   ├── Cache/          # DB-backed Cache
│   ├── Cli/            # Live DevDashboard TUI
│   ├── Core/           # App, Router, Request, Validator, Models, QueryBuilder, Database, View
│   ├── Queue/          # JobInterface, Queue dispatcher, Worker
│   └── Services/       # SMTPMailer, Event
├── app/
│   ├── Controllers/    # Courses, Classroom, Assignments, Quizzes, Students, Dashboard, Admin, Auth, API
│   ├── Database/       # SQL migrations, init.php runner, setup_accounts.php, seed_workshop_demo.php
│   ├── Docs/           # Initial Laravel Workshop seed curriculum
│   ├── Jobs/           # Queued email jobs
│   ├── Middleware/     # AuthenticatedUser, GuestMiddleware, AdminMiddleware, TeacherMiddleware, ApiAuth
│   ├── Models/         # Users, LmsCourse, LmsLesson, LmsQuiz, LmsAssignment, LmsAttendance, ...
│   ├── Services/       # Access, Dashboards, LmsMarkdown, Notify, Uploads, LoginThrottle, Dt, Nav
│   ├── router/         # web.php, auth.php, api.php
│   └── views/          # Layouts, UI components, dashboards, course studio, editor & module views
├── public/             # Entry point (index.php), logo.svg, rough-markdown.js, question-builder.js, toaster.js
├── storage/uploads/    # Uploaded assignment PDFs (gitignored)
├── tests/              # Runnable PHP test suites (`php do test`)
├── AGENTS.md           # S-PHP 3 AI agent guide
├── CLAUDE.md           # S-PHP 3 AI agent guide
└── do                  # CLI entry point
```

---

## CLI Commands

```bash
php do up                        # Live dev dashboard (server, worker, logs, CPU/RAM)
php do up --port=8080 --plain    # Custom port or plain log streaming
php do migrate                   # Apply pending SQL migrations
php do migrate:fresh             # Drop all tables and re-run migrations
php do work                      # Run DB queue worker
php do test                      # Run all tests/*_test.php suites
php do resource Tasks            # Scaffold migration, model, controller & view
```

---

## Testing

```bash
php do test                      # Runs all 9 test suites (classroom, lms, query_builder, security, framework, queue, mail, cli, dashboard)
```

---

## Docker

```bash
# Default (SQLite)
docker compose up --build

# With MySQL or PostgreSQL
COMPOSE_PROFILES=mysql docker compose up --build
COMPOSE_PROFILES=pgsql docker compose up --build
```

---

## License

MIT
