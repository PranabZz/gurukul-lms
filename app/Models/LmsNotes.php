<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsNotes extends Models
{
    protected $table = 'lms_notes';
    protected $fillables = [
        'user_id',
        'course_id',
        'lession_id',
        'note_type',
        'line_number',
        'title',
        'content',
        'created_at',
        'updated_at'
    ];
}
