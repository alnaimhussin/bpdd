<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Normalize the data-table register:
 * - convert City/Municipality/Barangay text questions to GEOGRAPHY;
 * - backfill geography_id from existing place-name values;
 * - link obvious table questions to indicators;
 * - remove the remaining La Union wording from descriptions;
 * - mark the population table's source and sample submissions explicitly.
 */
class NormalizeTables extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:normalize-tables';
    protected $description = 'Normalize geography questions, links and table source text.';

    private const LINKS = [
        'PDPFP-DF-01' => [
            'land_area_ha' => 'BAS-LAND',
            'pop_2020' => 'BAS-POP',
            'growth_rate' => 'BAS-POP-GR',
            'density_2020' => 'BAS-POP-DENS',
        ],
        'SOC-DF-001' => [
            'pop' => 'BAS-POP',
            'household' => 'BAS-HH',
            'land_area' => 'BAS-LAND',
        ],
        'SOC-DF-003' => [
            'age_10_18' => 'BAS-NOSY',
        ],
        'PDPFP-T-41' => [
            'production_mt' => 'BAS-FISH',
        ],
        'PDPFP-T-42' => [
            'production_mt' => 'BAS-LIVESTOCK',
        ],
        'PDPFP-T-43' => [
            'total' => 'BAS-TOUR',
        ],
        'PDPFP-T-52' => [
            'households' => 'BAS-HH',
        ],
        'PDPFP-T-55' => [
            'percent_electrified' => 'BAS-ELEC',
        ],
        'PDPFP-T-59' => [
            'population_2020' => 'BAS-POP',
        ],
    ];

    public function run(array $params)
    {
        $db = db_connect();

        // Remove the remaining La Union source wording.
        $t3 = $db->table('data_forms')->where('code', 'PDPFP-T-03')->get()->getRowArray();
        if ($t3) {
            $db->table('data_forms')->where('id', (int) $t3['id'])->update([
                'description' => 'Adapted from the PDPFP/PDIP table register. Enter the Basilan river basins, their length, drainage area, coverage and class.',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // Convert place-name questions to GEOGRAPHY across every version.
        $geoColumns = 0;
        $forms = $db->table('data_forms')->select('id, code')->get()->getResultArray();
        foreach ($forms as $form) {
            $columns = $db->table('form_columns')
                ->where('form_id', (int) $form['id'])
                ->where('data_type', 'TEXT')
                ->get()->getResultArray();
            foreach ($columns as $column) {
                $haystack = strtolower((string) $column['heading'] . ' ' . $column['column_key']);
                if (preg_match('/city|municip|barangay|district/', $haystack) !== 1) {
                    continue;
                }
                $db->table('form_columns')
                    ->where('id', (int) $column['id'])
                    ->update(['data_type' => 'GEOGRAPHY', 'unit' => null]);
                $geoColumns++;
            }
        }

        $geoNames = [];
        foreach ($db->table('geographic_units')->select('id, name, psgc_code')->get()->getResultArray() as $geo) {
            $geoNames[strtolower((string) $geo['name'])] = (int) $geo['id'];
            if (! empty($geo['psgc_code'])) {
                $geoNames[strtolower((string) $geo['psgc_code'])] = (int) $geo['id'];
            }
        }

        $backfilled = 0;
        foreach ($forms as $form) {
            $geographyColumns = $db->table('form_columns')
                ->where('form_id', (int) $form['id'])
                ->where('data_type', 'GEOGRAPHY')
                ->get()->getResultArray();
            if ($geographyColumns === []) {
                continue;
            }
            $submissions = $db->table('form_submissions')->select('id')->where('form_id', (int) $form['id'])->get()->getResultArray();
            foreach ($submissions as $submission) {
                $rows = $db->table('form_rows')->where('submission_id', (int) $submission['id'])->get()->getResultArray();
                foreach ($rows as $row) {
                    if (! empty($row['geography_id'])) {
                        continue;
                    }
                    $values = json_decode((string) $row['data_json'], true) ?: [];
                    foreach ($geographyColumns as $column) {
                        $raw = trim((string) ($values[$column['column_key']] ?? ''));
                        $id = 0;
                        if (preg_match('/^geo:(\d+)$/', $raw, $matches)) {
                            $id = (int) $matches[1];
                        } elseif ($raw !== '') {
                            $id = $geoNames[strtolower($raw)] ?? 0;
                        }
                        if ($id > 0) {
                            $db->table('form_rows')->where('id', (int) $row['id'])->update(['geography_id' => $id]);
                            $backfilled++;
                            break;
                        }
                    }
                }
            }
        }

        // Link obvious questions to indicators on every table version.
        $indicatorIds = [];
        foreach ($db->table('indicators')->select('id, code')->get()->getResultArray() as $indicator) {
            $indicatorIds[(string) $indicator['code']] = (int) $indicator['id'];
        }
        $links = 0;
        foreach (self::LINKS as $formCode => $byColumn) {
            $form = $db->table('data_forms')->where('code', $formCode)->get()->getRowArray();
            if (! $form) {
                continue;
            }
            foreach ($byColumn as $columnKey => $indicatorCode) {
                $indicatorId = $indicatorIds[$indicatorCode] ?? null;
                if (! $indicatorId) {
                    continue;
                }
                $db->table('form_columns')
                    ->where('form_id', (int) $form['id'])
                    ->where('column_key', $columnKey)
                    ->update(['linked_indicator_id' => $indicatorId]);
                $links++;
            }
        }

        // Make PDPFP-DF-01 the first official population table; label the other
        // published submissions as demo data until official Basilan figures arrive.
        $population = $db->table('data_forms')->where('code', 'PDPFP-DF-01')->get()->getRowArray();
        if ($population) {
            $db->table('form_submissions')
                ->where('form_id', (int) $population['id'])
                ->update([
                    'source_name' => 'PSA 2015 and 2020 Census of Population and Housing',
                    'notes' => 'First official population table. PSA 2015 and 2020 census figures; land area from PSA/PhilAtlas.',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }
        foreach (['SOC-DF-001', 'SOC-DF-003'] as $demoCode) {
            $form = $db->table('data_forms')->where('code', $demoCode)->get()->getRowArray();
            if (! $form) {
                continue;
            }
            $db->table('form_submissions')->where('form_id', (int) $form['id'])->update([
                'notes' => 'Demo data pending official Basilan validation; do not use as an official statistical release.',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $db->table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'normalize_data_tables',
            'entity_type' => 'catalog',
            'entity_id' => null,
            'details_json' => json_encode([
                'geography_columns' => $geoColumns,
                'backfilled_rows' => $backfilled,
                'links' => $links,
            ]),
            'ip_address' => 'cli',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        CLI::write("Geography columns: {$geoColumns}; rows backfilled: {$backfilled}; links: {$links}.", 'green');
        CLI::write('Sample submissions were labelled; run Sync linked values to test observation generation.', 'yellow');
        return EXIT_SUCCESS;
    }
}
