<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\FormUploader;

/**
 * Explicit column mapping lets a sheet whose headings differ still be checked.
 *
 * @internal
 */
final class FormMappingDatabaseTest extends DataTablesDatabaseCase
{
    public function testRemapRowsLetsUnmatchedHeadingsPassTheCheck(): void
    {
        $form = $this->makeForm('TST-DF-040');
        $formId = (int) $form['id'];
        $this->makeColumns($formId);

        $uploader = new FormUploader();
        $sheet = [['Town' => 'Basilan', 'Residents' => '55']];

        $before = $uploader->check($formId, 1, $sheet);
        $this->assertContains('Town', $before['unmatched']);
        $this->assertNotSame([], $before['problems']);

        $mapped = $uploader->remapRows($sheet, ['Town' => 'city_municipality', 'Residents' => 'population']);
        $after = $uploader->check($formId, 1, $mapped);

        $this->assertSame([], $after['problems']);
        $this->assertSame([], $after['unmatched']);
        $this->assertSame([], $after['missing']);
        $this->assertCount(1, $after['rows']);
        $this->assertSame('55', $after['rows'][0]['data']['population']);
    }
}
