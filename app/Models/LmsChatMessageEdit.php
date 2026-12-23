<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsChatMessageEdit extends Models
{
    protected $table = 'lms_chat_message_edits';

    protected $fillables = [
        'message_id',
        'previous_body',
        'edited_at',
    ];
}
