<?php

namespace App\Controllers\Admin;

use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\Users;
use App\Services\Notify;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/** Admin: users and roles. */
class UserAdminController extends Controller
{
    public const ROLES = ['user' => 'Student', 'teacher' => 'Teacher', 'admin' => 'Admin'];

    public function index(): void
    {
        $users = Users::query('u')
            ->select('u.id', 'u.name', 'u.email', 'u.role', 'u.created_at')
            ->selectSub(LmsCourse::query('c')->select('COUNT(*)')->whereColumn('c.teacher_id', '=', 'u.id'), 'teaching')
            ->selectSub(LmsEnrollment::query('e')->select('COUNT(*)')->whereColumn('e.user_id', '=', 'u.id'), 'enrolled')
            ->orderBy('u.name')
            ->get();
        View::render('admin/users.php', ['users' => $users, 'me' => (int) Auth::user()['id']]);
    }

    public function setRole(string $id): void
    {
        $target = Users::findByID((int) $id);
        $role = (string) Request::input('role', '');
        if (!$target || !isset(self::ROLES[$role])) {
            redirect('/admin/users', ['error' => 'Choose a valid user and role.']);
            return;
        }
        if ((int) $target['id'] === (int) Auth::user()['id']) {
            redirect('/admin/users', ['warning' => 'You cannot change your own role.']);
            return;
        }
        if ($target['role'] === 'admin' && $role !== 'admin' && Users::count([['role', '=', 'admin']]) <= 1) {
            redirect('/admin/users', ['error' => 'Keep at least one admin.']);
            return;
        }
        Users::update(['role' => $role], (int) $target['id']);
        Notify::user((int) $target['id'], 'Your account role is now ' . self::ROLES[$role] . '.', '/dashboard');
        redirect('/admin/users', ['success' => $target['name'] . ' is now ' . self::ROLES[$role] . '.']);
    }
}
