<?php

namespace App\Services;

use App\Models\LmsEnrollment;
use App\Models\LmsNotification;

/** In-app notifications. Only meaningful events call this, to avoid noise. */
class Notify
{
    public static function user(int $userId, string $message, string $url = ''): void
    {
        if ($userId <= 0) {
            return;
        }
        LmsNotification::create([
            'user_id' => $userId,
            'message' => mb_substr($message, 0, 300),
            'url' => $url,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Every student enrolled in the course. */
    public static function course(int $courseId, string $message, string $url = ''): void
    {
        foreach (LmsEnrollment::select(['user_id'], [['course_id', '=', $courseId]], 'id ASC', 5000) as $row) {
            self::user((int) $row['user_id'], $message, $url);
        }
    }

    public static function unreadCount(int $userId): int
    {
        try {
            return $userId > 0 ? LmsNotification::count([['user_id', '=', $userId], ['is_read', '=', 0]]) : 0;
        } catch (\Throwable) {
            return 0; // table not migrated yet (e.g. isolated framework tests): a badge is not worth a crash
        }
    }
}
