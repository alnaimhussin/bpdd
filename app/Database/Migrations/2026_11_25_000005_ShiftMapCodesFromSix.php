<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Shift the PDPFP map sequence up by one from number 06, making room for a new
 * map at PDPFP-MAP-06. Numbers below 06 are unchanged; 06 becomes 07 through
 * the end of the register.
 */
class ShiftMapCodesFromSix extends Migration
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
            if ($number >= 6) {
                $shifting[(int) $row['id']] = $number;
            }
        }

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
