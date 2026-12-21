<?php

namespace App\Controllers;

use App\Docs\Curriculum;
use App\Models\LmsAssignment;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;
use App\Models\LmsQuiz;
use App\Models\Users;
use App\Services\Access;
use App\Services\GuestProgress;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * Public Coursera-style Courses Catalog & Course Overview / Syllabus pages.
 */
class CatalogController extends Controller
{
    public function explore(): void
    {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: /catalog' . ($query !== '' ? '?' . $query : ''));
        exit;
    }

    /**
     * GET /catalog — Searchable, filterable Coursera-style course catalog.
     */
    public function index(): void
    {
        $user = Auth::check() ? Auth::user() : null;
        $userId = (int) ($user['id'] ?? 0);

        $courses = [];
        try {
            LmsCourse::ensureDefaultCourse();
            Curriculum::ensureSeeded();
            $courses = $this->loadCatalogCards($user);
        } catch (\Throwable) {
            // Graceful fallback if LMS tables are unavailable
        }

        $filters = [
            'q' => trim((string) Request::query('q', '')),
            'sort' => (string) Request::query('sort', 'popular'),
            'length' => (string) Request::query('length', ''),
            'feature' => (string) Request::query('feature', ''),
            'instructor' => (string) Request::query('instructor', ''),
            'enrollment' => (string) Request::query('enrollment', ''),
        ];

        $instructors = [];
        $lengthCounts = ['short' => 0, 'medium' => 0, 'long' => 0];
        $featureCounts = ['quizzes' => 0, 'assignments' => 0, 'final_quiz' => 0];
        $enrollmentCounts = ['enrolled' => 0, 'available' => 0];
        $totalLessons = 0;
        $totalEnrolled = 0;

        foreach ($courses as $card) {
            $name = $card['teacher_name'];
            $instructors[$name] = ($instructors[$name] ?? 0) + 1;
            $lengthCounts[$card['length_bucket']] = ($lengthCounts[$card['length_bucket']] ?? 0) + 1;
            if ($card['quiz_count'] > 0) {
                $featureCounts['quizzes']++;
            }
            if ($card['assignment_count'] > 0) {
                $featureCounts['assignments']++;
            }
            if ($card['has_final_quiz']) {
                $featureCounts['final_quiz']++;
            }
            if ($card['is_enrolled']) {
                $enrollmentCounts['enrolled']++;
            } else {
                $enrollmentCounts['available']++;
            }
            $totalLessons += $card['lesson_count'];
            $totalEnrolled += $card['enrolled_count'];
        }
        ksort($instructors);

        $filteredCourses = self::filterAndSort($courses, $filters);

        View::render('catalog/index.php', [
            'user' => $user,
            'isLoggedIn' => $userId > 0,
            'allCourses' => $courses,
            'courses' => $filteredCourses,
            'filters' => $filters,
            'instructors' => $instructors,
            'lengthCounts' => $lengthCounts,
            'featureCounts' => $featureCounts,
            'enrollmentCounts' => $enrollmentCounts,
            'catalogStats' => [
                'courses' => count($courses),
                'lessons' => $totalLessons,
                'enrollments' => $totalEnrolled,
            ],
        ]);
    }

