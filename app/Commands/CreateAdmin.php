<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CreateAdmin extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:create-admin';
    protected $description = 'Create the first BPDD system administrator from environment variables.';

    public function run(array $params)
    {
        $email = strtolower(trim((string) env('BPDD_ADMIN_EMAIL', '')));
        $name = trim((string) env('BPDD_ADMIN_NAME', ''));
        $username = trim((string) env('BPDD_ADMIN_USERNAME', ''));
        $password = (string) env('BPDD_ADMIN_PASSWORD', '');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || strlen($password) < 8) {
            CLI::error('Set BPDD_ADMIN_EMAIL, BPDD_ADMIN_NAME, and a BPDD_ADMIN_PASSWORD of at least 8 characters in the process environment.');
            return EXIT_ERROR;
        }
        $users = new UserModel();
        if ($users->where('role', 'system_administrator')->countAllResults() > 0) {
            CLI::error('A system administrator already exists.');
            return EXIT_ERROR;
        }
        if ($users->findActiveByEmail($email)) {
            CLI::error('That email is already assigned to a user.');
            return EXIT_ERROR;
        }
        if ($username !== '' && $users->where('username', $username)->first()) {
            CLI::error('That username is already assigned to a user.');
            return EXIT_ERROR;
        }
        $adminId = (int) $users->insert([
            'full_name' => $name,
            'email' => $email,
            'username' => $username !== '' ? $username : null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'system_administrator',
            'is_active' => 1,
            'must_change_password' => 0,
        ]);
        db_connect()->table('audit_logs')->insert([
            'user_id' => $adminId, 'action' => 'initial_admin_created', 'entity_type' => 'user',
            'entity_id' => $adminId, 'details_json' => null, 'ip_address' => '127.0.0.1',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        CLI::write('Initial administrator created. Remove BPDD_ADMIN_PASSWORD from the process environment.', 'green');
        return EXIT_SUCCESS;
    }
}
