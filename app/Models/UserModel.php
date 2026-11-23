<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $allowedFields = ['office_id', 'full_name', 'email', 'password_hash', 'role', 'is_active', 'must_change_password', 'last_login_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';

    public function findActiveByEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->where('is_active', 1)->first();
    }
}