    /**
     * GET /catalog/{slug} — Coursera-style Course Overview & Syllabus page.
     */
    public function show(string $slug): void
    {
        $course = LmsCourse::findOne(['slug' => $slug]);
        if (!$course) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $user = Auth::check() ? Auth::user() : null;
        $userId = (int) ($user['id'] ?? 0);
        $courseId = (int) $course['id'];
        $isManager = Access::canManage($user, $course);
        $isEnrolled = $userId > 0 && Access::isEnrolled($userId, $courseId);
        $isPublished = (int) ($course['is_published'] ?? 1) === 1;
        $isPublic = ($course['visibility'] ?? 'public') === 'public';

        if (!$isManager && (!$isPublished || (!$isPublic && !$isEnrolled))) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $lessonQuery = LmsLesson::query()->where('course_id', $courseId);
        if (!$isManager) {
            $lessonQuery->where('is_published', 1);
        }
        $lessons = $lessonQuery->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get();
        $modules = self::groupModules($lessons);
        $outcomes = self::extractLearningOutcomes($lessons, 6);

        $lessonIdSet = [];
        $publishedLessonIds = [];
        foreach ($lessons as $l) {
            $lid = (int) $l['id'];
            $lessonIdSet[$lid] = true;
            if ((int) ($l['is_published'] ?? 1) === 1) {
                $publishedLessonIds[$lid] = true;
            }
        }

        $completedIds = [];
        if ($userId > 0) {
            $rows = LmsLessonCompletion::query()
                ->select('lesson_id')
                ->where('course_id', $courseId)
                ->where('user_id', $userId)
                ->get();
            foreach ($rows as $row) {
                $lid = (int) $row['lesson_id'];
                if (isset($lessonIdSet[$lid])) {
                    $completedIds[$lid] = true;
                }
            }
        } else {
            foreach (GuestProgress::completedIds($courseId) as $lid => $_) {
                if (isset($publishedLessonIds[$lid])) {
                    $completedIds[$lid] = true;
                }
            }
        }

        $totalLessons = count($publishedLessonIds) ?: count($lessons);
        $completedCount = count(array_intersect_key($completedIds, $publishedLessonIds));
        $progressPct = $totalLessons > 0 ? min(100, (int) round(($completedCount / $totalLessons) * 100)) : 0;

        $firstLessonSlug = null;
        $nextLessonSlug = null;
        foreach ($lessons as $l) {
            if ((int) ($l['is_published'] ?? 1) !== 1 && !$isManager) {
                continue;
            }
            if ($firstLessonSlug === null) {
                $firstLessonSlug = $l['slug'];
            }
            if ($nextLessonSlug === null && !isset($completedIds[(int) $l['id']])) {
                $nextLessonSlug = $l['slug'];
            }
        }
        $targetSlug = $nextLessonSlug ?? $firstLessonSlug;
        $resumeUrl = '/learn/' . rawurlencode($course['slug']) . ($targetSlug ? '/' . rawurlencode($targetSlug) : '');

        $enrolledCount = LmsEnrollment::query()->where('course_id', $courseId)->count();
        $quizzes = LmsQuiz::query()
            ->select('id', 'title', 'kind', 'time_limit')
            ->where('course_id', $courseId)
            ->where('status', 'published')
            ->orderBy('id', 'ASC')
            ->get();
        $assignmentCount = LmsAssignment::query()
            ->where('course_id', $courseId)
            ->where('status', 'published')
            ->count();

        $completionQuiz = null;
        if (!empty($course['completion_quiz_id'])) {
            $cq = LmsQuiz::findByID((int) $course['completion_quiz_id']);
            if ($cq && (int) $cq['course_id'] === $courseId && ($cq['status'] === 'published' || $isManager)) {
                $completionQuiz = $cq;
            }
        }

        $teacher = !empty($course['teacher_id']) ? Users::findByID((int) $course['teacher_id']) : null;
        $teacherName = $teacher['name'] ?? 'Gurukul Faculty';
        $teacherCourseCount = 1;
        $teacherLearnerCount = $enrolledCount;
        if ($teacher) {
            $teacherCourseIds = array_map(
                'intval',
                LmsCourse::query()
                    ->where('teacher_id', (int) $teacher['id'])
                    ->where('is_published', 1)
                    ->pluck('id')
            );
            if (!empty($teacherCourseIds)) {
                $teacherCourseCount = count($teacherCourseIds);
                $teacherLearnerCount = LmsEnrollment::query()
                    ->whereIn('course_id', $teacherCourseIds)
                    ->count('user_id', true);
            }
        }

        // Other public courses for "More courses to explore"
        $otherCourses = [];
        foreach ($this->loadCatalogCards($user) as $card) {
            if ((int) $card['id'] !== $courseId) {
                $otherCourses[] = $card;
            }
            if (count($otherCourses) >= 3) {
                break;
            }
        }

        View::render('catalog/show.php', [
            'user' => $user,
            'course' => $course,
            'modules' => $modules,
            'outcomes' => $outcomes,
            'completedIds' => $completedIds,
            'completedCount' => $completedCount,
            'totalLessons' => $totalLessons,
            'progressPct' => $progressPct,
            'resumeUrl' => $resumeUrl,
            'hasLessons' => !empty($lessons),
            'isManager' => $isManager,
            'isEnrolled' => $isEnrolled,
            'enrolledCount' => $enrolledCount,
            'quizzes' => $quizzes,
            'assignmentCount' => $assignmentCount,
            'completionQuiz' => $completionQuiz,
            'teacherName' => $teacherName,
            'teacherCourseCount' => $teacherCourseCount,
            'teacherLearnerCount' => $teacherLearnerCount,
            'otherCourses' => $otherCourses,
            'paletteIndex' => $courseId % 6,
        ]);
    }

