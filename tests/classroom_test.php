<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AssignmentController;
use App\Controllers\ClassroomController;
use App\Controllers\QuizController;
use App\Services\Access;
use App\Services\Uploads;

// --- Roles and course-level permission -------------------------------------------------
$course = ['id' => 1, 'teacher_id' => 7, 'is_published' => 1];
assert(!Access::canManage(['id' => 1, 'role' => 'admin'], $course), 'Admins have no course access');
assert(!Access::canManage(['id' => 7, 'role' => 'admin'], $course), 'Even an admin set as teacher_id cannot manage');
assert(Access::canManage(['id' => 7, 'role' => 'teacher'], $course), 'Assigned teacher manages the course');
assert(!Access::canManage(['id' => 8, 'role' => 'teacher'], $course), 'Another teacher cannot manage it');
assert(!Access::canManage(['id' => 7, 'role' => 'user'], $course), 'A demoted teacher loses access even if still assigned');
assert(!Access::canManage(null, $course), 'Guests manage nothing');
assert(Access::role(['role' => 'superuser']) === 'user', 'Unknown roles fall back to student');

// --- Quiz question building and auto-grading -------------------------------------------
$mcq = QuizController::buildQuestion('mcq', 'Which verb creates?', "GET\n*POST\nFETCH", '', 2);
assert(!isset($mcq['error']) && json_decode($mcq['answer_json'], true) === [1], 'MCQ stores the starred option index');
assert(isset(QuizController::buildQuestion('mcq', 'Q', "*A\n*B", '', 1)['error']), 'MCQ needs exactly one correct option');
assert(isset(QuizController::buildQuestion('mcq', 'Q', '*Only one', '', 1)['error']), 'Choice questions need two options');
assert(isset(QuizController::buildQuestion('bogus', 'Q', '', '', 1)['error']), 'Unknown types are rejected');
assert(isset(QuizController::buildQuestion('tf', 'Q', '', 'maybe', 1)['error']), 'True/false needs true or false');

$q = fn (array $b, int $id) => $b + ['id' => $id];
$questions = [
    $q($mcq, 1),
    $q(QuizController::buildQuestion('multi', 'Pick HTTP verbs', "*GET\nSEND\n*PUT", '', 2), 2),
    $q(QuizController::buildQuestion('tf', 'PHP is compiled ahead of time', '', 'false', 1), 3),
    $q(QuizController::buildQuestion('fill', 'Laravel ORM is ___', '', "Eloquent", 1), 4),
    $q(QuizController::buildQuestion('long', 'Explain middleware', '', '', 5), 5),
];
assert(QuizController::autoScore($questions[0], '1') === 2.0, 'Correct MCQ scores full marks');
assert(QuizController::autoScore($questions[0], '0') === 0.0, 'Wrong MCQ scores zero');
assert(QuizController::autoScore($questions[1], ['2', '0']) === 2.0, 'Multi-select order does not matter');
assert(QuizController::autoScore($questions[1], ['0']) === 0.0, 'Partial multi-select scores zero');
assert(QuizController::autoScore($questions[3], 'Eloquent') === null, 'Fill-in answers go to the teacher, even when they match');
assert(QuizController::autoScore($questions[4], 'anything') === null, 'Written answers are not auto-graded');

[$score, $review] = QuizController::score($questions, [1 => '1', 2 => ['0', '2'], 3 => 'false', 4 => 'Eloquent', 5 => 'It filters requests']);
assert($score === 5.0 && $review === true, 'Objective marks add up; typed answers flag review');
[$score, $review] = QuizController::score($questions, [4 => 'Eloquent', 5 => 'It filters requests'], [4 => 1, 5 => 4]);
assert($score === 5.0 && $review === false, 'Teacher marks count and clear the review flag');

// Negative marking: wrong objective answers lose marks, blanks do not, total never below zero.
[$score] = QuizController::score($questions, [1 => '1', 2 => ['0'], 3 => 'true'], [], 0.5);
assert($score === 1.0, 'Two wrong answers at -0.5 from a correct 2: got ' . $score);
[$score] = QuizController::score($questions, [1 => '0'], [], 5);
assert($score === 0.0, 'Negative marking never drops the total below zero');
[$score] = QuizController::score($questions, [], [], 1);
assert($score === 0.0, 'Blank answers are never penalised');

