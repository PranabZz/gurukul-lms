<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsQuizQuestion extends Models
{
    protected $table = 'lms_quiz_questions';

    protected $fillables = [
        'quiz_id',
        'type',
        'prompt',
        'options_json',
        'answer_json',
        'marks',
        'sort_order',
        'explanation',
    ];
}
