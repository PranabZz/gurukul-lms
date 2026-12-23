<?php

namespace App\Controllers;

use App\Models\LmsAnnouncement;
use App\Models\LmsAssignment;
use App\Models\LmsAttendance;
use App\Models\LmsAttendanceLog;
use App\Models\LmsClassSession;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsSubmission;
use App\Models\Users;
use App\Services\Access;
use App\Services\GuestProgress;
use App\Services\LmsMarkdown;
use App\Services\LmsNotes;
use App\Services\Notify;
use App\Services\Uploads;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

class LmsCourseController extends Controller
{
    /**
     * Course studio (the course's teacher): manage lessons, modules, enrollments, and settings.
     */
    public function show(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId, 'participate');
        if (!$course) {
            return;
        }
        if (!Access::canManage(Auth::user(), $course)) {
            (new CourseHubController())->overview($course); // enrolled student view
            return;
        }

        $pages = LmsLesson::select(['*'], [['course_id', '=', $courseId]], 'sort_order ASC, id ASC', 500);
        $enrollments = LmsEnrollment::select(['*'], [['course_id', '=', $courseId]], 'id DESC', 500);
        $completions = LmsLessonCompletion::select(['user_id', 'lesson_id'], [['course_id', '=', $courseId]], 'id ASC', 5000);

        $completionsByUser = [];
        foreach ($completions as $comp) {
            $uid = (int) $comp['user_id'];
            $completionsByUser[$uid] = ($completionsByUser[$uid] ?? 0) + 1;
        }

        $publishedCount = 0;
        foreach ($pages as $p) {
            if ((int) ($p['is_published'] ?? 0) === 1) {
                $publishedCount++;
            }
        }

        $enrolledUserIds = [];
        $enrolledStudents = [];
        foreach ($enrollments as $enr) {
            $uid = (int) $enr['user_id'];
            $enrolledUserIds[$uid] = true;
            $student = Users::findByID($uid);
            if ($student) {
                $done = (int) ($completionsByUser[$uid] ?? 0);
                $pct = $publishedCount > 0 ? min(100, (int) round(($done / $publishedCount) * 100)) : 0;
                $enrolledStudents[] = [
                    'enrollment_id' => (int) $enr['id'],
                    'user_id' => $uid,
                    'name' => $student['name'] ?? 'Student',
                    'email' => $student['email'] ?? '',
                    'role' => $student['role'] ?? 'user',
                    'completed' => $done,
                    'progress_pct' => $pct,
                    'enrolled_at' => $enr['created_at'] ?? '',
                ];
            }
        }

        // Available users not yet enrolled (for quick dropdown enrollment)
        $availableUsers = [];
        // Only student accounts can be enrolled.
        foreach (Users::select(['id', 'name', 'email', 'role'], [['role', '=', 'user']], 'name ASC', 500) as $u) {
            if (!isset($enrolledUserIds[(int) $u['id']])) {
                $availableUsers[] = $u;
            }
        }

        $courseQuizzes = LmsQuiz::query()
            ->select('id', 'title', 'kind', 'status')
            ->where('course_id', $courseId)
            ->orderBy('id', 'DESC')
            ->get();

