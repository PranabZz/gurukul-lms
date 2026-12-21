<?php

namespace App\Controllers\Dashboard;

use App\Docs\Curriculum;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;
use App\Models\Users;
use App\Services\Access;
use App\Services\Dashboards;
use Sphp\Auth\Auth;
use Sphp\Core\ApiController;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * DashboardController — Admin-Controlled Gurukul Workspace
 */
class DashboardController extends ApiController
{
    public function index()
    {
        $this->renderWorkspace('dashboard');
    }

    public function courses()
    {
        if (Access::isAdmin(Auth::user())) {
            redirect('/dashboard', ['info' => 'Courses are run by their teachers. Admins manage users and roles.']);
            return;
        }
        $this->renderWorkspace('courses');
    }

    private function renderWorkspace(string $section): void
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $isAdmin = Access::isAdmin($user);
        $isTeacher = Access::isTeacher($user);
        $manager = $isAdmin || $isTeacher;

        $courses = [];
        $enrollments = [];
        $students = [];
        $enrollCounts = [];
        $studentEnrollCounts = [];
        $lessonCounts = [];
        $publishedLessonCounts = [];
        $enrolledCourseIds = [];
        $completedByCourse = [];
        $nextLessonSlugByCourse = [];
        $totalLessons = 0;
        $totalPublishedLessons = 0;
        $totalCompletions = 0;
        $allCompletions = [];

        try {
            LmsCourse::ensureDefaultCourse();
            Curriculum::ensureSeeded();

            $allCourses = LmsCourse::select(['*'], [], 'id ASC', 200);
            $enrollments = LmsEnrollment::select(['*'], [], 'id DESC', 2000);
            $allLessons = LmsLesson::select(['id', 'course_id', 'slug', 'is_published', 'sort_order'], [], 'sort_order ASC, id ASC', 2000);
            $students = Users::select(['id', 'name', 'email', 'role'], [], 'id ASC', 500);
            $totalLessons = count($allLessons);

            foreach ($enrollments as $enr) {
                $cid = (int) $enr['course_id'];
                $uid = (int) $enr['user_id'];
                $enrollCounts[$cid] = ($enrollCounts[$cid] ?? 0) + 1;
                $studentEnrollCounts[$uid] = ($studentEnrollCounts[$uid] ?? 0) + 1;
                if ($uid === $userId) {
                    $enrolledCourseIds[$cid] = true;
                }
            }

            $allCompletions = LmsLessonCompletion::select(['course_id', 'lesson_id', 'user_id', 'created_at'], [], 'id DESC', 5000);
            $totalCompletions = count($allCompletions);
            $userCompletedLessonIds = [];
            foreach ($allCompletions as $comp) {
                if ((int) $comp['user_id'] === $userId) {
                    $cid = (int) $comp['course_id'];
                    $completedByCourse[$cid] = ($completedByCourse[$cid] ?? 0) + 1;
                    $userCompletedLessonIds[(int) $comp['lesson_id']] = true;
                }
            }

            foreach ($allLessons as $l) {
                $cid = (int) ($l['course_id'] ?? 1);
                $isPub = (int) ($l['is_published'] ?? 1) === 1;
                if ($isPub) {
                    $totalPublishedLessons++;
                    $publishedLessonCounts[$cid] = ($publishedLessonCounts[$cid] ?? 0) + 1;
                }
                if ($manager || $isPub) {
                    $lessonCounts[$cid] = ($lessonCounts[$cid] ?? 0) + 1;
                }
                // Pick the first unfinished published lesson as "Continue" target for students
                if ($isPub && !isset($nextLessonSlugByCourse[$cid]) && !isset($userCompletedLessonIds[(int) $l['id']])) {
                    $nextLessonSlugByCourse[$cid] = $l['slug'];
                }
            }

            // Admins get platform totals only, teachers the ones they teach; students see published public courses + their enrolled private courses
            foreach ($allCourses as $c) {
                $cid = (int) $c['id'];
                $isPublished = (int) ($c['is_published'] ?? 1) === 1;
                $isPublic = ($c['visibility'] ?? 'public') === 'public';
                $visible = $isAdmin
                    || ($isTeacher && (int) ($c['teacher_id'] ?? 0) === $userId)
                    || (!$isTeacher && $isPublished && ($isPublic || isset($enrolledCourseIds[$cid])));
                if ($visible) {
                    $courses[] = $c;
                }
            }
        } catch (\Throwable) {
            // Graceful fallback when LMS tables are not present (e.g. isolated framework tests).
        }

