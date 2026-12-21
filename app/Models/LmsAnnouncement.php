<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsAnnouncement extends Models
{
    protected $table = 'lms_announcements';

    protected $fillables = [
        'course_id',
        'user_id',
        'title',
        'body',
        'created_at',
    ];
}
