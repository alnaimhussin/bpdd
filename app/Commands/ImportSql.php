<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * One-time SQL loader for the catalog (sectors, geography, indicators, data
 * forms and maps). The file must contain its own DELETE/INSERT statements and
 * is executed as a MySQL multi-statement batch.
 *
 * Usage:
 *   BPDD_IMPORT_SQL=writable/catalog-import.sql php spark bpdd:import-sql
 */
class ImportSql extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:import-sql';
    protected $description = 'Execute a catalog SQL import file.';

    public function run(array $params)
    {
        $path = (string) (env('BPDD_IMPORT_SQL') ?: WRITEPATH . 'catalog-import.sql');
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
            CLI::error('Catalog import failed: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        CLI::write('Catalog SQL import completed.', 'green');
        return EXIT_SUCCESS;
    }
}
