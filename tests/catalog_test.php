<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../bootstrap/app.php';

use App\Controllers\CatalogController;
use App\Models\LmsCourse;
use App\Services\Uploads;
use Sphp\Core\View;

// 0. Thumbnail, YouTube & image upload validation
assert(LmsCourse::sanitizeThumbnail('/img/courses/laravel-workshop.jpg') === '/img/courses/laravel-workshop.jpg', 'Local /img path allowed');
assert(LmsCourse::sanitizeThumbnail('https://cdn.example.com/thumb.jpg') === 'https://cdn.example.com/thumb.jpg', 'HTTPS URL allowed');
assert(LmsCourse::sanitizeThumbnail('javascript:alert(1)') === null, 'javascript: thumbnail rejected');
assert(LmsCourse::sanitizeThumbnail('//evil.com/x.png') === null, 'Protocol-relative thumbnail rejected');
assert(LmsCourse::sanitizeThumbnail('') === null, 'Blank thumbnail becomes null');
assert(is_file(__DIR__ . '/../public/img/courses/laravel-workshop.jpg'), 'Laravel thumbnail exists in public/img/courses');
assert(is_file(__DIR__ . '/../public/img/courses/rag-systems-python.jpg'), 'RAG thumbnail exists in public/img/courses');

assert(LmsCourse::sanitizeYoutubeUrl('https://youtu.be/dQw4w9WgXcQ?t=10') === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Short YouTube URL normalized');
assert(LmsCourse::sanitizeYoutubeUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ') === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Watch YouTube URL accepted');
assert(LmsCourse::sanitizeYoutubeUrl('https://evil.com/watch?v=dQw4w9WgXcQ') === null, 'Non-YouTube host rejected');
assert(LmsCourse::sanitizeYoutubeUrl('javascript:alert(1)') === null, 'Script URL rejected');
assert(LmsCourse::youtubeId('https://www.youtube.com/watch?v=dQw4w9WgXcQ') === 'dQw4w9WgXcQ', 'YouTube ID extracted');

assert(isset(Uploads::storeCourseThumbnail(null)['error']), 'Missing thumbnail file rejected');
assert(isset(Uploads::storeCourseThumbnail(['error' => UPLOAD_ERR_OK, 'size' => 6 * 1024 * 1024, 'tmp_name' => '', 'name' => 'big.jpg'])['error']), 'Oversized thumbnail rejected');

// 1. Length buckets
assert(CatalogController::lengthBucket(0) === 'short', '0 lessons is short');
assert(CatalogController::lengthBucket(8) === 'short', '8 lessons is short');
assert(CatalogController::lengthBucket(9) === 'medium', '9 lessons is medium');
assert(CatalogController::lengthBucket(15) === 'medium', '15 lessons is medium');
assert(CatalogController::lengthBucket(16) === 'long', '16 lessons is long');

// 2. Filtering & sorting logic
$sampleCards = [
    [
        'id' => 1,
        'title' => 'Laravel Full-Stack Workshop',
        'slug' => 'laravel-workshop',
        'description' => 'Build full-stack apps with PHP and Laravel.',
        'thumbnail_url' => '/img/courses/laravel-workshop.jpg',
        'teacher_name' => 'Pranab Kc',
        'lesson_count' => 16,
        'module_count' => 4,
        'module_labels' => ['Week 1: Foundations', 'Week 2: Eloquent'],
        'enrolled_count' => 12,
        'quiz_count' => 4,
        'assignment_count' => 3,
        'has_final_quiz' => false,
        'is_enrolled' => true,
        'created_at' => '2026-12-01 10:00:00',
        'length_bucket' => 'long',
        'palette_index' => 1,
    ],
    [
        'id' => 2,
        'title' => 'Building RAG Systems with Python',
        'slug' => 'rag-systems-python',
        'description' => 'Vector search, embeddings, and evaluation.',
        'thumbnail_url' => '/img/courses/rag-systems-python.jpg',
        'teacher_name' => 'Aarav Sharma',
        'lesson_count' => 6,
        'module_count' => 3,
        'module_labels' => ['Module 1: RAG Foundations', 'Module 2: Hands-On Python'],
        'enrolled_count' => 4,
        'quiz_count' => 1,
        'assignment_count' => 0,
        'has_final_quiz' => true,
        'is_enrolled' => false,
        'created_at' => '2026-12-15 10:00:00',
        'length_bucket' => 'short',
        'palette_index' => 2,
    ],
];

// Search matches title, description, instructor, or module labels
$res = CatalogController::filterAndSort($sampleCards, ['q' => 'eloquent']);
assert(count($res) === 1 && $res[0]['id'] === 1, 'Search should match module labels');

$res = CatalogController::filterAndSort($sampleCards, ['q' => 'embeddings']);
assert(count($res) === 1 && $res[0]['id'] === 2, 'Search should match course description');

$res = CatalogController::filterAndSort($sampleCards, ['length' => 'short']);
assert(count($res) === 1 && $res[0]['id'] === 2, 'Length filter should isolate short courses');

$res = CatalogController::filterAndSort($sampleCards, ['feature' => 'assignments']);
assert(count($res) === 1 && $res[0]['id'] === 1, 'Assignments filter should isolate courses with projects');

$res = CatalogController::filterAndSort($sampleCards, ['feature' => 'final_quiz']);
assert(count($res) === 1 && $res[0]['id'] === 2, 'Final quiz filter should isolate courses with completion quiz');

$res = CatalogController::filterAndSort($sampleCards, ['instructor' => 'aarav sharma']);
assert(count($res) === 1 && $res[0]['id'] === 2, 'Instructor filter should match case-insensitively');

$res = CatalogController::filterAndSort($sampleCards, ['enrollment' => 'enrolled']);
assert(count($res) === 1 && $res[0]['id'] === 1, 'Enrollment filter should isolate enrolled courses');

$res = CatalogController::filterAndSort($sampleCards, ['enrollment' => 'available']);
assert(count($res) === 1 && $res[0]['id'] === 2, 'Available filter should isolate non-enrolled courses');

// Sorting
$byNewest = CatalogController::filterAndSort($sampleCards, ['sort' => 'newest']);
assert($byNewest[0]['id'] === 2, 'Newest sort should put newer course first');

$byPopular = CatalogController::filterAndSort($sampleCards, ['sort' => 'popular']);
assert($byPopular[0]['id'] === 1, 'Popular sort should put higher enrollment first');

$byTitle = CatalogController::filterAndSort($sampleCards, ['sort' => 'title']);
assert($byTitle[0]['id'] === 2, 'Title sort should order A-Z');

// 3. Module grouping and learning outcome extraction (including mismatched week_id with same week_label)
$lessons = [
    ['id' => 1, 'week_id' => 'module-1-foundations', 'week_label' => 'Module 1', 'slug' => 'intro', 'title' => 'Intro', 'summary' => "'Build clean APIs'", 'is_published' => 1],
    ['id' => 2, 'week_id' => 'm1', 'week_label' => 'Module 1', 'slug' => 'auth', 'title' => 'Auth', 'summary' => 'Secure login flows', 'is_published' => 1],
    ['id' => 3, 'week_id' => 'm2', 'week_label' => 'Module 2', 'slug' => 'deploy', 'title' => 'Deploy', 'summary' => '', 'is_published' => 1],
];
$modules = CatalogController::groupModules($lessons);
assert(count($modules) === 2 && count($modules[0]['lessons']) === 2 && count($modules[1]['lessons']) === 1, 'Lessons with same week_label should group into one module');

$outcomes = CatalogController::extractLearningOutcomes($lessons, 6);
assert($outcomes === ['Build clean APIs', 'Secure login flows', 'Deploy'], 'Outcomes should trim quotes and fall back to title');

// 4. Views render cleanly, escape XSS, and include CSRF token on enroll POST forms
ob_start();
View::render('catalog/index.php', [
    'user' => ['id' => 99, 'name' => 'Test Student', 'role' => 'user'],
    'isLoggedIn' => true,
    'allCourses' => $sampleCards,
    'courses' => $sampleCards,
    'filters' => ['q' => '<script>alert(1)</script>', 'sort' => 'popular', 'length' => '', 'feature' => '', 'instructor' => '', 'enrollment' => ''],
    'instructors' => ['Pranab Kc' => 1, 'Aarav Sharma' => 1],
    'lengthCounts' => ['short' => 1, 'medium' => 0, 'long' => 1],
    'featureCounts' => ['quizzes' => 2, 'assignments' => 1, 'final_quiz' => 1],
    'enrollmentCounts' => ['enrolled' => 1, 'available' => 1],
    'catalogStats' => ['courses' => 2, 'lessons' => 22, 'enrollments' => 16],
]);
$catalogHtml = ob_get_clean();
assert(str_contains($catalogHtml, 'Explore courses and hands-on workshops'), 'Catalog heading should render');
assert(!str_contains($catalogHtml, '<script>alert(1)</script>'), 'Catalog search query must be HTML-escaped');
assert(str_contains($catalogHtml, 'name="csrf_token"'), 'Catalog enroll/logout forms must include CSRF token');
assert(str_contains($catalogHtml, '/catalog/laravel-workshop'), 'Catalog cards should link to course detail page');
assert(str_contains($catalogHtml, 'src="/img/courses/laravel-workshop.jpg"'), 'Catalog cards should render DB thumbnail image');

ob_start();
View::render('catalog/show.php', [
    'user' => ['id' => 99, 'name' => 'Test Student', 'role' => 'user'],
    'course' => [
        'id' => 2,
        'title' => 'Building RAG Systems with Python',
        'slug' => 'rag-systems-python',
        'description' => 'Master RAG pipelines.',
        'thumbnail_url' => '/img/courses/rag-systems-python.jpg',
        'intro_video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'visibility' => 'public',
        'is_published' => 1,
    ],
    'modules' => $modules,
    'outcomes' => $outcomes,
    'completedIds' => [1 => true],
    'completedCount' => 1,
    'totalLessons' => 3,
    'progressPct' => 33,
    'resumeUrl' => '/learn/rag-systems-python/auth',
    'hasLessons' => true,
    'isManager' => false,
    'isEnrolled' => false,
    'enrolledCount' => 4,
    'quizzes' => [['id' => 7, 'title' => 'RAG Final Quiz', 'kind' => 'quiz', 'time_limit' => 20]],
    'assignmentCount' => 1,
    'completionQuiz' => ['id' => 7, 'title' => 'RAG Final Quiz'],
    'teacherName' => 'Pranab Kc',
    'teacherCourseCount' => 2,
    'teacherLearnerCount' => 14,
    'otherCourses' => [$sampleCards[0]],
    'paletteIndex' => 2,
]);
$detailHtml = ob_get_clean();
assert(str_contains($detailHtml, 'What you\'ll learn'), 'Course detail should show outcomes');
assert(str_contains($detailHtml, 'Syllabus — What you will learn from this course'), 'Course detail should show syllabus');
assert(str_contains($detailHtml, 'Enroll for Free'), 'Course detail should show enroll CTA for signed-in student');
assert(str_contains($detailHtml, 'name="csrf_token"'), 'Course detail enroll form must include CSRF token');
assert(str_contains($detailHtml, 'src="/img/courses/rag-systems-python.jpg"'), 'Course detail should render DB thumbnail image');
assert(str_contains($detailHtml, 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'), 'Course detail should embed YouTube intro video');
assert(str_contains($detailHtml, 'Course preview'), 'Course detail should show inline Course preview label in hero');
assert(!str_contains($detailHtml, 'Gurukul<span'), 'Gurukul branding must not include trailing dot');
assert(!str_contains($catalogHtml, 'Gurukul<span'), 'Catalog branding must not include trailing dot');

// 4b. Drag-and-drop thumbnail component renders cleanly
$dropzoneHtml = component('ui/thumbnail-dropzone', ['currentUrl' => '/img/courses/laravel-workshop.jpg', 'idPrefix' => 'test_thumb']);
assert(str_contains($dropzoneHtml, 'data-dropzone') && str_contains($dropzoneHtml, 'name="thumbnail_file"'), 'Drag-and-drop thumbnail uploader must render dropzone and file input');

// 5. Routes registered
$webRoutes = file_get_contents(__DIR__ . '/../app/router/web.php');
assert(str_contains($webRoutes, "'/catalog'") && str_contains($webRoutes, "'/catalog/{slug}'"), 'Catalog routes must be registered in web.php');

echo "OK: Coursera-style catalog & course detail tests passed.\n";
