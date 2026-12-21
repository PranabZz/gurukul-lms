<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsQuizAttempt extends Models
{
    protected $table = 'lms_quiz_attempts';

    protected $fillables = [
        'quiz_id',
        'user_id',
        'started_at',
        'deadline_at',
        'submitted_at',
        'answers_json',
        'order_json',
        'manual_json',
        'score',
        'needs_review',
        'status',
        'violations_count',
        'violations_json',
    ];
}
