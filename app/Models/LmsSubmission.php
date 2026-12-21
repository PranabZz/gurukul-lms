<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsSubmission extends Models
{
    protected $table = 'lms_submissions';

    protected $fillables = [
        'assignment_id',
        'user_id',
        'pdf_path',
        'pdf_name',
        'github_url',
        'submitted_at',
        'is_late',
        'attempt',
        'status',
        'marks',
        'feedback',
        'grade_published',
        'graded_at',
    ];
}
