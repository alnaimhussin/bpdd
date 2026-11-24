<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    private const MAX_SIGNIN_ATTEMPTS = 5;
    private const SIGNIN_LOCKOUT_SECONDS = 600;

    public function login()
    {
        if (session()->get('bpdd_user')) {
            if (session()->get('bpdd_user')['must_change_password'] ?? false) {
                return redirect()->to(site_url('account/password'));
            }
            return redirect()->to(site_url('dashboard'));
        }
        return view('auth/login', ['title' => 'Sign in']);
    }

    public function attempt()
    {
        $rules = ['username' => 'required|max_length[190]', 'password' => 'required'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', 'Enter your username or e-mail address and password.');
        }
        $login = trim((string) $this->request->getPost('username'));
        $throttleKey = 'bpdd_signin_' . hash('sha256', strtolower($login) . '|' . $this->request->getIPAddress());
        $cache = service('cache');
        $failures = (int) ($cache->get($throttleKey) ?? 0);
        if ($failures >= self::MAX_SIGNIN_ATTEMPTS) {
            $this->audit('sign_in_blocked', 'user', null, ['login' => $login]);
            return redirect()->back()->with('error', 'Too many failed sign-in attempts for this address. Wait a few minutes and try again.');
        }
        $users = new UserModel();
        $user = $users->findActiveByLogin($login);
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            $cache->save($throttleKey, $failures + 1, self::SIGNIN_LOCKOUT_SECONDS);
            return redirect()->back()->with('error', 'The sign-in details were not recognized.');
        }
        $cache->delete($throttleKey);

        // Keep the current file-backed session open for this request. Deleting it
        // during regeneration can drop the session writes on some local WAMP setups.
        session()->regenerate(false);
        session()->set('bpdd_user', [
            'id' => (int) $user['id'], 'name' => $user['full_name'], 'email' => $user['email'],
            'office_id' => $user['office_id'] ? (int) $user['office_id'] : null, 'role' => $user['role'],
            'must_change_password' => (bool) $user['must_change_password'],
        ]);
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        $this->audit('sign_in', 'user', (int) $user['id']);
        if ((bool) $user['must_change_password']) {
            return redirect()->to(site_url('account/password'));
        }
        return redirect()->to(site_url('dashboard'));
    }

    public function changePassword()
    {
        return view('auth/change_password', ['title' => 'Change password', 'user' => $this->currentUser()]);
    }

    public function savePassword()
    {
        $rules = ['current_password' => 'required', 'new_password' => 'required|min_length[14]', 'confirm_password' => 'required|matches[new_password]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $userId = (int) $this->currentUser()['id'];
        $users = new UserModel();
        $user = $users->find($userId);
        if (! $user || ! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return redirect()->back()->with('error', 'The current password is incorrect.');
        }
        $users->update($userId, ['password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT), 'must_change_password' => 0]);
        // Rotate the session identifier so other devices are signed out after a
        // password change, keeping the current file-backed session open.
        session()->regenerate(false);
        $sessionUser = $this->currentUser();
        $sessionUser['must_change_password'] = false;
        session()->set('bpdd_user', $sessionUser);
        $this->audit('change_password', 'user', $userId);
        return redirect()->to(site_url('dashboard'))->with('message', 'Password changed.');
    }

    public function logout()
    {
        $this->audit('sign_out', 'user', (int) (session()->get('bpdd_user')['id'] ?? 0));
        session()->destroy();
        return redirect()->to(site_url('login'))->with('message', 'You have signed out.');
    }
}
