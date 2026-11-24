<?php

namespace Tests\Unit;

use App\Libraries\FormSchema;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FormSchemaTest extends CIUnitTestCase
{
    public function testColumnKeysAreSlugsAndStayUnique(): void
    {
        $this->assertSame('city_municipality', FormSchema::columnKey('City / Municipality'));
        $this->assertSame('land_area_sq_km', FormSchema::columnKey('Land Area (sq.km)'));
        $this->assertSame('column', FormSchema::columnKey('???'));

        $existing = ['population', 'population_2'];
        $this->assertSame('population_3', FormSchema::columnKey('Population', $existing));
    }

    public function testColumnKeysFitTheColumn(): void
    {
        $key = FormSchema::columnKey(str_repeat('Very Long Heading ', 10));

        $this->assertLessThanOrEqual(FormSchema::MAX_KEY_LENGTH, strlen($key));
        $this->assertStringStartsNotWith('_', $key);
        $this->assertStringEndsNotWith('_', $key);
    }

    public function testHeadingsSuggestTypes(): void
    {
        $this->assertSame('GEOGRAPHY', FormSchema::guessType('City / Municipality'));
        $this->assertSame('GEOGRAPHY', FormSchema::guessType('Barangay'));
        $this->assertSame('YEAR', FormSchema::guessType('Reference year'));
        $this->assertSame('PERCENT', FormSchema::guessType('Literacy rate (%)'));
        $this->assertSame('CURRENCY', FormSchema::guessType('Total cost'));
        $this->assertSame('NUMBER', FormSchema::guessType('Household count'));
        $this->assertSame('TEXT', FormSchema::guessType('Remarks'));
    }

    public function testNumberValidation(): void
    {
        $this->assertNull(FormSchema::valueProblem('NUMBER', '1,234', 'Population'));
        $this->assertNotNull(FormSchema::valueProblem('NUMBER', '12.5', 'Population'));
        $this->assertNull(FormSchema::valueProblem('DECIMAL', '12.5', 'Area'));
        $this->assertNotNull(FormSchema::valueProblem('DECIMAL', 'abc', 'Area'));
        $this->assertNull(FormSchema::valueProblem('CURRENCY', '1,234,567.89', 'Cost'));
    }

    public function testPercentAndBounds(): void
    {
        $this->assertNull(FormSchema::valueProblem('PERCENT', '99.9', 'Rate'));
        $this->assertNotNull(FormSchema::valueProblem('PERCENT', '101', 'Rate'));
        $this->assertNotNull(FormSchema::valueProblem('NUMBER', '5', 'Count', [], 10.0, null));
        $this->assertNotNull(FormSchema::valueProblem('NUMBER', '15', 'Count', [], null, 10.0));
        $this->assertNull(FormSchema::valueProblem('NUMBER', '10', 'Count', [], 10.0, 10.0));
    }

    public function testYearAndDateAreStrict(): void
    {
        $this->assertNull(FormSchema::valueProblem('YEAR', '2026', 'Year'));
        $this->assertNotNull(FormSchema::valueProblem('YEAR', '26', 'Year'));
        $this->assertNotNull(FormSchema::valueProblem('YEAR', '1899', 'Year'));

        $this->assertNull(FormSchema::valueProblem('DATE', '2026-02-28', 'Date'));
        $this->assertNotNull(FormSchema::valueProblem('DATE', '2026-02-30', 'Date'));
        $this->assertNotNull(FormSchema::valueProblem('DATE', '28/02/2026', 'Date'));
    }

    public function testSelectAndEmptiness(): void
    {
        $options = ['Male', 'Female'];

        $this->assertNull(FormSchema::valueProblem('SELECT', 'Female', 'Sex', $options));
        $this->assertNotNull(FormSchema::valueProblem('SELECT', 'Other', 'Sex', $options));

        // Emptiness is the required check's business, not the type check's.
        $this->assertNull(FormSchema::valueProblem('NUMBER', '', 'Count'));
    }
}
