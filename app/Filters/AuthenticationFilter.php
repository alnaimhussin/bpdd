<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthenticationFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sessionUser = session()->get('bpdd_user');
        if (! $sessionUser) {
            return redirect()->to(site_url('login'))->with('error', 'Please sign in to continue.');
        }
        $user = db_connect()->table('users')->select('id, full_name, email, office_id, role, is_active, must_change_password')->where('id', (int) $sessionUser['id'])->get()->getRowArray();
        if (! $user || ! (bool) $user['is_active']) {
            // Clear only the authorization payload. Destroying the whole session
            // here would also discard the flash message shown on the login page.
            session()->remove('bpdd_user');
            return redirect()->to(site_url('login'))->with('error', 'This account is inactive. Contact a BPDD administrator.');
        }
        $sessionUser = [
            'id' => (int) $user['id'], 'name' => $user['full_name'], 'email' => $user['email'],
            'office_id' => $user['office_id'] ? (int) $user['office_id'] : null,
            'role' => $user['role'], 'must_change_password' => (bool) $user['must_change_password'],
        ];
        session()->set('bpdd_user', $sessionUser);
        if ($sessionUser['must_change_password']) {
            $path = trim((string) service('request')->getUri()->getPath(), '/');
            if (! str_ends_with($path, 'account/password') && ! str_ends_with($path, 'logout')) {
                return redirect()->to(site_url('account/password'))->with('error', 'Set a new password before using BPDD.');
            }
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
