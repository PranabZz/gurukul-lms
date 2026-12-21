<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsAttendanceLog extends Models
{
    protected $table = 'lms_attendance_log';

    protected $fillables = ['session_id', 'user_id', 'old_status', 'new_status', 'changed_by', 'changed_at'];
}
