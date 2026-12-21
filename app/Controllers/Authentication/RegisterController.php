<?php

namespace App\Controllers\Authentication;

use App\Controllers\Authentication\VerificationController;
use App\Jobs\SendVerificationMail;
use App\Jobs\SendWelcomeMail;
use App\Models\Users;
use Sphp\Auth\Auth;
use Sphp\Core\ApiController;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * RegisterController — Student Registration
 */
class RegisterController extends ApiController
{
    public function index()
    {
        View::render('register.php');
    }

    public function register()
    {
        $v = Request::validate([
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ], $this->db);

        if (!$v['valid']) {
            return redirect('/register', ['error' => $v['first']]);
        }

        $name = trim((string) Request::input('name', ''));
        $email = strtolower(trim((string) Request::input('email', '')));
        $password = (string) Request::input('password', '');

        // Explicitly whitelist fields and enforce 'user' (student) role to prevent privilege escalation.
        Users::save([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'user',
        ]);

        $user = Users::findByEmail($email);

        if ($user) {
            dispatch(new SendWelcomeMail($user['email'], $user['name'] ?? ''));
            $verifyUrl = VerificationController::buildSignedUrl((int) $user['id'], (string) $user['email']);
            dispatch(new SendVerificationMail((string) $user['email'], $verifyUrl, (string) ($user['name'] ?? '')));
            Auth::login($user);
            return redirect('/dashboard', ['success' => 'Welcome to Gurukul! Your student account is ready.']);
        }

        return redirect('/register', ['error' => 'Failed to register account. Please try again.']);
    }
}