    /**
     * Load enriched course cards visible to the current visitor (guest or signed-in user).
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadCatalogCards(?array $user): array
    {
        $userId = (int) ($user['id'] ?? 0);
        $isTeacher = Access::isTeacher($user);

        $allCourses = LmsCourse::query()->orderBy('id', 'ASC')->get();
        if (empty($allCourses)) {
            return [];
        }

        $enrolledCourseIds = [];
        $enrollCounts = [];
        foreach (LmsEnrollment::query()->select('course_id', 'user_id')->get() as $enr) {
            $cid = (int) $enr['course_id'];
            $enrollCounts[$cid] = ($enrollCounts[$cid] ?? 0) + 1;
            if ($userId > 0 && (int) $enr['user_id'] === $userId) {
                $enrolledCourseIds[$cid] = true;
            }
        }

        $visibleCourses = [];
        $visibleIds = [];
        foreach ($allCourses as $c) {
            $cid = (int) $c['id'];
            $isPublished = (int) ($c['is_published'] ?? 1) === 1;
            $isPublic = ($c['visibility'] ?? 'public') === 'public';
            $owns = $isTeacher && (int) ($c['teacher_id'] ?? 0) === $userId;

            if (($isPublished && ($isPublic || isset($enrolledCourseIds[$cid]))) || $owns) {
                $visibleCourses[] = $c;
                $visibleIds[] = $cid;
            }
        }

        if (empty($visibleIds)) {
            return [];
        }

        // Teachers map
        $teacherIds = array_values(array_unique(array_filter(array_map(fn ($c) => (int) ($c['teacher_id'] ?? 0), $visibleCourses))));
        $teacherMap = !empty($teacherIds)
            ? Users::query()->whereIn('id', $teacherIds)->pluck('name', 'id')
            : [];

        // Published lessons grouped by course
        $lessonsByCourse = [];
        $lessonRows = LmsLesson::query()
            ->select('id', 'course_id', 'week_id', 'week_label', 'slug', 'title', 'is_published')
            ->whereIn('course_id', $visibleIds)
            ->where('is_published', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();
        foreach ($lessonRows as $l) {
            $lessonsByCourse[(int) $l['course_id']][] = $l;
        }

        // Published quiz counts & published completion quiz IDs
        $quizCounts = [];
        $publishedQuizIds = [];
        $quizRows = LmsQuiz::query()
            ->select('id', 'course_id')
            ->whereIn('course_id', $visibleIds)
            ->where('status', 'published')
            ->get();
        foreach ($quizRows as $q) {
            $cid = (int) $q['course_id'];
            $quizCounts[$cid] = ($quizCounts[$cid] ?? 0) + 1;
            $publishedQuizIds[(int) $q['id']] = true;
        }

        // Published assignment counts
        $assignmentCounts = [];
        $assignmentRows = LmsAssignment::query()
            ->select('course_id')
            ->whereIn('course_id', $visibleIds)
            ->where('status', 'published')
            ->get();
        foreach ($assignmentRows as $a) {
            $cid = (int) $a['course_id'];
            $assignmentCounts[$cid] = ($assignmentCounts[$cid] ?? 0) + 1;
        }

        // Completed lessons for current user (or guest session)
        $userCompletedByCourse = [];
        if ($userId > 0) {
            $compRows = LmsLessonCompletion::query()
                ->select('course_id', 'lesson_id')
                ->whereIn('course_id', $visibleIds)
                ->where('user_id', $userId)
                ->get();
            foreach ($compRows as $comp) {
                $userCompletedByCourse[(int) $comp['course_id']][(int) $comp['lesson_id']] = true;
            }
        } else {
            foreach ($visibleIds as $cid) {
                $guestIds = GuestProgress::completedIds($cid);
                if (!empty($guestIds)) {
                    $userCompletedByCourse[$cid] = $guestIds;
                }
            }
        }

        $cards = [];
        foreach ($visibleCourses as $c) {
            $cid = (int) $c['id'];
            $courseLessons = $lessonsByCourse[$cid] ?? [];
            $lessonCount = count($courseLessons);

            $moduleLabels = [];
            $seenMods = [];
            $completedMap = $userCompletedByCourse[$cid] ?? [];
            $completedCount = 0;
            $nextSlug = null;

            foreach ($courseLessons as $l) {
                $label = trim((string) ($l['week_label'] ?: $l['week_id'] ?: 'Module'));
                $mKey = strtolower($label);
                if (!isset($seenMods[$mKey])) {
                    $seenMods[$mKey] = true;
                    $moduleLabels[] = $label;
                }
                if (isset($completedMap[(int) $l['id']])) {
                    $completedCount++;
                } elseif ($nextSlug === null) {
                    $nextSlug = $l['slug'];
                }
            }

            $progressPct = $lessonCount > 0 ? min(100, (int) round(($completedCount / $lessonCount) * 100)) : 0;
            $resumeUrl = '/learn/' . rawurlencode($c['slug']) . ($nextSlug ? '/' . rawurlencode($nextSlug) : '');
            $cqId = (int) ($c['completion_quiz_id'] ?? 0);

            $cards[] = [
                'id' => $cid,
                'title' => (string) $c['title'],
                'slug' => (string) $c['slug'],
                'description' => (string) ($c['description'] ?? ''),
                'thumbnail_url' => LmsCourse::sanitizeThumbnail($c['thumbnail_url'] ?? null),
                'visibility' => (string) ($c['visibility'] ?? 'public'),
                'is_published' => (int) ($c['is_published'] ?? 1) === 1,
                'created_at' => (string) ($c['created_at'] ?? ''),
                'teacher_name' => (string) ($teacherMap[(int) ($c['teacher_id'] ?? 0)] ?? 'Gurukul Faculty'),
                'lesson_count' => $lessonCount,
                'module_count' => count($moduleLabels),
                'module_labels' => $moduleLabels,
                'enrolled_count' => (int) ($enrollCounts[$cid] ?? 0),
                'quiz_count' => (int) ($quizCounts[$cid] ?? 0),
                'assignment_count' => (int) ($assignmentCounts[$cid] ?? 0),
                'has_final_quiz' => $cqId > 0 && isset($publishedQuizIds[$cqId]),
                'is_enrolled' => isset($enrolledCourseIds[$cid]),
                'is_manager' => Access::canManage($user, $c),
                'completed_count' => $completedCount,
                'progress_pct' => $progressPct,
                'resume_url' => $resumeUrl,
                'length_bucket' => self::lengthBucket($lessonCount),
                'palette_index' => $cid % 6,
            ];
        }

        return $cards;
    }

    public static function lengthBucket(int $lessonCount): string
    {
        if ($lessonCount <= 8) {
            return 'short';
        }
        if ($lessonCount <= 15) {
            return 'medium';
        }
        return 'long';
    }

    /**
     * Pure filter + sort pipeline for catalog cards.
     *
     * @param array<int, array<string, mixed>> $cards
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function filterAndSort(array $cards, array $filters): array
    {
        $q = strtolower(trim((string) ($filters['q'] ?? '')));
        $length = (string) ($filters['length'] ?? '');
        $feature = (string) ($filters['feature'] ?? '');
        $instructor = trim((string) ($filters['instructor'] ?? ''));
        $enrollment = (string) ($filters['enrollment'] ?? '');
        $sort = (string) ($filters['sort'] ?? 'popular');

        $out = array_values(array_filter($cards, function (array $c) use ($q, $length, $feature, $instructor, $enrollment): bool {
            if ($q !== '') {
                $haystack = strtolower(
                    ($c['title'] ?? '') . ' ' .
                    ($c['description'] ?? '') . ' ' .
                    ($c['teacher_name'] ?? '') . ' ' .
                    implode(' ', $c['module_labels'] ?? [])
                );
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            if (in_array($length, ['short', 'medium', 'long'], true) && ($c['length_bucket'] ?? '') !== $length) {
                return false;
            }
            if ($feature === 'quizzes' && (int) ($c['quiz_count'] ?? 0) <= 0) {
                return false;
            }
            if ($feature === 'assignments' && (int) ($c['assignment_count'] ?? 0) <= 0) {
                return false;
            }
            if ($feature === 'final_quiz' && empty($c['has_final_quiz'])) {
                return false;
            }
            if ($instructor !== '' && strcasecmp((string) ($c['teacher_name'] ?? ''), $instructor) !== 0) {
                return false;
            }
            if ($enrollment === 'enrolled' && empty($c['is_enrolled'])) {
                return false;
            }
            if ($enrollment === 'available' && !empty($c['is_enrolled'])) {
                return false;
            }
            return true;
        }));

        usort($out, function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'newest' => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')) ?: ((int) $b['id'] <=> (int) $a['id']),
                'lessons' => ((int) ($b['lesson_count'] ?? 0) <=> (int) ($a['lesson_count'] ?? 0)) ?: strcmp((string) $a['title'], (string) $b['title']),
                'title' => strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? '')),
                default => ((int) ($b['enrolled_count'] ?? 0) <=> (int) ($a['enrolled_count'] ?? 0))
                    ?: ((int) ($b['lesson_count'] ?? 0) <=> (int) ($a['lesson_count'] ?? 0))
                    ?: ((int) $a['id'] <=> (int) $b['id']),
            };
        });

        return $out;
    }

    /**
     * Group ordered lessons into Coursera-style syllabus modules.
     *
     * @param array<int, array<string, mixed>> $lessons
     * @return array<int, array{id:string,label:string,lessons:array<int,array<string,mixed>>}>
     */
    public static function groupModules(array $lessons): array
    {
        $modules = [];
        foreach ($lessons as $lesson) {
            $label = trim((string) ($lesson['week_label'] ?: $lesson['week_id'] ?: 'Module'));
            $key = strtolower($label);
            if (!isset($modules[$key])) {
                $modules[$key] = [
                    'id' => (string) ($lesson['week_id'] ?: $key),
                    'label' => $label,
                    'lessons' => [],
                ];
            }
            $modules[$key]['lessons'][] = $lesson;
        }
        return array_values($modules);
    }

    /**
     * Extract concise "What you'll learn" takeaways from real lesson summaries/titles.
     *
     * @param array<int, array<string, mixed>> $lessons
     * @return array<int, string>
     */
    public static function extractLearningOutcomes(array $lessons, int $limit = 6): array
    {
        $outcomes = [];
        $seen = [];
        foreach ($lessons as $l) {
            $raw = trim((string) ($l['summary'] ?? ''));
            $raw = trim($raw, " \t\n\r\0\x0B'\"");
            if ($raw === '') {
                $raw = trim((string) ($l['title'] ?? ''));
            }
            if ($raw === '') {
                continue;
            }
            $key = strtolower($raw);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $outcomes[] = $raw;
            if (count($outcomes) >= $limit) {
                break;
            }
        }
        return $outcomes;
    }
}
