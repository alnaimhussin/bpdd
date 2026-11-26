<?php

namespace Tests\Unit;

use App\Libraries\Display;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DisplayTest extends CIUnitTestCase
{
    public function testWholeNumberUsesThousandsSeparators(): void
    {
        $this->assertSame('20,000', Display::formValue('20000', ['data_type' => 'NUMBER', 'unit' => 'persons']));
    }

    public function testDecimalKeepsCommaAndTrimsTrailingZeros(): void
    {
        $this->assertSame('3,677.15', Display::formValue('3677.15', ['data_type' => 'DECIMAL', 'unit' => 'hectares']));
    }

    public function testCurrencyUsesPesoFormat(): void
    {
        $this->assertSame('PHP 1,234.50', Display::formValue('1234.5', ['data_type' => 'CURRENCY', 'unit' => 'PHP']));
    }

    public function testPercentageIsSuffixed(): void
    {
        $this->assertSame('5.98%', Display::formValue('5.98', ['data_type' => 'PERCENT', 'unit' => '%']));
    }

    public function testObservationFormatsCurrencyAndUnits(): void
    {
        $this->assertSame('PHP 1,234.50', Display::observation('1234.5', 'PHP'));
        $this->assertSame('12,345 persons', Display::observation('12345', 'persons'));
    }
}
