<?php

namespace App\Commands;

use App\Libraries\Backup;
use App\Libraries\RestrictedVault;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:encrypt-restricted --apply
 *
 * Seals existing restricted observation values and revision snapshots. A
 * backup is taken first; without --apply the command only reports.
 */
class BpddEncryptRestricted extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:encrypt-restricted';
    protected $description = 'Encrypt existing restricted observation values and revision snapshots.';
    protected $options = ['--apply' => 'Perform the encryption after taking a backup.'];

    public function run(array $params)
    {
        $vault = new RestrictedVault();
        if (! $vault->enabled()) {
            CLI::error('Encryption is not enabled. Set restricted.encrypt = true and a 32-byte base64 restricted.key first.');

            return EXIT_ERROR;
        }

        $db = db_connect();
        $rows = $db->table('indicator_observations')
            ->where('classification', 'restricted')
            ->where('is_encrypted', 0)
            ->get()->getResultArray();

        if (! array_key_exists('apply', $params)) {
            CLI::write('Would seal ' . count($rows) . ' restricted observation(s) and their revisions.');
            CLI::write('Run again with --apply to encrypt. A backup is taken first.');

            return EXIT_SUCCESS;
        }

        $backup = (new Backup())->create();
        CLI::write('Backup: ' . $backup['file'], 'green');

        $sealed = 0;
        $failed = 0;

        foreach ($rows as $row) {
            try {
                $sealedRow = $vault->sealObservation($row);
                $db->table('indicator_observations')->where('id', (int) $row['id'])->update([
                    'numeric_value' => $sealedRow['numeric_value'],
                    'source_name' => $sealedRow['source_name'],
                    'source_url' => $sealedRow['source_url'],
                    'quality_note' => $sealedRow['quality_note'],
                    'encrypted_payload' => $sealedRow['encrypted_payload'],
                    'is_encrypted' => 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                $check = $vault->revealRow($db->table('indicator_observations')->where('id', (int) $row['id'])->get()->getRowArray());
                if (($check['vault_error'] ?? null) !== null || (string) $check['numeric_value'] !== (string) $row['numeric_value']) {
                    throw new \RuntimeException('Verification failed for observation #' . $row['id']);
                }
                $sealed++;
            } catch (\Throwable $e) {
                $failed++;
                CLI::error($e->getMessage());
            }
        }

        $revisions = $db->table('observation_revisions')
            ->whereIn('observation_id', array_column($rows, 'id'))
            ->get()->getResultArray();
        $sealedRevisions = 0;
        foreach ($revisions as $revision) {
            $decoded = json_decode((string) $revision['snapshot_json'], true);
            if (! is_array($decoded) || isset($decoded['vault'])) {
                continue;
            }
            $db->table('observation_revisions')->where('id', (int) $revision['id'])->update([
                'snapshot_json' => $vault->sealSnapshot($decoded, 'restricted'),
            ]);
            $sealedRevisions++;
        }

        CLI::write('Sealed ' . $sealed . ' observation(s) and ' . $sealedRevisions . ' revision(s). Failures: ' . $failed);

        return $failed === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