        $publicCount = 0;
        $privateCount = 0;
        foreach ($courses as $c) {
            if (($c['visibility'] ?? 'public') === 'private') {
                $privateCount++;
            } else {
                $publicCount++;
            }
        }

        $stats = [
            'total_courses' => count($courses),
            'public_courses' => $publicCount,
            'private_courses' => $privateCount,
            'total_students' => count($students),
            'total_enrollments' => count($enrollments),
            'total_lessons' => $totalLessons,
            'published_lessons' => $totalPublishedLessons,
            'total_completions' => $totalCompletions,
            'my_enrolled' => count($enrolledCourseIds),
        ];

        // Daily activity for the last 30 days (supports 7D / 14D / 30D interactive switcher).
        $days30 = [];
        for ($i = 29; $i >= 0; $i--) {
            $days30[gmdate('Y-m-d', strtotime("-{$i} days"))] = ['enrollments' => 0, 'completions' => 0];
        }
        foreach (['enrollments' => $enrollments, 'completions' => $allCompletions] as $key => $rows) {
            foreach ($rows as $row) {
                $day = substr((string) ($row['created_at'] ?? ''), 0, 10);
                if (isset($days30[$day])) {
                    $days30[$day][$key]++;
                }
            }
        }
        $days14 = array_slice($days30, -14, null, true);
        $activity = [
            'labels' => array_map(fn ($d) => date('M j', strtotime($d)), array_keys($days14)),
            'enrollments' => array_column($days14, 'enrollments'),
            'completions' => array_column($days14, 'completions'),
        ];
        $activity30 = [
            'days' => array_keys($days30),
            'labels' => array_map(fn ($d) => date('M j', strtotime($d)), array_keys($days30)),
            'enrollments' => array_column($days30, 'enrollments'),
            'completions' => array_column($days30, 'completions'),
        ];

        $selectedCourseId = 0;
        $agenda = [];
        try {
            if ($isTeacher && $section === 'dashboard') {
                $allTeacherCourseIds = array_map(fn ($c) => (int) $c['id'], $courses);
                $requestedCourseId = (int) Request::query('course', 0);
                if ($requestedCourseId > 0 && in_array($requestedCourseId, $allTeacherCourseIds, true)) {
                    $selectedCourseId = $requestedCourseId;
                    $ids = [$selectedCourseId];
                } else {
                    $ids = $allTeacherCourseIds;
                }
                $agenda = Dashboards::teacher($ids) + ['charts' => Dashboards::teacherCharts($ids)];
            } elseif (!$manager && $section === 'dashboard') {
                $ids = array_map('intval', array_keys($enrolledCourseIds));
                $agenda = Dashboards::student($userId, $ids) + ['charts' => Dashboards::studentCharts($userId, $ids)];
            } elseif ($isAdmin && $section === 'dashboard') {
                $agenda = ['charts' => Dashboards::adminCharts(array_keys($days30))];
            }
        } catch (\Throwable) {
            // Classroom tables missing (e.g. isolated framework tests): dashboard still renders.
        }

        View::render('dashboard.php', [
            'section' => $section,
            'user' => $user,
            'isAdmin' => $isAdmin,
            'isTeacher' => $isTeacher,
            'selectedCourseId' => $selectedCourseId,
            'agenda' => $agenda,
            'stats' => $stats,
            'courses' => $courses,
            'enrollCounts' => $enrollCounts,
            'studentEnrollCounts' => $studentEnrollCounts,
            'lessonCounts' => $lessonCounts,
            'publishedLessonCounts' => $publishedLessonCounts,
            'enrolledCourseIds' => $enrolledCourseIds,
            'completedByCourse' => $completedByCourse,
            'nextLessonSlugByCourse' => $nextLessonSlugByCourse,
            'students' => $students,
            'activity' => $activity,
            'activity30' => $activity30,
        ]);
    }
}
