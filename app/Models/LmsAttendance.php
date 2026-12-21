<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsAttendance extends Models
{
    protected $table = 'lms_attendance';

    protected $fillables = [
        'session_id',
        'user_id',
        'status',
        'marked_by',
        'updated_at',
    ];
}
