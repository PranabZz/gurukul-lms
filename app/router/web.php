<?php

use App\Controllers\Admin\UserAdminController;
use App\Controllers\AssignmentController;
use App\Controllers\CatalogController;
use App\Controllers\ChatController;
use App\Controllers\ClassroomController;
use App\Controllers\CourseHubController;
use App\Controllers\QuizController;
use App\Controllers\StudentsController;
use App\Controllers\Dashboard\DashboardController;
use App\Controllers\DocsController;
use App\Controllers\HomeController;
use App\Controllers\LmsCourseController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthenticatedUser;
use App\Middleware\TeacherMiddleware;
use Sphp\Core\Router;

$router = app('router');

// ======================
// Public & Course Player Routes
// ======================
$router->get('/', HomeController::class, 'index');
$router->get('/catalog', CatalogController::class, 'index');
$router->get('/catalog/{slug}', CatalogController::class, 'show');
$router->get('/explore', CatalogController::class, 'explore');
$router->get('/docs', DocsController::class, 'index');
$router->get('/docs/{week}', DocsController::class, 'week');
$router->get('/docs/{week}/{slug}', DocsController::class, 'show');

// Dynamic LMS Course Player (public courses open to all; private courses require enrollment/admin)
$router->get('/learn/{courseSlug}', LmsCourseController::class, 'learnIndex');
$router->get('/learn/{courseSlug}/{lessonSlug}', LmsCourseController::class, 'learnLesson');
$router->post('/learn/{courseSlug}/{lessonSlug}/complete', LmsCourseController::class, 'toggleComplete');

// ======================
// Teaching routes: teachers only, and only for their own courses (checked per item).
// Registered first: the first matching route wins, so /quizzes/new must come before /quizzes/{id}.
// ======================
$router->group(['middleware' => [TeacherMiddleware::class]], function (Router $r) {
    $r->post('/courses', LmsCourseController::class, 'store');
    $r->post('/courses/{id}/update', LmsCourseController::class, 'update');
    $r->post('/courses/{id}/toggle', LmsCourseController::class, 'toggleCourse');
    $r->post('/courses/{id}/delete', LmsCourseController::class, 'destroy');

    $r->get('/courses/{id}/lessons/create', LmsCourseController::class, 'createLesson');
    $r->post('/courses/{id}/lessons', LmsCourseController::class, 'storeLesson');
    $r->get('/courses/{id}/lessons/{lessonId}/edit', LmsCourseController::class, 'editLesson');
    $r->post('/courses/{id}/lessons/{lessonId}/update', LmsCourseController::class, 'updateLesson');
    $r->post('/courses/{id}/pages', LmsCourseController::class, 'storePage');
    $r->post('/courses/{id}/pages/{lessonId}/toggle', LmsCourseController::class, 'togglePage');
    $r->post('/courses/{id}/pages/{lessonId}/delete', LmsCourseController::class, 'deletePage');
    $r->post('/courses/{id}/enrollments/{enrollmentId}/delete', LmsCourseController::class, 'unenroll');
    $r->post('/courses/preview-markdown', LmsCourseController::class, 'previewMarkdown');

    $r->post('/courses/{id}/announcements', CourseHubController::class, 'storeAnnouncement');
    $r->post('/courses/{id}/announcements/{annId}/delete', CourseHubController::class, 'deleteAnnouncement');

    $r->get('/students', StudentsController::class, 'index');

    // Assignments
    $r->get('/assignments/new', AssignmentController::class, 'create');
    $r->post('/assignments', AssignmentController::class, 'store');
    $r->get('/assignments/{id}/submissions/{subId}', AssignmentController::class, 'review');
    $r->post('/assignments/{id}/update', AssignmentController::class, 'update');
    $r->post('/assignments/{id}/publish', AssignmentController::class, 'publish');
    $r->post('/assignments/{id}/duplicate', AssignmentController::class, 'duplicate');
    $r->post('/assignments/{id}/delete', AssignmentController::class, 'destroy');
    $r->post('/assignments/{id}/publish-grades', AssignmentController::class, 'publishGrades');
    $r->post('/assignments/{id}/submissions/{subId}/grade', AssignmentController::class, 'grade');

    // Quizzes & exams
    $r->get('/quizzes/new', QuizController::class, 'create');
    $r->post('/quizzes', QuizController::class, 'store');
    $r->get('/quizzes/{id}/edit', QuizController::class, 'edit');
    $r->get('/quizzes/{id}/preview', QuizController::class, 'preview');
    $r->get('/quizzes/{id}/results', QuizController::class, 'results');
    $r->get('/quizzes/{id}/lessons/{lessonId}', QuizController::class, 'lessonSource');
    $r->post('/quizzes/{id}/settings', QuizController::class, 'settings');
    $r->post('/quizzes/{id}/questions', QuizController::class, 'addQuestion');
    $r->post('/quizzes/{id}/questions/{questionId}/update', QuizController::class, 'updateQuestion');
    $r->post('/quizzes/{id}/questions/{questionId}/duplicate', QuizController::class, 'duplicateQuestion');
    $r->post('/quizzes/{id}/questions/{questionId}/delete', QuizController::class, 'deleteQuestion');
    $r->post('/quizzes/{id}/reorder', QuizController::class, 'reorder');
    $r->post('/quizzes/{id}/import', QuizController::class, 'import');
    $r->post('/quizzes/{id}/bank', QuizController::class, 'copyFromBank');
    $r->post('/quizzes/{id}/publish', QuizController::class, 'publish');
    $r->post('/quizzes/{id}/duplicate', QuizController::class, 'duplicate');
    $r->post('/quizzes/{id}/delete', QuizController::class, 'destroy');
    $r->get('/quizzes/{id}/attempts/{attemptId}/review', QuizController::class, 'review');
    $r->post('/quizzes/{id}/attempts/{attemptId}/grade', QuizController::class, 'gradeAttempt');
    $r->post('/quizzes/{id}/publish-results', QuizController::class, 'publishResults');

    // Classes & attendance
    $r->post('/classes', ClassroomController::class, 'storeClass');
    $r->post('/classes/{sid}/update', ClassroomController::class, 'updateClass');
    $r->post('/classes/{sid}/cancel', ClassroomController::class, 'cancelClass');
    $r->get('/attendance/take', ClassroomController::class, 'take');
    $r->get('/attendance/reports', ClassroomController::class, 'reports');
    $r->post('/attendance/sessions', ClassroomController::class, 'quickSession');
    $r->post('/attendance/sessions/{sid}', ClassroomController::class, 'saveSession');
});

