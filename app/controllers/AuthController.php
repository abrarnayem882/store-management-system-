<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Session;
use App\Core\View;
use App\Models\ActivityLog;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(url('/'));
        }
        View::setLayout('auth');
        $this->view('auth.login', [
            'title' => 'Sign in',
            'old_email' => (string)old('email', ''),
        ]);
        clear_old();
    }

    public function login(): void
    {
        $this->requireCsrf();
        $email    = trim((string)$this->input('email', ''));
        $password = (string)$this->input('password', '');

        remember_old(['email' => $email]);

        if ($email === '' || $password === '') {
            Flash::error('Email and password are required.');
            $this->redirect(url('login'));
        }

        if (!Auth::attempt($email, $password)) {
            Flash::error('Invalid credentials or inactive account.');
            $this->redirect(url('login'));
        }

        clear_old();
        ActivityLog::log('login', 'user', Auth::id(), 'User signed in.');
        Flash::success('Welcome back, ' . (Auth::user()['name'] ?? '') . '!');
        $this->redirect(url('/'));
    }

    public function logout(): void
    {
        $this->requireCsrf();
        if (Auth::check()) {
            ActivityLog::log('logout', 'user', Auth::id(), 'User signed out.');
        }
        Auth::logout();
        Flash::info('You have been signed out.');
        $this->redirect(url('login'));
    }
}
