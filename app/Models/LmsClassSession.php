<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsClassSession extends Models
{
    protected $table = 'lms_class_sessions';

    protected $fillables = [
        'course_id',
        'topic',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'meeting_url',
        'status',
        'attendance_taken',
        'created_at',
    ];
}
