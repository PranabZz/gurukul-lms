<?php

namespace App\Models;

use App\Services\LmsMarkdown;
use Sphp\Core\Models;

class LmsCourse extends Models
{
    protected $table = 'lms_courses';

    protected $fillables = [
        'title',
        'slug',
        'description',
        'thumbnail_url',
        'intro_video_url',
        'visibility',
        'is_published',
        'created_by',
        'teacher_id',
        'completion_quiz_id',
    ];

    /**
     * Validate a YouTube URL (watch, youtu.be, embed, shorts, live) and return a clean canonical URL, or null.
     */
    public static function sanitizeYoutubeUrl(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '' || mb_strlen($val) > 500) {
            return null;
        }
        $id = LmsMarkdown::youtubeId($val);
        return $id ? 'https://www.youtube.com/watch?v=' . $id : null;
    }

    /**
     * Extract a validated 11-character YouTube video ID from a stored course intro_video_url.
     */
    public static function youtubeId(?string $raw): ?string
    {
        $val = trim((string) $raw);
        return $val === '' ? null : LmsMarkdown::youtubeId($val);
    }

    /**
     * Validate a course thumbnail path or URL (allows local /img/... paths or https:// URLs only).
     */
    public static function sanitizeThumbnail(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '' || mb_strlen($val) > 500) {
            return null;
        }
        if (preg_match('~^/(?![/\\\\])[A-Za-z0-9._/\-]+$~', $val)) {
            return $val;
        }
        if (filter_var($val, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
            if ($scheme === 'https' || $scheme === 'http') {
                return $val;
            }
        }
        return null;
    }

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
            'thumbnail_url' => '/img/courses/laravel-workshop.jpg',
            'visibility' => 'public',
            'is_published' => 1,
            'created_by' => null,
        ]);

        return self::findOne(['slug' => 'laravel-workshop']) ?? [];
    }
}
