<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsChat extends Models
{
    protected $table = 'lms_chats';

    protected $fillables = [
        'student_id',
        'teacher_id',
        'last_message_at',
        'created_at',
    ];
}
