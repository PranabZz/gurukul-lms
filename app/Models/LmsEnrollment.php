<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsEnrollment extends Models
{
    protected $table = 'lms_enrollments';

    protected $fillables = [
        'course_id',
        'user_id',
    ];
}