// Paste-in / AI import format.
$parsed = QuizController::parseQuestions("**1. Which verb creates?** [2]\nA) GET\nB) POST\nAnswer: B\nExplanation: POST sends data.\n\nQ: Superglobals?\n- [x] \$_GET\n- [ ] \$_TEMP\n- [x] \$_POST\n\nQ: PHP 8 has enums.\nAnswer: True\n\nQ: ORM is ___\nAnswer: Eloquent | Eloquent ORM\n\nQ: Explain middleware. [5]\nType: written\n\nQ: Broken\n* one");
$types = array_column($parsed['questions'], 'type');
assert($types === ['mcq', 'multi', 'tf', 'fill', 'long'], 'Parser types: ' . implode(',', $types));
assert($parsed['questions'][0]['prompt'] === 'Which verb creates?' && (int) $parsed['questions'][0]['marks'] === 2, 'Parser strips numbering, bold and [marks]');
assert(json_decode($parsed['questions'][0]['answer_json'], true) === [1] && $parsed['questions'][0]['explanation'] === 'POST sends data.', 'Lettered answer and explanation');
assert(json_decode($parsed['questions'][1]['answer_json'], true) === [0, 2], 'Checkbox options mark correct answers');
assert(json_decode($parsed['questions'][3]['answer_json'], true) === ['Eloquent', 'Eloquent ORM'], 'Pipe-separated accepted answers');
assert(count($parsed['errors']) === 1, 'Invalid questions are reported, not imported');

// Question builder rows → buildQuestion arguments (blank rows dropped, ticks follow their row).
[$t, $p, $o, $ans, $m] = QuizController::questionInput(['type' => 'multi', 'prompt' => ' Verbs? ', 'opt' => [0 => 'GET', 1 => '', 4 => 'PUT', 5 => 'EAT'], 'correct' => ['0', '4'], 'marks' => '2']);
assert($o === "*GET\n*PUT\nEAT" && $p === 'Verbs?' && $m === 2, 'Builder options serialise with correct marks');
assert(json_decode(QuizController::buildQuestion($t, $p, $o, $ans, $m)['answer_json'], true) === [0, 1], 'Correct indexes follow the kept rows');
[, , , $ans] = QuizController::questionInput(['type' => 'short', 'prompt' => 'ORM?', 'accept' => ['Eloquent', ' ', 'Eloquent ORM']]);
assert(json_decode(QuizController::buildQuestion('short', 'ORM?', '', $ans, 1)['answer_json'], true) === ['Eloquent', 'Eloquent ORM'], 'Accepted answers skip blanks');

// Quiz states.
$base = ['status' => 'published', 'opens_at' => null, 'closes_at' => null];
assert(QuizController::state(['status' => 'draft'] + $base) === 'draft', 'Unpublished is draft');
assert(QuizController::state(['opens_at' => date('Y-m-d H:i:s', time() + 600)] + $base) === 'scheduled', 'Future open is scheduled');
assert(QuizController::state(['closes_at' => date('Y-m-d H:i:s', time() - 60)] + $base) === 'closed', 'Past close is closed');
assert(QuizController::state($base) === 'open', 'Published with no window is open');

// --- Server-side quiz timing -----------------------------------------------------------
$quiz = ['status' => 'published', 'opens_at' => null, 'closes_at' => null, 'max_attempts' => 1, 'time_limit' => 30];
$now = strtotime('2026-12-21 10:00:00');
assert(QuizController::cannotStart($quiz, 0, $now) === null, 'Open quiz can be started');
assert(QuizController::cannotStart($quiz, 1, $now) !== null, 'Attempt limit is enforced');
assert(QuizController::cannotStart(['status' => 'draft'] + $quiz, 0, $now) !== null, 'Drafts cannot be started');
assert(QuizController::cannotStart(['closes_at' => '2026-12-21 09:00:00'] + $quiz, 0, $now) !== null, 'Closed quiz cannot be started');
assert(QuizController::cannotStart(['opens_at' => '2026-12-21 11:00:00'] + $quiz, 0, $now) !== null, 'Quiz cannot start before it opens');
assert(QuizController::deadline($quiz, $now) === '2026-12-21 10:30:00', 'Deadline is start + time limit');
assert(QuizController::deadline(['closes_at' => '2026-12-21 10:10:00'] + $quiz, $now) === '2026-12-21 10:10:00', 'Closing time caps the deadline');
assert(QuizController::deadline(['time_limit' => 0] + $quiz, $now) === null, 'Untimed and no close means no deadline');

