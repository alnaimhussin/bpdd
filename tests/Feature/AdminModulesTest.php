<?php

namespace Tests\Feature;

require_once __DIR__ . '/../Integration/DataTablesDatabaseCase.php';

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Integration\DataTablesDatabaseCase;

/**
 * Authenticated administration screens: tags, restricted register and backups.
 *
 * @internal
 */
final class AdminModulesTest extends DataTablesDatabaseCase
{
    use FeatureTestTrait;

    private array $backupFiles = [];

    private string $csrf = 'test-csrf-token-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        $filters = config(\Config\Filters::class);
        $filters->globals['before'] = array_values(array_diff($filters->globals['before'], ['csrf']));

        [$adminId, $reviewerId] = $this->ensureUsers();
        $this->withSession(['bpdd_user' => [
            'id' => $adminId, 'name' => 'Test Administrator', 'email' => 'admin@example.test',
            'role' => 'system_administrator', 'office_id' => 1,
            'csrf_test_name' => $this->csrf,
        ]]);
    }

    protected function tearDown(): void
    {
        foreach ($this->backupFiles as $file) {
            @unlink(WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $file);
        }
        $this->db->table('cross_cutting_tags')->like('code', 'TEST_FEATURE_', 'after')->delete();
        $this->db->table('indicator_tags')->where('indicator_id', 0)->delete();
        $this->db->table('indicator_observations')->where('source_name', 'TEST_FEATURE')->delete();
        $this->db->table('indicators')->like('code', 'TST_FEAT_', 'after')->delete();
        $this->db->table('reporting_periods')->where('label', 'Feature Test Period')->delete();
        $this->db->table('users')->whereIn('username', ['tst_feature_admin', 'tst_feature_reviewer'])->delete();
        $this->db->table('users')->where('email', 'tst_users@example.test')->delete();
        $this->db->table('users')->where('username', 'tst_noemail')->delete();
        $this->db->table('audit_logs')->whereIn('action', ['create_tag', 'update_tag', 'delete_tag', 'assign_tags', 'create_backup', 'download_backup', 'delete_backup', 'view_restricted_store'])->delete();

        parent::tearDown();
    }

    /** @return array{0:int,1:int} */
    private function ensureUsers(): array
    {
        $hash = password_hash('Test-pass-123', PASSWORD_DEFAULT);
        $make = function (string $username, string $role, string $name) use ($hash): int {
            $existing = $this->db->table('users')->where('username', $username)->get()->getRowArray();
            if ($existing) {
                return (int) $existing['id'];
            }
            $this->db->table('users')->insert([
                'username' => $username, 'email' => $username . '@example.test', 'password_hash' => $hash,
                'full_name' => $name, 'role' => $role, 'office_id' => 1, 'is_active' => 1,
                'must_change_password' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return (int) $this->db->insertID();
        };

        return [
            $make('tst_feature_admin', 'system_administrator', 'Feature Admin'),
            $make('tst_feature_reviewer', 'ppdo_reviewer', 'Feature Reviewer'),
        ];
    }
    private function makeIndicator(string $code): int
    {
        $this->db->table('indicators')->insert([
            'sector_id' => 1, 'code' => $code, 'name' => $code . ' indicator', 'definition' => 'Test',
            'unit' => 'persons', 'value_type' => 'decimal', 'default_classification' => 'internal',
            'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    private function makeRestrictedObservation(): int
    {
        $this->db->table('reporting_periods')->insert([
            'label' => 'Feature Test Period', 'period_type' => 'annual', 'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31', 'is_open' => 1,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $periodId = (int) $this->db->insertID();
        $indicatorId = $this->makeIndicator('TST_FEAT_RESTR');

        $this->db->table('indicator_observations')->insert([
            'indicator_id' => $indicatorId, 'period_id' => $periodId, 'geographic_unit_id' => 1,
            'office_id' => 1, 'observed_on' => '2026-06-30', 'numeric_value' => 42,
            'value_state' => 'reported', 'classification' => 'restricted', 'source_name' => 'TEST_FEATURE',
            'source_method' => 'manual', 'workflow_status' => 'draft',
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function testAccountCanBeCreatedWithUsernameOnlyAndEightCharacterPassword(): void
    {
        $this->post('admin/users', [
            'csrf_test_name' => $this->csrf,
            'full_name' => 'Username Only User',
            'email' => '',
            'username' => 'tst_noemail',
            'role' => 'public_viewer',
            'password' => 'Pass1234',
        ])->assertRedirect();

        $account = $this->db->table('users')->where('username', 'tst_noemail')->get()->getRowArray();
        $this->assertNotNull($account);
        $this->assertNull($account['email']);
        $this->assertTrue(password_verify('Pass1234', (string) $account['password_hash']));
    }
    public function testUserAccountsPageCreatesAnAccountWithRoleAndOffice(): void
    {
        $page = $this->get('admin/users');
        $page->assertStatus(200);
        $page->assertSee('Create a user account');

        $this->post('admin/users', [
            'csrf_test_name' => $this->csrf,
            'full_name' => 'User From Test',
            'email' => 'tst_users@example.test',
            'username' => 'tst_users',
            'role' => 'office_submitter',
            'office_id' => 1,
            'password' => 'Temp-pass-123456',
        ])->assertRedirect();

        $account = $this->db->table('users')->where('email', 'tst_users@example.test')->get()->getRowArray();
        $this->assertNotNull($account);
        $this->assertSame('office_submitter', $account['role']);
        $this->assertSame(1, (int) $account['office_id']);
        $this->assertSame(1, (int) $account['must_change_password']);
    }
    public function testAuditPageOpensForAdministrator(): void
    {
        $page = $this->get('admin/audit');
        $page->assertStatus(200);
        $page->assertSee('Audit log');
    }
    public function testTagCreateAssignAndDelete(): void
    {
        $this->post('admin/tags', ['code' => 'test_feature_tag', 'name' => 'Feature tag', 'description' => 'Test', 'csrf_test_name' => $this->csrf])
            ->assertRedirect();

        $tag = $this->db->table('cross_cutting_tags')->where('code', 'TEST_FEATURE_TAG')->get()->getRowArray();
        $this->assertNotNull($tag);

        $this->post('admin/tags', ['code' => 'TEST_FEATURE_TAG', 'name' => 'Duplicate', 'csrf_test_name' => $this->csrf])->assertRedirect();
        $this->assertSame(1, $this->db->table('cross_cutting_tags')->where('code', 'TEST_FEATURE_TAG')->countAllResults());

        $indicatorId = $this->makeIndicator('TST_FEAT_TAG');
        $this->post('admin/tags/assign', ['indicator_id' => $indicatorId, 'tag_ids' => [(int) $tag['id']], 'csrf_test_name' => $this->csrf])->assertRedirect();
        $this->assertSame(1, $this->db->table('indicator_tags')->where('indicator_id', $indicatorId)->where('tag_id', (int) $tag['id'])->countAllResults());

        $this->post('admin/tags/' . $tag['id'] . '/delete', ['csrf_test_name' => $this->csrf])->assertRedirect();
        $this->assertSame(0, $this->db->table('cross_cutting_tags')->where('id', (int) $tag['id'])->countAllResults());
        $this->assertSame(0, $this->db->table('indicator_tags')->where('tag_id', (int) $tag['id'])->countAllResults());
    }

    public function testRestrictedRegisterIsClosedToReviewers(): void
    {
        $this->makeRestrictedObservation();

        $restricted = $this->get('restricted-data');
        $restricted->assertStatus(200);
        $restricted->assertSee('Restricted data');

        $reviewer = $this->db->table('users')->where('username', 'tst_feature_reviewer')->get()->getRowArray();
        $this->withSession(['bpdd_user' => [
            'id' => (int) $reviewer['id'], 'name' => 'Reviewer', 'email' => 'reviewer@example.test',
            'role' => 'ppdo_reviewer', 'office_id' => 1,
        ]]);
        $this->get('restricted-data')->assertStatus(403);
    }

    public function testBackupPageCreatesAndDeletesAnArchive(): void
    {
        $page = $this->get('admin/backups');
        $page->assertStatus(200);
        $page->assertSee('Backups');

        $this->post('admin/backups/create', ['csrf_test_name' => $this->csrf])->assertRedirect();

        $files = glob(WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . 'bpdd-backup-*.zip') ?: [];
        $this->assertNotEmpty($files);
        $newest = basename((string) end($files));
        $this->backupFiles[] = $newest;

        $this->post('admin/backups/' . $newest . '/delete', ['csrf_test_name' => $this->csrf])->assertRedirect();
        $this->assertFileDoesNotExist(WRITEPATH . 'backups' . DIRECTORY_SEPARATOR . $newest);
        $this->backupFiles = [];
    }
}
