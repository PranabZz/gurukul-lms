<?php

namespace App\Models;

use Sphp\Core\Models;

class LmsChatReaction extends Models
{
    protected $table = 'lms_chat_reactions';

    protected $fillables = [
        'message_id',
        'user_id',
        'emoji',
        'created_at',
    ];
}