// --- Assignment submission window and GitHub links ---------------------------------------
$a = ['status' => 'published', 'due_at' => '2026-12-21 12:00:00', 'allow_late' => 0];
assert(AssignmentController::canSubmit($a, null, strtotime('2026-12-21 11:00:00')), 'Before due date: can submit');
assert(!AssignmentController::canSubmit($a, null, strtotime('2026-12-21 13:00:00')), 'After due date with no late work: closed');
assert(AssignmentController::canSubmit(['allow_late' => 1] + $a, null, strtotime('2026-12-21 13:00:00')), 'Late allowed: can submit');
assert(AssignmentController::canSubmit($a, ['status' => 'returned'], strtotime('2026-12-22 13:00:00')), 'Returned work can be resubmitted');
assert(!AssignmentController::canSubmit($a, ['status' => 'graded'], strtotime('2026-12-21 11:00:00')), 'Graded work is locked');
assert(!AssignmentController::canSubmit(['status' => 'draft'] + $a, null, 0), 'Drafts accept no submissions');
assert(AssignmentController::validGithubUrl('https://github.com/acme/shop-api'), 'Repository URL is valid');
assert(AssignmentController::validGithubUrl('https://github.com/acme/shop-api/tree/main/src'), 'Deep repository URL is valid');
assert(!AssignmentController::validGithubUrl('http://github.com/acme/shop'), 'Plain http is rejected');
assert(!AssignmentController::validGithubUrl('https://github.com.evil.io/acme/shop'), 'Look-alike host is rejected');
assert(!AssignmentController::validGithubUrl('https://github.com/acme'), 'A profile is not a repository');
assert(!AssignmentController::validGithubUrl('javascript:alert(1)'), 'Script URLs are rejected');

// Student assignment tabs.
$t = strtotime('2026-12-21 10:00:00');
$a = ['due_at' => '2026-12-22 10:00:00', 'sub_status' => null, 'grade_published' => 0];
assert(AssignmentController::studentBucket($a, $t) === 'todo', 'Not submitted, not due: to do');
assert(AssignmentController::studentBucket(['due_at' => '2026-12-20 10:00:00'] + $a, $t) === 'overdue', 'Not submitted, past due: overdue');
assert(AssignmentController::studentBucket(['sub_status' => 'returned'] + $a, $t) === 'todo', 'Returned work goes back to to do');
assert(AssignmentController::studentBucket(['sub_status' => 'graded'] + $a, $t) === 'submitted', 'Unpublished grade stays hidden');
assert(AssignmentController::studentBucket(['sub_status' => 'graded', 'grade_published' => 1] + $a, $t) === 'graded', 'Published grade: graded');

// --- PDF upload guard (no real upload in CLI, so every fake file must be refused) --------
assert(isset(Uploads::storePdf(null)['error']), 'Missing file is refused');
assert(isset(Uploads::storePdf(['error' => UPLOAD_ERR_OK, 'size' => 11 * 1024 * 1024, 'tmp_name' => '', 'name' => 'a.pdf'])['error']), 'Oversized file is refused');
$fake = tempnam(sys_get_temp_dir(), 'pdf');
file_put_contents($fake, '%PDF-1.4 not really uploaded');
assert(isset(Uploads::storePdf(['error' => UPLOAD_ERR_OK, 'size' => 30, 'tmp_name' => $fake, 'name' => 'a.pdf'])['error']), 'Files that were not uploaded over HTTP are refused');
unlink($fake);

