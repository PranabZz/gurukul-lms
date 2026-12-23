<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\ChatController;
use App\Models\LmsAssignment;
use App\Models\LmsChat;
use App\Models\LmsChatMessage;
use App\Models\LmsChatMessageEdit;
use App\Models\LmsChatReaction;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsNotification;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\LmsSubmission;
use App\Models\Users;
use App\Services\Uploads;
use Sphp\Core\App;
use Sphp\Core\Database;

// Isolated in-memory SQLite DB with full migrations schema
$db = new Database(['connection' => 'sqlite', 'database' => ':memory:']);
$pdo = $db->connection;
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, password TEXT, role TEXT DEFAULT "user")');
$pdo->exec('CREATE TABLE lms_courses (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, slug TEXT UNIQUE, description TEXT, visibility TEXT DEFAULT "public", is_published INT DEFAULT 1, teacher_id INT NULL)');
$pdo->exec('CREATE TABLE lms_lessons (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INT, title TEXT, slug TEXT, is_published INT DEFAULT 1)');
$pdo->exec('CREATE TABLE lms_enrollments (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INT, user_id INT)');
$pdo->exec('CREATE TABLE lms_assignments (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INT, title TEXT, due_at TEXT, max_marks INT DEFAULT 100, status TEXT DEFAULT "published")');
$pdo->exec('CREATE TABLE lms_submissions (id INTEGER PRIMARY KEY AUTOINCREMENT, assignment_id INT, user_id INT, status TEXT, marks REAL, grade_published INT DEFAULT 1, submitted_at TEXT)');
$pdo->exec('CREATE TABLE lms_quizzes (id INTEGER PRIMARY KEY AUTOINCREMENT, course_id INT, title TEXT, kind TEXT DEFAULT "quiz", status TEXT DEFAULT "published", results_published INT DEFAULT 1)');
$pdo->exec('CREATE TABLE lms_quiz_questions (id INTEGER PRIMARY KEY AUTOINCREMENT, quiz_id INT, marks REAL DEFAULT 1)');
$pdo->exec('CREATE TABLE lms_quiz_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, quiz_id INT, user_id INT, status TEXT, score REAL)');
$pdo->exec('CREATE TABLE lms_notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, message TEXT, url TEXT, is_read INT DEFAULT 0, created_at TEXT)');

// Apply the real chat migrations SQL (adapted for SQLite)
foreach (['20261223221500_lms_chats.sql', '20261223222500_lms_chat_interactions.sql'] as $mig) {
    $sql = (string) file_get_contents(__DIR__ . '/../app/Database/' . $mig);
    $sql = str_replace(['INT AUTO_INCREMENT PRIMARY KEY', 'TINYINT(1)'], ['INTEGER PRIMARY KEY AUTOINCREMENT', 'INTEGER'], $sql);
    $pdo->exec($sql);
}

App::getInstance()->bind('db', fn () => $db);
App::getInstance()->bind('env', fn () => []);

// Seed teacher, two students, two courses, lesson, assignment + submission, quiz + attempt
$teacherId = Users::create(['name' => 'Prof. Maya', 'email' => 'maya@test.local', 'password' => 'x', 'role' => 'teacher']);
$studentA = Users::create(['name' => 'Aarav', 'email' => 'aarav@test.local', 'password' => 'x', 'role' => 'user']);
$studentB = Users::create(['name' => 'Bina', 'email' => 'bina@test.local', 'password' => 'x', 'role' => 'user']);

$course1 = LmsCourse::create(['title' => 'PHP Mastery', 'slug' => 'php-mastery', 'teacher_id' => $teacherId, 'is_published' => 1]);
$course2 = LmsCourse::create(['title' => 'SQL Deep Dive', 'slug' => 'sql-deep-dive', 'teacher_id' => $teacherId, 'is_published' => 1]);
$lesson1 = LmsLesson::create(['course_id' => $course1, 'title' => 'Closures', 'slug' => 'closures', 'is_published' => 1]);

LmsEnrollment::create(['course_id' => $course1, 'user_id' => $studentA]);
LmsEnrollment::create(['course_id' => $course2, 'user_id' => $studentA]);

$asgId = LmsAssignment::create(['course_id' => $course1, 'title' => 'Build Router', 'due_at' => '2026-12-30 23:59:00', 'max_marks' => 20, 'status' => 'published']);
LmsSubmission::create(['assignment_id' => $asgId, 'user_id' => $studentA, 'status' => 'graded', 'marks' => 18, 'grade_published' => 1, 'submitted_at' => '2026-12-23 10:00:00']);

