<?php

namespace App\Middleware;

use Sphp\Auth\Auth;

class AdminMiddleware
{
    public function handle(): mixed
    {
        if (!Auth::check()) {
            redirect('/login', ['error' => 'Please sign in as an admin to access Gurukul admin.']);
            return null;
        }

        $user = Auth::user();
        if (($user['role'] ?? 'user') !== 'admin') {
            redirect('/dashboard', ['error' => 'Admin access required.']);
            return null;
        }

        return true;
    }
}