// --- Attendance rate --------------------------------------------------------------------
assert(ClassroomController::rate([]) === null, 'No records means no rate');
assert(ClassroomController::rate(['present', 'late', 'absent', 'excused']) === 67, 'Late counts as attended; excused is left out');
assert(ClassroomController::rate(['excused']) === null, 'Only excused classes means no rate');
assert(ClassroomController::absenceStreak(['absent', 'present', 'absent', 'excused', 'absent']) === 2, 'Streak skips excused, stops at attended');
assert(ClassroomController::absenceStreak(['absent', 'late']) === 0, 'Attending last class resets the streak');
assert(ClassroomController::counts(['present', 'late', 'late', null])['late'] === 2, 'Counts per status, ignoring unmarked');
assert(ClassroomController::csvSafe('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")", 'CSV cells cannot start a formula');
assert(ClassroomController::csvSafe('-5') === '-5' && ClassroomController::csvSafe('Ram') === 'Ram', 'Numbers and names unchanged');

// --- Schema: duplicates are impossible at the database level ----------------------------
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE lms_courses (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT)');
$sql = file_get_contents(__DIR__ . '/../app/Database/20261221120000_lms_classroom.sql');
$sql = preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
$sql = preg_replace('/\bTINYINT\(\d+\)/i', 'INTEGER', $sql);
$pdo->exec($sql);
$mods = file_get_contents(__DIR__ . '/../app/Database/20261221150000_lms_modules.sql');
$pdo->exec(preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $mods));
$pdo->exec("INSERT INTO lms_courses (title) VALUES ('C')");
$pdo->exec("INSERT INTO lms_class_sessions (course_id, topic, starts_at, ends_at) VALUES (1, 'T', '2026-12-21 10:00', '2026-12-21 11:00')");
$pdo->exec("INSERT INTO lms_attendance (session_id, user_id, status) VALUES (1, 5, 'present')");
$dup = false;
try {
    $pdo->exec("INSERT INTO lms_attendance (session_id, user_id, status) VALUES (1, 5, 'absent')");
} catch (PDOException) {
    $dup = true;
}
assert($dup, 'Second attendance row for the same student and class is rejected');
$pdo->exec("INSERT INTO lms_assignments (course_id, title, due_at) VALUES (1, 'A', '2026-12-30 10:00')");
$pdo->exec('INSERT INTO lms_submissions (assignment_id, user_id) VALUES (1, 5)');
$dup = false;
try {
    $pdo->exec('INSERT INTO lms_submissions (assignment_id, user_id) VALUES (1, 5)');
} catch (PDOException) {
    $dup = true;
}
assert($dup, 'One submission row per student per assignment');
$pdo->exec("INSERT INTO lms_attendance_log (session_id, user_id, old_status, new_status, changed_by, changed_at) VALUES (1, 5, 'present', 'late', 7, '2026-12-21 12:00')");
assert((int) $pdo->query('SELECT COUNT(*) FROM lms_attendance_log')->fetchColumn() === 1, 'Attendance audit log table exists');

// Login throttle: 5 failures lock that email from this IP; other emails are unaffected; success clears it.
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
$victim = 'throttle-' . bin2hex(random_bytes(4)) . '@example.test';
for ($i = 0; $i < 4; $i++) { \App\Services\LoginThrottle::fail($victim); }
assert(\App\Services\LoginThrottle::lockedFor($victim) === 0, 'Four failures do not lock');
\App\Services\LoginThrottle::fail($victim);
assert(\App\Services\LoginThrottle::lockedFor($victim) > 0, 'Five failures lock the email');
assert(\App\Services\LoginThrottle::lockedFor('other-' . $victim) === 0, 'Other emails are not locked');
\App\Services\LoginThrottle::clear($victim);
assert(\App\Services\LoginThrottle::lockedFor($victim) === 0, 'Clearing unlocks');
assert(!str_contains(\App\Services\LmsMarkdown::render('[x](//evil.test)'), 'href="//evil.test"'), 'Protocol-relative links are not rendered as links');
assert(!str_contains(\App\Services\LmsMarkdown::render('[x](/\\evil.test)'), 'href='), 'Backslash open-redirect links are rejected in Markdown');
assert(!str_contains(\App\Services\LmsMarkdown::render('[x](javascript:alert(1))'), 'href='), 'javascript: links are rejected in Markdown');
assert(str_contains(\App\Services\LmsMarkdown::render('[x](https://example.test)'), 'rel="noopener noreferrer"'), 'External Markdown links include rel=noopener noreferrer');

// Open-redirect guard (GuestProgress::safeNext): blocks //, /\, control chars, and full URLs.
assert(\App\Services\GuestProgress::safeNext('/quizzes/7') === '/quizzes/7', 'Valid internal path allowed');
assert(\App\Services\GuestProgress::safeNext('/quizzes/7?tab=1') === '/quizzes/7?tab=1', 'Internal path with query allowed');
assert(\App\Services\GuestProgress::safeNext('//evil.com') === null, 'Protocol-relative // blocked');
assert(\App\Services\GuestProgress::safeNext('/\\evil.com') === null, 'Backslash /\\ open redirect blocked');
assert(\App\Services\GuestProgress::safeNext('/ok\\evil') === null, 'Embedded backslash blocked');
assert(\App\Services\GuestProgress::safeNext("/ok\r\nLocation: https://evil.com") === null, 'CRLF control chars blocked');
assert(\App\Services\GuestProgress::safeNext('https://evil.com/quizzes/7') === null, 'External scheme blocked');

echo "OK: Classroom (roles, quizzes, assignments, uploads, attendance, schema) tests passed.\n";
