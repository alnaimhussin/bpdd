<?php

namespace App\Commands;

use App\Libraries\Backup;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:restore <backup-file> --force
 *
 * The safety backup is taken automatically before any table is dropped.
 */
class BpddRestore extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:restore';
    protected $description = 'Restore a BPDD backup (database and uploads) after taking a safety backup.';
    protected $usage = 'bpdd:restore <backup-file> --force';
    protected $arguments = [
        'backup-file' => 'File name under writable/backups, e.g. bpdd-backup-20261124-120000-abc123.zip',
    ];
    protected $options = [
        '--force' => 'Confirm the restore. Without it the command only prints the warning.',
    ];

    public function run(array $params)
    {
        $name = (string) ($params[0] ?? '');
        if ($name === '') {
            CLI::error('Give the backup file name: php spark bpdd:restore <backup-file> --force');

            return EXIT_ERROR;
        }

        if (! in_array('--force', $params, true) && ! array_key_exists('force', $params)) {
            CLI::error('This replaces the current database and merges the archived uploads.');
            CLI::write('Put the application in maintenance mode first: php spark down');
            CLI::write('Then run again with --force.');

            return EXIT_ERROR;
        }

        try {
            $result = (new Backup())->restore(basename($name));
        } catch (\Throwable $e) {
            CLI::error('Restore failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Restore complete.', 'green');
        CLI::write('Statements: ' . $result['statements'] . ' · files: ' . $result['files']);
        CLI::write('Safety backup kept: ' . $result['safety']);
        CLI::write('Run php spark up when the check is finished.');

        return EXIT_SUCCESS;
    }
}
