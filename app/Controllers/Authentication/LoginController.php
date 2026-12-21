<?php

namespace App\Controllers\Authentication;

use Sphp\Core\ApiController;
use Sphp\Core\Request;
use Sphp\Core\View;
use Sphp\Auth\Auth;
use App\Services\LoginThrottle;

/**
 * LoginController Controller
 */
class LoginController extends ApiController
{
    public function index()
    {
        View::render('login.php');
    }

    public function login()
    {
        $request = Request::request();

        $email = (string) ($request['email'] ?? '');
        $password = (string) ($request['password'] ?? '');

        if ($wait = LoginThrottle::lockedFor($email)) {
            return redirect('/login', ['error' => 'Too many failed attempts. Try again in ' . (int) ceil($wait / 60) . ' minutes.']);
        }

        $credentials = [
            'email' => $email,
            'password' => $password,
        ];

        if (Auth::attempt($credentials)) {
            LoginThrottle::clear($email);
            return redirect('/dashboard', ['success' => 'Signed in successfully.']);
        } else {
            LoginThrottle::fail($email);
            return redirect('/login', ['error' => 'Invalid email or password.']);
        }

    }

    public function logout()
    {
        Auth::logout();
        return redirect('/login', ['success' => 'Logged out successfully']);
    }
}
