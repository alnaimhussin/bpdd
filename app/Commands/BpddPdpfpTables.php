<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:pdpfp-tables <text-file> [--apply]
 *
 * Registers every table caption found in the PDPFP text as a draft data-table
 * template. No rows are created: the administrator reviews the columns and
 * publishes each table when it is ready.
 */
class BpddPdpfpTables extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:pdpfp-tables';
    protected $description = 'Register the tables found in an extracted PDPFP text file as draft data-table templates.';
    protected $usage = 'bpdd:pdpfp-tables <text-file> [--apply]';
    protected $arguments = ['text-file' => 'Output of pdftotext -layout for the PDPFP PDF.'];
    protected $options = ['--apply' => 'Create the forms; without it the command only lists them.'];

    public function run(array $params)
    {
        $file = (string) ($params[0] ?? '');
        if ($file === '' || ! is_file($file)) {
            CLI::error('Give the pdftotext output file: php spark bpdd:pdpfp-tables pdpfp.txt --apply');

            return EXIT_ERROR;
        }

        $lines = preg_split('/\r\n|\n|\r/', (string) file_get_contents($file)) ?: [];
        $tables = $this->captions($lines);

        if ($tables === []) {
            CLI::error('No table captions were found.');

            return EXIT_ERROR;
        }

        CLI::write('Tables found: ' . count($tables));
        if (! array_key_exists('apply', $params)) {
            foreach (array_slice($tables, 0, 8, true) as $number => $table) {
                CLI::write(sprintf('  %2d. %s', $number, mb_substr($table['title'], 0, 80)));
                CLI::write('      columns: ' . implode(' | ', $table['columns']));
            }
            CLI::write('Run again with --apply to register them as draft templates.');

            return EXIT_SUCCESS;
        }

        $db = db_connect();
        $created = 0;
        $skipped = 0;

        foreach ($tables as $number => $table) {
            $code = sprintf('PDPFP-T-%02d', $number);
            if ($db->table('data_forms')->where('code', $code)->countAllResults() > 0) {
                $skipped++;
                continue;
            }

            $db->table('data_forms')->insert([
                'code' => $code,
                'title' => 'PDPFP Table ' . $number . ': ' . $table['title'],
                'sector_id' => $this->sectorId($db, $table['title']),
                'owner_office_id' => 1,
                'classification' => 'public',
                'is_required' => 0,
                'status' => 'draft',
                'current_version' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $formId = (int) $db->insertID();
            $db->table('form_versions')->insert([
                'form_id' => $formId, 'version_no' => 1,
                'notes' => 'Registered from PDPFP table ' . $number . '; columns detected automatically, review before use.',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $used = [];
            foreach ($table['columns'] as $index => $heading) {
                $key = $this->key($heading, $used);
                $db->table('form_columns')->insert([
                    'form_id' => $formId, 'version_no' => 1,
                    'heading' => $heading, 'column_key' => $key,
                    'data_type' => 'TEXT', 'is_required' => $index === 0 ? 1 : 0,
                    'sort_order' => ($index + 1) * 10,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $created++;
        }

        CLI::write('Registered ' . $created . ' table template(s); already present: ' . $skipped . '.', 'green');

        return EXIT_SUCCESS;
    }

    /** @return array<int, array{title: string, columns: list<string>}> */
    private function captions(array $lines): array
    {
        $tables = [];
        foreach ($lines as $index => $line) {
            if (! preg_match('/^\s*(?:TABLE|Table)\s*\.?\s*(?:No\.?\s*)?(\d+)\s*[.:]?\s*(.+)$/u', $line, $match)) {
                continue;
            }
            $number = (int) $match[1];
            if (isset($tables[$number])) {
                continue;
            }
            $title = trim($match[2]);
            $next = trim((string) ($lines[$index + 1] ?? ''));
            if ($next !== '' && ! preg_match('/^(Source|Provincial Development|Chapter|Figure|\d+$)/i', $next)
                && str_word_count($next) >= 2 && str_word_count($next) <= 12
                && preg_match('/(BY|OF|AND|TO|FOR|,|:)$/', $title)) {
                $title .= ' ' . $next;
            }
            $tables[$number] = [
                'title' => trim(preg_replace('/\s+/', ' ', $title)),
                'columns' => $this->columns($lines, $index),
            ];
        }

        return $tables;
    }

    /** @return list<string> */
    private function columns(array $lines, int $captionIndex): array
    {
        $best = [];
        $window = array_slice($lines, $captionIndex + 1, 22);

        foreach ($window as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^(Source|Provincial Development|Chapter|Figure|\d+$)/i', $line)) {
                continue;
            }
            $groups = array_values(array_filter(array_map('trim', preg_split('/\s{2,}/', $line) ?: []), static fn ($v) => $v !== ''));
            if (count($groups) < 2) {
                continue;
            }
            $digits = preg_match_all('/\d/', $line);
            $letters = preg_match_all('/[A-Za-z]/', $line);
            if ($letters < 4 || $digits > $letters) {
                continue;
            }
            if (count($groups) > count($best)) {
                $best = $groups;
            }
        }

        if (count($best) < 2) {
            return ['Item', 'Value', 'Remarks'];
        }

        $columns = [];
        foreach (array_slice($best, 0, 10) as $group) {
            $group = trim(preg_replace('/\s+/', ' ', $group));
            if ($group !== '') {
                $columns[] = $group;
            }
        }

        return $columns === [] ? ['Item', 'Value', 'Remarks'] : $columns;
    }

    private function key(string $heading, array &$used): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $heading) ?: 'column');
        $base = trim($base, '_') ?: 'column';
        $base = substr($base, 0, 50);
        $key = $base;
        $suffix = 2;
        while (in_array($key, $used, true)) {
            $key = $base . '_' . $suffix++;
        }
        $used[] = $key;

        return $key;
    }

    private function sectorId($db, string $title): int
    {
        $title = strtoupper($title);
        $code = 'SOC';
        if (preg_match('/FLOOD|LANDSLIDE|EARTHQUAKE|TSUNAMI|STORM|RAIN|CLIMATE|RIVER|SLOPE|HAZARD|ENVIRON|FOREST|WASTE/', $title)) {
            $code = 'ENV';
        } elseif (preg_match('/TOURIST|TOURISM|PEACE|CRIME|CONFLICT/', $title)) {
            $code = 'PET';
        } elseif (preg_match('/EMPLOY|INCOME|FISH|LIVESTOCK|CROP|COMMODITY|AGRICULT|TRADE|ECONOM/', $title)) {
            $code = 'ECO';
        } elseif (preg_match('/ROAD|ELECTRIC|WATER|BRIDGE|INFRASTRUCTURE|TRANSPORT|BUILDING/', $title)) {
            $code = 'INF';
        } elseif (preg_match('/HOUSEHOLD|POPULATION|HEALTH|SCHOOL|EDUCATION|ENROL|LITERACY|FAMILY|DAY CARE|HOUSING|VULNERABILITY|EXPOSURE/', $title)) {
            $code = 'SOC';
        }

        $row = $db->table('sectors')->where('code', $code)->get()->getRowArray();

        return $row ? (int) $row['id'] : 1;
    }
}
