<?php

namespace Tests\Unit;

use App\Models\FormSubmissionModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FormWorkflowTest extends CIUnitTestCase
{
    public function testOnlyUnsentTablesAreEditable(): void
    {
        $this->assertFalse(FormSubmissionModel::isLocked('draft'));
        $this->assertFalse(FormSubmissionModel::isLocked('returned_for_correction'));

        $this->assertTrue(FormSubmissionModel::isLocked('submitted'));
        $this->assertTrue(FormSubmissionModel::isLocked('validated'));
        $this->assertTrue(FormSubmissionModel::isLocked('published'));
    }

    public function testEveryWorkflowStatusHasALabel(): void
    {
        foreach (FormSubmissionModel::WORKFLOW as $status) {
            $this->assertArrayHasKey($status, FormSubmissionModel::STATUS_LABELS);
        }
    }
}
