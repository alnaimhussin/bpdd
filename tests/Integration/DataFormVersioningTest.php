<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * A shape change must never rewrite the questions an earlier submission was
 * filled against.
 *
 * @internal
 */
final class DataFormVersioningTest extends DataTablesDatabaseCase
{
    public function testChangingShapeWithDataCreatesNewVersionAndKeepsTheOldOne(): void
    {
        $form = $this->makeForm('TST-DF-020');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);
        $submission = $this->submission($formId, 1, $this->period());

        $model = new DataFormModel();
        $version = $model->createVersion($formId, 'Questions changed', null);
        $this->assertSame(2, $version);

        $model->saveColumns($formId, 2, [
            ['heading' => 'Population', 'column_key' => 'population', 'data_type' => 'NUMBER', 'is_required' => 1],
        ]);

        $this->assertCount(2, $model->columns($formId, 1));
        $this->assertCount(1, $model->columns($formId, 2));
        $this->assertSame(2, (int) $model->find($formId)['current_version']);

        $fresh = (new FormSubmissionModel())->find((int) $submission['id']);
        $this->assertSame(1, (int) $fresh['version_no']);
    }

    public function testHasSubmissionsTracksTheFirstSubmission(): void
    {
        $form = $this->makeForm('TST-DF-021');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);

        $model = new DataFormModel();
        $this->assertFalse($model->hasSubmissions($formId));

        $this->submission($formId, 1, $this->period());
        $this->assertTrue($model->hasSubmissions($formId));
    }
}
