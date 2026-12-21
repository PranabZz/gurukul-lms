<?php

namespace App\Middleware;

use App\Services\Access;
use Sphp\Auth\Auth;

/** Teachers only (admins run users and roles, not courses). Course-level checks still happen in controllers via Access::course(). */
class TeacherMiddleware
{
    public function handle(): mixed
    {
        if (!Auth::check()) {
            redirect('/login', ['error' => 'Please sign in to continue.']);
            return null;
        }
        if (!Access::isTeacher(Auth::user())) {
            redirect('/dashboard', ['error' => 'Teacher access required.']);
            return null;
        }
        return true;
    }
}
