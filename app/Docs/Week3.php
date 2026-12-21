<?php

namespace App\Docs;

/**
 * Week 3: Filament Admin Panel, Modular CMS & Laravel AI SDK
 */
class Week3
{
    public static function definition(): array
    {
        return [
            'id' => 'week-3',
            'label' => 'Week 3: Filament CMS & AI SDK',
            'short_label' => 'WEEK 3 · FILAMENT & AI',
            'coming_soon' => false,
            'pages' => [
                self::filamentSetupAndRbac(),
                self::formBuilderAndMedia(),
                self::tableBuilderAndCms(),
                self::laravelAiSdkAndTesting(),
            ],
        ];
    }

    private static function filamentSetupAndRbac(): array
    {
        return [
            'slug' => 'filament-setup-resources-rbac',
            'nav_label' => 'Filament Setup & RBAC',
            'title' => 'Filament Panel Setup, Core Resources & RBAC',
            'summary' => 'Install Filament Panels on the TALL stack, customize branding/navigation/global search, scaffold CRUD Resources (List, Create, Edit, View), and enforce roles & permissions.',
            'sections' => [
                [
                    'id' => 'installing-filament',
                    'level' => 2,
                    'heading' => 'Installing Filament & Scaffolding Resources',
                    'lead' => 'Ship a full-featured admin panel on Tailwind, Alpine, Laravel, and Livewire in minutes.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'filament-ai-stack',
                            'caption' => 'Filament Admin Panel (TALL Stack) with RBAC Policies and async Laravel AI SDK queue workers.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Terminal',
                            'code' => <<<'BASH'
composer require filament/filament:"^3.2" -W
php artisan filament:install --panels
php artisan make:filament-user

# Scaffold a complete CRUD Resource
php artisan make:filament-resource Post --view
BASH,
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Pair Filament with spatie/laravel-permission (or Filament Shield) and standard Laravel Policies so editors, authors, and super-admins only see and mutate resources they are authorized to manage.',
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function formBuilderAndMedia(): array
    {
        return [
            'slug' => 'form-builder-reactive-media',
            'nav_label' => 'Form Builder & Media',
            'title' => 'Form Builder, Reactive Schemas & Centralized Media',
            'summary' => 'Build rich forms with TextInput, Select, RichEditor, DatePicker, Toggle, FileUpload, Section, Tabs, and Wizard; add live() reactive dependencies and reusable polymorphic media attachments.',
            'sections' => [
                [
                    'id' => 'reactive-form-schema',
                    'level' => 2,
                    'heading' => 'Reactive Schemas with live()',
                    'lead' => 'Auto-generate slugs and dynamically update dependent fields without writing custom JavaScript.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Filament/Resources/PostResource.php',
                            'code' => <<<'PHP'
use Filament\Forms\Components\{Section, TextInput, Select, RichEditor, DatePicker, Toggle, FileUpload};
use Filament\Forms\Set;
use Illuminate\Support\Str;

Section::make('Article Details')
    ->columns(2)
    ->schema([
        TextInput::make('title')
            ->required()
            ->live(onBlur: true)
            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
        TextInput::make('slug')->required()->unique(ignoreRecord: true),
        Select::make('category_id')->relationship('category', 'name')->searchable()->preload(),
        DatePicker::make('published_at'),
        RichEditor::make('body')->columnSpanFull()->required(),
        FileUpload::make('featured_image')->image()->directory('posts'),
        Toggle::make('is_featured')->default(false),
    ]);
PHP,
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function tableBuilderAndCms(): array
    {
        return [
            'slug' => 'table-builder-filters-cms',
            'nav_label' => 'Tables, Filters & CMS',
            'title' => 'Table Builder, Filters & Relationship Managers',
            'summary' => 'Configure TextColumn, IconColumn, ImageColumn, badges, select/ternary filters, bulk actions, embedded RelationManagers, dynamic CMS pages, and cached navigation menus.',
            'sections' => [
                [
                    'id' => 'table-columns-and-filters',
                    'level' => 2,
                    'heading' => 'Columns, Badges, Filters & RelationManagers',
                    'lead' => 'Give editors fast search, filtering, bulk publishing, and inline comment management.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Filament/Resources/PostResource.php',
                            'code' => <<<'PHP'
use Filament\Tables\Columns\{ImageColumn, TextColumn, IconColumn};
use Filament\Tables\Filters\{SelectFilter, TernaryFilter};

$table
    ->columns([
        ImageColumn::make('featured_image')->circular(),
        TextColumn::make('title')->searchable()->sortable(),
        TextColumn::make('category.name')->badge(),
        IconColumn::make('is_featured')->boolean(),
        TextColumn::make('published_at')->dateTime()->sortable(),
    ])
    ->filters([
        SelectFilter::make('category')->relationship('category', 'name'),
        TernaryFilter::make('is_featured'),
    ]);
PHP,
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Generate embedded RelationManagers with php artisan make:filament-relation-manager PostResource comments body, and cache dynamic CMS navigation menus with Cache::remember() invalidated on menu save.',
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function laravelAiSdkAndTesting(): array
    {
        return [
            'slug' => 'laravel-ai-sdk-mailables-testing',
            'nav_label' => 'Laravel AI SDK & Testing',
            'title' => 'Laravel AI SDK, Mailables & Automated Testing',
            'summary' => 'Build a 1-click AI SEO & Summary Generator using laravel/ai and async queues, add contact forms with SMTP/Mailtrap and SoftDeletes, and refactor into Action/Service classes with Pest/PHPUnit tests.',
            'sections' => [
                [
                    'id' => 'ai-seo-generator',
                    'level' => 2,
                    'heading' => '1-Click AI SEO & Summary Generator',
                    'lead' => 'Dispatch AI generation to a background queue so the admin panel stays snappy.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Jobs/GeneratePostSeoJob.php',
                            'code' => <<<'PHP'
<?php

namespace App\Jobs;

use App\Models\Post;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GeneratePostSeoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Post $post) {}

    public function handle(): void
    {
        // Invoke Laravel AI SDK agent/prompt to produce meta_title, meta_description, and summary
        // Persist generated fields back to $this->post
    }
}
PHP,
                        ],
                        [
                            'type' => 'callout',
                            'variant' => 'note',
                            'title' => 'Testing with Pest / PHPUnit',
                            'text' => 'Use Queue::fake() and Mail::fake() in your feature tests to assert that AI jobs and contact form Mailables are dispatched without hitting external APIs.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
