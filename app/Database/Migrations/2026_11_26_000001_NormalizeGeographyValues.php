<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Older inline and CSV entries stored geography answers as "geo:18" instead of
 * the place name. Replace those tokens with the readable geographic-unit name
 * so published tables, printouts and exports show "Isabela City", not "geo:18".
 */
class NormalizeGeographyValues extends Migration
{
    public function up()
    {
        $columns = $this->db->table('form_columns')
            ->select('column_key')
            ->where('data_type', 'GEOGRAPHY')
            ->groupBy('column_key')
            ->get()->getResultArray();
        $geoKeys = array_fill_keys(array_column($columns, 'column_key'), true);
        if ($geoKeys === []) {
            return;
        }

        $names = [];
        foreach ($this->db->table('geographic_units')->select('id, name')->get()->getResultArray() as $geo) {
            $names[(int) $geo['id']] = (string) $geo['name'];
        }

        $rows = $this->db->table('form_rows')->select('id, data_json')->get()->getResultArray();
        foreach ($rows as $row) {
            $data = json_decode((string) $row['data_json'], true);
            if (! is_array($data)) {
                continue;
            }

            $changed = false;
            foreach ($data as $key => $value) {
                if (! isset($geoKeys[$key]) || ! is_string($value) || ! preg_match('/^geo:(\d+)$/', $value, $matches)) {
                    continue;
                }
                $id = (int) $matches[1];
                if (isset($names[$id])) {
                    $data[$key] = $names[$id];
                    $changed = true;
                }
            }

            if ($changed) {
                $this->db->table('form_rows')->where('id', (int) $row['id'])->update([
                    'data_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
        }
    }

    public function down()
    {
        // Readable place names are intentionally left in place.
    }
}
