<?php

namespace Tests\Integration;

require_once __DIR__ . '/DataTablesDatabaseCase.php';

use App\Libraries\GeographyImport;

/**
 * CSV and GeoJSON geography ingestion against the real schema.
 *
 * @internal
 */
final class GeographyImportTest extends DataTablesDatabaseCase
{
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $seed = $this->db->table('geographic_units')->where('name', 'Basilan')->where('level', 'province')->get()->getRowArray();
        if (! $seed) {
            $this->db->table('geographic_units')->insert([
                'id' => 1, 'name' => 'Basilan', 'level' => 'province', 'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        $this->db->table('geographic_units')->whereIn('psgc_code', ['150701000', '159999000', '159999001'])->delete();
        $this->db->table('geographic_units')->where('id', 1)->update(['psgc_code' => null, 'geometry_json' => null]);
        $this->db->table('audit_logs')->where('action', 'import_geography')->delete();

        parent::tearDown();
    }

    private function tempFile(string $extension, string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bpdd_geo_') . '.' . $extension;
        file_put_contents($path, $contents);
        $this->tempFiles[] = $path;

        return $path;
    }

    public function testCsvImportCreatesChildrenAndLinksParent(): void
    {
        $csv = "psgc_code,name,level,parent_psgc\n159999000,Test Province,province,\n159999001,Test Barangay,barangay,159999000\n";
        $result = (new GeographyImport())->importFile($this->tempFile('csv', $csv), 'csv');

        $this->assertSame(2, $result['created']);
        $this->assertSame([], $result['errors']);

        $province = $this->db->table('geographic_units')->where('psgc_code', '159999000')->get()->getRowArray();
        $barangay = $this->db->table('geographic_units')->where('psgc_code', '159999001')->get()->getRowArray();
        $this->assertNotNull($province);
        $this->assertSame((int) $province['id'], (int) $barangay['parent_id']);
    }

    public function testGeoJsonImportStoresBoundaryAndUpgradesThePlaceholder(): void
    {
        $geo = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => ['name' => 'Basilan', 'level' => 'province', 'psgc_code' => '150700000'],
                    'geometry' => ['type' => 'Polygon', 'coordinates' => [[[121.9, 6.3], [122.4, 6.3], [122.4, 6.9], [121.9, 6.3]]]],
                ],
            ],
        ]);

        $result = (new GeographyImport())->importFile($this->tempFile('geojson', $geo), 'geojson');

        $this->assertSame(1, $result['updated']);
        $basilan = $this->db->table('geographic_units')->where('name', 'Basilan')->where('level', 'province')->get()->getRowArray();
        $this->assertSame('150700000', $basilan['psgc_code']);
        $geometry = json_decode((string) $basilan['geometry_json'], true);
        $this->assertSame('Polygon', $geometry['type']);
    }

    public function testUnknownLevelIsReportedAndSkipped(): void
    {
        $csv = "name,level\nStrange Place,galaxy\n";
        $result = (new GeographyImport())->importFile($this->tempFile('csv', $csv), 'csv');

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertStringContainsString('Unknown level', $result['errors'][0]);
    }
}
