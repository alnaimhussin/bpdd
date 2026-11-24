<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark bpdd:sample-data [--remove]
 *
 * A coherent demonstration dataset modelled on the sections of provincial
 * PDPFP/PDIP documents: population, poverty, service access, infrastructure,
 * environment, institutional capacity and an investment programme. Every row
 * is labelled SAMPLE and is safe to remove again.
 */
class BpddSampleData extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:sample-data';
    protected $description = 'Load (or remove) labelled sample data for demonstrations and UI checks.';
    protected $options = ['--remove' => 'Remove the sample rows instead of loading them.'];

    private string $source = '[SAMPLE] Illustrative figure — not an official statistic';
    private array $geo = [];
    private array $period = [];
    private array $sector = [];
    private array $tag = [];
    private array $indicator = [];

    public function run(array $params)
    {
        if (array_key_exists('remove', $params)) {
            $this->remove();
            CLI::write('Sample data removed.');

            return EXIT_SUCCESS;
        }

        $this->remove();
        $this->seed();
        CLI::write('Sample data loaded. Remove it with: php spark bpdd:sample-data --remove', 'green');

        return EXIT_SUCCESS;
    }

    private function seed(): void
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach ($db->table('sectors')->get()->getResultArray() as $sector) {
            $this->sector[$sector['code']] = (int) $sector['id'];
        }
        foreach ($db->table('cross_cutting_tags')->get()->getResultArray() as $tag) {
            $this->tag[$tag['code']] = (int) $tag['id'];
        }

        $basilan = $db->table('geographic_units')->where('name', 'Basilan')->where('level', 'province')->get()->getRowArray();
        $basilanId = $basilan ? (int) $basilan['id'] : 0;

        foreach ([['Isabela City (sample)', 'city'], ['Lamitan City (sample)', 'city'], ['Tipo-Tipo (sample)', 'municipality'], ['Lantawan (sample)', 'municipality'], ['Sumisip (sample)', 'municipality']] as [$name, $level]) {
            $existing = $db->table('geographic_units')->where('name', $name)->get()->getRowArray();
            if ($existing) {
                $this->geo[$name] = (int) $existing['id'];
                continue;
            }
            $db->table('geographic_units')->insert([
                'parent_id' => $basilanId ?: null, 'psgc_code' => null, 'name' => $name, 'level' => $level,
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->geo[$name] = (int) $db->insertID();
        }

        foreach ([['2024 Annual (sample)', '2024-01-01', '2024-12-31', 0], ['2025 Annual (sample)', '2025-01-01', '2025-12-31', 0], ['2026 Annual (sample)', '2026-01-01', '2026-12-31', 1]] as [$label, $start, $end, $open]) {
            $db->table('reporting_periods')->insert([
                'label' => $label, 'period_type' => 'annual', 'starts_on' => $start, 'ends_on' => $end,
                'is_open' => $open, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->period[$label] = (int) $db->insertID();
        }

        $indicators = [
            ['SMP-POP', 'SOC', 'Total population', 'De facto population of the province', 'persons', 'reported'],
            ['SMP-GROWTH', 'SOC', 'Population growth rate', 'Annual intercensal growth rate', 'percent', 'reported'],
            ['SMP-POVERTY', 'SOC', 'Poverty incidence among families', 'Families below the poverty threshold', 'percent', 'reported'],
            ['SMP-LITERACY', 'SOC', 'Functional literacy rate', 'Population with functional literacy', 'percent', 'reported'],
            ['SMP-HEALTH', 'SOC', 'Barangays with a health facility', 'Share of barangays with a health facility', 'percent', 'reported'],
            ['SMP-EMPLOYMENT', 'ECO', 'Employment rate', 'Employed share of the labor force', 'percent', 'reported'],
            ['SMP-ROADS', 'INF', 'Paved road share', 'Paved share of the provincial road network', 'percent', 'reported'],
            ['SMP-ELECTRICITY', 'INF', 'Households with electricity', 'Households with an electricity connection', 'percent', 'reported'],
            ['SMP-WATER', 'INF', 'Households with potable water', 'Households with access to potable water', 'percent', 'reported'],
            ['SMP-FOREST', 'ENV', 'Forest cover', 'Forest cover share of provincial land area', 'percent', 'reported'],
            ['SMP-WASTE', 'ENV', 'Solid waste diverted', 'Waste diverted from disposal', 'percent', 'reported'],
            ['SMP-REVENUE', 'INS', 'Locally sourced revenue share', 'Local sources as a share of total revenue', 'percent', 'reported'],
            ['SMP-CRIME', 'PET', 'Index crime rate', 'Index crimes per 100,000 population', 'rate', 'reported'],
        ];

        foreach ($indicators as [$code, $sectorCode, $name, $definition, $unit, $valueType]) {
            $db->table('indicators')->insert([
                'sector_id' => $this->sector[$sectorCode], 'code' => $code, 'name' => '[SAMPLE] ' . $name,
                'definition' => $definition, 'unit' => $unit, 'value_type' => $valueType,
                'default_classification' => 'public', 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = (int) $db->insertID();
            $this->indicator[$code] = $id;
            $db->table('indicator_office_assignments')->insert(['indicator_id' => $id, 'office_id' => 1, 'is_primary' => 1]);
        }

        $tagMap = [
            'SMP-POP' => ['SDG', 'VULNERABLE_GROUPS'],
            'SMP-POVERTY' => ['GAD_GESI', 'SDG', 'UNDERSERVED'],
            'SMP-LITERACY' => ['GAD_GESI', 'SDG'],
            'SMP-HEALTH' => ['GAD_GESI', 'VULNERABLE_GROUPS'],
            'SMP-ROADS' => ['CC_ADAPTATION', 'DRRM'],
            'SMP-ELECTRICITY' => ['UNDERSERVED', 'SDG'],
            'SMP-FOREST' => ['CC_ADAPTATION', 'SDG'],
            'SMP-WASTE' => ['CC_ADAPTATION'],
            'SMP-CRIME' => ['PEACE_SENSITIVITY'],
            'SMP-REVENUE' => ['SDG'],
        ];
        foreach ($tagMap as $code => $tags) {
            foreach ($tags as $tagCode) {
                if (isset($this->tag[$tagCode])) {
                    $db->table('indicator_tags')->insert([
                        'indicator_id' => $this->indicator[$code], 'tag_id' => $this->tag[$tagCode],
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }

        $values = [
            'SMP-POP' => 500000, 'SMP-GROWTH' => 1.8, 'SMP-POVERTY' => 30.5, 'SMP-LITERACY' => 92.4,
            'SMP-HEALTH' => 80, 'SMP-EMPLOYMENT' => 94.2, 'SMP-ROADS' => 45, 'SMP-ELECTRICITY' => 85,
            'SMP-WATER' => 78, 'SMP-FOREST' => 38, 'SMP-WASTE' => 25, 'SMP-REVENUE' => 22, 'SMP-CRIME' => 12.5,
        ];
        foreach ($values as $code => $value) {
            $classification = $code === 'SMP-CRIME' ? 'restricted' : (in_array($code, ['SMP-POVERTY', 'SMP-HEALTH'], true) ? 'internal' : 'public');
            $db->table('indicator_observations')->insert([
                'indicator_id' => $this->indicator[$code],
                'period_id' => $this->period['2025 Annual (sample)'],
                'geographic_unit_id' => $basilanId ?: 1,
                'office_id' => 1,
                'observed_on' => '2025-12-31',
                'received_at' => $now,
                'numeric_value' => $value,
                'value_state' => 'reported',
                'classification' => $classification,
                'source_name' => $this->source,
                'source_method' => 'manual',
                'source_url' => null,
                'quality_note' => 'Demonstration value for interface checking.',
                'workflow_status' => 'published',
                'published_by' => 1,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->seedRoadTable($now);
        $this->seedProjects($now);

        CLI::write('Indicators: ' . count($this->indicator) . ' · periods: 3 · projects: 5 · one published data table');
    }

    private function seedRoadTable(string $now): void
    {
        $db = db_connect();
        $db->table('data_forms')->insert([
            'code' => 'SMP-DF-ROADS', 'title' => '[SAMPLE] Municipal road inventory',
            'sector_id' => $this->sector['INF'], 'owner_office_id' => 1, 'classification' => 'public',
            'is_required' => 0, 'status' => 'active', 'current_version' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $formId = (int) $db->insertID();
        $db->table('form_versions')->insert(['form_id' => $formId, 'version_no' => 1, 'notes' => 'Sample shape', 'created_at' => $now]);

        foreach ([
            ['Municipality', 'municipality', 'GEOGRAPHY', 1, 10],
            ['Total road length (km)', 'total_km', 'DECIMAL', 1, 20],
            ['Paved length (km)', 'paved_km', 'DECIMAL', 1, 30],
            ['Notes', 'notes', 'TEXT', 0, 40],
        ] as [$heading, $key, $type, $required, $order]) {
            $db->table('form_columns')->insert([
                'form_id' => $formId, 'version_no' => 1, 'heading' => $heading, 'column_key' => $key,
                'data_type' => $type, 'is_required' => $required, 'sort_order' => $order,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $db->table('form_submissions')->insert([
            'form_id' => $formId, 'version_no' => 1, 'period_id' => $this->period['2025 Annual (sample)'],
            'office_id' => 1, 'classification' => 'public', 'workflow_status' => 'published',
            'source_name' => $this->source, 'published_by' => 1, 'published_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $submissionId = (int) $db->insertID();

        $rows = [
            ['Isabela City (sample)', 120.5, 80.2, 'Sample road inventory'],
            ['Lamitan City (sample)', 95.0, 55.0, 'Sample road inventory'],
            ['Tipo-Tipo (sample)', 60.0, 20.0, 'Sample road inventory'],
            ['Lantawan (sample)', 55.0, 18.0, 'Sample road inventory'],
        ];
        foreach ($rows as $index => $row) {
            $db->table('form_rows')->insert([
                'submission_id' => $submissionId, 'row_no' => $index + 1, 'row_label' => $row[0],
                'geography_id' => $this->geo[$row[0]] ?? null,
                'data_json' => json_encode(['municipality' => $row[0], 'total_km' => (string) $row[1], 'paved_km' => (string) $row[2], 'notes' => $row[3]]),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function seedProjects(string $now): void
    {
        $db = db_connect();
        $projects = [
            ['[SAMPLE] Isabela coastal road rehabilitation', 'INF', 120000000, 'ongoing', 45, 50, '2025-01-01', '2027-12-31', 'Isabela City (sample)', 'public'],
            ['[SAMPLE] Lamitan agri-industrial access road', 'INF', 85000000, 'proposed', 0, 0, '2026-01-01', '2028-12-31', 'Lamitan City (sample)', 'public'],
            ['[SAMPLE] Municipal health station upgrading', 'SOC', 15000000, 'ongoing', 70, 65, '2025-06-01', '2026-06-30', 'Tipo-Tipo (sample)', 'internal'],
            ['[SAMPLE] Mangrove rehabilitation, Lantawan', 'ENV', 6500000, 'completed', 100, 100, '2024-01-01', '2025-12-31', 'Lantawan (sample)', 'public'],
            ['[SAMPLE] Barangay water system, Sumisip', 'INF', 12000000, 'proposed', 0, 0, '2026-01-01', '2027-06-30', 'Sumisip (sample)', 'public'],
        ];

        foreach ($projects as [$title, $sectorCode, $amount, $status, $physical, $financial, $start, $end, $geoName, $classification]) {
            $db->table('projects')->insert([
                'title' => $title, 'office_id' => 1, 'sector_id' => $this->sector[$sectorCode],
                'geographic_unit_id' => $this->geo[$geoName] ?? null,
                'funding_source' => 'Sample provincial funds', 'approved_amount' => $amount,
                'starts_on' => $start, 'ends_on' => $end, 'status' => $status,
                'physical_accomplishment' => $physical, 'financial_accomplishment' => $financial,
                'issues' => 'Demonstration project for interface checking.', 'classification' => $classification,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function remove(): void
    {
        $db = db_connect();
        $db->table('data_forms')->like('code', 'SMP-', 'after')->delete();
        $db->table('indicator_observations')->like('source_name', '[SAMPLE]', 'after')->delete();
        $db->table('projects')->like('title', '[SAMPLE]', 'after')->delete();
        $db->table('indicators')->like('code', 'SMP-', 'after')->delete();
        $db->table('reporting_periods')->like('label', '(sample)', 'before')->delete();
        $db->table('geographic_units')->like('name', '(sample)', 'before')->delete();
    }
}
