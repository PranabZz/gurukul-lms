<?php
/**
 * Demo classroom data for the Laravel workshop course:  php app/Database/seed_workshop_demo.php
 *
 * Adds 12 student accounts (password: student@123, stored hashed), enrolls them, and fills the course with
 * lesson progress, classes + attendance, assignments + submissions + grades, quizzes/exams + attempts and
 * announcements, spread over the last four weeks relative to today.
 * Runs once: it stops if the demo students already exist. Existing course content is never changed or removed.
 */

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../bootstrap/app.php';

use App\Controllers\QuizController;
use App\Models\LmsAnnouncement;
use App\Models\LmsAssignment;
use App\Models\LmsAttendance;
use App\Models\LmsClassSession;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsSubmission;
use App\Models\LmsCourse;
use App\Models\Users;

const DOMAIN = 'student.gurukul.test';
const PASSWORD = 'student@123';

$course = LmsCourse::findOne(['slug' => 'laravel-workshop']);
if (!$course || !(int) $course['teacher_id']) {
    exit("The laravel-workshop course with a teacher is required. Run setup_accounts.php first.\n");
}
if (Users::findOne(['email' => 'aarav.sharma@' . DOMAIN])) {
    exit("Demo data already exists; nothing to do.\n");
}
$cid = (int) $course['id'];
$teacher = (int) $course['teacher_id'];
mt_srand(2026);
$at = fn (string $rel) => date('Y-m-d H:i:s', strtotime($rel));

// --- Students: [name, attendance probability, skill 0..1] ------------------------------------
$people = [
    ['Aarav Sharma', .97, .92], ['Sita Gurung', .95, .88], ['Bibek Thapa', .9, .74], ['Anjali Rai', .93, .81],
    ['Prakash Adhikari', .55, .48], ['Nisha Karki', .88, .69], ['Rohan Shrestha', .92, .85], ['Pooja Magar', .86, .63],
    ['Sujan Tamang', .6, .52], ['Kritika Basnet', .96, .9], ['Manish Poudel', .84, .71], ['Sneha Joshi', .9, .77],
];
$students = [];
foreach ($people as [$name, $attend, $skill]) {
    $email = strtolower(str_replace(' ', '.', $name)) . '@' . DOMAIN;
    $uid = Users::save(['name' => $name, 'email' => $email, 'password' => PASSWORD, 'role' => 'user', 'verified' => 1]);
    LmsEnrollment::create(['course_id' => $cid, 'user_id' => $uid]);
    $students[] = ['id' => $uid, 'name' => $name, 'attend' => $attend, 'skill' => $skill];
}
$chance = fn (float $p) => mt_rand() / mt_getrandmax() < $p;

// --- Lesson progress -------------------------------------------------------------------------
$lessons = LmsLesson::select(['id'], [['course_id', '=', $cid], ['is_published', '=', 1]], 'sort_order ASC, id ASC', 100);
foreach ($students as $s) {
    $n = (int) round(count($lessons) * min(1, $s['skill'] * .75 + mt_rand(0, 10) / 100));
    foreach (array_slice($lessons, 0, $n) as $l) {
        LmsLessonCompletion::create(['course_id' => $cid, 'lesson_id' => (int) $l['id'], 'user_id' => $s['id']]);
    }
}

// Spread enrollment and completion dates over the course so activity charts show real history.
foreach ($students as $s) {
    LmsEnrollment::query()->where('course_id', $cid)->where('user_id', $s['id'])->update(['created_at' => gmdate('Y-m-d H:i:s', strtotime('-' . mt_rand(8, 16) . ' days'))]);
}
foreach (LmsLessonCompletion::select(['id'], [['course_id', '=', $cid]], 'id ASC', 5000) as $i => $row) {
    LmsLessonCompletion::query()->where('id', (int) $row['id'])->update(['created_at' => gmdate('Y-m-d H:i:s', strtotime('-' . mt_rand(0, 20) . ' days -' . mt_rand(0, 600) . ' minutes'))]);
}

