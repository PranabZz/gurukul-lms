<?php

namespace App\Controllers\Authentication;

use App\Jobs\SendPasswordResetMail;
use App\Models\Users;
use Sphp\Core\ApiController;
use Sphp\Core\QueryBuilder;
use Sphp\Core\Request;
use Sphp\Core\View;
use Utopia\Auth\Hashes\Bcrypt;

class PasswordResetController extends ApiController
{
    public function showForgotForm(): void
    {
        View::render('forgot-password.php');
    }

    public function sendResetLink(): void
    {
        $validation = Request::validate(['email' => 'required|email'], $this->db);
        if (!$validation['valid']) {
            redirect('/forgot-password', ['error' => $validation['first']]);
            return;
        }

        $email = trim((string) $validation['data']['email']);
        $user = Users::findByEmail($email);

        if ($user) {
            $plainToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $plainToken);

            QueryBuilder::table('password_resets', $this->db)->where('email', $email)->delete();
            QueryBuilder::table('password_resets', $this->db)->insert([
                'email' => $email,
                'token' => $tokenHash,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $baseUrl = rtrim((string) env('APP_URL', 'http://127.0.0.1:' . env('APP_PORT', '8000')), '/');
            $resetUrl = $baseUrl . '/reset-password?token=' . urlencode($plainToken) . '&email=' . urlencode($email);
            dispatch(new SendPasswordResetMail($email, $resetUrl));
        }

        redirect('/forgot-password', ['success' => 'If that email exists, a password reset link has been sent.']);
    }

    public function showResetForm(): void
    {
        View::render('reset-password.php', [
            'token' => (string) Request::query('token', ''),
            'email' => (string) Request::query('email', ''),
        ]);
    }

    public function resetPassword(): void
    {
        $validation = Request::validate([
            'email' => 'required|email',
            'token' => 'required',
            'password' => 'required|min:6|confirmed',
        ], $this->db);

        $email = trim((string) Request::input('email', ''));
        $token = (string) Request::input('token', '');
        $backUrl = '/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email);

        if (!$validation['valid']) {
            redirect($backUrl, ['error' => $validation['first']]);
            return;
        }

        $record = QueryBuilder::table('password_resets', $this->db)
            ->where('email', $email)
            ->orderBy('created_at', 'DESC')
            ->first();

        if (!$record || !hash_equals((string) $record['token'], hash('sha256', $token))) {
            redirect($backUrl, ['error' => 'Invalid or expired reset token.']);
            return;
        }

        $createdTs = strtotime((string) ($record['created_at'] ?? ''));
        if ($createdTs !== false && (time() - $createdTs) > 3600) {
            QueryBuilder::table('password_resets', $this->db)->where('email', $email)->delete();
            redirect('/forgot-password', ['error' => 'Reset link has expired. Please request a new one.']);
            return;
        }

        $user = Users::findByEmail($email);
        if (!$user) {
            redirect('/forgot-password', ['error' => 'Invalid or expired reset token.']);
            return;
        }

        $hasher = new Bcrypt();
        Users::update([
            'password' => $hasher->hash((string) $validation['data']['password']),
        ], $user['id']);

        QueryBuilder::table('password_resets', $this->db)->where('email', $email)->delete();

        redirect('/login', ['success' => 'Password reset successfully. Please sign in.']);
    }
}
