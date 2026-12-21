<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsLessonCompletion extends Models
{
    protected $table = 'lms_lesson_completions';

    protected $fillables = [
        'course_id',
        'lesson_id',
        'user_id',
    ];
}
