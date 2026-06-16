<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuthService;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            Response::redirect('/dashboard');
        }

        Response::view('pages/login', [
            'title' => 'Login',
            'bodyClass' => 'login-page',
            'showSidebar' => false,
        ]);
    }

    public function login(Request $request): void
    {
        if (!Csrf::verify((string) $request->input('_csrf_token', ''))) {
            Response::view('pages/login', [
                'title' => 'Login',
                'bodyClass' => 'login-page',
                'showSidebar' => false,
                'error' => 'Sessão expirada. Tente novamente.',
                'oldEmail' => (string) $request->input('email', ''),
            ], 419);

            return;
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('senha', '');
        $validator = new Validator();
        $validator
            ->required('email', $email, 'E-mail')
            ->email('email', $email, 'E-mail')
            ->required('senha', $password, 'Senha');

        if ($validator->fails()) {
            Response::view('pages/login', [
                'title' => 'Login',
                'bodyClass' => 'login-page',
                'showSidebar' => false,
                'error' => $validator->firstError(),
                'oldEmail' => $email,
            ], 422);

            return;
        }

        $result = (new AuthService())->attempt($email, $password);

        if (!$result['ok']) {
            Response::view('pages/login', [
                'title' => 'Login',
                'bodyClass' => 'login-page',
                'showSidebar' => false,
                'error' => $result['message'],
                'oldEmail' => $email,
            ], 401);

            return;
        }

        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        if (!Csrf::verify((string) $request->input('_csrf_token', ''))) {
            Response::redirect('/dashboard');
        }

        Auth::logout();
        Response::redirect('/login');
    }
}
