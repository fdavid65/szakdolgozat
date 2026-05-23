<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        return view('auth/login');
    }

    public function attempt()
    {
        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');
        $ipAddress = (string) $this->request->getIPAddress();

        $model = new UserModel();
        $user = $model->where('email', $email)->first();

        if ($user && password_verify($password, $user['password_hash'])) {
            $name = trim((string) ($user['name'] ?? ''));
            session()->set([
                'user_id' => $user['id'],
                'email' => $user['email'],
                'name' => $name !== '' ? $name : 'User',
                'role' => $user['role'],
                'logged_in' => true
            ]);

            session()->regenerate(true);

            log_event(
                'auth',
                $user['id'],
                'INFO',
                'auth_login_success',
                lang('App.event_auth_login_success'),
                [
                    'user_id' => (int) $user['id'],
                    'email' => (string) $user['email'],
                    'ip' => $ipAddress,
                ]
            );

            return redirect()->to('/');
        }

        log_event(
            'auth',
            null,
            'WARN',
            'auth_login_failed',
            lang('App.event_auth_login_failed'),
            [
                'email' => (string) $email,
                'ip' => $ipAddress,
            ]
        );

        return redirect()->back()->with('error', 'Invalid login');
    }

    public function logout()
    {
        log_event(
            'auth',
            session()->get('user_id'),
            'INFO',
            'auth_logout',
            lang('App.event_auth_logout'),
            [
                'user_id' => session()->get('user_id'),
                'email' => session()->get('email'),
            ]
        );

        session()->destroy();
        return redirect()->to('/login');
    }
}