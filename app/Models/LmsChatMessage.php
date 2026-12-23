<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsChatMessage extends Models
{
    protected $table = 'lms_chat_messages';

    protected $fillables = [
        'chat_id',
        'sender_id',
        'parent_id',
        'reply_to_id',
        'course_id',
        'lesson_id',
        'quoted_text',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_type',
        'attachment_size',
        'is_read',
        'edited_at',
        'deleted_at',
        'updated_at',
        'created_at',
    ];
}
