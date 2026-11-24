<?php

namespace App\Controllers;

use App\Libraries\GeographyImport;

/**
 * Geography ingestion and the boundary map. Units come from a CSV register or
 * a GeoJSON FeatureCollection; only GeoJSON carries shapes for the map.
 */
class GeoController extends BaseController
{
    private const LEVELS = ['region', 'province', 'city', 'municipality', 'barangay', 'district'];

    public function index()
    {
        $db = db_connect();
        $units = $db->table('geographic_units')
            ->select('id, parent_id, psgc_code, name, level, geometry_json, is_active')
            ->orderBy('level', 'ASC')->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $withGeometry = 0;
        foreach ($units as $unit) {
            if (! empty($unit['geometry_json'])) {
                $withGeometry++;
            }
        }

        return view('admin/geo/map', [
            'title' => 'Geography map',
            'user' => $this->currentUser(),
            'units' => $units,
            'withGeometry' => $withGeometry,
        ]);
    }

    public function unitsGeoJson()
    {
        $db = db_connect();
        $units = $db->table('geographic_units')
            ->select('id, psgc_code, name, level, geometry_json')
            ->where('geometry_json IS NOT NULL')
            ->get()->getResultArray();

        $features = [];
        foreach ($units as $unit) {
            $geometry = json_decode((string) $unit['geometry_json'], true);
            if (! is_array($geometry) || empty($geometry['type']) || empty($geometry['coordinates'])) {
                continue;
            }
            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'id' => (int) $unit['id'],
                    'name' => $unit['name'],
                    'level' => $unit['level'],
                    'psgc_code' => $unit['psgc_code'],
                ],
                'geometry' => $geometry,
            ];
        }

        return $this->response->setJSON(['type' => 'FeatureCollection', 'features' => $features]);
    }

    public function template()
    {
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-geography-template.csv"')
            ->setBody("psgc_code,name,level,parent_psgc\n150700000,Basilan,province,\n150701000,Isabela City,city,150700000\n");
    }

    public function import()
    {
        $file = $this->request->getFile('sheet');
        $extension = $file ? strtolower((string) $file->getClientExtension()) : '';
        if (! $file || ! $file->isValid() || $file->hasMoved() || ! in_array($extension, ['csv', 'json', 'geojson'], true) || $file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'Choose a CSV or GeoJSON file no larger than 10 MB.');
        }

        try {
            $counts = (new GeographyImport())->importFile($file->getTempName(), $extension);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'The geography file could not be read: ' . $e->getMessage());
        }

        $this->audit('import_geography', 'geographic_unit', null, $counts);

        $message = $counts['created'] . ' unit(s) added, ' . $counts['updated'] . ' updated'
            . ($counts['skipped'] > 0 ? ', ' . $counts['skipped'] . ' skipped' : '') . '.';
        if ($counts['errors'] !== []) {
            return redirect()->back()->with('error', $message . ' First problem: ' . $counts['errors'][0]);
        }

        return redirect()->to(site_url('admin/geo-map'))->with('message', $message);
    }


}
