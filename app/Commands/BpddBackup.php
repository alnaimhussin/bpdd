<?php

namespace App\Commands;

use App\Libraries\Backup;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:backup
 */
class BpddBackup extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:backup';
    protected $description = 'Create a database + uploads backup under writable/backups and apply retention.';

    public function run(array $params)
    {
        try {
            $result = (new Backup())->create();
        } catch (\Throwable $e) {
            CLI::error('Backup failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Backup created: ' . $result['file'], 'green');
        CLI::write('Tables: ' . $result['tables'] . ' · rows: ' . $result['rows'] . ' · size: ' . number_format($result['size'] / 1024, 1) . ' KB');

        return EXIT_SUCCESS;
    }
}
