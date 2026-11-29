<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * One-time cleanup: disable accounts that still accept the shared temporary
 * password ("password") or the old administrator password ("administrator").
 *
 * Run with --dry-run to report only; run with --apply to disable.
 */
class RetireSharedPasswords extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:retire-shared-passwords';
    protected $description = 'Disable accounts still using a shared or old administrator password.';

    public function run(array $params)
    {
        $apply = in_array('--apply', $params, true) || env('BPDD_RETIRE_APPLY') === '1';
        $shared = (string) env('BPDD_SHARED_PASSWORD', 'password');
        $oldAdmin = (string) env('BPDD_OLD_ADMIN_PASSWORD', 'administrator');
        $db = db_connect();

        $rows = $db->table('users')
            ->select('id, full_name, username, email, role, password_hash, is_active')
            ->orderBy('id')
            ->get()->getResultArray();

        $matched = [];
        foreach ($rows as $row) {
            $hash = (string) $row['password_hash'];
            $reason = null;
            if ($shared !== '' && password_verify($shared, $hash)) {
                $reason = 'shared temporary password';
            } elseif ($oldAdmin !== '' && password_verify($oldAdmin, $hash)) {
                $reason = 'old administrator password';
            }
            if ($reason !== null) {
                $matched[] = ['row' => $row, 'reason' => $reason];
            }
        }

        foreach ($matched as $item) {
            $row = $item['row'];
            $label = $row['username'] ?: ($row['email'] ?: ('user #' . $row['id']));
            CLI::write(($apply ? 'Disabling' : 'Would disable') . ': ' . $label . ' — ' . $item['reason']);
        }

        CLI::write('Matched active accounts: ' . count($matched), 'yellow');

        if (! $apply || $matched === []) {
            CLI::write($apply ? 'Nothing to change.' : 'Dry run only. Re-run with --apply to disable these accounts.', 'green');
            return EXIT_SUCCESS;
        }

        $db->transStart();
        foreach ($matched as $item) {
            $row = $item['row'];
            $db->table('users')->where('id', (int) $row['id'])->update([
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'is_active' => 0,
                'must_change_password' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->table('audit_logs')->insert([
                'user_id' => null,
                'action' => 'account_disabled_shared_password',
                'entity_type' => 'user',
                'entity_id' => (int) $row['id'],
                'details_json' => json_encode(['reason' => $item['reason']]),
                'ip_address' => 'cli',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $db->transComplete();

        CLI::write('Disabled accounts: ' . count($matched), 'green');
        CLI::write('Reset each account password and reactivate the people who still need access.', 'yellow');
        return EXIT_SUCCESS;
    }
}
