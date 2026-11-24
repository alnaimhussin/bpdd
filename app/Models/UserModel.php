<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $allowedFields = ['office_id', 'full_name', 'username', 'email', 'password_hash', 'role', 'is_active', 'must_change_password', 'last_login_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function findActiveByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->where('is_active', 1)->first();
    }

    /**
     * Finds an active account by its username or its e-mail address. The
     * sign-in field accepts either, so accounts created before usernames
     * existed keep working.
     */
    public function findActiveByLogin(string $login): ?array
    {
        $login = trim($login);

        return $this->where('is_active', 1)
            ->groupStart()
                ->where('username', $login)
                ->orWhere('email', strtolower($login))
            ->groupEnd()
            ->first();
    }
}
