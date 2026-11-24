<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\ExportApprovals;

/**
 * Approval records gate confidential and restricted downloads.
 *
 * @internal
 */
final class ExportApprovalsTest extends DataTablesDatabaseCase
{
    private int $userId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->table('users')->insert([
            'username' => 'tst_export_user', 'email' => 'tst_export@example.test',
            'password_hash' => password_hash('Test-pass-123', PASSWORD_DEFAULT), 'full_name' => 'Export User',
            'role' => 'system_administrator', 'office_id' => 1, 'is_active' => 1, 'must_change_password' => 0,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->userId = (int) $this->db->insertID();
    }

    protected function tearDown(): void
    {
        $this->db->table('export_approvals')->where('requester_id', $this->userId)->delete();
        $this->db->table('users')->where('id', $this->userId)->delete();
        parent::tearDown();
    }

    public function testApprovedRequestGrantsOnlyItsDatasetAndTable(): void
    {
        $lib = new ExportApprovals();
        $id = $lib->request($this->userId, 'data_table', 123, 'TEST_EXPORT planning report');

        $this->assertFalse($lib->approvedFor($this->userId, 'data_table', 123));
        $this->assertTrue($lib->decide($id, $this->userId, true, 'Approved'));
        $this->assertTrue($lib->approvedFor($this->userId, 'data_table', 123));
        $this->assertFalse($lib->approvedFor($this->userId, 'data_table', 124));
        $this->assertFalse($lib->approvedFor($this->userId, 'restricted_observations', null));
    }

    public function testRejectedOrUnknownRequestDoesNotGrant(): void
    {
        $lib = new ExportApprovals();
        $id = $lib->request($this->userId, 'restricted_observations', null, 'TEST_EXPORT review');

        $this->assertTrue($lib->decide($id, $this->userId, false, 'Not needed'));
        $this->assertFalse($lib->approvedFor($this->userId, 'restricted_observations', null));
        $this->assertFalse($lib->decide(999999, $this->userId, true));
    }
}
