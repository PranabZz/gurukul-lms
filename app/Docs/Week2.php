<?php

namespace App\Docs;

/**
 * Week 2: Eloquent ORM, Relationships, Auth & Phase 1 Blog Project
 */
class Week2
{
    public static function definition(): array
    {
        return [
            'id' => 'week-2',
            'label' => 'Week 2: Eloquent, Auth & Blog',
            'short_label' => 'WEEK 2 · ELOQUENT & AUTH',
            'coming_soon' => false,
            'pages' => [
                self::eloquentCrudSecurity(),
                self::relationshipsAndNPlusOne(),
                self::formsValidationAuth(),
                self::phase1BlogProject(),
            ],
        ];
    }

    private static function eloquentCrudSecurity(): array
    {
        return [
            'slug' => 'eloquent-crud-mass-assignment',
            'nav_label' => 'Eloquent ORM & Security',
            'title' => 'Eloquent ORM, CRUD & Mass-Assignment Security',
            'summary' => 'Configure $fillable/$guarded protection, perform CRUD queries with where(), find(), create(), and paginate(), build reusable query scopes, and audit mass-assignment vulnerabilities.',
            'sections' => [
                [
                    'id' => 'fillable-and-guarded',
                    'level' => 2,
                    'heading' => 'Mass-Assignment Protection ($fillable vs $guarded)',
                    'lead' => 'Never pass $request->all() directly into create() or update() without explicit allowlists.',
                    'blocks' => [
                        [
                            'type' => 'paragraph',
                            'text' => 'Mass-assignment vulnerabilities happen when a malicious user injects extra form fields like is_admin=1 or user_id=1. Always define $fillable on your Eloquent models and pass only validated input ($request->validated()).',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Models/Post.php',
                            'code' => <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'body',
        'published_at',
        'category_id',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
PHP,
                        ],
                    ],
                ],
                [
                    'id' => 'crud-and-pagination',
                    'level' => 2,
                    'heading' => 'CRUD Queries, Scopes & Pagination',
                    'lead' => 'Write expressive, readable database queries with Eloquent.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'eloquent-erd',
                            'caption' => 'Blog domain graph: User hasMany Posts, Post hasMany Comments, and Post belongsToMany Tags via post_tag.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Http/Controllers/PostController.php',
                            'code' => <<<'PHP'
// Paginated published posts using our reusable scope
$posts = Post::published()
    ->where('category_id', $categoryId)
    ->latest('published_at')
    ->paginate(12);

// Find or fail (returns 404 automatically)
$post = Post::findOrFail($id);

// Create safely from validated data
$post = $request->user()->posts()->create($request->validated());
PHP,
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function relationshipsAndNPlusOne(): array
    {
        return [
            'slug' => 'eloquent-relationships-n-plus-one',
            'nav_label' => 'Relationships & N+1 Prevention',
            'title' => 'Eloquent Relationships & N+1 Query Prevention',
            'summary' => 'Define and query hasOne/belongsTo, hasMany, and belongsToMany (pivot tables) relationships; eliminate N+1 bottlenecks using eager loading with() and apply Route Model Binding.',
            'sections' => [
                [
                    'id' => 'defining-relationships',
                    'level' => 2,
                    'heading' => 'hasOne, belongsTo, hasMany & belongsToMany',
                    'lead' => 'Model your domain graph cleanly with Eloquent relationship methods.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'eloquent-erd',
                            'caption' => 'Blog domain graph: User hasMany Posts, Post hasMany Comments, and Post belongsToMany Tags via post_tag.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Models/Post.php',
                            'code' => <<<'PHP'
public function author(): BelongsTo
{
    return $this->belongsTo(User::class, 'user_id');
}

public function comments(): HasMany
{
    return $this->hasMany(Comment::class);
}

public function tags(): BelongsToMany
{
    return $this->belongsToMany(Tag::class)->withTimestamps();
}
PHP,
                        ],
                    ],
                ],
                [
                    'id' => 'preventing-n-plus-one',
                    'level' => 2,
                    'heading' => 'Eager Loading with() & Route Model Binding',
                    'lead' => 'Avoid executing 101 queries for 100 posts by eager loading related models.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'eloquent-erd',
                            'caption' => 'Blog domain graph: User hasMany Posts, Post hasMany Comments, and Post belongsToMany Tags via post_tag.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Http/Controllers/PostController.php',
                            'code' => <<<'PHP'
// Eager load author, category, and comment count in 3 queries total
$posts = Post::with(['author:id,name', 'category:id,name', 'tags'])
    ->withCount('comments')
    ->latest()
    ->paginate(15);

// Implicit Route Model Binding (routes/web.php: /posts/{post:slug})
public function show(Post $post)
{
    $post->load(['author', 'comments.author', 'tags']);
    return view('posts.show', compact('post'));
}
PHP,
                        ],
                        [
                            'type' => 'callout',
                            'variant' => 'tip',
                            'title' => 'Catch N+1 Automatically in Local Dev',
                            'text' => 'Call Model::preventLazyLoading(! app()->isProduction()) inside AppServiceProvider::boot() so Laravel throws an exception whenever you forget with().',
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function formsValidationAuth(): array
    {
        return [
            'slug' => 'forms-validation-uploads-auth',
            'nav_label' => 'Forms, Uploads & Breeze Auth',
            'title' => 'Forms, Validation, File Uploads & Authentication',
            'summary' => 'Secure forms with @csrf, extract rules into Form Request classes, handle featured image uploads with storage:link and MIME checks, and implement auth/middleware with Laravel Breeze.',
            'sections' => [
                [
                    'id' => 'form-requests-and-uploads',
                    'level' => 2,
                    'heading' => 'Form Requests & Secure Image Uploads',
                    'lead' => 'Keep controllers thin by moving validation and authorization into dedicated Form Request classes.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'eloquent-erd',
                            'caption' => 'Blog domain graph: User hasMany Posts, Post hasMany Comments, and Post belongsToMany Tags via post_tag.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Http/Requests/StorePostRequest.php',
                            'code' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'exists:categories,id'],
            'body' => ['required', 'string', 'min:20'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
PHP,
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Expose Public Storage & Install Breeze',
                            'code' => <<<'BASH'
php artisan storage:link
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install && npm run build
php artisan migrate
BASH,
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function phase1BlogProject(): array
    {
        return [
            'slug' => 'phase-1-blog-and-policies',
            'nav_label' => 'Phase 1: Blog & Policies',
            'title' => 'Phase 1 Project: Simple Blog & Authorization Policies',
            'summary' => 'Build a complete Blog with Posts & Categories CRUD, public frontend search/filtering, comment submissions, and server-side PostPolicy/CommentPolicy enforcement.',
            'sections' => [
                [
                    'id' => 'blog-deliverables',
                    'level' => 2,
                    'heading' => 'Phase 1 Blog Deliverables',
                    'lead' => 'Combine everything from Weeks 1 & 2 into a real, multi-user blogging platform.',
                    'blocks' => [
                        [
                            'type' => 'list',
                            'items' => [
                                'Posts & Categories full CRUD with featured image uploads and pagination.',
                                'Public frontend with keyword search, category filter, and tag badges.',
                                'Authenticated comment submissions with owner-only edit/delete.',
                                'Server-side PostPolicy and CommentPolicy enforced in controllers and Blade (@can).',
                            ],
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Policies/PostPolicy.php',
                            'code' => <<<'PHP'
<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->is_admin;
    }
}
PHP,
                        ],
                    ],
                ],
            ],
        ];
    }
}
