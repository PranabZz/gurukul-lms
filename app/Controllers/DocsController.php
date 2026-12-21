<?php

namespace App\Controllers;

use App\Models\LmsCourse;
use App\Models\LmsLesson;
use Sphp\Core\Controller;
use Sphp\Core\View;

/**
 * DocsController — Redirects legacy /docs/* URLs into the dynamic DB-backed LMS Course Player.
 */
class DocsController extends Controller
{
    public function index(): void
    {
        $courses = LmsCourse::select(['slug'], [['is_published', '=', 1]], 'id ASC', 1);
        if (!empty($courses)) {
            header('Location: /learn/' . rawurlencode($courses[0]['slug']));
            exit;
        }
        header('Location: /courses');
        exit;
    }

    public function week(string $week): void
    {
        $lessons = LmsLesson::select(['course_id', 'slug'], [['week_id', '=', $week]], 'sort_order ASC, id ASC', 1);
        if (!empty($lessons)) {
            $course = LmsCourse::findByID((int) $lessons[0]['course_id']);
            if ($course) {
                header('Location: /learn/' . rawurlencode($course['slug']) . '/' . rawurlencode($lessons[0]['slug']));
                exit;
            }
        }
        $this->index();
    }

    public function show(string $week, string $slug): void
    {
        $lesson = LmsLesson::findOne(['slug' => $slug]);
        if (!$lesson) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        $course = LmsCourse::findByID((int) ($lesson['course_id'] ?? 1));
        if (!$course) {
            http_response_code(404);
            View::render('404.html');
            return;
        }

        header('Location: /learn/' . rawurlencode($course['slug']) . '/' . rawurlencode($lesson['slug']));
        exit;
    }
}
