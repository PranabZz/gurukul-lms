<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsNotification extends Models
{
    protected $table = 'lms_notifications';

    protected $fillables = [
        'user_id',
        'message',
        'url',
        'is_read',
        'created_at',
    ];
}
