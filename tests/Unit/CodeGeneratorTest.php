<?php

namespace Tests\Unit;

use App\Libraries\CodeGenerator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class CodeGeneratorTest extends CIUnitTestCase
{
    public function testSubSectorCodesAreSectorThenName(): void
    {
        $cases = [
            ['SOC', 'Health', 'soc-health'],
            ['SOC', 'Health & Nutrition', 'soc-health-nutrition'],
            ['ECO', 'Agriculture and Fisheries', 'eco-agriculture-and-fisheries'],
            ['INF', '  Water   Supply  ', 'inf-water-supply'],
            ['ENV', 'Peñafrancia Watershed', 'env-penafrancia-watershed'],
            ['SOC', 'WASH', 'soc-wash'],
            ['soc', 'Health', 'soc-health'],
        ];

        foreach ($cases as [$sector, $name, $expected]) {
            $this->assertSame($expected, CodeGenerator::subSector($sector, $name), $sector . ' + ' . $name);
        }
    }

    public function testCodesFitTheColumnLimit(): void
    {
        $code = CodeGenerator::subSector('SOC', str_repeat('Very Long Sub Sector Name ', 5));

        $this->assertLessThanOrEqual(40, strlen($code));
        $this->assertStringStartsWith('soc-', $code);
        $this->assertStringEndsNotWith('-', $code);
    }

    public function testNameWithNoLettersOrDigitsStillProducesASubSectorCode(): void
    {
        $this->assertSame('soc-sub-sector', CodeGenerator::subSector('SOC', '???'));
    }
}
