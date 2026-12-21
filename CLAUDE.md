# S-PHP 3 — AI Agent Guide

S-PHP 3 is a zero-bloat MVC PHP 8.1+ framework designed for fast prototyping on zero-config SQLite (with MySQL/PostgreSQL support), plain SQL migrations, DB queues, session + Bearer auth, and Tailwind UI components.

## Fast Prototype Loop

```bash
composer install
cp .env.example .env      # Defaults: DB_CONNECTION=sqlite, MAIL_MAILER=log
php do migrate            # Creates app/Database/database.sqlite + core tables
php do resource Tasks     # Scaffolds migration, model, controller, and view
php do migrate            # Applies your new migration
php do test               # Runs all tests/*_test.php assertions
php do up --plain         # Non-TTY server (127.0.0.1:8000) + worker + logs
```

## Critical Rules (S-PHP 3 is NOT Laravel)

Do NOT invent `Illuminate\*` classes, Blade syntax, or Eloquent builders. Follow these exact APIs:

| Task | Correct in S-PHP 3 | Wrong (Laravel) |
| --- | --- | --- |
| Namespaces | `Sphp\Core\*`, `Sphp\Auth\*`, `Sphp\Queue\*`, `Sphp\Cache\*`, `Sphp\Services\*` | `Illuminate\*` |
| Model base | `extends Sphp\Core\Models` (plural) | `extends Model` |
| Fillables | `protected $fillables = ['title'];` (plural) | `$fillable` |
| Querying | `Tasks::query('t')->where('t.done', 0)->orderBy('t.id', 'DESC')->limit(20)->get()` (or `Tasks::select(...)`) | `Task::where(...)->get()` |
| Routes | `$router->get('/tasks/{id}', TasksController::class, 'show', AuthenticatedUser::class);` | `Route::get('/tasks/{id}', [Ctrl::class, 'show'])` |
| Dispatch | Register routes on `$router = app('router');` (`public/index.php` dispatches once) | `new Router()` + `$router->dispatch()` per file |
| Views | Raw PHP (`<?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?>`) + `@layout()` / `@component()` | Blade `{{ }}`, `@foreach`, `@extends` |
| Web CSRF | Add `<?php csrf(); ?>` inside every non-`/api` `POST`/`PUT`/`PATCH`/`DELETE` form | `@csrf` |
| Method spoof | `<input type="hidden" name="_method" value="DELETE">` on `POST` forms | `@method('DELETE')` |
| Jobs | Implement `Sphp\Queue\JobInterface`; match constructor params to class properties (JSON serialized) | `ShouldQueue` / `SerializesModels` |

## Directory Map

- `app/router/web.php` & `app/router/auth.php` — Web & auth routes (auto-CSRF on `POST`/`PUT`/`PATCH`/`DELETE`).
- `app/router/api.php` — `/api/*` routes (auto-CORS `OPTIONS`, no CSRF; use `Api` + `ApiAuth` middleware).
- `app/Controllers/` — Extend `Sphp\Core\Controller` (web) or `Sphp\Core\ApiController` (JSON). Both provide `$this->db` and `$this->env`.
- `app/Models/` — Extend `Sphp\Core\Models` with `$table` and `$fillables`.
- `app/Database/` — Timestamped SQL files (`YYYYMMDDHHMMSS_name.sql`). Write MySQL-style DDL; `init.php` adapts it automatically for SQLite and PostgreSQL.
- `app/views/` — Rendered via `View::render('tasks/index.php', ['tasks' => $rows])`. Layouts live in `app/views/layout/`, components in `app/views/components/`.
- `app/Middleware/` — Classes with `handle(): mixed` (`true` = allow, `false` = 403, `null` = already redirected/responded). Built-ins: `AuthenticatedUser`, `GuestMiddleware`, `VerifiedUser`, `Api`, `ApiAuth`.
- `app/Jobs/` — Background jobs dispatched with `dispatch(new MyJob(...), queue: 'default', delay: 0)`.
- `tests/` — Standalone PHP scripts (`*_test.php`); run with `php do test`.

## Core API Quick Reference

### Models & Query Builder (`Sphp\Core\Models`, `Sphp\Core\QueryBuilder`)
```php
$id = Tasks::create(['title' => 'Ship MVP', 'done' => 0]);         // int (new row ID)
Tasks::update(['done' => 1], $id);
Tasks::delete($id);
Tasks::findByID($id);                                               // ?array
Tasks::findOne(['title' => 'Ship MVP']);                           // ?array
Tasks::select(['id', 'title'], [['done', '=', 0]], 'id DESC', 10); // array
Tasks::count([['done', '=', 0]]);                                  // int
Tasks::paginate(page: 1, perPage: 15, where: [], orderBy: 'id DESC', columns: ['*']);
```
Allowed `WHERE` operators: `=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `LIKE`, `NOT LIKE`, `IN`, `NOT IN`, `IS NULL`, `IS NOT NULL`.

For joins, subqueries, aggregates, or bulk mutations, use the fluent, parameterised `QueryBuilder` via `Model::query('alias')` or `QueryBuilder::table('table_name', $this->db)` (avoid raw SQL outside `app/Database/init.php`):
```php
// Joins (simple or multi-condition callback), OR groups, COALESCE ordering
$rows = LmsQuiz::query('q')
    ->select('q.*', 'c.title AS course_title')
    ->join('lms_courses c', 'c.id', '=', 'q.course_id')
    ->leftJoin('lms_submissions s', fn ($on) => $on->whereColumn('s.assignment_id', '=', 'a.id')->where('s.user_id', $uid))
    ->whereIn('q.course_id', $courseIds)
    ->whereAny(fn ($w) => $w->whereNull('q.closes_at')->where('q.closes_at', '>=', $now))
    ->orderByCoalesce(['q.opens_at', 'q.created_at'], 'ASC')
    ->limit(6)->get();