// ======================
// Authenticated Student & Workspace Routes
// ======================
$router->group(['middleware' => [AuthenticatedUser::class]], function (Router $r) {
    $r->get('/dashboard', DashboardController::class, 'index');
    $r->get('/courses', DashboardController::class, 'courses');
    $r->post('/courses/enroll', LmsCourseController::class, 'enroll');

    // Notifications
    $r->get('/notifications', CourseHubController::class, 'notifications');
    $r->post('/notifications/read-all', CourseHubController::class, 'readAll');
    $r->get('/notifications/{nid}', CourseHubController::class, 'openNotification');

    // Chats (student <-> teacher, one chat per pair with inline threads & attachments)
    $r->get('/chats', ChatController::class, 'index');
    $r->get('/chats/inbox', ChatController::class, 'inbox');
    $r->post('/chats/start', ChatController::class, 'start');
    $r->post('/chats/ask', ChatController::class, 'askFromLesson');
    $r->get('/chats/{id}', ChatController::class, 'show');
    $r->get('/chats/{id}/messages', ChatController::class, 'poll');
    $r->post('/chats/{id}/messages', ChatController::class, 'send');
    $r->post('/chats/{id}/messages/{msgId}/edit', ChatController::class, 'editMessage');
    $r->post('/chats/{id}/messages/{msgId}/delete', ChatController::class, 'deleteMessage');
    $r->post('/chats/{id}/messages/{msgId}/react', ChatController::class, 'toggleReaction');
    $r->get('/chats/{id}/attachments/{msgId}', ChatController::class, 'attachment');

    // Course page: the teacher's studio, or the student's course overview. Access is checked per course.
    $r->get('/courses/{id}', LmsCourseController::class, 'show');
    $r->get('/courses/{id}/announcements', CourseHubController::class, 'announcements');
    $r->get('/courses/{id}/people', CourseHubController::class, 'people');

    // Modules. Each lists the signed-in user's own courses only; every item checks course access itself.
    $r->get('/assignments', AssignmentController::class, 'index');
    $r->get('/assignments/{id}', AssignmentController::class, 'show');
    $r->post('/assignments/{id}/submit', AssignmentController::class, 'submit');
    $r->get('/assignments/{id}/attachment', AssignmentController::class, 'attachment');
    $r->get('/assignments/{id}/submissions/{subId}/file', AssignmentController::class, 'file');

    $r->get('/quizzes', QuizController::class, 'index');
    $r->get('/quizzes/{id}', QuizController::class, 'show');
    $r->post('/quizzes/{id}/start', QuizController::class, 'start');
    $r->get('/quizzes/{id}/attempts/{attemptId}', QuizController::class, 'take');
    $r->post('/quizzes/{id}/attempts/{attemptId}/save', QuizController::class, 'save');
    $r->post('/quizzes/{id}/attempts/{attemptId}/violation', QuizController::class, 'recordViolation');
    $r->post('/quizzes/{id}/attempts/{attemptId}/submit', QuizController::class, 'submit');
    $r->get('/quizzes/{id}/attempts/{attemptId}/result', QuizController::class, 'result');

    $r->get('/attendance', ClassroomController::class, 'attendance');
    $r->get('/classes', ClassroomController::class, 'classes');

    $r->get('/notes', App\Controllers\LmsNotesController::class, 'index');
    $r->get('/notes/create', App\Controllers\LmsNotesController::class, 'create');
    $r->get('/notes/{id}', App\Controllers\LmsNotesController::class, 'show');
    $r->post('/notes/sticky', App\Controllers\LmsNotesController::class, 'storeStickyNotes');
    $r->post('/notes/course', App\Controllers\LmsNotesController::class, 'storeCourseNotes');
    $r->post('/notes/edit', App\Controllers\LmsNotesController::class, 'editNotes');
});


// ======================
// Admin: users and roles
// ======================
$router->group(['middleware' => [AdminMiddleware::class]], function (Router $r) {
    // Admins run the platform (accounts and roles), not course content.
    // Users and roles
    $r->get('/admin/users', UserAdminController::class, 'index');
    $r->post('/admin/users/{id}/role', UserAdminController::class, 'setRole');
});
