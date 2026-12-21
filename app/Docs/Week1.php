<?php

namespace App\Docs;

/**
 * Week 1: Laravel Foundations, MVC, Blade & AI Workflow
 */
class Week1
{
    public static function definition(): array
    {
        return [
            'id' => 'week-1',
            'label' => 'Week 1: Foundations & MVC',
            'short_label' => 'WEEK 1 · FOUNDATIONS',
            'coming_soon' => false,
            'pages' => [
                self::phpSetupAndAiTooling(),
                self::routingControllersMvc(),
                self::viewsBladeAndVite(),
                self::databasesMigrationsSeeders(),
            ],
        ];
    }

    private static function phpSetupAndAiTooling(): array
    {
        return [
            'slug' => 'php-setup-and-ai-tooling',
            'nav_label' => 'PHP Setup & AI Tooling',
            'title' => 'PHP Prerequisites, Laravel Setup & AI Tooling',
            'summary' => 'Review PHP 8.3+ essentials, configure your local development environment, explore Laravel’s directory structure and Artisan CLI, and set up Laravel Boost MCP.',
            'sections' => [
                [
                    'id' => 'php-83-essentials',
                    'level' => 2,
                    'heading' => 'PHP 8.3+ Essentials',
                    'lead' => 'Modern Laravel relies heavily on PHP 8.3+ features like typed properties, constructor promotion, namespaces, and traits.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'workshop-architecture',
                            'caption' => 'S-PHP LMS & Laravel Workshop Full-Stack Architecture: PHP 8.3+, Composer, Laravel MVC, Blade/Vite, SQLite/MySQL, and Laravel Boost MCP.',
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Before diving into Laravel, make sure you are comfortable with modern PHP syntax. Laravel uses strict object-oriented conventions—namespaces map directly to directories via PSR-4 autoloading, traits share behavior across models, and union/nullable type declarations catch bugs early.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Services/WorkshopGrader.php',
                            'code' => <<<'PHP'
<?php

namespace App\Services;

trait HasTimestamps
{
    public function gradedAt(): string
    {
        return date('Y-m-d H:i:s');
    }
}

class WorkshopGrader
{
    use HasTimestamps;

    public function __construct(
        private readonly string $cohort,
        private int $passingScore = 70,
    ) {}

    public function passed(int|float $score): bool
    {
        return $score >= $this->passingScore;
    }
}
PHP,
                        ],
                    ],
                ],
                [
                    'id' => 'local-environment-setup',
                    'level' => 2,
                    'heading' => 'Local Environment Setup',
                    'lead' => 'Install PHP, Composer, Node/NPM, and a local server stack.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Choose the local environment that matches your operating system. Laravel Herd is the fastest zero-config option on macOS and Windows, while Laragon and XAMPP remain popular alternatives.',
                        ],
                        [
                            'type' => 'table',
                            'headers' => ['Tool', 'Platform', 'What It Provides'],
                            'rows' => [
                                ['Laravel Herd', 'macOS / Windows', 'PHP 8.3+, Composer, Laravel installer, local .test domains'],
                                ['Laragon', 'Windows', 'Isolated PHP, MySQL, Apache/Nginx, and Node environment'],
                                ['XAMPP', 'Cross-platform', 'Classic Apache + MariaDB + PHP bundle'],
                                ['Node.js & NPM', 'Cross-platform', 'Required for Vite asset bundling and Tailwind CSS'],
                            ],
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Terminal',
                            'code' => <<<'BASH'
# Verify installed versions
php -v
composer -V
node -v && npm -v

# Create a fresh Laravel application
composer global require laravel/installer
laravel new workshop-app
cd workshop-app
php artisan serve
BASH,
                        ],
                    ],
                ],
                [
                    'id' => 'directory-structure-and-artisan',
                    'level' => 2,
                    'heading' => 'Directory Structure & Artisan CLI',
                    'lead' => 'Know where code lives and how Artisan accelerates scaffolding.',
                    'blocks' => [
                        [
                            'type' => 'list',
                            'items' => [
                                'app/ — Core application code: Models, Http/Controllers, Services, and Providers.',
                                'routes/ — Entry points for web.php, api.php, and console.php.',
                                'resources/views/ — Blade templates, CSS, and JavaScript source files.',
                                'database/ — Migrations, factories, and seeders.',
                                'config/ & .env — Environment-specific configuration and secrets.',
                            ],
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Common Artisan Commands',
                            'code' => <<<'BASH'
php artisan list                    # List all available commands
php artisan route:list              # Inspect every registered route
php artisan make:controller PostController --resource
php artisan make:model Post -mfs    # Model + migration + factory + seeder
php artisan tinker                  # Interactive PHP REPL with your app loaded
BASH,
                        ],
                    ],
                ],
                [
                    'id' => 'laravel-boost-mcp',
                    'level' => 2,
                    'heading' => 'Setting Up Laravel Boost MCP',
                    'lead' => 'Give your AI coding assistant live awareness of your Laravel version, schema, routes, and docs.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Laravel Boost provides an official Model Context Protocol (MCP) server and curated guidelines so AI editors (Cursor, Claude Code, VS Code Copilot) generate idiomatic, version-accurate Laravel code instead of outdated patterns.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Install Laravel Boost',
                            'code' => <<<'BASH'
composer require laravel/boost --dev
php artisan boost:install
BASH,
                        ],
                        [
                            'type' => 'callout',
                            'variant' => 'tip',
                            'title' => 'Workshop Tip',
                            'text' => 'Run php artisan boost:install right after creating your project. It automatically configures MCP tools for inspecting your database schema, routes, logs, and exact Laravel documentation.',
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function routingControllersMvc(): array
    {
        return [
            'slug' => 'routing-controllers-mvc',
            'nav_label' => 'Routing, Controllers & MVC',
            'title' => 'Routing, Controllers & MVC Request Lifecycle',
            'summary' => 'Trace incoming HTTP requests from routes/web.php to controllers and responses; master HTTP verbs, route parameters, named routes, route groups, and resource controllers.',
            'sections' => [
                [
                    'id' => 'mvc-request-lifecycle',
                    'level' => 2,
                    'heading' => 'The MVC Request Lifecycle',
                    'lead' => 'Every HTTP request enters through public/index.php and flows cleanly through Router → Middleware → Controller → Model/View → Response.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'mvc-lifecycle',
                            'caption' => 'How an incoming HTTP request flows through Laravel Router, Middleware, Controller, and Blade View.',
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Understanding the request lifecycle makes debugging effortless. When a browser requests /tasks/42, Laravel boots the application container, runs global and route middleware, matches the URL in routes/web.php, invokes the controller action, and returns a Response (HTML view, redirect, or JSON).',
                        ],
                        [
                            'type' => 'list',
                            'items' => [
                                '1. public/index.php boots the framework and captures the incoming Request.',
                                '2. Router matches the HTTP method + URI against routes/web.php.',
                                '3. Middleware runs checks (sessions, CSRF verification, authentication).',
                                '4. Controller coordinates business logic and queries Models.',
                                '5. View renders Blade HTML (or returns JSON/redirect) back to the client.',
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'http-verbs-and-parameters',
                    'level' => 2,
                    'heading' => 'HTTP Verbs, Parameters & Named Routes',
                    'lead' => 'Define expressive routes for GET, POST, PUT, PATCH, and DELETE.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Always name your routes with ->name() so you can generate URLs using route(\'projects.show\', $project) without hardcoding paths in views or controllers.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'routes/web.php',
                            'code' => <<<'PHP'
<?php

use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
Route::get('/projects/{id}', [ProjectController::class, 'show'])
    ->whereNumber('id')
    ->name('projects.show');
Route::put('/projects/{id}', [ProjectController::class, 'update'])->name('projects.update');
Route::patch('/projects/{id}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
Route::delete('/projects/{id}', [ProjectController::class, 'destroy'])->name('projects.destroy');
PHP,
                        ],
                    ],
                ],
                [
                    'id' => 'route-groups',
                    'level' => 2,
                    'heading' => 'Route Groups',
                    'lead' => 'Share prefixes, middleware, and name prefixes across related routes.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'routes/web.php',
                            'code' => <<<'PHP'
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
    });
PHP,
                        ],
                    ],
                ],
                [
                    'id' => 'restful-resource-controllers',
                    'level' => 2,
                    'heading' => 'RESTful Resource Controllers',
                    'lead' => 'Register all 7 standard CRUD actions in a single line with Route::resource().',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'routes/web.php',
                            'code' => <<<'PHP'
use App\Http\Controllers\TaskController;

Route::resource('tasks', TaskController::class);
PHP,
                        ],
                        [
                            'type' => 'table',
                            'headers' => ['Verb', 'URI', 'Action', 'Route Name'],
                            'rows' => [
                                ['GET', '/tasks', 'index', 'tasks.index'],
                                ['GET', '/tasks/create', 'create', 'tasks.create'],
                                ['POST', '/tasks', 'store', 'tasks.store'],
                                ['GET', '/tasks/{task}', 'show', 'tasks.show'],
                                ['GET', '/tasks/{task}/edit', 'edit', 'tasks.edit'],
                                ['PUT/PATCH', '/tasks/{task}', 'update', 'tasks.update'],
                                ['DELETE', '/tasks/{task}', 'destroy', 'tasks.destroy'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function viewsBladeAndVite(): array
    {
        return [
            'slug' => 'views-blade-and-vite',
            'nav_label' => 'Views, Blade & Vite',
            'title' => 'Views, Blade Templating Engine & Vite',
            'summary' => 'Build clean, XSS-safe UIs using Blade directives, template inheritance, reusable components with slots and props, and compile Tailwind CSS & JS via Vite.',
            'sections' => [
                [
                    'id' => 'escaped-output-and-directives',
                    'level' => 2,
                    'heading' => 'Escaped Output & Core Directives',
                    'lead' => 'Blade compiles to plain PHP and caches the result for zero runtime overhead.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Double curly braces {{ $value }} automatically pass output through htmlspecialchars() to prevent XSS attacks. Use Blade control directives to keep templates readable without raw PHP tags.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'html',
                            'filename' => 'resources/views/tasks/index.blade.php',
                            'code' => <<<'BLADE'
@auth
    <p>Welcome back, {{ auth()->user()->name }}</p>
@endauth

@forelse ($tasks as $task)
    <div class="p-4 border rounded">
        <h3>{{ $task->title }}</h3>
        @if ($task->is_done)
            <span class="text-green-500">Completed</span>
        @else
            <span class="text-amber-500">In Progress</span>
        @endif
    </div>
@empty
    <p class="text-zinc-500">No tasks yet. Create your first one!</p>
@endforelse
BLADE,
                        ],
                    ],
                ],
                [
                    'id' => 'template-inheritance',
                    'level' => 2,
                    'heading' => 'Template Inheritance (@extends & @yield)',
                    'lead' => 'Define a shared master layout and inject page-specific content with @section.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'html',
                            'filename' => 'resources/views/layouts/app.blade.php',
                            'code' => <<<'BLADE'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Workshop App')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-zinc-950 text-zinc-100">
    <main class="max-w-4xl mx-auto py-10">
        @yield('content')
    </main>
</body>
</html>
BLADE,
                        ],
                    ],
                ],
                [
                    'id' => 'reusable-blade-components',
                    'level' => 2,
                    'heading' => 'Reusable Blade Components (Props & Slots)',
                    'lead' => 'Encapsulate buttons, alerts, and cards into anonymous or class-based components.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'html',
                            'filename' => 'resources/views/components/alert.blade.php',
                            'code' => <<<'BLADE'
@props(['type' => 'info', 'title' => null])

@php
    $styles = match ($type) {
        'error' => 'border-red-500/40 bg-red-500/10 text-red-200',
        'success' => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-200',
        default => 'border-zinc-700 bg-zinc-900 text-zinc-200',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg border p-4 {$styles}"]) }}>
    @if ($title)
        <p class="font-semibold mb-1">{{ $title }}</p>
    @endif
    {{ $slot }}
</div>
BLADE,
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Use the component anywhere in your views with <x-alert type="success" title="Saved">Your task was created.</x-alert>.',
                        ],
                    ],
                ],
                [
                    'id' => 'vite-and-tailwind',
                    'level' => 2,
                    'heading' => 'Compiling Tailwind CSS & JS via Vite',
                    'lead' => 'Instant Hot Module Replacement (HMR) during development and hashed production bundles.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Terminal',
                            'code' => <<<'BASH'
npm install
npm run dev     # Starts Vite dev server with live HMR
npm run build   # Compiles minified assets into public/build/
BASH,
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function databasesMigrationsSeeders(): array
    {
        return [
            'slug' => 'databases-migrations-seeders',
            'nav_label' => 'Databases, Migrations & Seeders',
            'title' => 'Databases, Migrations, Seeders & Factories',
            'summary' => 'Configure SQLite, MySQL, or PostgreSQL via .env, write version-controlled schema migrations with indexes and foreign keys, and populate realistic data with Faker factories and seeders.',
            'sections' => [
                [
                    'id' => 'connecting-via-env',
                    'level' => 2,
                    'heading' => 'Connecting MySQL, PostgreSQL & SQLite via .env',
                    'lead' => 'Switch database engines without touching application code.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Laravel ships with SQLite configured out of the box for instant prototyping. To switch to MySQL or PostgreSQL, update your .env credentials and run php artisan migrate.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'ini',
                            'filename' => '.env',
                            'code' => <<<'ENV'
# Zero-config SQLite (default)
DB_CONNECTION=sqlite

# Or switch to MySQL / PostgreSQL
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=workshop
# DB_USERNAME=root
# DB_PASSWORD=
ENV,
                        ],
                    ],
                ],
                [
                    'id' => 'version-controlled-migrations',
                    'level' => 2,
                    'heading' => 'Version-Controlled Migrations',
                    'lead' => 'Define columns, modifiers, indexes, and foreign key constraints in PHP.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'database/migrations/2026_01_01_000001_create_tasks_table.php',
                            'code' => <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('due_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
PHP,
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Migration Commands',
                            'code' => <<<'BASH'
php artisan migrate                 # Run pending migrations
php artisan migrate:rollback        # Roll back the last batch
php artisan migrate:fresh --seed    # Drop all tables, re-migrate, and seed
BASH,
                        ],
                    ],
                ],
                [
                    'id' => 'factories-and-seeders',
                    'level' => 2,
                    'heading' => 'Faker Factories & Database Seeders',
                    'lead' => 'Generate realistic test datasets in seconds.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'database/factories/TaskFactory.php',
                            'code' => <<<'PHP'
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => fake()->randomElement(['open', 'in_progress', 'done']),
            'due_at' => fake()->dateTimeBetween('now', '+2 weeks'),
        ];
    }
}
PHP,
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'database/seeders/DatabaseSeeder.php',
                            'code' => <<<'PHP'
<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demoUser = User::factory()->create([
            'name' => 'Workshop Student',
            'email' => 'student@example.com',
        ]);

        Task::factory()->count(15)->for($demoUser)->create();
    }
}
PHP,
                        ],
                        [
                            'type' => 'callout',
                            'variant' => 'note',
                            'title' => 'Ready for Week 2',
                            'text' => 'With your schema migrated and seeded, you are ready for Week 2 where we dive into Eloquent relationships, form validation, and authentication.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