// Correlated subqueries (SELECT & EXISTS / NOT EXISTS)
$rows = LmsAssignment::query('a')
    ->select('a.*')
    ->selectSub(LmsSubmission::query('s')->select('COUNT(*)')->whereColumn('s.assignment_id', '=', 'a.id'), 'submitted')
    ->whereNotExists(LmsQuizAttempt::query('t')->whereColumn('t.quiz_id', '=', 'q.id')->where('t.user_id', $uid))
    ->get();

// Conditional sums (ANSI CASE WHEN), COALESCE, date grouping, distinct counts
$work = LmsSubmission::query('s')
    ->selectSumWhere(fn ($w) => $w->where('s.status', 'graded'), 'graded')
    ->selectSumWhere(fn ($w) => $w->whereIn('s.status', ['submitted', 'returned']), 'open')
    ->first();
Users::query()->selectCoalesce('role', 'user', 'role')->addSelect('COUNT(*) AS n')->groupBy('role')->get();
LmsSubmission::query()->selectDate('submitted_at', 'd')->addSelect('COUNT(*) AS n')->groupBy('d')->get();
LmsEnrollment::query()->whereIn('course_id', $courseIds)->count('user_id', true); // COUNT(DISTINCT user_id)

// Terminal helpers & bulk writes (insert() returns int ID; whereIn accepts arrays or QueryBuilder subqueries)
$val = Users::query()->where('id', $id)->value('name');
$map = Users::query()->pluck('name', 'id');           // [id => name]
LmsNotification::query()->where('user_id', $uid)->where('is_read', 0)->update(['is_read' => 1]);
LmsSubmission::query()->whereIn('assignment_id', LmsAssignment::query()->select('id')->where('course_id', $cid))->delete();
```

### Request & Validation (`Sphp\Core\Request`)
```php
Request::method();                  // GET|POST|PUT|PATCH|DELETE (_method aware)
Request::query('page', 1);          // $_GET
Request::input('title', '');        // $_GET + $_POST + JSON body
Request::only(['title', 'done']);   // subset
Request::json();                    // decoded JSON body
Request::file('upload');            // ?array from $_FILES
Request::bearerToken();             // ?string

$v = Request::validate([
    'title' => 'required|string|min:2|max:120',
    'email' => 'required|email|unique:users,email',
    'status' => 'in:open,done',
    'password' => 'required|min:6|confirmed',
], $this->db);
if (!$v['valid']) {
    return redirect('/tasks', ['error' => $v['first']]); // or $this->jsonResponse(['success' => false, 'errors' => $v['errors']], 422);
}
```
Rules: `required`, `string`, `numeric`, `email`, `min:N`, `max:N`, `confirmed`, `in:a,b`, `unique:table,col[,exceptId]`.

### Router & Controllers
```php
$router->group(['prefix' => '/tasks', 'middleware' => [AuthenticatedUser::class]], function (Router $r) {
    $r->get('/', TasksController::class, 'index');
    $r->post('/', TasksController::class, 'store');
    $r->delete('/{id}', TasksController::class, 'destroy');
});
```
In `ApiController`: `$this->jsonResponse($data, 200)`, `$this->successResponse('OK', $data)`, `$this->errorResponse('Bad', 400)`. With `ApiAuth`, verified user is `app('api_user')`.

### Auth, Cache, Mail & Views
- **Auth**: `Auth::attempt(['email' => $e, 'password' => $p])`, `Auth::check()`, `Auth::user()`, `Auth::login($user)`, `Auth::logout()`.
- **API Tokens**: `(new \Sphp\Auth\PersonalAccessToken($this->db))->create($userId, 'api')`.
- **Cache**: `cache()->put($k, $v, 300)`, `cache()->get($k, $default)`, `cache()->remember($k, 300, fn () => ...)`, `cache()->forget($k)`.
- **Mail**: `\Sphp\Services\SMTPMailer::getInstance()->sendEmail($from, $to, $subject, $html)` (logs to `public/storage/logs/debug.log` when `MAIL_MAILER=log`).
- **Views & Components**: `@layout('main', ['title' => 'Tasks'])`, `@component('toaster')`, `@component('button', ['label' => 'Save', 'type' => 'submit', 'variant' => 'primary'])`, `@component('input', ['name' => 'title', 'label' => 'Title', 'required' => true])`, `@component('badge', ['label' => 'OPEN'])`, `@component('theme-toggle')`.
- **Flash & Redirect**: `redirect('/tasks', ['success' => 'Saved'])` (keys: `success`, `error`, `warning`, `info`).

## Conventions & Verification

1. Escape all user output in views with `htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8')`.
2. Keep UI clean — never add decorative/fake status pills (e.g., `● active`, `● live`).
3. Prefer extending existing patterns in `app/` over adding Composer packages.
4. Before finishing, run `php -l` on modified PHP files, `php do migrate` if SQL changed, and `php do test`.
