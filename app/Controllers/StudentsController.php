<?php

namespace App\Controllers;

use App\Models\LmsAssignment;
use App\Models\LmsAttendance;
use App\Models\LmsEnrollment;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsSubmission;
use App\Services\Access;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/** Teacher: everyone enrolled in their courses, with attendance and coursework at a glance. */
class StudentsController extends Controller
{
    public function index(): void
    {
        $courses = Access::teacherCourses(Auth::user());
        $course = (int) Request::query('course', 0);
        $q = trim((string) Request::query('q', ''));
        $ids = $course && isset($courses[$course]) ? [$course] : array_keys($courses);

        $students = [];
        $enrolled = LmsEnrollment::query('e')
            ->select('u.id', 'u.name', 'u.email', 'e.course_id')
            ->join('users u', 'u.id', '=', 'e.user_id')
            ->whereIn('e.course_id', $ids)
            ->orderBy('u.name')
            ->get();
        foreach ($enrolled as $r) {
            $students[(int) $r['id']] ??= ['id' => (int) $r['id'], 'name' => $r['name'], 'email' => $r['email'], 'courses' => [], 'statuses' => [], 'submitted' => 0, 'quiz' => []];
            $students[(int) $r['id']]['courses'][] = $courses[(int) $r['course_id']]['title'];
        }
        if ($q !== '') {
            $students = array_filter($students, fn ($s) => stripos($s['name'] . ' ' . $s['email'], $q) !== false);
        }

        $uids = array_keys($students);
        $attRows = LmsAttendance::query('a')
            ->select('a.user_id', 'a.status')
            ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
            ->where('s.attendance_taken', 1)->whereIn('s.course_id', $ids)->whereIn('a.user_id', $uids)
            ->get();
        foreach ($attRows as $r) {
            $students[(int) $r['user_id']]['statuses'][] = $r['status'];
        }

        $subRows = LmsSubmission::query('s')
            ->select('s.user_id', 'COUNT(*) AS n')
            ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
            ->whereIn('a.course_id', $ids)->whereIn('s.user_id', $uids)
            ->groupBy('s.user_id')
            ->get();
        foreach ($subRows as $r) {
            $students[(int) $r['user_id']]['submitted'] = (int) $r['n'];
        }

        $quizRows = LmsQuizAttempt::query('t')
            ->select('t.user_id', 't.score')
            ->selectSub(LmsQuizQuestion::query('x')->selectCoalesce('SUM(marks)', 0, 'total')->whereColumn('x.quiz_id', '=', 't.quiz_id'), 'total')
            ->join('lms_quizzes z', 'z.id', '=', 't.quiz_id')
            ->whereIn('z.course_id', $ids)->whereIn('t.user_id', $uids)->where('t.status', '!=', 'in_progress')
            ->get();
        foreach ($quizRows as $r) {
            if ((float) $r['total'] > 0) {
                $students[(int) $r['user_id']]['quiz'][] = (float) $r['score'] / (float) $r['total'] * 100;
            }
        }

        $assignments = LmsAssignment::query()->where('status', 'published')->whereIn('course_id', $ids)->count();

        View::render('students/index.php', compact('courses', 'course', 'q', 'assignments') + ['students' => array_values($students)]);
    }
}
