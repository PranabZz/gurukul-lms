<?php

namespace App\Controllers;

use App\Models\LmsAttendance;
use App\Models\LmsAttendanceLog;
use App\Models\LmsClassSession;
use App\Services\Access;
use App\Services\Dt;
use App\Services\Notify;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * Classes (scheduled sessions) and Attendance, as two modules across all of a user's courses.
 * A session's attendance is a draft until finalised (attendance_taken = 1); only finalised sessions count in rates.
 * Every status change is written to lms_attendance_log.
 */
class ClassroomController extends Controller
{
    public const STATUSES = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'excused' => 'Excused'];

    // ----- Classes --------------------------------------------------------------------------

    public function classes(): void
    {
        $user = Auth::user();
        if (Access::isAdmin($user)) {
            redirect('/dashboard', ['info' => 'Classes are managed by each course\'s teacher.']);
            return;
        }
        $courses = Access::myCourses($user);
        $course = (int) Request::query('course', 0);
        $ids = $course && isset($courses[$course]) ? [$course] : array_keys($courses);
        $sessions = LmsClassSession::query('s')
            ->select('s.*', 'c.title AS course_title')
            ->join('lms_courses c', 'c.id', '=', 's.course_id')
            ->whereIn('s.course_id', $ids)
            ->orderBy('s.starts_at')
            ->get();
        $upcoming = array_values(array_filter($sessions, fn ($s) => !Dt::isPast($s['ends_at'])));
        $past = array_reverse(array_values(array_filter($sessions, fn ($s) => Dt::isPast($s['ends_at']))));
        View::render('classes/index.php', [
            'courses' => $courses, 'course' => $course, 'manage' => Access::isTeacher($user),
            'upcoming' => $upcoming, 'past' => array_slice($past, 0, 50),
            'editing' => $this->ownSession((int) Request::query('edit', 0), false),
        ]);
    }

    public function storeClass(): void
    {
        $course = Access::course((int) Request::input('course_id', 0));
        if (!$course) {
            return;
        }
        $data = $this->validated('/classes?course=' . (int) $course['id']);
        if (!$data) {
            return;
        }
        LmsClassSession::create($data + ['course_id' => (int) $course['id'], 'status' => 'scheduled', 'created_at' => Dt::now()]);
        Notify::course((int) $course['id'], 'New class in ' . $course['title'] . ': ' . $data['topic'] . ' on ' . Dt::show($data['starts_at']) . '.', '/classes');
        redirect('/classes', ['success' => 'Class scheduled. Students were notified.']);
    }

    public function updateClass(string $sid): void
    {
        $session = $this->ownSession((int) $sid);
        if (!$session) {
            return;
        }
        $data = $this->validated('/classes?edit=' . (int) $session['id']);
        if (!$data) {
            return;
        }
        LmsClassSession::update($data + ['status' => 'scheduled'], (int) $session['id']);
        if ($data['starts_at'] !== $session['starts_at'] || $session['status'] === 'cancelled') {
            Notify::course((int) $session['course_id'], 'Class rescheduled: ' . $data['topic'] . ' is now on ' . Dt::show($data['starts_at']) . '.', '/classes');
        }
        redirect('/classes', ['success' => 'Class updated.']);
    }

    public function cancelClass(string $sid): void
    {
        $session = $this->ownSession((int) $sid);
        if (!$session) {
            return;
        }
        LmsClassSession::update(['status' => 'cancelled'], (int) $session['id']);
        Notify::course((int) $session['course_id'], 'Class cancelled: ' . $session['topic'] . ' (' . Dt::show($session['starts_at']) . ').', '/classes');
        redirect('/classes', ['success' => 'Class cancelled. Students were notified.']);
    }

    // ----- Attendance -----------------------------------------------------------------------

    public function attendance(): void
    {
        $user = Auth::user();
        if (Access::isAdmin($user)) {
            redirect('/dashboard', ['info' => 'Attendance is managed by each course\'s teacher.']);
            return;
        }
        $courses = Access::myCourses($user);
        $courseIds = array_keys($courses);

        if (!Access::isTeacher($user)) {
            $uid = (int) $user['id'];
            // students only ever load their own records
            $records = LmsAttendance::query('a')
                ->select('a.status', 's.id AS session_id', 's.topic', 's.starts_at', 's.course_id', 'c.title AS course_title')
                ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
                ->join('lms_courses c', 'c.id', '=', 's.course_id')
                ->where('a.user_id', $uid)->where('s.attendance_taken', 1)->whereIn('s.course_id', $courseIds)
                ->orderBy('s.starts_at', 'DESC')
                ->get();
            $perCourse = [];
            foreach ($courses as $cid => $c) {
                $st = array_column(array_filter($records, fn ($r) => (int) $r['course_id'] === $cid), 'status');
                $perCourse[$cid] = ['title' => $c['title'], 'rate' => self::rate($st), 'counts' => self::counts($st)];
            }
            View::render('attendance/student.php', [
                'records' => $records,
                'perCourse' => $perCourse,
                'overall' => self::rate(array_column($records, 'status')),
                'counts' => self::counts(array_column($records, 'status')),
                'upcoming' => LmsClassSession::query('s')
                    ->select('s.*', 'c.title AS course_title')
                    ->join('lms_courses c', 'c.id', '=', 's.course_id')
                    ->whereIn('s.course_id', $courseIds)->where('s.status', 'scheduled')->where('s.ends_at', '>=', Dt::now())
                    ->orderBy('s.starts_at')->limit(6)->get(),
            ]);
            return;
        }

        $now = Dt::now();
        $sessions = LmsClassSession::query('s')
            ->select('s.*', 'c.title AS course_title')
            ->selectSub(LmsAttendance::query('a')->select('COUNT(*)')->whereColumn('a.session_id', '=', 's.id'), 'marked')
            ->join('lms_courses c', 'c.id', '=', 's.course_id')
            ->whereIn('s.course_id', $courseIds)->where('s.status', 'scheduled')
            ->orderBy('s.starts_at', 'DESC')
            ->get();
        $today = date('Y-m-d');
        $perCourse = [];
        foreach ($courses as $cid => $c) {
            $st = LmsAttendance::query('a')
                ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
                ->where('s.course_id', $cid)->where('s.attendance_taken', 1)
                ->pluck('a.status');
            $perCourse[$cid] = ['title' => $c['title'], 'rate' => self::rate($st), 'sessions' => count(array_filter($sessions, fn ($s) => (int) $s['course_id'] === $cid && (int) $s['attendance_taken'])), 'students' => count(Access::students($cid))];
        }
        View::render('attendance/teacher.php', [
            'courses' => $courses,
            'perCourse' => $perCourse,
            'today' => array_reverse(array_values(array_filter($sessions, fn ($s) => substr($s['starts_at'], 0, 10) === $today))),
            'needs' => array_values(array_filter($sessions, fn ($s) => !(int) $s['attendance_taken'] && $s['starts_at'] <= $now && substr($s['starts_at'], 0, 10) !== $today)),
            'recent' => array_slice(array_values(array_filter($sessions, fn ($s) => (int) $s['attendance_taken'])), 0, 8),
        ]);
    }

    /** Pick course → pick or create a session → roster. */
    public function take(): void
    {
        $courses = Access::teacherCourses(Auth::user());
        $course = (int) Request::query('course', 0);
        $sid = (int) Request::query('session', 0);
        if ($sid) {
            $session = $this->ownSession($sid);
            if (!$session) {
                return;
            }
            $marks = [];
            foreach (LmsAttendance::select(['user_id', 'status'], [['session_id', '=', $sid]], 'id ASC', 5000) as $row) {
                $marks[(int) $row['user_id']] = $row['status'];
            }
            View::render('attendance/take.php', [
                'step' => 'roster', 'courses' => $courses, 'course' => (int) $session['course_id'], 'session' => $session,
                'students' => Access::students((int) $session['course_id']), 'marks' => $marks,
                'log' => LmsAttendanceLog::query('l')
                    ->select('l.*', 'u.name', 't.name AS by_name')
                    ->join('users u', 'u.id', '=', 'l.user_id')
                    ->leftJoin('users t', 't.id', '=', 'l.changed_by')
                    ->where('l.session_id', $sid)->whereNotNull('l.old_status')
                    ->orderBy('l.id', 'DESC')->limit(100)->get(),
            ]);
            return;
        }
        if ($course && !isset($courses[$course])) {
            redirect('/attendance', ['error' => 'You do not have access to that course.']);
            return;
        }
        if (!$course && count($courses) === 1) {
            $course = (int) array_key_first($courses);
        }
        View::render('attendance/take.php', [
            'step' => $course ? 'session' : 'course', 'courses' => $courses, 'course' => $course,
            'sessions' => $course ? LmsClassSession::select(['*'], [['course_id', '=', $course], ['status', '=', 'scheduled']], 'starts_at DESC', 30) : [],
        ]);
    }

    /** Create a class on the spot (default: now, one hour) and open its roster. */
    public function quickSession(): void
    {
        $course = Access::course((int) Request::input('course_id', 0));
        if (!$course) {
            return;
        }
        $starts = Dt::fromInput(Request::input('starts_at')) ?? date('Y-m-d H:i:00');
        $minutes = max(15, min(600, (int) Request::input('minutes', 60)));
        $topic = trim((string) Request::input('topic', '')) ?: 'Class on ' . date('M j', strtotime($starts));
        $sid = LmsClassSession::create([
            'course_id' => (int) $course['id'], 'topic' => mb_substr($topic, 0, 200), 'starts_at' => $starts,
            'ends_at' => date('Y-m-d H:i:s', strtotime($starts) + $minutes * 60), 'status' => 'scheduled', 'created_at' => Dt::now(),
        ]);
        redirect('/attendance/take?session=' . $sid);
    }

    /** Save the roster: 'draft' keeps it open, 'finalize' counts it. Changes are logged. */
    public function saveSession(string $sid): void
    {
        $session = $this->ownSession((int) $sid);
        if (!$session) {
            return;
        }
        $sessionId = (int) $session['id'];
        $back = '/attendance/take?session=' . $sessionId;
        if ($session['status'] === 'cancelled') {
            redirect($back, ['error' => 'This class was cancelled, so attendance cannot be taken.']);
            return;
        }
        $finalize = Request::input('action') === 'finalize' || (int) $session['attendance_taken'] === 1;
        $input = Request::input('status', []);
        $input = is_array($input) ? $input : [];
        $teacherId = (int) Auth::user()['id'];
        $now = Dt::now();
        $saved = $changed = 0;

        $db = app('db')->connection;
        $db->beginTransaction();
        try {
            // Only enrolled students can be marked; the unique (session_id, user_id) key prevents duplicates.
            foreach (Access::students((int) $session['course_id']) as $student) {
                $uid = (int) $student['id'];
                $status = (string) ($input[$uid] ?? '');
                if (!isset(self::STATUSES[$status])) {
                    continue;
                }
                $existing = LmsAttendance::findOne(['session_id' => $sessionId, 'user_id' => $uid]);
                $saved++;
                if ($existing && $existing['status'] === $status) {
                    continue;
                }
                $row = ['status' => $status, 'marked_by' => $teacherId, 'updated_at' => $now];
                $existing
                    ? LmsAttendance::update($row, (int) $existing['id'])
                    : LmsAttendance::create($row + ['session_id' => $sessionId, 'user_id' => $uid]);
                LmsAttendanceLog::create(['session_id' => $sessionId, 'user_id' => $uid, 'old_status' => $existing['status'] ?? null, 'new_status' => $status, 'changed_by' => $teacherId, 'changed_at' => $now]);
                $changed++;
            }
            if ($finalize) {
                LmsClassSession::update(['attendance_taken' => 1], $sessionId);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        if ($finalize && !(int) $session['attendance_taken']) {
            redirect('/attendance', ['success' => "Attendance finalised for {$saved} students."]);
            return;
        }
        redirect($back, ['success' => $finalize ? ($changed ? "{$changed} changes saved and logged." : 'No changes.') : "Progress saved ({$saved} marked). Finalise when you are done."]);
    }

    /** Analytics with date range; ?format=csv downloads it. */
    public function reports(): void
    {
        $courses = Access::teacherCourses(Auth::user());
        $course = (int) Request::query('course', (int) array_key_first($courses));
        if (!isset($courses[$course])) {
            redirect('/attendance', ['error' => $courses ? 'You do not have access to that course.' : 'Create a course first.']);
            return;
        }
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) Request::query('from')) ? (string) Request::query('from') : '';
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) Request::query('to')) ? (string) Request::query('to') : '';
        $q = LmsClassSession::query('s')->select('s.*')->where('s.course_id', $course)->where('s.attendance_taken', 1);
        if ($from) {
            $q->where('s.starts_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $q->where('s.starts_at', '<=', $to . ' 23:59:59');
        }
        $sessions = $q->orderBy('s.starts_at')->get();
        $grid = [];
        $attRows = $sessions ? LmsAttendance::query()->select('session_id', 'user_id', 'status')->whereIn('session_id', array_column($sessions, 'id'))->get() : [];
        foreach ($attRows as $r) {
            $grid[(int) $r['user_id']][(int) $r['session_id']] = $r['status'];
        }
        $rows = [];
        foreach (Access::students($course) as $st) {
            $ordered = array_map(fn ($s) => $grid[(int) $st['id']][(int) $s['id']] ?? null, $sessions);
            $rows[] = $st + ['statuses' => $ordered, 'counts' => self::counts($ordered), 'rate' => self::rate(array_filter($ordered)), 'streak' => self::absenceStreak($ordered)];
        }

        if (Request::query('format') === 'csv') {
            $name = preg_replace('/[^a-z0-9]+/i', '-', $courses[$course]['title']);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="attendance-' . trim($name, '-') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, array_map([self::class, 'csvSafe'], array_merge(['Student', 'Email', 'Attendance %', 'Present', 'Late', 'Absent', 'Excused'], array_map(fn ($s) => date('Y-m-d', strtotime($s['starts_at'])) . ' ' . $s['topic'], $sessions))), ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map([self::class, 'csvSafe'], array_merge([$r['name'], $r['email'], $r['rate'] ?? '', $r['counts']['present'], $r['counts']['late'], $r['counts']['absent'], $r['counts']['excused']], array_map(fn ($s) => $s ? self::STATUSES[$s] : '', $r['statuses']))), ',', '"', '');
            }
            fclose($out);
            return;
        }
        View::render('attendance/reports.php', [
            'courses' => $courses, 'course' => $course, 'from' => $from, 'to' => $to, 'sessions' => $sessions, 'rows' => $rows,
            'overall' => self::rate(array_merge([], ...array_map(fn ($r) => array_values(array_filter($r['statuses'])), $rows))),
        ]);
    }

    // ----- Helpers --------------------------------------------------------------------------

    /** Attendance rate: (present + late) / (marked - excused). Null when nothing counts yet. */
    public static function rate(array $statuses): ?int
    {
        $counted = array_filter($statuses, fn ($s) => $s !== null && $s !== 'excused');
        if (!$counted) {
            return null;
        }
        $attended = count(array_filter($counted, fn ($s) => $s === 'present' || $s === 'late'));
        return (int) round($attended / count($counted) * 100);
    }

    public static function counts(array $statuses): array
    {
        $c = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($statuses as $s) {
            if (isset($c[$s])) {
                $c[$s]++;
            }
        }
        return $c;
    }

    /** Absences in a row at the end of the history (oldest → newest); excused and unmarked are skipped. */
    public static function absenceStreak(array $statuses): int
    {
        $n = 0;
        foreach (array_reverse($statuses) as $s) {
            if ($s === 'absent') {
                $n++;
            } elseif ($s === 'present' || $s === 'late') {
                break;
            }
        }
        return $n;
    }

    /** Spreadsheet apps run cells starting with = + - @ as formulas. */
    public static function csvSafe(mixed $v): string
    {
        $v = (string) $v;
        return $v !== '' && str_contains('=+-@', $v[0]) && !is_numeric($v) ? "'" . $v : $v;
    }

    /** A session in a course the signed-in teacher owns. */
    private function ownSession(int $sid, bool $redirect = true): ?array
    {
        $session = $sid ? LmsClassSession::findByID($sid) : null;
        $courses = Access::teacherCourses(Auth::user());
        if (!$session || !isset($courses[(int) $session['course_id']])) {
            if ($redirect) {
                redirect('/attendance', ['error' => 'Class not found.']);
            }
            return null;
        }
        return $session + ['course_title' => $courses[(int) $session['course_id']]['title']];
    }

    private function validated(string $back): ?array
    {
        $topic = trim((string) Request::input('topic', ''));
        $starts = Dt::fromInput(Request::input('starts_at'));
        $ends = Dt::fromInput(Request::input('ends_at'));
        $url = trim((string) Request::input('meeting_url', ''));

        $error = match (true) {
            $topic === '' || mb_strlen($topic) > 200 => 'Give the class a topic (up to 200 characters).',
            !$starts || !$ends => 'Set a valid start and end time.',
            strtotime($ends) <= strtotime($starts) => 'The class must end after it starts.',
            $url !== '' && (!preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) => 'The meeting link must be a full http(s) URL.',
            default => null,
        };
        if ($error) {
            redirect($back, ['error' => $error]);
            return null;
        }
        return [
            'topic' => $topic,
            'description' => trim((string) Request::input('description', '')),
            'starts_at' => $starts,
            'ends_at' => $ends,
            'location' => mb_substr(trim((string) Request::input('location', '')), 0, 255),
            'meeting_url' => $url,
        ];
    }
}
