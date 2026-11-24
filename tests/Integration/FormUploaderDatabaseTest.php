<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\FormUploader;
use App\Models\FormSubmissionModel;

/**
 * The CSV/Excel check and commit pipeline against the real schema.
 *
 * @internal
 */
final class FormUploaderDatabaseTest extends DataTablesDatabaseCase
{
    private FormUploader $uploader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploader = new FormUploader();
    }

    public function testTemplateCarriesTheQuestionHeadings(): void
    {
        $form = $this->makeForm();
        $this->makeColumns((int) $form['id']);

        $csv = $this->uploader->template((int) $form['id']);

        $this->assertStringContainsString('City / Municipality', $csv);
        $this->assertStringContainsString('Population', $csv);
    }

    public function testCheckAcceptsAValidRowAndResolvesGeography(): void
    {
        $form = $this->makeForm();
        $this->makeColumns((int) $form['id']);

        $checked = $this->uploader->check((int) $form['id'], 1, [
            ['City / Municipality' => 'Basilan', 'Population' => '1,234'],
        ]);

        $this->assertSame([], $checked['problems']);
        $this->assertCount(1, $checked['rows']);
        $this->assertSame(1, $checked['rows'][0]['geography_id']);
        $this->assertSame('1,234', $checked['rows'][0]['data']['population']);
    }

    public function testCheckRefusesUnknownAndMissingHeadings(): void
    {
        $form = $this->makeForm('TST-DF-002');
        $this->makeColumns((int) $form['id']);

        $checked = $this->uploader->check((int) $form['id'], 1, [
            ['Town' => 'Basilan', 'Population' => '10'],
        ]);

        $this->assertNotSame([], $checked['problems']);
        $this->assertSame([], $checked['rows']);
        $this->assertContains('Town', $checked['unmatched']);
        $this->assertContains('City / Municipality', $checked['missing']);
    }

    public function testCheckRefusesANonNumericValue(): void
    {
        $form = $this->makeForm('TST-DF-003');
        $this->makeColumns((int) $form['id']);

        $checked = $this->uploader->check((int) $form['id'], 1, [
            ['City / Municipality' => 'Basilan', 'Population' => 'many'],
        ]);

        $this->assertNotSame([], $checked['problems']);
        $this->assertStringContainsString('expects a number', $checked['problems'][0]['problem']);
    }

    public function testCommitReplacesAndAppendsRows(): void
    {
        $form = $this->makeForm('TST-DF-004');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);
        $submission = $this->submission($formId, 1, $this->period());

        $checked = $this->uploader->check($formId, 1, [
            ['City / Municipality' => 'Basilan', 'Population' => '10'],
        ]);
        $first = $this->uploader->commit((int) $submission['id'], $checked, ['mode' => 'replace']);
        $this->assertSame(1, $first['written']);

        $again = $this->uploader->check($formId, 1, [
            ['City / Municipality' => 'Basilan', 'Population' => '20'],
        ]);
        $this->uploader->commit((int) $submission['id'], $again, ['mode' => 'append']);

        $model = new FormSubmissionModel();
        $this->assertSame(2, $model->countRows((int) $submission['id']));

        $replacement = $this->uploader->check($formId, 1, [
            ['City / Municipality' => 'Basilan', 'Population' => '30'],
        ]);
        $this->uploader->commit((int) $submission['id'], $replacement, ['mode' => 'replace']);
        $this->assertSame(1, $model->countRows((int) $submission['id']));
    }

    public function testExportCarriesHeadingsAndValues(): void
    {
        $form = $this->makeForm('TST-DF-005');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);
        $submission = $this->submission($formId, 1, $this->period());

        $checked = $this->uploader->check($formId, 1, [
            ['City / Municipality' => 'Basilan', 'Population' => '77'],
        ]);
        $this->uploader->commit((int) $submission['id'], $checked, ['mode' => 'replace']);

        $csv = $this->uploader->export((int) $submission['id'], $formId, 1);

        $this->assertStringContainsString('City / Municipality', $csv);
        $this->assertStringContainsString('Basilan', $csv);
        $this->assertStringContainsString('77', $csv);
    }

    public function testCheckRefusesAnUnknownGeographyWithoutCrashing(): void
    {
        $form = $this->makeForm('TST-DF-006');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);

        $checked = $this->uploader->check($formId, 1, [
            ['City / Municipality' => 'No Such Municipality', 'Population' => '10'],
        ]);

        $this->assertSame([], $checked['rows']);
        $this->assertNotSame([], $checked['problems']);
        $this->assertStringContainsString('does not match', $checked['problems'][0]['problem']);
    }
}