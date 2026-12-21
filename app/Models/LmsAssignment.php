<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsAssignment extends Models
{
    protected $table = 'lms_assignments';

    protected $fillables = [
        'course_id',
        'title',
        'instructions',
        'due_at',
        'max_marks',
        'submission_type',
        'allow_late',
        'rubric',
        'attachment_path',
        'attachment_name',
        'status',
        'created_by',
        'created_at',
    ];
}