        View::render('courses/manage.php', [
            'course' => $course,
            'pages' => $pages,
            'courseQuizzes' => $courseQuizzes,
            'enrolledStudents' => $enrolledStudents,
            'availableUsers' => $availableUsers,
            'publishedCount' => $publishedCount,
            'draftCount' => count($pages) - $publishedCount,
            'user' => Auth::user(),
        ]);
    }

    /**
     * Teacher: create a course they teach.
     */
    public function store(): void
    {
        $v = Request::validate([
            'title' => 'required|string|min:2|max:180',
            'visibility' => 'required|in:public,private',
        ], $this->db);

        if (!$v['valid']) {
            redirect('/courses', ['error' => $v['first']]);
            return;
        }

        $title = trim((string) Request::input('title'));
        $slug = LmsMarkdown::slugify($title);

        if ($slug === '' || LmsCourse::findOne(['slug' => $slug])) {
            $slug .= '-' . substr((string) time(), -4);
        }

        $rawThumb = trim((string) Request::input('thumbnail_url', ''));
        $thumbnailUrl = LmsCourse::sanitizeThumbnail($rawThumb);
        if ($rawThumb !== '' && $thumbnailUrl === null) {
            redirect('/courses', ['error' => 'Thumbnail must be a /img/... path or an http(s) URL.']);
            return;
        }

        $thumbFile = Request::file('thumbnail_file');
        if ($thumbFile && ($thumbFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $saved = Uploads::storeCourseThumbnail($thumbFile, $slug);
            if (isset($saved['error'])) {
                redirect('/courses', ['error' => $saved['error']]);
                return;
            }
            $thumbnailUrl = $saved['url'];
        }

        $rawVideo = trim((string) Request::input('intro_video_url', ''));
        $introVideoUrl = LmsCourse::sanitizeYoutubeUrl($rawVideo);
        if ($rawVideo !== '' && $introVideoUrl === null) {
            redirect('/courses', ['error' => 'Intro video must be a valid YouTube URL (e.g. https://www.youtube.com/watch?v=...).']);
            return;
        }

        $user = Auth::user();
        $courseId = LmsCourse::create([
            'title' => $title,
            'slug' => $slug,
            'description' => trim((string) Request::input('description', '')),
            'thumbnail_url' => $thumbnailUrl,
            'intro_video_url' => $introVideoUrl,
            'visibility' => (string) Request::input('visibility', 'public'),
            'is_published' => 1,
            'created_by' => $user['id'] ?? null,
            'teacher_id' => (int) $user['id'],
        ]);

        redirect('/courses/' . $courseId, ['success' => "Course \"{$title}\" created."]);
    }

    /**
     * Admin: Update course settings.
     */
    public function update(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }

        $v = Request::validate([
            'title' => 'required|string|min:2|max:180',
            'visibility' => 'required|in:public,private',
        ], $this->db);

        if (!$v['valid']) {
            redirect('/courses/' . $courseId, ['error' => $v['first']]);
            return;
        }

        $rawQuizId = trim((string) Request::input('completion_quiz_id', ''));
        $completionQuizId = null;
        if ($rawQuizId !== '' && (int) $rawQuizId > 0) {
            $quiz = LmsQuiz::findByID((int) $rawQuizId);
            if (!$quiz || (int) $quiz['course_id'] !== $courseId) {
                redirect('/courses/' . $courseId, ['error' => 'Selected completion quiz does not belong to this course.']);
                return;
            }
            $completionQuizId = (int) $quiz['id'];
        }

        $rawThumb = trim((string) Request::input('thumbnail_url', ''));
        $thumbnailUrl = LmsCourse::sanitizeThumbnail($rawThumb);
        if ($rawThumb !== '' && $thumbnailUrl === null) {
            redirect('/courses/' . $courseId, ['error' => 'Thumbnail must be a /img/... path or an http(s) URL.']);
            return;
        }

        $thumbFile = Request::file('thumbnail_file');
        if ($thumbFile && ($thumbFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $saved = Uploads::storeCourseThumbnail($thumbFile, (string) ($course['slug'] ?? 'course'));
            if (isset($saved['error'])) {
                redirect('/courses/' . $courseId, ['error' => $saved['error']]);
                return;
            }
            $thumbnailUrl = $saved['url'];
        }

        $rawVideo = trim((string) Request::input('intro_video_url', ''));
        $introVideoUrl = LmsCourse::sanitizeYoutubeUrl($rawVideo);
        if ($rawVideo !== '' && $introVideoUrl === null) {
            redirect('/courses/' . $courseId, ['error' => 'Intro video must be a valid YouTube URL (e.g. https://www.youtube.com/watch?v=...).']);
            return;
        }

        $data = [
            'title' => trim((string) Request::input('title')),
            'description' => trim((string) Request::input('description', '')),
            'thumbnail_url' => $thumbnailUrl,
            'intro_video_url' => $introVideoUrl,
            'visibility' => (string) Request::input('visibility', 'public'),
            'completion_quiz_id' => $completionQuizId,
        ];
        LmsCourse::update($data, $courseId);

        redirect('/courses/' . $courseId, ['success' => 'Course settings saved.']);
    }

    /**
     * Admin: Toggle course published / draft status.
     */
    public function toggleCourse(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }
        $next = ((int) ($course['is_published'] ?? 1)) === 1 ? 0 : 1;
        LmsCourse::update(['is_published' => $next], $courseId);
        redirect('/courses/' . $courseId, ['success' => $next ? 'Course published.' : 'Course set to draft.']);
    }

    /**
     * Teacher: delete their course and all its lessons, enrollments, and completions.
     */
    public function destroy(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }

        // Classroom data. Explicit because SQLite does not enforce FK cascades unless enabled per connection.
        $subFiles = LmsSubmission::query('s')
            ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
            ->where('a.course_id', $courseId)->whereNotNull('s.pdf_path')
            ->pluck('s.pdf_path');
        $attFiles = LmsAssignment::query()
            ->where('course_id', $courseId)->whereNotNull('attachment_path')
            ->pluck('attachment_path');
        foreach ([...$subFiles, ...$attFiles] as $path) {
            Uploads::delete($path);
        }

        $sessionIds = LmsClassSession::query()->select('id')->where('course_id', $courseId);
        $assignmentIds = LmsAssignment::query()->select('id')->where('course_id', $courseId);
        $quizIds = LmsQuiz::query()->select('id')->where('course_id', $courseId);

        LmsLessonCompletion::query()->where('course_id', $courseId)->delete();
        LmsLesson::query()->where('course_id', $courseId)->delete();
        LmsEnrollment::query()->where('course_id', $courseId)->delete();
        LmsAttendanceLog::query()->whereIn('session_id', $sessionIds)->delete();
        LmsAttendance::query()->whereIn('session_id', $sessionIds)->delete();
        LmsClassSession::query()->where('course_id', $courseId)->delete();
        LmsSubmission::query()->whereIn('assignment_id', $assignmentIds)->delete();
        LmsAssignment::query()->where('course_id', $courseId)->delete();
        LmsQuizAttempt::query()->whereIn('quiz_id', $quizIds)->delete();
        LmsQuizQuestion::query()->whereIn('quiz_id', $quizIds)->delete();
        LmsQuiz::query()->where('course_id', $courseId)->delete();
        LmsAnnouncement::query()->where('course_id', $courseId)->delete();
        LmsCourse::delete($courseId);

        redirect('/courses', ['success' => 'Course deleted.']);
    }

    /**
     * Admin: Show Markdown + Rough.js Lesson Editor (Create).
     */
    public function createLesson(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }

        $nextOrder = LmsLesson::count([['course_id', '=', $courseId]]) + 1;
        $existingLessons = LmsLesson::select(['week_label'], [['course_id', '=', $courseId]], 'sort_order DESC, id DESC', 1);
        $defaultModule = $existingLessons[0]['week_label'] ?? 'Module 1';

        View::render('courses/lesson-editor.php', [
            'course' => $course,
            'lesson' => null,
            'defaultModule' => $defaultModule,
            'markdown' => "## Overview\n\nWrite your lesson in **Markdown** and embed hand-drawn Rough.js diagrams directly:\n\n```rough Request Lifecycle\ntitle: Request Lifecycle\ncanvas 720x210\nbox client \"Browser\" at 30,70 size 130,58 color #ff2d20\nbox app \"Gurukul\" at 250,70 size 150,58 color #38bdf8\nbox db \"SQLite DB\" at 490,70 size 140,58 color #10b981\narrow client -> app \"HTTP\"\narrow app -> db \"SQL\"\n```\n",
            'nextOrder' => $nextOrder,
            'user' => Auth::user(),
        ]);
    }

    /**
     * Admin: Store a new Markdown + Rough.js lesson.
     */
    public function storeLesson(string $id): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }

        $title = trim((string) Request::input('title', ''));
        $moduleLabel = trim((string) Request::input('week_label', 'Module 1')) ?: 'Module 1';
        if ($title === '') {
            redirect('/courses/' . $courseId . '/lessons/create', ['error' => 'Lesson title is required.']);
            return;
        }

        $weekId = LmsMarkdown::slugify($moduleLabel);
        $slug = LmsLesson::uniqueSlug($title);

        $contentMd = (string) Request::input('content_md', '');

        LmsLesson::create([
            'course_id' => $courseId,
            'week_id' => $weekId,
            'week_label' => $moduleLabel,
            'short_label' => strtoupper($moduleLabel),
            'slug' => $slug,
            'nav_label' => trim((string) Request::input('nav_label', $title)) ?: $title,
            'title' => $title,
            'summary' => trim((string) Request::input('summary', '')),
            'content_md' => $contentMd,
            'sections_json' => '[]',
            'sort_order' => (int) Request::input('sort_order', 100),
            'is_published' => Request::input('is_published') ? 1 : 0,
        ]);

        redirect('/courses/' . $courseId, ['success' => "Lesson \"{$title}\" created."]);
    }

    /**
     * Admin: Show Markdown + Rough.js Lesson Editor (Edit).
     */
    public function editLesson(string $id, string $lessonId): void
    {
        $courseId = (int) $id;
        $course = Access::course($courseId);
        if (!$course) {
            return;
        }
        $lesson = LmsLesson::findByID((int) $lessonId);
        if (!$lesson || (int) $lesson['course_id'] !== $courseId) {
            redirect('/courses/' . $courseId, ['error' => 'Lesson not found.']);
            return;
        }

        $markdown = (string) ($lesson['content_md'] ?? '');
        if (trim($markdown) === '') {
            $sections = json_decode((string) ($lesson['sections_json'] ?? '[]'), true);
            $markdown = is_array($sections) ? LmsMarkdown::fromSections($sections) : '';
        }

        View::render('courses/lesson-editor.php', [
            'course' => $course,
            'lesson' => $lesson,
            'defaultModule' => $lesson['week_label'] ?? 'Module 1',
            'markdown' => $markdown,
            'nextOrder' => (int) ($lesson['sort_order'] ?? 1),
            'user' => Auth::user(),
        ]);
    }

    /**
     * Admin: Update a Markdown + Rough.js lesson.
     */
    public function updateLesson(string $id, string $lessonId): void
    {
        $courseId = (int) $id;
        $lid = (int) $lessonId;
        if (!Access::course($courseId)) {
            return;
        }
        $lesson = LmsLesson::findByID($lid);
        if (!$lesson || (int) $lesson['course_id'] !== $courseId) {
            redirect('/courses/' . $courseId, ['error' => 'Lesson not found.']);
            return;
        }

        $title = trim((string) Request::input('title', ''));
        $moduleLabel = trim((string) Request::input('week_label', $lesson['week_label'] ?? 'Module 1')) ?: 'Module 1';
        if ($title === '') {
            redirect("/courses/{$courseId}/lessons/{$lid}/edit", ['error' => 'Lesson title is required.']);
            return;
        }

        $slug = $lesson['slug']; // fixed at creation so shared lesson links never break

        LmsLesson::update([
            'week_id' => LmsMarkdown::slugify($moduleLabel),
            'week_label' => $moduleLabel,
            'short_label' => strtoupper($moduleLabel),
            'slug' => $slug,
            'nav_label' => trim((string) Request::input('nav_label', $title)) ?: $title,
            'title' => $title,
            'summary' => trim((string) Request::input('summary', '')),
            'content_md' => (string) Request::input('content_md', ''),
            'sort_order' => (int) Request::input('sort_order', 0),
            'is_published' => Request::input('is_published') ? 1 : 0,
        ], $lid);

        redirect('/courses/' . $courseId, ['success' => "Lesson \"{$title}\" saved."]);
    }

    /**
     * Admin: Live Markdown + Rough.js HTML preview endpoint.
     */
    public function previewMarkdown(): void
    {
        header('Content-Type: application/json');
        $md = (string) Request::input('markdown', '');
        echo json_encode([
            'html' => LmsMarkdown::render($md),
            'toc' => LmsMarkdown::extractToc($md),
        ]);
    }

    /**
     * Quick add page (legacy compatibility).
     */
    public function storePage(string $id): void
    {
        $this->storeLesson($id);
    }

    public function togglePage(string $id, string $lessonId): void
    {
        $courseId = (int) $id;
        if (!Access::course($courseId)) {
            return;
        }
        $lesson = LmsLesson::findByID((int) $lessonId);
        if ($lesson && (int) $lesson['course_id'] === $courseId) {
            $next = ((int) $lesson['is_published']) === 1 ? 0 : 1;
            LmsLesson::update(['is_published' => $next], (int) $lessonId);
        }
        redirect('/courses/' . $courseId, ['success' => 'Lesson status updated.']);
    }

    public function deletePage(string $id, string $lessonId): void
    {
        $courseId = (int) $id;
        if (!Access::course($courseId)) {
            return;
        }
        $lid = (int) $lessonId;
        $lesson = LmsLesson::findByID($lid);
        if ($lesson && (int) $lesson['course_id'] === $courseId) {
            LmsLessonCompletion::query()->where('lesson_id', $lid)->delete();
            LmsLesson::delete($lid);
        }
        redirect('/courses/' . $courseId, ['success' => 'Lesson removed from course.']);
    }

    /**
     * Enroll a student (students can self-enroll in public courses; admins can enroll anyone).
     */
    public function enroll(): void
    {
        $courseId = (int) Request::input('course_id', 0);
        $course = LmsCourse::findByID($courseId);
        if (!$course) {
            redirect('/courses', ['error' => 'Selected course does not exist.']);
            return;
        }

        $current = Auth::user();
        // Managers (admin or the course's teacher) may enroll others; everyone else only themselves.
        $isAdmin = Access::canManage($current, $course);
        $email = trim((string) Request::input('student_email', ''));
        $selectedUserId = (int) Request::input('student_id', 0);

        if ($isAdmin && ($selectedUserId > 0 || $email !== '')) {
            $student = $selectedUserId > 0
                ? Users::findByID($selectedUserId)
                : Users::findByEmail($email);
            if (!$student || ($student['role'] ?? 'user') !== 'user') {
                redirect('/courses/' . $courseId, ['error' => 'No student account found matching that selection.']);
                return;
            }
            $userId = (int) $student['id'];
            $backUrl = '/courses/' . $courseId;
        } else {
            if (!$isAdmin && (($course['visibility'] ?? 'public') === 'private' || (int) ($course['is_published'] ?? 1) !== 1)) {
                redirect('/courses', ['error' => 'This course is not open for self-enrollment. Ask your teacher to enroll you.']);
                return;
            }
            $userId = (int) ($current['id'] ?? 0);
            $backUrl = '/learn/' . rawurlencode($course['slug']);
        }

        if ($userId <= 0) {
            redirect('/courses', ['error' => 'Unable to determine student to enroll.']);
            return;
        }

        if (LmsEnrollment::findOne(['course_id' => $courseId, 'user_id' => $userId])) {
            redirect($backUrl, ['info' => 'Student is already enrolled in this course.']);
            return;
        }

        LmsEnrollment::create(['course_id' => $courseId, 'user_id' => $userId]);
        Notify::user($userId, 'You are enrolled in ' . $course['title'] . '.', '/courses/' . $courseId);
        redirect($backUrl, ['success' => 'Enrolled successfully!']);
    }

    public function unenroll(string $id, string $enrollmentId): void
    {
        $courseId = (int) $id;
        if (!Access::course($courseId)) {
            return;
        }
        // Only remove an enrollment that belongs to this course.
        $enrollment = LmsEnrollment::findByID((int) $enrollmentId);
        if (!$enrollment || (int) $enrollment['course_id'] !== $courseId) {
            redirect('/courses/' . $courseId, ['error' => 'Enrollment not found in this course.']);
            return;
        }
        LmsEnrollment::delete((int) $enrollmentId);
        redirect('/courses/' . $courseId, ['success' => 'Student removed from course.']);
    }

    /**
     * Student LMS Course Player — redirect to first lesson of a course.
     */
    public function learnIndex(string $courseSlug): void
    {
        $course = LmsCourse::findOne(['slug' => $courseSlug]);
        if (!$course) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $user = Auth::check() ? Auth::user() : null;
        $isAdmin = Access::canManage($user, $course);
        if (!$this->canAccessCourse($course, $user, $isAdmin)) {
            $target = $user ? '/dashboard' : '/login';
            redirect($target, ['error' => 'This is a private course. Only enrolled students can access it.']);
            return;
        }

        $where = [['course_id', '=', (int) $course['id']]];
        if (!$isAdmin) {
            $where[] = ['is_published', '=', 1];
        }
        $lessons = LmsLesson::select(['slug'], $where, 'sort_order ASC, id ASC', 1);
        if (empty($lessons)) {
            if ($isAdmin) {
                redirect('/courses/' . (int) $course['id'] . '/lessons/create', ['info' => 'Add your first lesson to this course.']);
                return;
            }
            redirect('/courses', ['info' => 'This course has no published lessons yet.']);
            return;
        }

        header('Location: /learn/' . rawurlencode($course['slug']) . '/' . rawurlencode($lessons[0]['slug']));
        exit;
    }

    /**
     * Student LMS Course Player — render a lesson with Markdown + Rough.js diagrams & progress.
     */
    public function learnLesson(string $courseSlug, string $lessonSlug): void
    {
        $course = LmsCourse::findOne(['slug' => $courseSlug]);
        if (!$course) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $user = Auth::check() ? Auth::user() : null;
        $userId = (int) ($user['id'] ?? 0);
        $isAdmin = Access::canManage($user, $course);

        if (!$this->canAccessCourse($course, $user, $isAdmin)) {
            $target = $user ? '/dashboard' : '/login';
            redirect($target, ['error' => 'This is a private course. Only enrolled students can access it.']);
            return;
        }

        $courseId = (int) $course['id'];
        $where = [['course_id', '=', $courseId]];
        if (!$isAdmin) {
            $where[] = ['is_published', '=', 1];
        }
        $lessons = LmsLesson::select(['*'], $where, 'sort_order ASC, id ASC', 500);

        $currentIndex = null;
        foreach ($lessons as $idx => $l) {
            if ($l['slug'] === $lessonSlug) {
                $currentIndex = $idx;
                break;
            }
        }

        if ($currentIndex === null) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $lesson = $lessons[$currentIndex];
        $prevLesson = $lessons[$currentIndex - 1] ?? null;
        $nextLesson = $lessons[$currentIndex + 1] ?? null;

        // Group lessons by normalized module label so edited lessons stay in the same module
        $modules = CatalogController::groupModules($lessons);

        // Completion status: DB for signed-in users, session for guests on public courses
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
        $isEnrolled = false;
        if ($userId > 0) {
            $isEnrolled = LmsEnrollment::findOne(['course_id' => $courseId, 'user_id' => $userId]) !== null;
            foreach (LmsLessonCompletion::select(['lesson_id'], [['course_id', '=', $courseId], ['user_id', '=', $userId]], 'id ASC', 500) as $c) {
                $lid = (int) $c['lesson_id'];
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

        $completedPublished = count(array_intersect_key($completedIds, $publishedLessonIds));
        $totalPublished = count($publishedLessonIds);
        $isCourseComplete = $totalPublished > 0 && $completedPublished >= $totalPublished;

        // Teacher-configured completion quiz (shown when published, or to the course's teacher)
        $completionQuiz = null;
        if (!empty($course['completion_quiz_id'])) {
            $qRow = LmsQuiz::findByID((int) $course['completion_quiz_id']);
            if ($qRow && (int) $qRow['course_id'] === $courseId && ($qRow['status'] === 'published' || $isAdmin)) {
                $completionQuiz = $qRow;
            }
        }

        // Resolve Markdown (use content_md, or convert legacy sections_json)
        $markdown = (string) ($lesson['content_md'] ?? '');
        if (trim($markdown) === '') {
            $sections = json_decode((string) ($lesson['sections_json'] ?? '[]'), true);
            $markdown = is_array($sections) ? LmsMarkdown::fromSections($sections) : '';
        }

        // Get sticky notes 
        $lines_for_notes = LmsNotes::lineNumberOfStickyNotes($lesson['id'], $userId);

        View::render('courses/learn.php', [
            'course' => $course,
            'modules' => array_values($modules),
            'lesson' => $lesson,
            'renderedHtml' => LmsMarkdown::render($markdown, $lines_for_notes),
            'toc' => LmsMarkdown::extractToc($markdown),
            'prevLesson' => $prevLesson,
            'nextLesson' => $nextLesson,
            'completedIds' => $completedIds,
            'totalLessons' => $totalPublished ?: count($lessons),
            'completedCount' => $completedPublished,
            'isCourseComplete' => $isCourseComplete,
            'completionQuiz' => $completionQuiz,
            'isAdmin' => $isAdmin,
            'isEnrolled' => $isEnrolled,
            'user' => $user,
        ]);
    }

    /**
     * Toggle lesson completion for a signed-in student (DB) or a guest on a public course (session).
     */
    public function toggleComplete(string $courseSlug, string $lessonSlug): void
    {
        $course = LmsCourse::findOne(['slug' => $courseSlug]);
        $lesson = LmsLesson::findOne(['slug' => $lessonSlug]);
        $user = Auth::check() ? Auth::user() : null;
        $userId = (int) ($user['id'] ?? 0);

        if (!$course || !$lesson || (int) $lesson['course_id'] !== (int) $course['id']) {
            redirect('/courses', ['error' => 'Unable to update progress.']);
            return;
        }

        $courseId = (int) $course['id'];
        $lessonId = (int) $lesson['id'];
        $here = '/learn/' . rawurlencode($courseSlug) . '/' . rawurlencode($lessonSlug);
        $nextSlug = trim((string) Request::input('next_slug', ''));
        $target = $nextSlug !== '' ? '/learn/' . rawurlencode($courseSlug) . '/' . rawurlencode($nextSlug) : $here;

        // Guest flow: public published courses only, stored in session until they sign in / register.
        if ($userId <= 0) {
            if ((int) ($course['is_published'] ?? 0) !== 1 || ($course['visibility'] ?? 'public') !== 'public' || (int) ($lesson['is_published'] ?? 0) !== 1) {
                redirect('/login', ['error' => 'Please sign in to access this course.']);
                return;
            }

            $nowDone = GuestProgress::toggle($courseId, $lessonId);
            if (!$nowDone) {
                redirect($here, ['info' => 'Marked as incomplete.']);
                return;
            }

            $pubIds = array_map('intval', LmsLesson::query()->where('course_id', $courseId)->where('is_published', 1)->pluck('id'));
            $guestDone = array_intersect(array_keys(GuestProgress::completedIds($courseId)), $pubIds);
            $finished = !empty($pubIds) && count($guestDone) >= count($pubIds);

            if ($finished && !empty($course['completion_quiz_id'])) {
                redirect($here, ['success' => 'Course 100% complete! Sign in or create a free account to take the final quiz.']);
                return;
            }

            redirect($target, ['success' => $nextSlug !== '' ? 'Lesson completed! Moving to the next lesson.' : 'Lesson completed!']);
            return;
        }

        // Signed-in user flow
        $isManager = Access::canManage($user, $course);
        if (!$this->canAccessCourse($course, $user, $isManager) || (!$isManager && (int) ($lesson['is_published'] ?? 0) !== 1)) {
            redirect('/dashboard', ['error' => 'You do not have access to this lesson.']);
            return;
        }

        // Auto-enroll student on public course when marking a lesson complete
        if (($course['visibility'] ?? 'public') === 'public' && !LmsEnrollment::findOne(['course_id' => $courseId, 'user_id' => $userId])) {
            LmsEnrollment::create(['course_id' => $courseId, 'user_id' => $userId]);
        }

        $existing = LmsLessonCompletion::findOne([
            'lesson_id' => $lessonId,
            'user_id' => $userId,
        ]);

        if ($existing) {
            LmsLessonCompletion::delete((int) $existing['id']);
            redirect($here, ['info' => 'Marked as incomplete.']);
            return;
        }

        LmsLessonCompletion::create([
            'course_id' => $courseId,
            'lesson_id' => $lessonId,
            'user_id' => $userId,
        ]);

        $progress = GuestProgress::userCompletedCourse($userId, $courseId);
        if ($progress['complete'] && !empty($course['completion_quiz_id'])) {
            redirect($here, ['success' => 'Course 100% complete! The final quiz is now unlocked.']);
            return;
        }

        redirect($target, ['success' => $nextSlug !== '' ? 'Lesson completed! Moving to the next lesson.' : 'Lesson completed!']);
    }

    private function canAccessCourse(array $course, ?array $user, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return true;
        }
        if ((int) ($course['is_published'] ?? 1) !== 1) {
            return false;
        }
        if (($course['visibility'] ?? 'public') === 'public') {
            return true;
        }
        if (!$user) {
            return false;
        }
        return LmsEnrollment::findOne([
            'course_id' => (int) $course['id'],
            'user_id' => (int) $user['id'],
        ]) !== null;
    }
}
