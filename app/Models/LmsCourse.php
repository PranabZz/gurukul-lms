<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsCourse extends Models
{
    protected $table = 'lms_courses';

    protected $fillables = [
        'title',
        'slug',
        'description',
        'visibility',
        'is_published',
        'created_by',
        'teacher_id',
        'completion_quiz_id',
    ];

    /**
     * Ensure the default public Laravel Workshop course exists in SQLite.
     */
    public static function ensureDefaultCourse(): array
    {
        $existing = self::findOne(['slug' => 'laravel-workshop']);
        if ($existing) {
            return $existing;
        }

        self::create([
            'title' => 'Laravel Full-Stack Workshop (4 Weeks)',
            'slug' => 'laravel-workshop',
            'description' => 'From PHP 8.3+, MVC, Blade & Eloquent to Filament CMS, Laravel AI SDK, and E-Commerce Capstone Deployment.',
            'visibility' => 'public',
            'is_published' => 1,
            'created_by' => null,
        ]);

        return self::findOne(['slug' => 'laravel-workshop']) ?? [];
    }
}
