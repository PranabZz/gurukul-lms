<?php

namespace App\Services;

use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;

/**
 * Tracks lesson completions in the PHP session for unauthenticated guests on public courses,
 * and seamlessly migrates that progress into the database once they sign in or register.
 */
class GuestProgress
{
    private const KEY = 'guest_completions';

    /** @return array<int, bool> Map of completed lessonId => true for a course. */
    public static function completedIds(int $courseId): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $raw = $_SESSION[self::KEY][$courseId] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $lid => $flag) {
            if ($flag) {
                $out[(int) $lid] = true;
            }
        }
        return $out;
    }

    /** Toggle completion for a guest on a public course; returns true if now completed. */
    public static function toggle(int $courseId, int $lessonId): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $current = self::completedIds($courseId);
        if (isset($current[$lessonId])) {
            unset($_SESSION[self::KEY][$courseId][$lessonId]);
            return false;
        }
        $_SESSION[self::KEY][$courseId][$lessonId] = true;
        return true;
    }

    /**
     * Persist any session-stored guest completions into DB for a newly signed-in / registered user,
     * and auto-enroll them in the corresponding published public courses.
     */
    public static function syncToUser(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $bucket = $_SESSION[self::KEY] ?? [];
        if (!is_array($bucket) || empty($bucket)) {
            return;
        }

        foreach ($bucket as $courseId => $lessonMap) {
            $cid = (int) $courseId;
            if (!is_array($lessonMap) || empty($lessonMap)) {
                continue;
            }
            $course = LmsCourse::findByID($cid);
            if (!$course || (int) ($course['is_published'] ?? 0) !== 1 || ($course['visibility'] ?? 'public') !== 'public') {
                continue;
            }

            if (!LmsEnrollment::findOne(['course_id' => $cid, 'user_id' => $userId])) {
                LmsEnrollment::create(['course_id' => $cid, 'user_id' => $userId]);
            }

            foreach (array_keys($lessonMap) as $lessonId) {
                $lid = (int) $lessonId;
                $lesson = LmsLesson::findByID($lid);
                if (!$lesson || (int) $lesson['course_id'] !== $cid || (int) ($lesson['is_published'] ?? 0) !== 1) {
                    continue;
                }
                if (!LmsLessonCompletion::findOne(['lesson_id' => $lid, 'user_id' => $userId])) {
                    LmsLessonCompletion::create([
                        'course_id' => $cid,
                        'lesson_id' => $lid,
                        'user_id' => $userId,
                    ]);
                }
            }
        }

        unset($_SESSION[self::KEY]);
    }

    /**
     * Accept only safe internal paths like /quizzes/5.
     * Blocks external URLs, protocol-relative //evil.com, backslash /\evil.com, and control characters.
     */
    public static function safeNext(?string $next): ?string
    {
        $next = trim((string) $next);
        if ($next === '' || !preg_match('~^/(?![/\\\\])[^\\\\\x00-\x1f\x7f]*$~', $next)) {
            return null;
        }
        $parts = parse_url($next);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])) {
            return null;
        }
        return $next;
    }

    /** Whether a signed-in student has completed 100% of a course's published lessons. */
    public static function userCompletedCourse(int $userId, int $courseId): array
    {
        $total = LmsLesson::query()->where('course_id', $courseId)->where('is_published', 1)->count();
        if ($total === 0) {
            return ['complete' => true, 'done' => 0, 'total' => 0];
        }
        $done = LmsLessonCompletion::query('c')
            ->join('lms_lessons l', 'l.id', '=', 'c.lesson_id')
            ->where('c.course_id', $courseId)->where('c.user_id', $userId)->where('l.is_published', 1)
            ->count();
        return ['complete' => $done >= $total, 'done' => $done, 'total' => $total];
    }
}
