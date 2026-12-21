<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsLesson extends Models
{
    protected $table = 'lms_lessons';

    protected $fillables = [
        'course_id',
        'week_id',
        'week_label',
        'short_label',
        'slug',
        'nav_label',
        'title',
        'summary',
        'content_md',
        'sections_json',
        'sort_order',
        'is_published',
    ];

    /**
     * Slug generated from the title, suffixed -2, -3... until unused. Slugs are never typed by users.
     */
    public static function uniqueSlug(string $title): string
    {
        $base = \App\Services\LmsMarkdown::slugify($title);
        $slug = $base;
        for ($i = 2; self::findOne(['slug' => $slug]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }
}
