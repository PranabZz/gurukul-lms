<?php

namespace App\Docs;

use App\Models\LmsCourse;
use App\Models\LmsLesson;
use App\Services\LmsMarkdown;
use Throwable;

/**
 * S-PHP LMS Curriculum Registry (SQLite-backed & Admin-Controlled).
 *
 * Automatically seeds Week 1–4 into `lms_lessons` on first load if empty,
 * and allows admins to create, edit, reorder, publish/unpublish, or delete
 * any lesson from the course studio (/courses/{id}).
 */
class Curriculum
{
    /**
     * Static seed definitions for Weeks 1–4.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultWeeks(): array
    {
        return [
            Week1::definition(),
            Week2::definition(),
            Week3::definition(),
            Week4::definition(),
        ];
    }

    /**
     * Ensure `lms_lessons` has initial curriculum data when empty.
     */
    public static function ensureSeeded(): void
    {
        try {
            if (LmsLesson::count() > 0) {
                return;
            }

            $defaultCourse = LmsCourse::ensureDefaultCourse();
            $courseId = (int) ($defaultCourse['id'] ?? 1);

            $order = 1;
            foreach (self::defaultWeeks() as $week) {
                foreach ($week['pages'] as $page) {
                    $sections = $page['sections'] ?? [];
                    LmsLesson::create([
                        'course_id' => $courseId,
                        'week_id' => $week['id'],
                        'week_label' => $week['label'],
                        'short_label' => $week['short_label'],
                        'slug' => $page['slug'],
                        'nav_label' => $page['nav_label'] ?? $page['title'],
                        'title' => $page['title'],
                        'summary' => $page['summary'] ?? '',
                        'content_md' => LmsMarkdown::fromSections($sections),
                        'sections_json' => json_encode($sections, JSON_UNESCAPED_SLASHES),
                        'sort_order' => $order++,
                        'is_published' => 1,
                    ]);
                }
            }
        } catch (Throwable) {
            // Fallback to static definitions if DB table is not migrated yet.
        }
    }

    /**
     * Return all workshop weeks grouped from SQLite (or static fallback).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function weeks(bool $includeDrafts = false): array
    {
        try {
            self::ensureSeeded();
            $where = $includeDrafts ? [] : [['is_published', '=', 1]];
            $rows = LmsLesson::select(['*'], $where, 'sort_order ASC, id ASC', 500);

            if (!empty($rows)) {
                $grouped = [];
                foreach ($rows as $row) {
                    $weekId = $row['week_id'];
                    if (!isset($grouped[$weekId])) {
                        $grouped[$weekId] = [
                            'id' => $weekId,
                            'label' => $row['week_label'],
                            'short_label' => $row['short_label'],
                            'coming_soon' => false,
                            'pages' => [],
                        ];
                    }
                    $sections = json_decode((string) ($row['sections_json'] ?? '[]'), true);
                    $grouped[$weekId]['pages'][] = [
                        'id' => (int) $row['id'],
                        'slug' => $row['slug'],
                        'nav_label' => $row['nav_label'],
                        'title' => $row['title'],
                        'summary' => $row['summary'] ?? '',
                        'is_published' => (int) ($row['is_published'] ?? 1),
                        'sections' => is_array($sections) ? $sections : [],
                    ];
                }
                return array_values($grouped);
            }
        } catch (Throwable) {
            // Fallback below
        }

        return self::defaultWeeks();
    }

    public static function findWeek(string $weekId, bool $includeDrafts = false): ?array
    {
        foreach (self::weeks($includeDrafts) as $week) {
            if ($week['id'] === $weekId) {
                return $week;
            }
        }
        return null;
    }

    /**
     * @return array{week: array<string, mixed>, page: array<string, mixed>, prev: ?array<string, string>, next: ?array<string, string>}|null
     */
    public static function findPage(string $weekId, string $slug, bool $includeDrafts = false): ?array
    {
        $flat = self::flatPages($includeDrafts);
        foreach ($flat as $index => $entry) {
            if ($entry['week']['id'] === $weekId && $entry['page']['slug'] === $slug) {
                $prev = $flat[$index - 1] ?? null;
                $next = $flat[$index + 1] ?? null;

                return [
                    'week' => $entry['week'],
                    'page' => $entry['page'],
                    'prev' => $prev ? [
                        'title' => $prev['page']['title'],
                        'eyebrow' => $prev['week']['short_label'],
                        'url' => '/docs/' . $prev['week']['id'] . '/' . $prev['page']['slug'],
                    ] : null,
                    'next' => $next ? [
                        'title' => $next['page']['title'],
                        'eyebrow' => $next['week']['short_label'],
                        'url' => '/docs/' . $next['week']['id'] . '/' . $next['page']['slug'],
                    ] : null,
                ];
            }
        }

        return null;
    }

