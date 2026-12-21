<?php

namespace App\Services;

use App\Controllers\ClassroomController;
use App\Models\LmsAnnouncement;
use App\Models\LmsAssignment;
use App\Models\LmsAttendance;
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

/** Read-only dashboard queries, scoped to the courses a user teaches or is enrolled in. */
class Dashboards
{
    public static function teacher(array $courseIds): array
    {
        $now = Dt::now();
        $week = date('Y-m-d H:i:s', strtotime('+7 days'));

        return [
            'students' => LmsEnrollment::query()->whereIn('course_id', $courseIds)->count('user_id', true),
            'upcoming' => LmsClassSession::query('s')
                ->select('s.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 's.course_id')
                ->whereIn('s.course_id', $courseIds)->where('s.status', 'scheduled')
                ->where('s.ends_at', '>=', $now)->where('s.starts_at', '<=', $week)
                ->orderBy('s.starts_at')->limit(8)->get(),
            'pendingAttendance' => LmsClassSession::query('s')
                ->select('s.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 's.course_id')
                ->whereIn('s.course_id', $courseIds)->where('s.status', 'scheduled')
                ->where('s.attendance_taken', 0)->where('s.starts_at', '<=', $now)
                ->orderBy('s.starts_at', 'DESC')->limit(8)->get(),
            'toGrade' => LmsSubmission::query('s')
                ->select('s.id', 's.submitted_at', 's.is_late', 'a.id AS assignment_id', 'a.title', 'a.course_id', 'u.name')
                ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
                ->join('users u', 'u.id', '=', 's.user_id')
                ->whereIn('a.course_id', $courseIds)->where('s.status', 'submitted')
                ->orderBy('s.submitted_at')->limit(10)->get(),
            'toGradeCount' => LmsSubmission::query('s')
                ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
                ->whereIn('a.course_id', $courseIds)->where('s.status', 'submitted')
                ->count(),
            'quizReview' => LmsQuizAttempt::query('t')
                ->join('lms_quizzes q', 'q.id', '=', 't.quiz_id')
                ->whereIn('q.course_id', $courseIds)->where('t.needs_review', 1)
                ->count(),
            'exams' => LmsQuiz::query('q')
                ->select('q.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 'q.course_id')
                ->whereIn('q.course_id', $courseIds)->where('q.status', 'published')
                ->whereAny(fn ($w) => $w->whereNull('q.closes_at')->where('q.closes_at', '>=', $now))
                ->orderByCoalesce(['q.opens_at', 'q.created_at'])->limit(6)->get(),
        ];
    }

    public static function student(int $userId, array $courseIds): array
    {
        $now = Dt::now();

        $statuses = LmsAttendance::query('a')
            ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
            ->where('a.user_id', $userId)->where('s.attendance_taken', 1)
            ->whereIn('s.course_id', $courseIds)
            ->pluck('a.status');

        return [
            'upcoming' => LmsClassSession::query('s')
                ->select('s.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 's.course_id')
                ->whereIn('s.course_id', $courseIds)->where('s.status', 'scheduled')
                ->where('s.ends_at', '>=', $now)
                ->orderBy('s.starts_at')->limit(5)->get(),
            'pending' => LmsAssignment::query('a')
                ->select('a.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 'a.course_id')
                ->leftJoin('lms_submissions s', fn ($on) => $on->whereColumn('s.assignment_id', '=', 'a.id')->where('s.user_id', $userId))
                ->whereIn('a.course_id', $courseIds)->where('a.status', 'published')
                ->whereAny(fn ($w) => $w->whereNull('s.id')->where('s.status', 'returned'))
                ->whereAny(fn ($w) => $w->where('a.due_at', '>=', $now)->where('a.allow_late', 1))
                ->orderBy('a.due_at')->limit(6)->get(),
            'quizzes' => LmsQuiz::query('q')
                ->select('q.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 'q.course_id')
                ->whereIn('q.course_id', $courseIds)->where('q.status', 'published')
                ->whereAny(fn ($w) => $w->whereNull('q.closes_at')->where('q.closes_at', '>=', $now))
                ->whereNotExists(
                    LmsQuizAttempt::query('t')
                        ->whereColumn('t.quiz_id', '=', 'q.id')
                        ->where('t.user_id', $userId)
                        ->where('t.status', '!=', 'in_progress')
                )
                ->orderByCoalesce(['q.closes_at', 'q.opens_at', 'q.created_at'])->limit(5)->get(),
            'grades' => LmsSubmission::query('s')
                ->select('s.marks', 's.graded_at', 'a.id AS assignment_id', 'a.title', 'a.max_marks', 'a.course_id')
                ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
                ->where('s.user_id', $userId)->where('s.grade_published', 1)
                ->whereIn('a.course_id', $courseIds)
                ->orderBy('s.graded_at', 'DESC')->limit(5)->get(),
            'announcements' => LmsAnnouncement::query('n')
                ->select('n.*', 'c.title AS course_title')
                ->join('lms_courses c', 'c.id', '=', 'n.course_id')
                ->whereIn('n.course_id', $courseIds)
                ->orderBy('n.id', 'DESC')->limit(3)->get(),
            'attendanceRate' => ClassroomController::rate($statuses),
        ];
    }

    /** Chart data for a teacher: attendance trend, grade spread, quiz averages, work and attendance splits. */
    public static function teacherCharts(array $courseIds): array
    {
        $trend = [];
        $trendPoints = [];
        $trendRows = LmsClassSession::query('s')
            ->select('s.id', 's.starts_at', 's.topic', 'c.title AS course_title')
            ->selectSumWhere(fn ($w) => $w->whereIn('a.status', ['present', 'late']), 'came')
            ->selectSumWhere(fn ($w) => $w->where('a.status', '!=', 'excused'), 'counted')
            ->selectSumWhere(fn ($w) => $w->where('a.status', 'absent'), 'absent')
            ->join('lms_attendance a', 'a.session_id', '=', 's.id')
            ->join('lms_courses c', 'c.id', '=', 's.course_id')
            ->whereIn('s.course_id', $courseIds)->where('s.attendance_taken', 1)
            ->groupBy('s.id')->orderBy('s.starts_at')->limit(30)->get();
        foreach ($trendRows as $r) {
            if ((int) $r['counted'] > 0) {
                $lbl = date('M j', strtotime($r['starts_at']));
                $pct = (int) round($r['came'] / $r['counted'] * 100);
                $trend[$lbl] = $pct;
                $trendPoints[] = [
                    'session_id' => (int) $r['id'],
                    'label' => $lbl,
                    'date' => date('M j, Y', strtotime($r['starts_at'])),
                    'topic' => (string) ($r['topic'] ?? 'Class session'),
                    'course' => (string) ($r['course_title'] ?? ''),
                    'pct' => $pct,
                    'came' => (int) $r['came'],
                    'counted' => (int) $r['counted'],
                    'absent' => (int) $r['absent'],
                    'url' => '/attendance/take?session=' . (int) $r['id'],
                ];
            }
        }

        $bands = ['<50' => 0, '50s' => 0, '60s' => 0, '70s' => 0, '80s' => 0, '90+' => 0];
        $gradePcts = [];
        $gradeRows = LmsSubmission::query('s')
            ->select('s.marks', 'a.max_marks')
            ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
            ->whereIn('a.course_id', $courseIds)->where('s.status', 'graded')->where('a.max_marks', '>', 0)
            ->get();
        foreach ($gradeRows as $r) {
            $p = $r['marks'] / $r['max_marks'] * 100;
            $gradePcts[] = $p;
            $bands[match (true) { $p >= 90 => '90+', $p >= 80 => '80s', $p >= 70 => '70s', $p >= 60 => '60s', $p >= 50 => '50s', default => '<50' }]++;
        }
        $gradeMean = $gradePcts ? (int) round(array_sum($gradePcts) / count($gradePcts)) : null;

        $quizzes = [];
        $quizDetails = [];
        $quizRows = LmsQuiz::query('z')
            ->select('z.id', 'z.title', 'c.title AS course_title', 'AVG(t.score) AS avg_score', 'COUNT(t.id) AS n')
            ->selectSub(LmsQuizQuestion::query('x')->select('SUM(marks)')->whereColumn('x.quiz_id', '=', 'z.id'), 'total')
            ->join('lms_courses c', 'c.id', '=', 'z.course_id')
            ->join('lms_quiz_attempts t', fn ($on) => $on->whereColumn('t.quiz_id', '=', 'z.id')->where('t.status', '!=', 'in_progress'))
            ->whereIn('z.course_id', $courseIds)
            ->groupBy('z.id')->orderBy('z.id')->limit(10)->get();
        foreach ($quizRows as $r) {
            if ((float) $r['total'] > 0) {
                $pct = (int) round($r['avg_score'] / $r['total'] * 100);
                $quizzes[] = [$r['title'], $pct, $r['title'] . ': ' . $pct . '% average over ' . $r['n'] . ' attempts'];
                $quizDetails[] = [
                    'id' => (int) $r['id'],
                    'title' => (string) $r['title'],
                    'course' => (string) ($r['course_title'] ?? ''),
                    'pct' => $pct,
                    'attempts' => (int) $r['n'],
                    'avg_score' => round((float) $r['avg_score'], 1),
                    'total' => round((float) $r['total'], 1),
                    'url' => '/quizzes/' . (int) $r['id'] . '/results',
                ];
            }
        }

        $work = LmsSubmission::query('s')
            ->selectSumWhere(fn ($w) => $w->where('s.status', 'graded'), 'graded')
            ->selectSumWhere(fn ($w) => $w->where('s.status', 'submitted'), 'waiting')
            ->selectSub(
                LmsAssignment::query('a2')
                    ->select('COUNT(*)')
                    ->join('lms_enrollments e', 'e.course_id', '=', 'a2.course_id')
                    ->whereIn('a2.course_id', $courseIds)->where('a2.status', 'published'),
                'expected'
            )
            ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
            ->whereIn('a.course_id', $courseIds)->where('a.status', 'published')
            ->first() ?? [];

        $att = array_fill_keys(['present', 'late', 'absent', 'excused'], 0);
        $attRows = LmsAttendance::query('a')
            ->select('a.status', 'COUNT(*) AS n')
            ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
            ->whereIn('s.course_id', $courseIds)->where('s.attendance_taken', 1)
            ->groupBy('a.status')->get();
        foreach ($attRows as $r) {
            $att[$r['status']] = (int) $r['n'];
        }

        $courseStats = LmsCourse::query('c')
            ->select('c.id', 'c.title', 'c.slug')
            ->selectSub(LmsEnrollment::query('e')->select('COUNT(*)')->whereColumn('e.course_id', '=', 'c.id'), 'enrolled')
            ->selectSub(LmsLesson::query('l')->select('COUNT(*)')->whereColumn('l.course_id', '=', 'c.id')->where('l.is_published', 1), 'lessons')
            ->selectSub(LmsLessonCompletion::query('lc')->select('COUNT(*)')->whereColumn('lc.course_id', '=', 'c.id'), 'completions')
            ->whereIn('c.id', $courseIds)
            ->orderBy('c.id')
            ->get();
        $courseBreakdown = [];
        foreach ($courseStats as $cs) {
            $enr = (int) ($cs['enrolled'] ?? 0);
            $les = (int) ($cs['lessons'] ?? 0);
            $comp = (int) ($cs['completions'] ?? 0);
            $avgProg = ($enr > 0 && $les > 0) ? min(100, (int) round($comp / ($enr * $les) * 100)) : 0;
            $courseBreakdown[] = [
                'id' => (int) $cs['id'],
                'title' => (string) $cs['title'],
                'slug' => (string) $cs['slug'],
                'enrolled' => $enr,
                'lessons' => $les,
                'completions' => $comp,
                'avgProgress' => $avgProg,
                'url' => '/courses/' . (int) $cs['id'],
            ];
        }

        $graded = (int) ($work['graded'] ?? 0);
        $waiting = (int) ($work['waiting'] ?? 0);
        return [
            'attendanceTrend' => $trend,
            'attendanceTrendPoints' => $trendPoints,
            'gradeBands' => $bands,
            'gradeMean' => $gradeMean,
            'gradeCount' => count($gradePcts),
            'quizAverages' => $quizzes,
            'quizDetails' => $quizDetails,
            'courseBreakdown' => $courseBreakdown,
            'work' => ['graded' => $graded, 'waiting' => $waiting, 'missing' => max(0, (int) ($work['expected'] ?? 0) - $graded - $waiting)],
            'attendanceSplit' => $att,
        ];
    }

    /** Chart data for a student: own scores vs class average over time, attendance history, lesson progress. */
    public static function studentCharts(int $userId, array $courseIds): array
    {
        $points = [];
        $scoreDetails = [];
        $subRows = LmsSubmission::query('s')
            ->select('a.id', 'a.title', 'a.due_at AS at', 'a.max_marks', 's.marks', 'c.title AS course_title')
            ->selectSub(
                LmsSubmission::query('s2')
                    ->select('AVG(s2.marks)')
                    ->whereColumn('s2.assignment_id', '=', 'a.id')->where('s2.grade_published', 1),
                'class_avg'
            )
            ->join('lms_assignments a', 'a.id', '=', 's.assignment_id')
            ->join('lms_courses c', 'c.id', '=', 'a.course_id')
            ->where('s.user_id', $userId)->where('s.grade_published', 1)
            ->whereIn('a.course_id', $courseIds)->where('a.max_marks', '>', 0)
            ->get();
        foreach ($subRows as $r) {
            $yourPct = $r['marks'] / $r['max_marks'] * 100;
            $classPct = $r['class_avg'] / $r['max_marks'] * 100;
            $points[] = [$r['at'], $r['title'], $yourPct, $classPct];
            $scoreDetails[] = [
                'type' => 'assignment',
                'id' => (int) $r['id'],
                'at' => (string) $r['at'],
                'dateLabel' => date('M j', strtotime((string) $r['at'])),
                'title' => (string) $r['title'],
                'course' => (string) ($r['course_title'] ?? ''),
                'yourPct' => (int) round($yourPct),
                'classAvgPct' => (int) round($classPct),
                'marks' => round((float) $r['marks'], 1),
                'maxMarks' => round((float) $r['max_marks'], 1),
                'url' => '/assignments/' . (int) $r['id'],
            ];
        }

        $quizRows = LmsQuizAttempt::query('t')
            ->select('z.id', 'z.title', 't.submitted_at AS at', 't.score', 'c.title AS course_title')
            ->selectSub(
                LmsQuizAttempt::query('t2')
                    ->select('AVG(t2.score)')
                    ->whereColumn('t2.quiz_id', '=', 'z.id')->where('t2.status', '!=', 'in_progress'),
                'class_avg'
            )
            ->selectSub(
                LmsQuizQuestion::query('x')->select('SUM(marks)')->whereColumn('x.quiz_id', '=', 'z.id'),
                'total'
            )
            ->join('lms_quizzes z', 'z.id', '=', 't.quiz_id')
            ->join('lms_courses c', 'c.id', '=', 'z.course_id')
            ->where('t.user_id', $userId)->where('t.status', '!=', 'in_progress')
            ->where('z.results_published', 1)->whereIn('z.course_id', $courseIds)
            ->get();
        foreach ($quizRows as $r) {
            if ((float) $r['total'] > 0) {
                $yourPct = $r['score'] / $r['total'] * 100;
                $classPct = $r['class_avg'] / $r['total'] * 100;
                $points[] = [$r['at'], $r['title'], $yourPct, $classPct];
                $scoreDetails[] = [
                    'type' => 'quiz',
                    'id' => (int) $r['id'],
                    'at' => (string) $r['at'],
                    'dateLabel' => date('M j', strtotime((string) $r['at'])),
                    'title' => (string) $r['title'],
                    'course' => (string) ($r['course_title'] ?? ''),
                    'yourPct' => (int) round($yourPct),
                    'classAvgPct' => (int) round($classPct),
                    'marks' => round((float) $r['score'], 1),
                    'maxMarks' => round((float) $r['total'], 1),
                    'url' => '/quizzes/' . (int) $r['id'],
                ];
            }
        }
        usort($points, fn ($a, $b) => strcmp($a[0], $b[0]));
        usort($scoreDetails, fn ($a, $b) => strcmp($a['at'], $b['at']));

        $history = LmsAttendance::query('a')
            ->select('a.status', 's.starts_at', 's.topic', 'c.title AS course_title')
            ->join('lms_class_sessions s', 's.id', '=', 'a.session_id')
            ->join('lms_courses c', 'c.id', '=', 's.course_id')
            ->where('a.user_id', $userId)->where('s.attendance_taken', 1)->whereIn('s.course_id', $courseIds)
            ->orderBy('s.starts_at')->get();
        $lessons = LmsLesson::query()->where('is_published', 1)->whereIn('course_id', $courseIds)->count();
        $done = LmsLessonCompletion::query()->where('user_id', $userId)->whereIn('course_id', $courseIds)->count();

        $classAvgOverall = $points ? (int) round(array_sum(array_column($points, 3)) / count($points)) : null;

        return [
            'scores' => $points,
            'scoreDetails' => $scoreDetails,
            'attendance' => $history,
            'lessons' => [$done, $lessons],
            'average' => $points ? (int) round(array_sum(array_column($points, 2)) / count($points)) : null,
            'classAverage' => $classAvgOverall,
        ];
    }

    /** Platform-wide totals for the admin (counts only, no student work). $days: list of Y-m-d. */
    public static function adminCharts(array $days): array
    {
        $roles = ['user' => 0, 'teacher' => 0, 'admin' => 0];
        $roleRows = Users::query()->selectCoalesce('role', 'user', 'role')->addSelect('COUNT(*) AS n')->groupBy('role')->get();
        foreach ($roleRows as $r) {
            $roles[isset($roles[$r['role']]) ? $r['role'] : 'user'] += (int) $r['n'];
        }

        $work = array_fill_keys($days, 0);
        $workAssignments = array_fill_keys($days, 0);
        $workQuizzes = array_fill_keys($days, 0);
        $first = reset($days) . ' 00:00:00';

        $subRows = LmsSubmission::query()->selectDate('submitted_at', 'd')->addSelect('COUNT(*) AS n')->where('submitted_at', '>=', $first)->groupBy('d')->get();
        foreach ($subRows as $r) {
            if (isset($work[$r['d']])) {
                $workAssignments[$r['d']] += (int) $r['n'];
                $work[$r['d']] += (int) $r['n'];
            }
        }
        $quizRows = LmsQuizAttempt::query()->selectDate('submitted_at', 'd')->addSelect('COUNT(*) AS n')->where('status', '!=', 'in_progress')->where('submitted_at', '>=', $first)->groupBy('d')->get();
        foreach ($quizRows as $r) {
            if (isset($work[$r['d']])) {
                $workQuizzes[$r['d']] += (int) $r['n'];
                $work[$r['d']] += (int) $r['n'];
            }
        }

        $courses = LmsCourse::query('c')
            ->select('c.id', 'c.title', 'COUNT(e.id) AS n')
            ->selectSub(LmsLessonCompletion::query('lc')->select('COUNT(*)')->whereColumn('lc.course_id', '=', 'c.id'), 'completions')
            ->leftJoin('lms_enrollments e', 'e.course_id', '=', 'c.id')
            ->groupBy('c.id')->orderBy('n', 'DESC')->limit(8)->get();

        return [
            'roles' => $roles,
            'work' => $work,
            'workAssignments' => $workAssignments,
            'workQuizzes' => $workQuizzes,
            'courses' => $courses,
        ];
    }
}
