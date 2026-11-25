<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * One-time import of the local BPDD offices and user accounts into a live
 * database. Offices are matched by acronym (then name); users are matched by
 * username or email, so an existing live account is never overwritten.
 *
 * Usage:
 *   BPDD_ACCOUNTS_FILE=/path/to/accounts.json php spark bpdd:import-accounts
 */
class ImportAccounts extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:import-accounts';
    protected $description = 'Import offices and user accounts from a JSON export.';

    public function run(array $params)
    {
        $path = (string) (env('BPDD_ACCOUNTS_FILE') ?: WRITEPATH . 'import-accounts.json');
        if (! is_file($path) || ! is_readable($path)) {
            CLI::error("Accounts file not found or not readable: {$path}");
            return EXIT_ERROR;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || ! isset($data['offices'], $data['users'])) {
            CLI::error('Accounts file must contain offices and users arrays.');
            return EXIT_ERROR;
        }

        $db = db_connect();
        $officeTable = $db->table('offices');
        $userTable = $db->table('users');

        $officeIds = [];
        $officesAdded = 0;
        foreach ($data['offices'] as $office) {
            $name = trim((string) ($office['name'] ?? ''));
            $acronym = trim((string) ($office['acronym'] ?? ''));
            if ($name === '' && $acronym === '') {
                continue;
            }

            $found = null;
            if ($acronym !== '') {
                $found = $officeTable->where('acronym', $acronym)->get()->getRowArray();
            }
            if (! $found && $name !== '') {
                $found = $officeTable->where('name', $name)->get()->getRowArray();
            }

            if (! $found) {
                $officeTable->insert([
                    'name' => $name,
                    'acronym' => $acronym !== '' ? $acronym : null,
                    'office_type' => $office['office_type'] ?? 'provincial',
                    'is_active' => (int) ($office['is_active'] ?? 1),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $id = (int) $db->insertID();
                $officesAdded++;
            } else {
                $id = (int) $found['id'];
            }

            if ($acronym !== '') {
                $officeIds[$acronym] = $id;
            }
            $officeIds[$name] = $id;
        }

        $usersAdded = 0;
        $usersSkipped = 0;
        foreach ($data['users'] as $user) {
            $username = trim((string) ($user['username'] ?? ''));
            $email = strtolower(trim((string) ($user['email'] ?? '')));
            $passwordHash = (string) ($user['password_hash'] ?? '');
            if ($passwordHash === '') {
                $usersSkipped++;
                continue;
            }

            $exists = false;
            if ($username !== '') {
                $exists = $userTable->where('username', $username)->countAllResults() > 0;
            }
            if (! $exists && $email !== '') {
                $exists = $userTable->where('email', $email)->countAllResults() > 0;
            }
            if ($exists) {
                $usersSkipped++;
                continue;
            }

            $officeKey = trim((string) ($user['office_acronym'] ?? ''));
            $officeId = $officeKey !== '' ? ($officeIds[$officeKey] ?? null) : null;

            $userTable->insert([
                'office_id' => $officeId,
                'full_name' => trim((string) ($user['full_name'] ?? 'Imported user')),
                'email' => $email !== '' ? $email : null,
                'username' => $username !== '' ? $username : null,
                'password_hash' => $passwordHash,
                'role' => $user['role'] ?? 'office_submitter',
                'is_active' => (int) ($user['is_active'] ?? 1),
                'must_change_password' => (int) ($user['must_change_password'] ?? 1),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $usersAdded++;
        }

        CLI::write("Offices added: {$officesAdded}; users added: {$usersAdded}; users skipped (already present): {$usersSkipped}.", 'green');
        return EXIT_SUCCESS;
    }
}
