<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Execute a one-time SQL import file for sample data. The file contains its own
 * deletes/inserts and is run as a MySQL multi-statement batch.
 */
class ImportSql extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:import-sql';
    protected $description = 'Execute a sample-data SQL import file.';

    public function run(array $params)
    {
        $path = (string) (env('BPDD_IMPORT_SQL') ?: WRITEPATH . 'sample-data-import.sql');
        if (! is_file($path) || ! is_readable($path)) {
            CLI::error("SQL file not found or not readable: {$path}");
            return EXIT_ERROR;
        }

        $sql = (string) file_get_contents($path);
        if (trim($sql) === '') {
            CLI::error('SQL file is empty.');
            return EXIT_ERROR;
        }

        $db = db_connect();
        $db->initialize();
        $conn = $db->connID;
        if (! is_object($conn) || ! method_exists($conn, 'multi_query')) {
            CLI::error('This importer requires the MySQLi driver; got ' . get_debug_type($conn) . '.');
            return EXIT_ERROR;
        }

        try {
            if (! $conn->multi_query($sql)) {
                throw new \RuntimeException($conn->error);
            }
            do {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->more_results() && $conn->next_result());
            if ($conn->error !== '' && $conn->errno !== 0) {
                throw new \RuntimeException($conn->error);
            }
        } catch (\Throwable $e) {
            CLI::error('Sample data import failed: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        CLI::write('Sample data SQL import completed.', 'green');
        return EXIT_SUCCESS;
    }
}
