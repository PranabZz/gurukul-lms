<?php

namespace App\Controllers;

use App\Models\LmsAssignment;
use App\Models\LmsEnrollment;
use App\Models\LmsSubmission;
use App\Services\Access;
use App\Services\Dt;
use App\Services\Notify;
use App\Services\Uploads;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * Assignments module (independent of course pages; every assignment belongs to one course).
 * Submission status: submitted | graded | returned (sent back for revision).
 */
class AssignmentController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $courses = Access::myCourses($user);
        if (Access::isAdmin($user)) {
            redirect('/dashboard', ['info' => 'Assignments are managed by each course\'s teacher.']);
            return;
        }
        $course = (int) Request::query('course', 0);
        $q = trim((string) Request::query('q', ''));
        $ids = $course && isset($courses[$course]) ? [$course] : array_keys($courses);

        if (Access::isTeacher($user)) {
            $rows = LmsAssignment::query('a')
                ->select('a.*', 'c.title AS course_title')
                ->selectSub(LmsEnrollment::query('e')->select('COUNT(*)')->whereColumn('e.course_id', '=', 'a.course_id'), 'enrolled')
                ->selectSub(LmsSubmission::query('s')->select('COUNT(*)')->whereColumn('s.assignment_id', '=', 'a.id'), 'submitted')
                ->selectSub(LmsSubmission::query('s')->select('COUNT(*)')->whereColumn('s.assignment_id', '=', 'a.id')->where('s.status', 'submitted'), 'to_grade')
                ->selectSub(LmsSubmission::query('s')->select('COUNT(*)')->whereColumn('s.assignment_id', '=', 'a.id')->where('s.is_late', 1), 'late')
                ->join('lms_courses c', 'c.id', '=', 'a.course_id')
                ->whereIn('a.course_id', $ids)
                ->orderBy('a.due_at', 'DESC')
                ->get();
            $rows = array_values(array_filter($rows, fn ($r) => $q === '' || stripos($r['title'], $q) !== false));
            $buckets = [
                'all' => $rows,
                'grading' => array_filter($rows, fn ($r) => (int) $r['to_grade'] > 0),
                'open' => array_filter($rows, fn ($r) => $r['status'] === 'published' && !Dt::isPast($r['due_at'])),
                'closed' => array_filter($rows, fn ($r) => $r['status'] === 'published' && Dt::isPast($r['due_at'])),
                'draft' => array_filter($rows, fn ($r) => $r['status'] === 'draft'),
            ];
            $status = isset($buckets[(string) Request::query('status')]) ? (string) Request::query('status') : 'all';
            View::render('assignments/teacher-index.php', [
                'courses' => $courses, 'course' => $course, 'q' => $q, 'status' => $status,
                'buckets' => $buckets, 'rows' => array_values($buckets[$status]),
                'recent' => array_slice(array_values(array_filter($buckets['closed'], fn ($r) => (int) $r['to_grade'] === 0)), 0, 5),
            ]);
            return;
        }

        // Student: own work only.
        $rows = LmsAssignment::query('a')
            ->select('a.*', 'c.title AS course_title', 's.id AS sub_id', 's.status AS sub_status', 's.submitted_at', 's.is_late', 's.marks', 's.grade_published', 's.feedback')
            ->join('lms_courses c', 'c.id', '=', 'a.course_id')
            ->leftJoin('lms_submissions s', fn ($on) => $on->whereColumn('s.assignment_id', '=', 'a.id')->where('s.user_id', (int) $user['id']))
            ->whereIn('a.course_id', $ids)->where('a.status', 'published')
            ->orderBy('a.due_at')
            ->get();
        $rows = array_values(array_filter($rows, fn ($r) => $q === '' || stripos($r['title'], $q) !== false));
        $buckets = ['todo' => [], 'overdue' => [], 'submitted' => [], 'graded' => []];
        foreach ($rows as $r) {
            $buckets[self::studentBucket($r)][] = $r;
        }
        $status = isset($buckets[(string) Request::query('status')]) ? (string) Request::query('status') : 'todo';
        View::render('assignments/student-index.php', [
            'courses' => $courses, 'course' => $course, 'q' => $q, 'status' => $status, 'buckets' => $buckets,
        ]);
    }

    /** Which tab a student's assignment belongs in. $r: assignment row + sub_status/grade_published of their submission. */
    public static function studentBucket(array $r, ?int $now = null): string
    {
        $now ??= time();
        $open = empty($r['sub_status']) || $r['sub_status'] === 'returned';
        return match (true) {
            $open && strtotime($r['due_at']) < $now => 'overdue',
            $open => 'todo',
            $r['sub_status'] === 'graded' && (int) $r['grade_published'] === 1 => 'graded',
            default => 'submitted',
        };
    }

    public function create(): void
    {
        $courses = Access::teacherCourses(Auth::user());
        if (!$courses) {
            redirect('/courses', ['info' => 'Create a course first, then add assignments to it.']);
            return;
        }
        View::render('assignments/create.php', [
            'courses' => $courses,
            'course' => (int) Request::query('course', array_key_first($courses)),
            'templates' => LmsAssignment::query('a')
                ->select('a.id', 'a.title', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 'a.course_id')
                ->whereIn('a.course_id', array_keys($courses))
                ->orderBy('a.id', 'DESC')->limit(50)->get(),
        ]);
    }

    public function store(): void
    {
        $course = Access::course((int) Request::input('course_id', 0));
        if (!$course) {
            return;
        }
        $data = $this->validated('/assignments/new?course=' . (int) $course['id']);
        if (!$data) {
            return;
        }
        if (Request::file('attachment')) {
            $up = Uploads::storePdf(Request::file('attachment'));
            if (isset($up['error'])) {
                redirect('/assignments/new?course=' . (int) $course['id'], ['error' => 'Reference PDF: ' . $up['error']]);
                return;
            }
            $data['attachment_path'] = $up['path'];
            $data['attachment_name'] = $up['name'];
        }
        $publish = Request::input('status') === 'published';
        $id = LmsAssignment::create($data + [
            'course_id' => (int) $course['id'],
            'status' => $publish ? 'published' : 'draft',
            'created_by' => (int) Auth::user()['id'],
            'created_at' => Dt::now(),
        ]);
        if ($publish) {
            $this->announce($course, $data['title'], $data['due_at'], $id);
        }
        redirect("/assignments/{$id}", ['success' => $publish ? 'Assignment published. Students have been notified.' : 'Draft saved. Students cannot see it until you publish.']);
    }

    public function show(string $id): void
    {
        [$course, $a] = $this->load($id, 'participate');
        if (!$a) {
            return;
        }
        $user = Auth::user();
        if (!Access::canManage($user, $course)) {
            $mine = LmsSubmission::findOne(['assignment_id' => (int) $a['id'], 'user_id' => (int) $user['id']]);
            if ($mine && !(int) $mine['grade_published']) {
                $mine['marks'] = null; // hidden until the teacher publishes
                $mine['feedback'] = $mine['status'] === 'returned' ? $mine['feedback'] : null;
            }
            View::render('assignments/student-show.php', [
                'course' => $course, 'a' => $a, 'mine' => $mine, 'canSubmit' => self::canSubmit($a, $mine),
            ]);
            return;
        }

        $subs = [];
        foreach (LmsSubmission::select(['*'], [['assignment_id', '=', (int) $a['id']]], 'submitted_at ASC', 5000) as $s) {
            $subs[(int) $s['user_id']] = $s;
        }
        $students = Access::students((int) $course['id']);
        $rows = [];
        foreach ($students as $st) {
            $rows[] = ['student' => $st, 'sub' => $subs[(int) $st['id']] ?? null];
        }
        $counts = [
            'all' => count($rows),
            'submitted' => count(array_filter($rows, fn ($r) => $r['sub'] && $r['sub']['status'] === 'submitted')),
            'missing' => count(array_filter($rows, fn ($r) => !$r['sub'])),
            'late' => count(array_filter($rows, fn ($r) => $r['sub'] && (int) $r['sub']['is_late'])),
            'graded' => count(array_filter($rows, fn ($r) => $r['sub'] && $r['sub']['status'] === 'graded')),
            'returned' => count(array_filter($rows, fn ($r) => $r['sub'] && $r['sub']['status'] === 'returned')),
        ];
        $filter = isset($counts[(string) Request::query('status')]) ? (string) Request::query('status') : 'all';
        $q = trim((string) Request::query('q', ''));
        $rows = array_values(array_filter($rows, function ($r) use ($filter, $q) {
            $s = $r['sub'];
            $keep = match ($filter) {
                'submitted' => $s && $s['status'] === 'submitted',
                'missing' => !$s,
                'late' => $s && (int) $s['is_late'],
                'graded' => $s && $s['status'] === 'graded',
                'returned' => $s && $s['status'] === 'returned',
                default => true,
            };
            return $keep && ($q === '' || stripos($r['student']['name'] . ' ' . $r['student']['email'], $q) !== false);
        }));
        View::render('assignments/teacher-show.php', [
            'course' => $course, 'a' => $a, 'rows' => $rows, 'counts' => $counts, 'filter' => $filter, 'q' => $q,
            'unpublished' => count(array_filter($subs, fn ($s) => $s['status'] === 'graded' && !(int) $s['grade_published'])),
            'courses' => Access::teacherCourses($user),
        ]);
    }

    /** Teacher: review one submission (PDF preview + grade form), with previous/next navigation. */
    public function review(string $id, string $subId): void
    {
        [$course, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        $sub = LmsSubmission::findByID((int) $subId);
        if (!$sub || (int) $sub['assignment_id'] !== (int) $a['id']) {
            redirect("/assignments/{$a['id']}", ['error' => 'Submission not found.']);
            return;
        }
        $ids = array_map('intval', LmsSubmission::query('s')
            ->join('users u', 'u.id', '=', 's.user_id')
            ->where('s.assignment_id', (int) $a['id'])
            ->orderBy('u.name')
            ->pluck('s.id'));
        $pos = array_search((int) $sub['id'], $ids, true);
        View::render('assignments/review.php', [
            'course' => $course, 'a' => $a, 'sub' => $sub,
            'student' => \App\Models\Users::findByID((int) $sub['user_id']),
            'prev' => $ids[$pos - 1] ?? null,
            'next' => $ids[$pos + 1] ?? null,
            'position' => $pos + 1,
            'total' => count($ids),
        ]);
    }

    public function update(string $id): void
    {
        [, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        $data = $this->validated("/assignments/{$a['id']}");
        if (!$data) {
            return;
        }
        LmsAssignment::update($data, (int) $a['id']);
        redirect("/assignments/{$a['id']}", ['success' => 'Assignment updated.']);
    }

    public function publish(string $id): void
    {
        [$course, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        if ($a['status'] !== 'published') {
            LmsAssignment::update(['status' => 'published'], (int) $a['id']);
            $this->announce($course, $a['title'], $a['due_at'], (int) $a['id']);
        }
        redirect("/assignments/{$a['id']}", ['success' => 'Published. Students have been notified.']);
    }

    /** Reuse an assignment as a template: a new draft, optionally in another course you teach. */
    public function duplicate(string $id): void
    {
        [$course, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        $target = Access::course((int) Request::input('course_id', $course['id']));
        if (!$target) {
            return;
        }
        $copy = array_intersect_key($a, array_flip(['title', 'instructions', 'due_at', 'max_marks', 'submission_type', 'allow_late', 'rubric']));
        $copy['title'] = mb_substr($a['title'] . ' (copy)', 0, 200);
        $copy['due_at'] = Dt::isPast($a['due_at']) ? date('Y-m-d 23:59:00', strtotime('+7 days')) : $a['due_at'];
        $newId = LmsAssignment::create($copy + ['course_id' => (int) $target['id'], 'status' => 'draft', 'created_by' => (int) Auth::user()['id'], 'created_at' => Dt::now()]);
        redirect("/assignments/{$newId}", ['success' => 'Copied as a draft. Check the due date, then publish.']);
    }

    public function destroy(string $id): void
    {
        [, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        foreach (LmsSubmission::select(['id', 'pdf_path'], [['assignment_id', '=', (int) $a['id']]], 'id ASC', 5000) as $sub) {
            Uploads::delete($sub['pdf_path']);
            LmsSubmission::delete((int) $sub['id']);
        }
        Uploads::delete($a['attachment_path']);
        LmsAssignment::delete((int) $a['id']);
        redirect('/assignments', ['success' => 'Assignment deleted.']);
    }

    /** Whether a student may (re)submit now. Enforced in submit(); the view uses it only to show the form. */
    public static function canSubmit(array $a, ?array $mine, ?int $now = null): bool
    {
        $now ??= time();
        if ($a['status'] !== 'published') {
            return false;
        }
        if ($mine && $mine['status'] === 'returned') {
            return true;
        }
        if ($mine && $mine['status'] === 'graded') {
            return false;
        }
        return strtotime($a['due_at']) >= $now || (int) $a['allow_late'] === 1;
    }

    public function submit(string $id): void
    {
        [$course, $a] = $this->load($id, 'participate');
        if (!$a) {
            return;
        }
        $back = "/assignments/{$a['id']}";
        $uid = (int) Auth::user()['id'];
        if (!Access::isEnrolled($uid, (int) $course['id'])) {
            redirect($back, ['error' => 'Only enrolled students can submit.']);
            return;
        }
        $mine = LmsSubmission::findOne(['assignment_id' => (int) $a['id'], 'user_id' => $uid]);
        if (!self::canSubmit($a, $mine)) {
            redirect($back, ['error' => 'Submissions are closed for this assignment.']);
            return;
        }

        $github = trim((string) Request::input('github_url', ''));
        $file = Request::file('pdf');
        $type = $a['submission_type'];
        if ($github !== '' && !self::validGithubUrl($github)) {
            redirect($back, ['error' => 'Enter a GitHub repository link like https://github.com/you/project.']);
            return;
        }
        $error = match (true) {
            $type === 'pdf' && !$file => 'Upload your work as a PDF.',
            $type === 'github' && $github === '' => 'Add your GitHub repository link.',
            $type === 'both' && (!$file || $github === '') => 'This assignment needs both a PDF and a GitHub link.',
            $type === 'either' && !$file && $github === '' => 'Upload a PDF or add a GitHub link.',
            default => null,
        };
        if ($error) {
            redirect($back, ['error' => $error]);
            return;
        }

        $row = [
            'github_url' => $type === 'pdf' ? '' : $github,
            'submitted_at' => Dt::now(),
            'is_late' => strtotime($a['due_at']) < time() ? 1 : 0, // the server clock decides lateness
            'status' => 'submitted',
            'marks' => null,
            'grade_published' => 0,
        ];
        if ($file && $type !== 'github') {
            $up = Uploads::storePdf($file);
            if (isset($up['error'])) {
                redirect($back, ['error' => $up['error']]);
                return;
            }
            $row['pdf_path'] = $up['path'];
            $row['pdf_name'] = $up['name'];
        }
        if ($mine) {
            if (isset($row['pdf_path'])) {
                Uploads::delete($mine['pdf_path']);
            }
            LmsSubmission::update($row + ['attempt' => (int) $mine['attempt'] + 1], (int) $mine['id']);
        } else {
            LmsSubmission::create($row + ['assignment_id' => (int) $a['id'], 'user_id' => $uid, 'attempt' => 1]);
        }
        redirect($back, ['success' => $row['is_late'] ? 'Submitted (marked late).' : 'Submitted. Your teacher will review it.']);
    }

    /** Save a grade. After saving, jump straight to the next submission that still needs grading. */
    public function grade(string $id, string $subId): void
    {
        [, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        $back = "/assignments/{$a['id']}";
        $sub = LmsSubmission::findByID((int) $subId);
        if (!$sub || (int) $sub['assignment_id'] !== (int) $a['id']) {
            redirect($back, ['error' => 'Submission not found.']);
            return;
        }
        $here = "{$back}/submissions/{$sub['id']}";
        $action = (string) Request::input('action', 'save');
        $feedback = trim((string) Request::input('feedback', ''));
        $marksIn = trim((string) Request::input('marks', ''));

        if ($action === 'return') {
            if ($feedback === '') {
                redirect($here, ['error' => 'Add feedback so the student knows what to revise.']);
                return;
            }
            LmsSubmission::update(['status' => 'returned', 'feedback' => $feedback, 'marks' => null, 'grade_published' => 0], (int) $sub['id']);
            Notify::user((int) $sub['user_id'], 'Revision requested on "' . $a['title'] . '".', $back);
            $message = ['success' => 'Returned to the student for revision.'];
        } else {
            if (!is_numeric($marksIn) || (float) $marksIn < 0 || (float) $marksIn > (float) $a['max_marks']) {
                redirect($here, ['error' => 'Marks must be a number from 0 to ' . (int) $a['max_marks'] . '.']);
                return;
            }
            $publish = $action === 'publish';
            LmsSubmission::update([
                'status' => 'graded',
                'marks' => round((float) $marksIn, 2),
                'feedback' => $feedback,
                'graded_at' => Dt::now(),
                'grade_published' => $publish ? 1 : (int) $sub['grade_published'],
            ], (int) $sub['id']);
            if ($publish && !(int) $sub['grade_published']) {
                Notify::user((int) $sub['user_id'], 'Your grade for "' . $a['title'] . '" is available.', $back);
            }
            $message = ['success' => $publish ? 'Grade published.' : 'Grade saved (not visible to the student yet).'];
        }
        $next = LmsSubmission::select(['id'], [['assignment_id', '=', (int) $a['id']], ['status', '=', 'submitted'], ['id', '!=', (int) $sub['id']]], 'submitted_at ASC', 1)[0] ?? null;
        redirect($next ? "{$back}/submissions/{$next['id']}" : $back, $message + ($next ? [] : ['info' => 'All submissions are graded.']));
    }

    public function publishGrades(string $id): void
    {
        [, $a] = $this->load($id);
        if (!$a) {
            return;
        }
        $n = 0;
        foreach (LmsSubmission::select(['id', 'user_id'], [['assignment_id', '=', (int) $a['id']], ['status', '=', 'graded'], ['grade_published', '=', 0]], 'id ASC', 5000) as $sub) {
            LmsSubmission::update(['grade_published' => 1], (int) $sub['id']);
            Notify::user((int) $sub['user_id'], 'Your grade for "' . $a['title'] . '" is available.', "/assignments/{$a['id']}");
            $n++;
        }
        redirect("/assignments/{$a['id']}", ['success' => "Published {$n} grades."]);
    }

    /** Submission PDF: the submitting student or the course teacher only. */
    public function file(string $id, string $subId): void
    {
        [$course, $a] = $this->load($id, 'participate');
        if (!$a) {
            return;
        }
        $sub = LmsSubmission::findByID((int) $subId);
        $user = Auth::user();
        $allowed = $sub && (int) $sub['assignment_id'] === (int) $a['id']
            && (Access::canManage($user, $course) || (int) $sub['user_id'] === (int) $user['id']);
        if (!$allowed) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        Uploads::sendPdf($sub['pdf_path'], $sub['pdf_name']);
    }

    public function attachment(string $id): void
    {
        [, $a] = $this->load($id, 'participate');
        if ($a) {
            Uploads::sendPdf($a['attachment_path'], $a['attachment_name']);
        }
    }

    public static function validGithubUrl(string $url): bool
    {
        return (bool) preg_match('~^https://(www\.)?github\.com/[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})/[A-Za-z0-9._-]+(?:/[^\s<>"\']*)?$~', $url);
    }

    private function announce(array $course, string $title, string $due, int $id): void
    {
        Notify::course((int) $course['id'], 'New assignment in ' . $course['title'] . ': "' . $title . '", due ' . Dt::show($due) . '.', "/assignments/{$id}");
    }

    /** [course, assignment] the user may use, or [.., null] after redirecting. Students only see published work. */
    private function load(string $id, string $mode = 'manage'): array
    {
        $a = LmsAssignment::findByID((int) $id);
        if (!$a) {
            redirect('/assignments', ['error' => 'Assignment not found.']);
            return [null, null];
        }
        $course = Access::course((int) $a['course_id'], $mode);
        if (!$course) {
            return [null, null];
        }
        if ($a['status'] !== 'published' && !Access::canManage(Auth::user(), $course)) {
            redirect('/assignments', ['error' => 'Assignment not found.']);
            return [$course, null];
        }
        return [$course, $a];
    }

    private function validated(string $back): ?array
    {
        $title = trim((string) Request::input('title', ''));
        $instructions = trim((string) Request::input('instructions', ''));
        $due = Dt::fromInput(Request::input('due_at'));
        $max = (int) Request::input('max_marks', 100);
        $type = (string) Request::input('submission_type', 'either');
        $error = match (true) {
            $title === '' || mb_strlen($title) > 200 => 'Give the assignment a title (up to 200 characters).',
            $instructions === '' => 'Write the instructions so students know what to do.',
            !$due => 'Set a valid due date.',
            $max < 1 || $max > 1000 => 'Maximum marks must be between 1 and 1000.',
            !in_array($type, ['pdf', 'github', 'both', 'either'], true) => 'Choose how students submit.',
            default => null,
        };
        if ($error) {
            redirect($back, ['error' => $error]);
            return null;
        }
        return [
            'title' => $title,
            'instructions' => $instructions,
            'due_at' => $due,
            'max_marks' => $max,
            'submission_type' => $type,
            'allow_late' => Request::input('allow_late', '1') ? 1 : 0,
            'rubric' => trim((string) Request::input('rubric', '')),
        ];
    }
}
