<?php

namespace App\Controllers\Authentication;

use App\Services\GuestProgress;
use App\Services\LoginThrottle;
use Sphp\Auth\Auth;
use Sphp\Core\ApiController;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * LoginController Controller
 */
class LoginController extends ApiController
{
    public function index()
    {
        View::render('login.php', [
            'next' => GuestProgress::safeNext(Request::query('next')),
        ]);
    }

    public function login()
    {
        $request = Request::request();

        $email = (string) ($request['email'] ?? '');
        $password = (string) ($request['password'] ?? '');
        $next = GuestProgress::safeNext((string) ($request['next'] ?? ''));
        $back = $next ? '/login?next=' . urlencode($next) : '/login';

        if ($wait = LoginThrottle::lockedFor($email)) {
            return redirect($back, ['error' => 'Too many failed attempts. Try again in ' . (int) ceil($wait / 60) . ' minutes.']);
        }

        $credentials = [
            'email' => $email,
            'password' => $password,
        ];

        if (Auth::attempt($credentials)) {
            LoginThrottle::clear($email);
            $u = Auth::user();
            if ($u) {
                GuestProgress::syncToUser((int) $u['id']);
            }
            return redirect($next ?? '/dashboard', ['success' => 'Signed in successfully.']);
        }

        LoginThrottle::fail($email);
        return redirect($back, ['error' => 'Invalid email or password.']);
    }

    public function logout()
    {
        Auth::logout();
        return redirect('/login', ['success' => 'Logged out successfully']);
    }
}
