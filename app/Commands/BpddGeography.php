<?php

namespace App\Commands;

use App\Libraries\GeographyImport;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:geography path/to/psgc.csv
 */
class BpddGeography extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:geography';
    protected $description = 'Import the PSGC CSV or a GeoJSON FeatureCollection of geographic units.';
    protected $usage = 'bpdd:geography <file.csv|file.geojson>';
    protected $arguments = [
        'file' => 'Path to a PSGC CSV (psgc_code,name,level,parent_psgc) or GeoJSON FeatureCollection.',
    ];

    public function run(array $params)
    {
        $file = (string) ($params[0] ?? '');
        if ($file === '' || ! is_file($file)) {
            CLI::error('Give an existing CSV or GeoJSON file: php spark bpdd:geography path/to/file.csv');

            return EXIT_ERROR;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (! in_array($extension, ['csv', 'json', 'geojson'], true)) {
            CLI::error('Supported files are .csv, .json and .geojson.');

            return EXIT_ERROR;
        }

        try {
            $counts = (new GeographyImport())->importFile($file, $extension);
        } catch (\Throwable $e) {
            CLI::error('Import failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Added: ' . $counts['created'] . ' · updated: ' . $counts['updated'] . ' · skipped: ' . $counts['skipped']);
        foreach (array_slice($counts['errors'], 0, 10) as $error) {
            CLI::write('  ' . $error, 'yellow');
        }

        return $counts['errors'] === [] ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
