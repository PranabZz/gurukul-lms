<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsQuiz extends Models
{
    protected $table = 'lms_quizzes';

    protected $fillables = [
        'course_id',
        'title',
        'description',
        'kind',
        'opens_at',
        'closes_at',
        'time_limit',
        'pass_marks',
        'max_attempts',
        'shuffle_questions',
        'shuffle_options',
        'status',
        'results_published',
        'negative_marks',
        'require_fullscreen',
        'block_tab_switch',
        'block_copy',
        'max_violations',
        'created_at',
    ];
}
