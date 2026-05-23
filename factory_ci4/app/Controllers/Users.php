<?php

namespace App\Controllers;

use App\Models\UserModel;

class Users extends AdminBaseController
{
    public function index()
    {
        $model = new UserModel();
        $data['users'] = $model->orderBy('id', 'DESC')->findAll();

        return view('users/index', $data);
    }

    public function create()
    {
        return view('users/create');
    }

    public function store()
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'role' => 'required|in_list[admin,operator,warehouse]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.users_validation_error'));
        }

        $temporaryPassword = $this->generateTemporaryPassword();
        $name = trim((string) $this->request->getPost('name'));

        $model = new UserModel();
        $saved = $model->insert([
            'name' => $name,
            'email' => $this->request->getPost('email'),
            'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
            'role' => $this->request->getPost('role'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        if (! $saved) {
            return redirect()->back()->withInput()->with('error', lang('App.users_create_failed'));
        }

        $createdUserId = (int) $model->getInsertID();
        log_event(
            'user',
            $createdUserId,
            'INFO',
            'user_created',
            lang('App.event_user_created'),
            [
                'old' => null,
                'new' => [
                    'id' => $createdUserId,
                    'name' => $name,
                    'email' => (string) $this->request->getPost('email'),
                    'role' => (string) $this->request->getPost('role'),
                    'is_active' => $this->request->getPost('is_active') ? 1 : 0,
                ],
            ]
        );

        $emailSent = $this->sendWelcomeEmail((string) $this->request->getPost('email'), $name, $temporaryPassword);

        if ($emailSent) {
            return redirect()->to('/users')->with('success', lang('App.users_created_email_sent'));
        }

        return redirect()->to('/users')->with('warning', lang('App.users_created_email_failed'));
    }

    public function edit($id)
    {
        $model = new UserModel();
        $user = $model->find($id);

        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('users/edit', ['user' => $user]);
    }

    public function update($id)
    {
        $model = new UserModel();
        $user = $model->find($id);

        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name = trim((string) $this->request->getPost('name'));
        $email = (string) $this->request->getPost('email');
        $role = (string) $this->request->getPost('role');
        $newPassword = (string) $this->request->getPost('new_password');

        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email',
            'role' => 'required|in_list[admin,operator,warehouse]',
            'new_password' => 'permit_empty|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.users_validation_error'));
        }

        $existsWithEmail = $model->where('email', $email)->where('id !=', $id)->first();
        if ($existsWithEmail) {
            return redirect()->back()->withInput()->with('error', lang('App.users_email_in_use'));
        }

        $before = [
            'id' => (int) $user['id'],
            'name' => $user['name'] ?? null,
            'email' => $user['email'] ?? null,
            'role' => $user['role'] ?? null,
            'is_active' => $user['is_active'] ?? null,
        ];

        $data = [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($newPassword !== '') {
            $data['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $model->update($id, $data);

        $after = array_merge($before, [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        log_event(
            'user',
            (int) $id,
            'INFO',
            'user_updated',
            lang('App.event_user_updated'),
            [
                'old' => $before,
                'new' => $after,
            ]
        );

        if ((int) session()->get('user_id') === (int) $id) {
            session()->set([
                'name' => $name !== '' ? $name : 'User',
                'email' => $email,
                'role' => $role,
            ]);
        }

        return redirect()->to('/users')->with('success', lang('App.users_updated'));
    }

    public function delete($id)
    {
        $userId = (int) $id;

        if ($userId === 1) {
            return redirect()->back()->with('error', 'The System Admin account cannot be deleted for security reasons.');
        }

        if ((int) session()->get('user_id') === (int) $id) {
            return redirect()->to('/users')->with('error', lang('App.users_delete_self_forbidden'));
        }

        $model = new UserModel();
        $user = $model->find($userId);
        $model->delete($userId);

        log_event(
            'user',
            $userId,
            'WARN',
            'user_deleted',
            lang('App.event_user_deleted'),
            [
                'old' => $user,
                'new' => null,
            ]
        );

        return redirect()->to('/users')->with('success', lang('App.users_deleted'));
    }

    public function profile()
    {
        $userId = (int) session()->get('user_id');
        $model = new UserModel();
        $user = $model->find($userId);

        if (! $user) {
            return redirect()->to('/dashboard')->with('error', lang('App.profile_not_found'));
        }

        return view('users/profile', ['user' => $user]);
    }

    public function updateProfile()
    {
        $userId = (int) session()->get('user_id');
        $model = new UserModel();
        $user = $model->find($userId);

        if (! $user) {
            return redirect()->to('/dashboard')->with('error', lang('App.profile_not_found'));
        }

        $name = trim((string) $this->request->getPost('name'));
        $newPassword = (string) $this->request->getPost('new_password');

        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'new_password' => 'permit_empty|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.users_validation_error'));
        }

        $data = [
            'name' => $name,
        ];

        if ($newPassword !== '') {
            $data['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $model->update($userId, $data);

        session()->set('name', $name !== '' ? $name : 'User');

        log_event(
            'user',
            $userId,
            'INFO',
            'profile_updated',
            lang('App.event_profile_updated'),
            [
                'old' => [
                    'name' => $user['name'] ?? null,
                ],
                'new' => [
                    'name' => $name,
                    'password_changed' => $newPassword !== '',
                ],
            ]
        );

        return redirect()->to('/profile')->with('success', lang('App.profile_updated'));
    }

    private function generateTemporaryPassword(): string
    {
        return strtoupper(bin2hex(random_bytes(4))) . random_int(10, 99);
    }

    private function sendWelcomeEmail(string $emailAddress, string $fullName, string $temporaryPassword): bool
    {
        $email = service('email');
        $email->setTo($emailAddress);
        $email->setSubject(lang('App.users_welcome_subject'));

        $loginUrl = base_url('login');
        $displayName = trim($fullName) !== '' ? $fullName : 'User';
        $message = '<h2>' . esc(lang('App.users_welcome_title')) . '</h2>'
            . '<p><strong>' . esc(lang('App.users_email_greeting', ['name' => $displayName])) . '</strong></p>'
            . '<p>' . esc(lang('App.users_email_intro')) . '</p>'
            . '<p><strong>' . esc(lang('App.users_email_login_link')) . ':</strong> <a href="' . esc($loginUrl) . '">' . esc($loginUrl) . '</a></p>'
            . '<p><strong>' . esc(lang('App.users_email_temp_password')) . ':</strong> ' . esc($temporaryPassword) . '</p>'
            . '<p>' . esc(lang('App.users_email_change_password_notice')) . '</p>';

        $email->setMessage($message);

        return $email->send();
    }
}
