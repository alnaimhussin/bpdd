<?php

namespace Tests\Unit;

use App\Libraries\FormTotals;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FormTotalsTest extends CIUnitTestCase
{
    public function testSumsOnlyNumericColumnsMarkedAsTotals(): void
    {
        $columns = [
            ['column_key' => 'lgu', 'data_type' => 'GEOGRAPHY', 'is_total' => 0],
            ['column_key' => 'population', 'data_type' => 'NUMBER', 'is_total' => 1],
            ['column_key' => 'remarks', 'data_type' => 'TEXT', 'is_total' => 1],
        ];
        $rows = [
            ['row_label' => 'A', 'values' => ['lgu' => 'A', 'population' => '1,200', 'remarks' => 'x']],
            ['row_label' => 'B', 'values' => ['lgu' => 'B', 'population' => '300', 'remarks' => 'y']],
            ['row_label' => 'Basilan (Total)', 'values' => ['lgu' => 'Total', 'population' => '1,500', 'remarks' => 'z']],
        ];

        $this->assertCount(1, FormTotals::totalColumns($columns));
        $this->assertSame(['population' => 1500.0], FormTotals::sums($rows, $columns));
    }

    public function testFormatsWholeNumbersAndDecimals(): void
    {
        $this->assertSame('1,500', FormTotals::format(1500, ['data_type' => 'NUMBER']));
        $this->assertSame('12.5', FormTotals::format(12.5, ['data_type' => 'DECIMAL']));
    }
}
