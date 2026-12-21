<?php

namespace App\Controllers;

use App\Models\LmsCourse;
use App\Models\LmsLesson;
use Sphp\Auth\Auth;
use Sphp\Core\ApiController;
use Sphp\Core\View;

/**
 * HomeController — Dynamic LMS Landing Page
 */
class HomeController extends ApiController
{
    public function index()
    {
        $user = Auth::check() ? Auth::user() : null;
        $courses = [];
        $lessonCounts = [];

        try {
            LmsCourse::ensureDefaultCourse();
            $courses = LmsCourse::select(['*'], [['is_published', '=', 1], ['visibility', '=', 'public']], 'id ASC', 50);
            foreach (LmsLesson::select(['course_id'], [['is_published', '=', 1]], 'id ASC', 1000) as $l) {
                $cid = (int) ($l['course_id'] ?? 1);
                $lessonCounts[$cid] = ($lessonCounts[$cid] ?? 0) + 1;
            }
        } catch (\Throwable) {
            // Graceful fallback for isolated framework tests
        }

        View::render('welcome.php', [
            'user' => $user,
            'courses' => $courses,
            'lessonCounts' => $lessonCounts,
        ]);
    }

    public function welcome()
    {
        $this->successResponse('Welcome to Gurukul API');
    }

    public function health()
    {
        $this->jsonResponse([
            'status' => 'ok',
            'timestamp' => date('c'),
        ]);
    }
}
