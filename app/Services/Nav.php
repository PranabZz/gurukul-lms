<?php

namespace App\Services;

/** Main navigation per role. Sidebar and mobile nav both render from this, so they never drift apart. */
class Nav
{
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
