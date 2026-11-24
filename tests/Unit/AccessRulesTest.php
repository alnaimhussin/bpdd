<?php

namespace Tests\Unit;

use App\Libraries\DataFormAccess;
use App\Libraries\ObservationAccess;
use App\Libraries\ProjectAccess;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Classification and office rules for observations and data-table submissions.
 *
 * @internal
 */
final class AccessRulesTest extends CIUnitTestCase
{
    private function user(string $role, int $officeId = 1): array
    {
        return ['id' => 1, 'role' => $role, 'office_id' => $officeId];
    }

    public function testRestrictedObservationIsOnlyForAdministratorAndDpo(): void
    {
        $row = ['classification' => 'restricted', 'workflow_status' => 'published', 'office_id' => 1];

        $this->assertTrue(ObservationAccess::canView($row, $this->user('system_administrator')));
        $this->assertTrue(ObservationAccess::canView($row, $this->user('data_protection_officer')));
        $this->assertFalse(ObservationAccess::canView($row, $this->user('ppdo_reviewer')));
        $this->assertFalse(ObservationAccess::canView($row, $this->user('office_submitter')));
    }

    public function testConfidentialObservationFollowsTheOfficeBoundary(): void
    {
        $row = ['classification' => 'confidential', 'workflow_status' => 'published', 'office_id' => 7];

        $this->assertTrue(ObservationAccess::canView($row, $this->user('office_submitter', 7)));
        $this->assertFalse(ObservationAccess::canView($row, $this->user('office_submitter', 9)));
        $this->assertTrue(ObservationAccess::canView($row, $this->user('ppdo_reviewer')));
    }

    public function testUnpublishedRecordIsHiddenFromExecutivesAndPublicViewers(): void
    {
        $row = ['classification' => 'public', 'workflow_status' => 'draft', 'office_id' => 1];

        $this->assertFalse(ObservationAccess::canView($row, $this->user('executive_read_only')));
        $this->assertFalse(ObservationAccess::canView($row, $this->user('public_viewer')));
        $this->assertTrue(ObservationAccess::canView($row, $this->user('ppdo_administrator')));
    }

    public function testRestrictedSubmissionIsClosedToReviewersAndOffices(): void
    {
        $submission = ['classification' => 'restricted', 'office_id' => 1];

        $this->assertTrue(DataFormAccess::canViewSubmission($submission, $this->user('system_administrator')));
        $this->assertTrue(DataFormAccess::canViewSubmission($submission, $this->user('data_protection_officer')));
        $this->assertFalse(DataFormAccess::canViewSubmission($submission, $this->user('ppdo_reviewer')));
        $this->assertFalse(DataFormAccess::canViewSubmission($submission, $this->user('ppdo_approver')));
        $this->assertFalse(DataFormAccess::canViewSubmission($submission, $this->user('office_submitter')));
    }

    public function testInternalSubmissionBelongsToItsOffice(): void
    {
        $submission = ['classification' => 'internal', 'office_id' => 3];

        $this->assertTrue(DataFormAccess::canViewSubmission($submission, $this->user('office_data_steward', 3)));
        $this->assertFalse(DataFormAccess::canViewSubmission($submission, $this->user('office_data_steward', 4)));
        $this->assertTrue(DataFormAccess::canAttach($submission, $this->user('ppdo_reviewer')));
        $this->assertFalse(DataFormAccess::canAttach(['classification' => 'restricted', 'office_id' => 3], $this->user('ppdo_reviewer')));
    }

    public function testProjectVisibilityFollowsClassificationAndOffice(): void
    {
        $internal = ['classification' => 'internal', 'office_id' => 4];
        $restricted = ['classification' => 'restricted', 'office_id' => 4];

        $this->assertTrue(ProjectAccess::canView($internal, $this->user('office_submitter', 4)));
        $this->assertFalse(ProjectAccess::canView($internal, $this->user('office_submitter', 5)));
        $this->assertTrue(ProjectAccess::canView($internal, $this->user('ppdo_reviewer')));
        $this->assertFalse(ProjectAccess::canView($restricted, $this->user('office_submitter', 4)));
        $this->assertTrue(ProjectAccess::canView($restricted, $this->user('data_protection_officer')));
        $this->assertTrue(ProjectAccess::canEdit($internal, $this->user('office_submitter', 4)));
        $this->assertFalse(ProjectAccess::canEdit($internal, $this->user('office_submitter', 5)));
    }
}