// --- Classes and attendance: Mon/Thu 18:00-20:00 ---------------------------------------------
$topics = [
    'PHP setup, Composer and AI tooling', 'Routing, controllers and the request lifecycle', 'Blade layouts, components and Vite',
    'Migrations, seeders and factories', 'Eloquent CRUD and mass assignment', 'Relationships and the N+1 problem',
    'Forms, validation and authentication', 'Midterm review session', 'Blog project: policies and review',
    'Filament panel setup and resources', 'Form builder and media',
];
$monday = strtotime('monday this week', strtotime('today')) - 21 * 86400;
$sessions = [];
foreach ([0, 3, 7, 10, 14, 17, 21, 24, 28, 31, 35] as $i => $offset) {
    $start = $monday + $offset * 86400 + 18 * 3600;
    $past = $start + 7200 < time();
    $sid = LmsClassSession::create([
        'course_id' => $cid, 'topic' => $topics[$i], 'description' => $i === 7 ? 'Bring your questions about weeks 1 and 2.' : null,
        'starts_at' => date('Y-m-d H:i:s', $start), 'ends_at' => date('Y-m-d H:i:s', $start + 7200),
        'location' => 'Lab 2', 'meeting_url' => '', 'status' => 'scheduled',
        // The most recent past class is left as a saved draft so the "needs finalising" flow has something in it.
        'attendance_taken' => $past && $offset !== 17 ? 1 : 0, 'created_at' => date('Y-m-d H:i:s', $monday - 86400),
    ]);
    if ($past) {
        foreach ($students as $s) {
            $status = $chance($s['attend']) ? ($chance(.08) ? 'late' : 'present') : ($chance(.25) ? 'excused' : 'absent');
            LmsAttendance::create(['session_id' => $sid, 'user_id' => $s['id'], 'status' => $status, 'marked_by' => $teacher, 'updated_at' => date('Y-m-d H:i:s', $start + 7200)]);
        }
    }
}

// --- Assignments -----------------------------------------------------------------------------
$assignments = [
    ['Blade layout with reusable components', "Build a base layout with a header, footer and a flash-message component.\n\n- Use `@extends`/`@section` or a layout component\n- At least two Blade components with props\n- Push page scripts with `@stack`", '-15 days 23:59', 100, 'published', 'all'],
    ['Blog CRUD with validation', "Create the posts CRUD for the blog project.\n\n1. Resource controller and routes\n2. Form Requests for store and update\n3. Show validation errors next to each field\n\nSubmit your GitHub repository.", '-6 days 23:59', 100, 'published', 'partial'],
    ['Authorization policies for the blog', "Add a `PostPolicy` so only authors can edit or delete their posts, and admins can do everything.\n\nWrite at least two feature tests for the policy.", '+5 days 23:59', 50, 'published', 'few'],
    ['Filament admin panel for products', "Set up a Filament panel with a Product resource: table with filters, and a form with image upload.", '+12 days 23:59', 100, 'draft', 'none'],
];
foreach ($assignments as [$title, $ins, $due, $max, $status, $mode]) {
    $dueAt = $at($due);
    $aid = LmsAssignment::create([
        'course_id' => $cid, 'title' => $title, 'instructions' => $ins, 'due_at' => $dueAt, 'max_marks' => $max,
        'submission_type' => 'github', 'allow_late' => 1, 'rubric' => "Works as described: 50%\nCode quality: 30%\nREADME and commits: 20%",
        'status' => $status, 'created_by' => $teacher, 'created_at' => date('Y-m-d H:i:s', strtotime($dueAt) - 10 * 86400),
    ]);
    if ($mode === 'none') {
        continue;
    }
    $slug = strtolower(preg_replace('/[^a-z]+/i', '-', explode(' ', $title)[0] . '-' . explode(' ', $title)[1]));
    foreach ($students as $k => $s) {
        $submits = match ($mode) { 'all' => $chance(.9 + $s['skill'] / 10), 'partial' => $chance($s['skill']), default => $k % 4 === 0 };
        if (!$submits) {
            continue;
        }
        $late = $mode !== 'few' && $chance(.12);
        $subAt = date('Y-m-d H:i:s', strtotime($dueAt) + ($late ? mt_rand(2, 30) * 3600 : -mt_rand(2, 60) * 3600));
        $graded = $mode === 'all' || ($mode === 'partial' && $k % 2 === 0);
        $marks = $graded ? round($max * min(1, $s['skill'] + mt_rand(-8, 8) / 100) * ($late ? .9 : 1)) : null;
        LmsSubmission::create([
            'assignment_id' => $aid, 'user_id' => $s['id'],
            'github_url' => 'https://github.com/' . strtolower(explode(' ', $s['name'])[0]) . '-dev/' . $slug,
            'submitted_at' => $subAt, 'is_late' => $late ? 1 : 0, 'attempt' => 1,
            'status' => $graded ? 'graded' : 'submitted', 'marks' => $marks,
            'feedback' => $graded ? ($marks >= $max * .8 ? 'Clean structure and good use of components. Well done.' : 'Works, but split the logic out of the controller and add validation messages.') : null,
            'grade_published' => $graded ? 1 : 0, 'graded_at' => $graded ? date('Y-m-d H:i:s', strtotime($subAt) + 2 * 86400) : null,
        ]);
    }
}

