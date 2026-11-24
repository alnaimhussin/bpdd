<?php

namespace App\Libraries;

/**
 * Import geographic units from a PSGC CSV register or a GeoJSON
 * FeatureCollection. Shared by the map controller and the tests.
 */
final class GeographyImport
{
    public const LEVELS = ['region', 'province', 'city', 'municipality', 'barangay', 'district'];

    /** @return array{created:int, updated:int, skipped:int, errors:list<string>} */
    public function importFile(string $path, string $extension): array
    {
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];

        if (strtolower($extension) === 'csv') {
            $this->fromCsv($path, $counts);
        } else {
            $this->fromGeoJson($path, $counts);
        }

        return $counts;
    }

    private function fromCsv(string $path, array &$counts): void
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('The CSV could not be opened.');
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \RuntimeException('The file is empty.');
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(static fn ($value) => strtolower(trim((string) $value)), $header);
        $index = array_flip($header);

        if (! isset($index['name'], $index['level'])) {
            fclose($handle);
            throw new \RuntimeException('The CSV needs name and level columns (and optionally psgc_code, parent_psgc).');
        }

        $rowNo = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $rowNo++;
            if ($rowNo > 2001) {
                $counts['errors'][] = 'Upload limit is 2000 geography rows.';
                break;
            }
            $row = [];
            foreach ($index as $name => $position) {
                $row[$name] = trim((string) ($values[$position] ?? ''));
            }
            if ($row['name'] === '' || $row['level'] === '') {
                $counts['skipped']++;
                continue;
            }
            $this->upsert([
                'name' => $row['name'],
                'level' => strtolower($row['level']),
                'psgc_code' => $row['psgc_code'] ?? '',
                'parent_psgc' => $row['parent_psgc'] ?? '',
                'parent_name' => $row['parent_name'] ?? '',
            ], null, $counts);
        }
        fclose($handle);
    }

    private function fromGeoJson(string $path, array &$counts): void
    {
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            throw new \RuntimeException('The file is not valid JSON.');
        }

        $features = ($data['type'] ?? '') === 'FeatureCollection' ? ($data['features'] ?? []) : [$data];
        if (! is_array($features) || $features === []) {
            throw new \RuntimeException('No GeoJSON features were found.');
        }
        if (count($features) > 2000) {
            throw new \RuntimeException('Upload limit is 2000 features.');
        }

        foreach ($features as $feature) {
            if (! is_array($feature) || ($feature['type'] ?? '') !== 'Feature') {
                $counts['skipped']++;
                continue;
            }
            $properties = array_change_key_case((array) ($feature['properties'] ?? []), CASE_LOWER);
            $name = trim((string) ($properties['name'] ?? ''));
            $level = strtolower(trim((string) ($properties['level'] ?? 'province')));
            if ($name === '') {
                $counts['skipped']++;
                continue;
            }
            $this->upsert([
                'name' => $name,
                'level' => $level,
                'psgc_code' => trim((string) ($properties['psgc_code'] ?? '')),
                'parent_psgc' => trim((string) ($properties['parent_psgc'] ?? '')),
                'parent_name' => trim((string) ($properties['parent_name'] ?? '')),
            ], $feature['geometry'] ?? null, $counts);
        }
    }

    private function upsert(array $data, ?array $geometry, array &$counts): void
    {
        if (! in_array($data['level'], self::LEVELS, true)) {
            $counts['errors'][] = 'Unknown level "' . $data['level'] . '" for ' . $data['name'] . '.';
            $counts['skipped']++;

            return;
        }

        $db = db_connect();
        $parentId = null;
        if ($data['parent_psgc'] !== '') {
            $parent = $db->table('geographic_units')->where('psgc_code', $data['parent_psgc'])->get()->getRowArray();
            if ($parent) {
                $parentId = (int) $parent['id'];
            }
        } elseif (($data['parent_name'] ?? '') !== '') {
            $parent = $db->table('geographic_units')
                ->where('name', $data['parent_name'])
                ->whereIn('level', ['province', 'city', 'municipality'])
                ->orderBy('id', 'ASC')
                ->get()->getRowArray();
            if ($parent) {
                $parentId = (int) $parent['id'];
            } else {
                $counts['errors'][] = 'Parent "' . $data['parent_name'] . '" was not found for ' . $data['name'] . '.';
                $counts['skipped']++;

                return;
            }
        }

        $query = $db->table('geographic_units');
        if ($data['psgc_code'] !== '') {
            $query->where('psgc_code', $data['psgc_code']);
        } else {
            $query->where('name', $data['name'])->where('level', $data['level']);
            $parentId === null ? $query->where('parent_id IS NULL') : $query->where('parent_id', $parentId);
        }
        $existing = $query->get()->getRowArray();

        // A unit created before it had a PSGC code (the province placeholder)
        // is matched by name and level so an import upgrades it in place.
        if (! $existing && $data['psgc_code'] !== '') {
            $fallback = $db->table('geographic_units')->where('name', $data['name'])->where('level', $data['level']);
            $parentId === null ? $fallback->where('parent_id IS NULL') : $fallback->where('parent_id', $parentId);
            $existing = $fallback->get()->getRowArray();
        }

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $update = [
                'name' => $data['name'],
                'level' => $data['level'],
                'parent_id' => $parentId ?? $existing['parent_id'],
                'updated_at' => $now,
            ];
            if ($data['psgc_code'] !== '') {
                $update['psgc_code'] = $data['psgc_code'];
            }
            if ($geometry !== null) {
                $update['geometry_json'] = json_encode($geometry);
            }
            $db->table('geographic_units')->where('id', $existing['id'])->update($update);
            $counts['updated']++;

            return;
        }

        $db->table('geographic_units')->insert([
            'name' => $data['name'],
            'level' => $data['level'],
            'psgc_code' => $data['psgc_code'] !== '' ? $data['psgc_code'] : null,
            'parent_id' => $parentId,
            'geometry_json' => $geometry !== null ? json_encode($geometry) : null,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $counts['created']++;
    }
}