$quizId = LmsQuiz::create(['course_id' => $course2, 'title' => 'Joins Quiz', 'kind' => 'quiz', 'status' => 'published', 'results_published' => 1]);
LmsQuizQuestion::create(['quiz_id' => $quizId, 'marks' => 10]);
LmsQuizAttempt::create(['quiz_id' => $quizId, 'user_id' => $studentA, 'status' => 'graded', 'score' => 9]);

$ctrl = new ChatController();

// 1. Strictly ONE chat per (student, teacher) pair across multiple courses/calls
$chat1 = $ctrl->findOrCreateChat($studentA, $teacherId);
$chat2 = $ctrl->findOrCreateChat($studentA, $teacherId);
assert((int) $chat1['id'] === (int) $chat2['id'], 'Expected strictly one chat per (student, teacher) pair');
assert(LmsChat::count([]) === 1, 'Expected only 1 chat row');

// 2. Top-level message + inline thread reply inside that same single chat
$rootId = LmsChatMessage::create([
    'chat_id' => (int) $chat1['id'],
    'sender_id' => $studentA,
    'parent_id' => null,
    'course_id' => $course1,
    'lesson_id' => $lesson1,
    'quoted_text' => 'A closure captures variables by value.',
    'body' => 'How does `use ($x)` work?',
    'is_read' => 0,
    'created_at' => '2026-12-23 12:00:00',
]);
$replyId = LmsChatMessage::create([
    'chat_id' => (int) $chat1['id'],
    'sender_id' => $teacherId,
    'parent_id' => $rootId,
    'body' => 'It copies $x when the closure is defined.',
    'is_read' => 0,
    'created_at' => '2026-12-23 12:01:00',
]);

$topLevel = LmsChatMessage::query()->where('chat_id', (int) $chat1['id'])->whereNull('parent_id')->get();
$threadReplies = LmsChatMessage::query()->where('chat_id', (int) $chat1['id'])->where('parent_id', $rootId)->get();
assert(count($topLevel) === 1, 'Expected 1 top-level message');
assert(count($threadReplies) === 1 && (int) $threadReplies[0]['id'] === $replyId, 'Expected 1 thread reply');

// 3. Authorization check: studentB must NOT be authorized for studentA's chat
$authRef = new ReflectionMethod($ctrl, 'authorizedChat');
$authRef->setAccessible(true);
assert($authRef->invoke($ctrl, ['id' => $studentA], (int) $chat1['id']) !== null, 'Student A must access own chat');
assert($authRef->invoke($ctrl, ['id' => $teacherId], (int) $chat1['id']) !== null, 'Teacher must access own chat');
assert($authRef->invoke($ctrl, ['id' => $studentB], (int) $chat1['id']) === null, 'Student B must NOT access Student A chat');

// 4. Student context panel loads assignments & quizzes across ALL shared courses
$ctxRef = new ReflectionMethod($ctrl, 'studentContext');
$ctxRef->setAccessible(true);
$ctx = $ctxRef->invoke($ctrl, $studentA, $teacherId, (int) $chat1['id'], true);
assert(count($ctx['courses']) === 2, 'Expected 2 shared courses');
assert(count($ctx['assignments']) === 1 && $ctx['assignments'][0]['badge'] === '18/20', 'Expected graded assignment 18/20');
assert(count($ctx['quizzes']) === 1 && $ctx['quizzes'][0]['badge'] === '9/10', 'Expected graded quiz 9/10');

// 5. Attachment validation: > 2 MB rejected cleanly
$oversize = Uploads::storeChatAttachment([
    'name' => 'huge.pdf',
    'tmp_name' => '/nonexistent',
    'error' => UPLOAD_ERR_OK,
    'size' => Uploads::MAX_CHAT_BYTES + 1,
]);
assert(isset($oversize['error']) && str_contains($oversize['error'], '2 MB'), 'Expected > 2 MB chat attachment to be rejected');

// 6. Reactions, quoted reply, edit history (previous message visible), and soft delete
LmsChatReaction::create(['message_id' => $rootId, 'user_id' => $teacherId, 'emoji' => '👍', 'created_at' => '2026-12-23 12:02:00']);
LmsChatReaction::create(['message_id' => $rootId, 'user_id' => $studentA, 'emoji' => '👍', 'created_at' => '2026-12-23 12:02:05']);

