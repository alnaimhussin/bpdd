<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Shift the PDPFP map sequence up by one from number 04, making room for a new
 * map at PDPFP-MAP-04. Map 01 remains 01, 02 remains 02, 03 remains 03, and
 * 04 becomes 05 through the end of the register.
 */
class ShiftMapCodesFromFour extends Migration
{
    public function up()
    {
        $table = $this->db->table('maps');
        $rows = $table->select('id, code')->get()->getResultArray();

        $shifting = [];
        foreach ($rows as $row) {
            if (! preg_match('/^PDPFP-MAP-(\d+)$/', (string) $row['code'], $matches)) {
                continue;
            }
            $number = (int) $matches[1];
            if ($number >= 4) {
                $shifting[(int) $row['id']] = $number;
            }
        }

        // Move to temporary unique codes first so the unique index never sees
        // two maps with the same number during the shift.
        foreach ($shifting as $id => $number) {
            $table->where('id', $id)->update(['code' => 'TMP-MAP-' . $number]);
        }

        foreach ($shifting as $id => $number) {
            $table->where('id', $id)->update([
                'code' => 'PDPFP-MAP-' . str_pad((string) ($number + 1), 2, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down()
    {
        // The shifted sequence is intentionally left in place.
    }
}
