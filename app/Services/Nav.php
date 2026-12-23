<?php

namespace App\Services;

use App\Models\LmsChatMessage;

/** Main navigation per role. Sidebar and mobile nav both render from this, so they never drift apart. */
class Nav
{
    public static function unreadChats(?array $user): int
    {
        $uid = (int) ($user['id'] ?? 0);
        if ($uid <= 0 || Access::isAdmin($user)) {
            return 0;
        }
        try {
            $col = Access::isTeacher($user) ? 'c.teacher_id' : 'c.student_id';
            return LmsChatMessage::query('m')
                ->join('lms_chats c', 'c.id', '=', 'm.chat_id')
                ->where($col, $uid)
                ->where('m.sender_id', '!=', $uid)
                ->where('m.is_read', 0)
                ->whereNull('m.deleted_at')
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function badge(int $count): string
    {
        if ($count <= 0) {
            return '';
        }
        return $count > 9 ? '9+' : (string) $count;
    }

    /** @return array<string, array{0:string,1:string,2:string}> key => [href, label, icon] */
    public static function items(?array $user): array
    {
        return match (Access::role($user)) {
            'teacher' => [
                'dashboard' => ['/dashboard', 'Dashboard', 'grid'],
                'courses' => ['/courses', 'My courses', 'book'],
                'assignments' => ['/assignments', 'Assignments', 'clipboard'],
                'quizzes' => ['/quizzes', 'Quizzes & exams', 'help'],
                'attendance' => ['/attendance', 'Attendance', 'check'],
                'classes' => ['/classes', 'Classes', 'calendar'],
                'students' => ['/students', 'Students', 'users'],
                'chats' => ['/chats', 'Chats', 'chat'],
            ],
            'admin' => [
                'dashboard' => ['/dashboard', 'Dashboard', 'grid'],
                'users' => ['/admin/users', 'Users & roles', 'users'],
            ],
            default => [
                'dashboard' => ['/dashboard', 'Dashboard', 'grid'],
                'courses' => ['/courses', 'My courses', 'book'],
                'catalog' => ['/catalog', 'Explore catalog', 'compass'],
                'assignments' => ['/assignments', 'Assignments', 'clipboard'],
                'quizzes' => ['/quizzes', 'Quizzes & exams', 'help'],
                'attendance' => ['/attendance', 'Attendance', 'check'],
                'classes' => ['/classes', 'Classes', 'calendar'],
                'notes' => ['/notes', 'Notes', 'book'],
                'chats' => ['/chats', 'Chats', 'chat'],
            ],
        };
    }

    /** Account items shown below the main nav for everyone. */
    public static function account(int $unread): array
    {
        return [
            'notifications' => ['/notifications', $unread > 0 ? "Notifications ({$unread})" : 'Notifications', 'bell'],
            'settings' => ['/settings', 'Settings', 'cog'],
        ];
    }
}