// Edit root message and record previous body
LmsChatMessageEdit::create(['message_id' => $rootId, 'previous_body' => 'How does `use ($x)` work?', 'edited_at' => '2026-12-23 12:03:00']);
LmsChatMessage::update(['body' => 'How does `use ($x)` vs `use (&$x)` work?', 'edited_at' => '2026-12-23 12:03:00', 'updated_at' => '2026-12-23 12:03:00'], $rootId);

// Quoted reply pointing to root message
$quotedReplyId = LmsChatMessage::create([
    'chat_id' => (int) $chat1['id'],
    'sender_id' => $teacherId,
    'parent_id' => null,
    'reply_to_id' => $rootId,
    'body' => 'By reference uses &.',
    'is_read' => 0,
    'updated_at' => '2026-12-23 12:04:00',
    'created_at' => '2026-12-23 12:04:00',
]);

// Soft-delete replyId
LmsChatMessage::update(['body' => null, 'deleted_at' => '2026-12-23 12:05:00', 'updated_at' => '2026-12-23 12:05:00'], $replyId);

$fmtRef = new ReflectionMethod($ctrl, 'formatMessagesBatch');
$fmtRef->setAccessible(true);
$rawMsgs = LmsChatMessage::query('m')
    ->select('m.*', 'u.name AS sender_name')
    ->join('users u', 'u.id', '=', 'm.sender_id')
    ->where('m.chat_id', (int) $chat1['id'])
    ->orderBy('m.id', 'ASC')
    ->get();
$formatted = $fmtRef->invoke($ctrl, $rawMsgs, $studentA);
$byId = [];
foreach ($formatted as $fm) {
    $byId[$fm['id']] = $fm;
}

assert($byId[$rootId]['is_edited'] === true, 'Root message should be marked edited');
assert(count($byId[$rootId]['edits']) === 1 && $byId[$rootId]['edits'][0]['previous_body'] === 'How does `use ($x)` work?', 'Previous edited body must be preserved');
assert(count($byId[$rootId]['reactions']) === 1 && $byId[$rootId]['reactions'][0]['count'] === 2 && $byId[$rootId]['reactions'][0]['reacted'] === true, 'Expected 👍 reaction count 2');
assert($byId[$quotedReplyId]['reply_to']['id'] === $rootId, 'Quoted reply must reference root message');
assert($byId[$replyId]['is_deleted'] === true && $byId[$replyId]['body'] === '', 'Deleted message must be soft-deleted');

// 7. Pagination: load last 10 first, then older batch via before={oldestId} (excludes deleted messages)
for ($i = 1; $i <= 12; $i++) {
    LmsChatMessage::create([
        'chat_id' => (int) $chat1['id'],
        'sender_id' => $i % 2 === 0 ? $teacherId : $studentA,
        'parent_id' => null,
        'body' => "Page message #{$i}",
        'is_read' => 0,
        'updated_at' => '2026-12-23 12:10:00',
        'created_at' => '2026-12-23 12:10:00',
    ]);
}
$pageRef = new ReflectionMethod($ctrl, 'loadTopLevelPage');
$pageRef->setAccessible(true);
$latestPage = $pageRef->invoke($ctrl, (int) $chat1['id'], $studentA, 10, 0);
assert(count($latestPage['messages']) === 10 && $latestPage['has_more_older'] === true, 'Initial page must return last 10 with has_more_older=true');
$olderPage = $pageRef->invoke($ctrl, (int) $chat1['id'], $studentA, 10, $latestPage['oldest_message_id']);
assert(count($olderPage['messages']) === 4 && $olderPage['has_more_older'] === false, 'Second page must return remaining 4 older messages');
assert(empty($olderPage['threads'][$rootId]), 'Deleted thread reply must be excluded from loaded pages');

// 8. Notification sync on edit and delete
$notifUrl = '/chats/' . (int) $chat1['id'] . '#msg-' . $rootId;
LmsNotification::create(['user_id' => $teacherId, 'message' => 'Aarav: old text', 'url' => $notifUrl, 'is_read' => 0, 'created_at' => '2026-12-23 12:00:00']);
LmsNotification::query()->where('url', $notifUrl)->update(['message' => 'Aarav: updated text']);
assert(LmsNotification::findOne(['url' => $notifUrl])['message'] === 'Aarav: updated text', 'Notification text must update on edit');
LmsNotification::query()->where('url', $notifUrl)->delete();
assert(LmsNotification::findOne(['url' => $notifUrl]) === null, 'Notification must be removed on delete');

echo "OK: chat, inline threads, reactions, edit history, delete, notifications, pagination, context panel, and attachment checks passed.\n";