// --- Quizzes and exams -----------------------------------------------------------------------
$q = fn (string $type, string $prompt, string $opts, string $ans, int $marks, string $why) => QuizController::buildQuestion($type, $prompt, $opts, $ans, $marks) + ['explanation' => $why];
$quizzes = [
    [['title' => 'Week 1 quiz: Routing and MVC', 'kind' => 'quiz', 'opens_at' => $at('-17 days 09:00'), 'closes_at' => $at('-13 days 23:59'), 'time_limit' => 15, 'pass_marks' => 6, 'status' => 'published', 'results_published' => 1, 'description' => 'Ten minutes is enough. One attempt.'], [
        $q('mcq', 'Which file defines the web routes of a Laravel app?', "routes/api.php\n*routes/web.php\napp/Http/Kernel.php\nconfig/app.php", '', 1, 'Browser routes with sessions and CSRF live in routes/web.php.'),
        $q('mcq', 'Which HTTP verb should a form use to create a new post?', "GET\n*POST\nPUT\nDELETE", '', 1, 'POST creates a resource; PUT/PATCH update one.'),
        $q('tf', 'Route::resource() registers seven routes for a controller.', '', 'true', 1, 'index, create, store, show, edit, update and destroy.'),
        $q('multi', 'Which of these belong to the request lifecycle before your controller runs?', "*Middleware\n*Route matching\nBlade compilation\n*Service providers booting", '', 2, 'Views are rendered after the controller returns.'),
        $q('fill', 'The artisan command to list all routes is php artisan ___', '', "route:list", 1, 'route:list prints every registered route.'),
        $q('short', 'Which design pattern does Laravel follow (abbreviation)?', '', "MVC|Model View Controller", 1, 'Model, View, Controller.'),
        $q('mcq', 'Where should validation for a store request ideally live?', "In the Blade view\nIn the route file\n*In a Form Request class\nIn the model", '', 2, 'Form Requests keep controllers thin.'),
    ]],
    [['title' => 'Week 2 quiz: Eloquent and relationships', 'kind' => 'quiz', 'opens_at' => $at('-6 days 09:00'), 'closes_at' => $at('+2 days 23:59'), 'time_limit' => 20, 'pass_marks' => 8, 'negative_marks' => .25, 'status' => 'published', 'results_published' => 0, 'description' => 'Wrong answers on objective questions lose 0.25 marks. The last question is marked by your teacher.'], [
        $q('mcq', 'Which property protects a model from mass-assignment?', "*\$fillable\n\$hidden\n\$casts\n\$with", '', 1, 'Only attributes listed in $fillable can be mass-assigned.'),
        $q('mcq', 'A Post has many Comments. Which method goes on Post?', "belongsTo\n*hasMany\nbelongsToMany\nhasOne", '', 1, 'The parent side of a one-to-many uses hasMany.'),
        $q('tf', 'Eager loading with with() helps prevent the N+1 query problem.', '', 'true', 1, 'with() loads related rows in one extra query instead of one per parent.'),
        $q('multi', 'Which are valid Eloquent relationship types?', "*belongsToMany\n*morphTo\nhasManyMany\n*hasOneThrough", '', 2, 'hasManyMany does not exist.'),
        $q('fill', 'To load comments with posts you write Post::___(\'comments\')->get()', '', 'with', 1, 'with() eager-loads relationships.'),
        $q('long', 'Explain the N+1 problem and how you would find it in a real app.', '', '', 4, 'Look for one query per row in the debugbar or query log; fix with eager loading.'),
    ]],
    [['title' => 'Midterm exam', 'kind' => 'exam', 'opens_at' => $at('+7 days 10:00'), 'closes_at' => $at('+7 days 12:00'), 'time_limit' => 60, 'pass_marks' => 12, 'status' => 'published', 'results_published' => 0, 'shuffle_questions' => 1, 'shuffle_options' => 1, 'description' => "Covers weeks 1 and 2. 60 minutes, one attempt. Your answers save automatically; the timer is kept by the server."], [
        $q('mcq', 'What does php artisan migrate:fresh do?', "Runs only new migrations\n*Drops all tables and runs every migration\nRolls back the last batch\nSeeds the database only", '', 2, 'fresh drops everything, then migrates.'),
        $q('mcq', 'Which Blade directive outputs escaped data?', "*{{ \$value }}\n{!! \$value !!}\n@php\n@verbatim", '', 2, '{{ }} escapes with htmlspecialchars.'),
        $q('tf', 'Policies are the recommended place for model authorization rules.', '', 'true', 1, 'Policies group authorization logic per model.'),
        $q('multi', 'Which help keep a controller thin?', "*Form Requests\n*Policies\nRaw SQL in the view\n*Actions or service classes", '', 3, 'Validation, authorization and business logic move out of the controller.'),
        $q('short', 'Which artisan command creates a model with a migration?', '', 'php artisan make:model Post -m|make:model -m|php artisan make:model -m', 2, 'The -m flag adds a migration.'),
        $q('long', 'Design the tables and relationships for a blog with posts, tags and comments.', '', '', 6, 'posts, comments (post_id), tags and a post_tag pivot table.'),
    ]],
    [['title' => 'Filament basics', 'kind' => 'quiz', 'opens_at' => null, 'closes_at' => null, 'time_limit' => 10, 'pass_marks' => 0, 'status' => 'draft', 'results_published' => 0, 'description' => ''], [
        $q('mcq', 'Which command creates a Filament resource?', "*php artisan make:filament-resource\nphp artisan filament:make\nphp artisan make:resource\nphp artisan filament:install", '', 1, 'make:filament-resource scaffolds the resource classes.'),
        $q('tf', 'Filament tables can filter records without custom JavaScript.', '', 'true', 1, 'Filters are declared in PHP.'),
    ]],
];
foreach ($quizzes as $qi => [$meta, $questions]) {
    $quizId = LmsQuiz::create($meta + ['course_id' => $cid, 'max_attempts' => 1, 'shuffle_questions' => 0, 'shuffle_options' => 0, 'negative_marks' => 0, 'created_at' => $at('-20 days')]);
    $quiz = LmsQuiz::findByID($quizId);
    foreach ($questions as $i => $row) {
        LmsQuizQuestion::create($row + ['quiz_id' => $quizId, 'sort_order' => $i + 1]);
    }
    if ($qi > 1) {
        continue; // midterm not open yet; Filament quiz is a draft
    }
    $rows = LmsQuizQuestion::select(['*'], [['quiz_id', '=', $quizId]], 'sort_order ASC', 100);
    foreach ($students as $k => $s) {
        if ($qi === 0 ? !$chance(.92) : $k % 2 === 1) {
            continue; // most took the week 1 quiz; half have taken week 2 so far
        }
        $answers = [];
        $manual = [];
        foreach ($rows as $r) {
            $right = $chance($s['skill']);
            $key = json_decode((string) $r['answer_json'], true);
            $opts = json_decode((string) $r['options_json'], true) ?: [];
            $answers[(int) $r['id']] = match ($r['type']) {
                'mcq' => (string) ($right ? $key[0] : ($key[0] + 1) % count($opts)),
                'multi' => array_map('strval', $right ? $key : array_slice($key, 0, 1)),
                'tf' => $right ? $key : ($key === 'true' ? 'false' : 'true'),
                'short', 'fill' => $right ? $key[0] : 'not sure',
                default => $right ? 'Each row triggers its own query for the related data. I would check the query log or Debugbar and fix it with eager loading using with().' : 'It is when the database is slow because there are too many rows.',
            };
            if ($r['type'] === 'long' && $k % 4 === 0) {
                $manual[(int) $r['id']] = $right ? (int) $r['marks'] - 1 : 1; // teacher has marked some written answers
            }
        }
        [$score, $review] = QuizController::score($rows, $answers, $manual, (float) $quiz['negative_marks']);
        $start = strtotime($quiz['opens_at']) + mt_rand(1, 40) * 3600;
        LmsQuizAttempt::create([
            'quiz_id' => $quizId, 'user_id' => $s['id'], 'started_at' => date('Y-m-d H:i:s', $start),
            'deadline_at' => date('Y-m-d H:i:s', $start + (int) $quiz['time_limit'] * 60),
            'submitted_at' => date('Y-m-d H:i:s', $start + mt_rand(5, (int) $quiz['time_limit']) * 60),
            'answers_json' => json_encode($answers), 'manual_json' => json_encode($manual),
            'order_json' => json_encode(['questions' => array_map(fn ($r) => (int) $r['id'], $rows), 'options' => []]),
            'score' => $score, 'needs_review' => $review ? 1 : 0, 'status' => 'submitted',
        ]);
    }
}

// --- Announcements ---------------------------------------------------------------------------
foreach ([
    ['Welcome to the workshop', "Classes run Monday and Thursday, 18:00 to 20:00 in Lab 2. Install PHP 8.3, Composer and Node before the first class.", '-22 days'],
    ['Blog project groups', "Work alone, but review one classmate's pull request each week. Post your repo link in the assignment.", '-12 days'],
    ['Midterm next week', "The midterm covers weeks 1 and 2: routing, Blade, migrations and Eloquent. Thursday's class is a review session.", '-1 days'],
] as [$title, $body, $when]) {
    LmsAnnouncement::create(['course_id' => $cid, 'user_id' => $teacher, 'title' => $title, 'body' => $body, 'created_at' => $at($when)]);
}

echo 'Seeded ' . count($students) . " students (password: " . PASSWORD . "), 11 classes, 4 assignments, 4 quizzes/exams and 3 announcements.\n";
echo 'Student logins: ' . implode(', ', array_map(fn ($s) => strtolower(str_replace(' ', '.', $s['name'])) . '@' . DOMAIN, array_slice($students, 0, 3))) . " ...\n";