    public static function firstPageUrl(?string $weekId = null, bool $includeDrafts = false): string
    {
        foreach (self::weeks($includeDrafts) as $week) {
            if ($weekId !== null && $week['id'] !== $weekId) {
                continue;
            }
            if (!empty($week['pages'])) {
                return '/docs/' . $week['id'] . '/' . $week['pages'][0]['slug'];
            }
        }
        return '/docs/week-1/php-setup-and-ai-tooling';
    }

    /**
     * @return array<int, array{week: array<string, mixed>, page: array<string, mixed>}>
     */
    public static function flatPages(bool $includeDrafts = false): array
    {
        $flat = [];
        foreach (self::weeks($includeDrafts) as $week) {
            foreach ($week['pages'] as $page) {
                $flat[] = ['week' => $week, 'page' => $page];
            }
        }
        return $flat;
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function searchIndex(bool $includeDrafts = false): array
    {
        $items = [];
        foreach (self::weeks($includeDrafts) as $week) {
            foreach ($week['pages'] as $page) {
                $url = '/docs/' . $week['id'] . '/' . $page['slug'];
                $items[] = [
                    'title' => $page['title'],
                    'section' => $week['label'],
                    'summary' => $page['summary'] ?? '',
                    'url' => $url,
                    'type' => 'Page',
                ];
                foreach ($page['sections'] ?? [] as $section) {
                    if (!empty($section['id']) && !empty($section['heading'])) {
                        $items[] = [
                            'title' => $section['heading'],
                            'section' => $page['title'],
                            'summary' => $section['lead'] ?? '',
                            'url' => $url . '#' . $section['id'],
                            'type' => 'Section',
                        ];
                    }
                }
            }
        }
        return $items;
    }

    public static function toMarkdown(array $week, array $page): string
    {
        $lines = [];
        $lines[] = '# ' . $page['title'];
        $lines[] = '';
        $lines[] = '> ' . $week['label'];
        $lines[] = '';
        if (!empty($page['summary'])) {
            $lines[] = $page['summary'];
            $lines[] = '';
        }

        foreach ($page['sections'] ?? [] as $section) {
            $level = ($section['level'] ?? 2) === 3 ? '###' : '##';
            $lines[] = $level . ' ' . $section['heading'];
            $lines[] = '';
            foreach ($section['blocks'] ?? [] as $block) {
                switch ($block['type'] ?? 'paragraph') {
                    case 'paragraph':
                        $lines[] = $block['text'];
                        $lines[] = '';
                        break;
                    case 'list':
                        foreach ($block['items'] ?? [] as $item) {
                            $lines[] = '- ' . $item;
                        }
                        $lines[] = '';
                        break;
                    case 'code':
                        $lang = $block['lang'] ?? '';
                        $lines[] = '```' . $lang;
                        $lines[] = $block['code'];
                        $lines[] = '```';
                        $lines[] = '';
                        break;
                    case 'callout':
                        $title = $block['title'] ?? 'Note';
                        $lines[] = '> **' . $title . ':** ' . ($block['text'] ?? '');
                        $lines[] = '';
                        break;
                    case 'table':
                        $headers = $block['headers'] ?? [];
                        if (!empty($headers)) {
                            $lines[] = '| ' . implode(' | ', $headers) . ' |';
                            $lines[] = '| ' . implode(' | ', array_fill(0, count($headers), '---')) . ' |';
                            foreach ($block['rows'] ?? [] as $row) {
                                $lines[] = '| ' . implode(' | ', $row) . ' |';
                            }
                            $lines[] = '';
                        }
                        break;
                }
            }
        }

        return trim(implode("\n", $lines)) . "\n";
    }
}
