<?php

namespace App\Services;

use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use Sphp\Auth\Auth;

/**
 * Role and course-level authorization. Every course action checks here on the server;
 * hiding a button in a view is never the only guard.
 *
 * Roles (users.role): 'admin', 'teacher', 'user' (student).
 */
class Access
{
    public static function role(?array $user): string
    {
        $role = (string) ($user['role'] ?? 'user');
        return in_array($role, ['admin', 'teacher'], true) ? $role : 'user';
    }

    public static function isAdmin(?array $user): bool
    {
        return self::role($user) === 'admin';
    }

    public static function isTeacher(?array $user): bool
    {
        return self::role($user) === 'teacher';
    }

    /**
     * Only the course's own teacher manages it. Admins run the platform (users and roles)
     * and deliberately have no access to course content, students' work or grades.
     */
    public static function canManage(?array $user, array $course): bool
    {
        return $user !== null && self::isTeacher($user) && (int) ($course['teacher_id'] ?? 0) === (int) $user['id'];
    }

    public static function isEnrolled(int $userId, int $courseId): bool
    {
        return $userId > 0 && LmsEnrollment::findOne(['course_id' => $courseId, 'user_id' => $userId]) !== null;
    }

    /** Course hub access (classes, assignments, quizzes...): managers, or enrolled students of a published course. */
    public static function canParticipate(?array $user, array $course): bool
    {
        if (self::canManage($user, $course)) {
            return true;
        }
        return $user !== null
            && (int) ($course['is_published'] ?? 1) === 1
            && self::isEnrolled((int) $user['id'], (int) $course['id']);
    }

    /**
     * Load a course the current user may use, or redirect and return null.
     * $mode: 'manage' (teacher/admin) or 'participate' (manager or enrolled student).
     */
    public static function course(int $courseId, string $mode = 'manage'): ?array
    {
        $course = LmsCourse::findByID($courseId);
        $user = Auth::user();
        $ok = $course && ($mode === 'manage' ? self::canManage($user, $course) : self::canParticipate($user, $course));
        if (!$ok) {
            redirect('/dashboard', ['error' => $course ? 'You do not have access to that course.' : 'Course not found.']);
            return null;
        }
        return $course;
    }

    /** Courses the user teaches: [id => row]. */
    public static function teacherCourses(?array $user): array
    {
        if (!self::isTeacher($user)) {
            return [];
        }
        $out = [];
        foreach (LmsCourse::query()->where('teacher_id', (int) $user['id'])->orderBy('title')->limit(1000)->get() as $c) {
            $out[(int) $c['id']] = $c;
        }
        return $out;
    }

    /** Published courses a student is enrolled in: [id => row]. */
    public static function studentCourses(int $userId): array
    {
        $out = [];
        $rows = LmsCourse::query('c')
            ->select('c.*')
            ->join('lms_enrollments e', 'e.course_id', '=', 'c.id')
            ->where('e.user_id', $userId)
            ->where('c.is_published', 1)
            ->orderBy('c.title')
            ->get();
        foreach ($rows as $c) {
            $out[(int) $c['id']] = $c;
        }
        return $out;
    }

    /** Courses the signed-in user works with in the modules: taught (teacher) or enrolled (student). Admin: none. */
    public static function myCourses(?array $user): array
    {
        return match (self::role($user)) {
            'teacher' => self::teacherCourses($user),
            'user' => self::studentCourses((int) $user['id']),
            default => [],
        };
    }

    /** Enrolled students of a course (one query, no N+1). */
    public static function students(int $courseId): array
    {
        return LmsEnrollment::query('e')
            ->select('u.id', 'u.name', 'u.email', 'e.id AS enrollment_id')
            ->join('users u', 'u.id', '=', 'e.user_id')
            ->where('e.course_id', $courseId)
            ->orderBy('u.name')
            ->get();
    }
}
