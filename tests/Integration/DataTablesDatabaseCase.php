<?php

namespace Tests\Integration;

use App\Libraries\FormUploader;
use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Base for tests that use a real database. They run against the separate
 * `bpdd_test` schema (see tests/bootstrap.php) and are skipped when that
 * database is not reachable, so the unit suite still runs anywhere.
 */
abstract class DataTablesDatabaseCase extends CIUnitTestCase
{
    protected static bool $migrated = false;

    protected $db;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $this->db = db_connect();
            $this->db->initialize();
            $this->db->query('SELECT 1');
        } catch (\Throwable $e) {
            $this->markTestSkipped('The bpdd_test database is not available: ' . $e->getMessage());
        }

        if (! self::$migrated) {
            service('migrations')->latest();
            self::$migrated = true;
        }

        $this->cleanFixtures();
    }

    protected function tearDown(): void
    {
        if ($this->db !== null) {
            $this->cleanFixtures();
        }

        parent::tearDown();
    }

    protected function cleanFixtures(): void
    {
        $this->db->table('indicator_observations')->like('source_name', 'TST ', 'after')->delete();
        $this->db->table('data_forms')->like('code', 'TST-', 'after')->delete();
        $this->db->table('reporting_periods')->where('label', 'TST Period')->delete();
        $this->db->table('audit_logs')->where('entity_type', 'data_form')->delete();
    }

    protected function makeForm(string $code = 'TST-DF-001', string $title = 'TST Table'): array
    {
        $forms = new DataFormModel();
        $id = (int) $forms->insert([
            'code' => $code,
            'title' => $title,
            'sector_id' => 1,
            'owner_office_id' => 1,
            'classification' => 'internal',
            'is_required' => 1,
            'status' => 'active',
            'current_version' => 1,
        ], true);

        $forms->ensureVersion($id, null);

        return $forms->find($id);
    }

    protected function makeColumns(int $formId, ?array $columns = null, int $version = 1): void
    {
        $columns ??= [
            ['heading' => 'City / Municipality', 'column_key' => 'city_municipality', 'data_type' => 'GEOGRAPHY', 'is_required' => 1],
            ['heading' => 'Population', 'column_key' => 'population', 'data_type' => 'NUMBER', 'is_required' => 1],
        ];

        (new DataFormModel())->saveColumns($formId, $version, $columns);
    }

    protected function period(): int
    {
        $existing = $this->db->table('reporting_periods')->where('label', 'TST Period')->get()->getRowArray();
        if ($existing) {
            return (int) $existing['id'];
        }

        $this->db->table('reporting_periods')->insert([
            'label' => 'TST Period',
            'period_type' => 'annual',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_open' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    protected function submission(int $formId, int $version, int $periodId): array
    {
        return (new FormSubmissionModel())->openOrCreate($formId, $version, $periodId, 1, 'internal', 1);
    }
}
