<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The map register's Source is the responsible office. Assign every map to the
 * Information Communication Technology (ICT) Division, creating that office if
 * it does not exist yet.
 */
class AssignMapSourceToIct extends Migration
{
    public function up()
    {
        $offices = $this->db->table('offices');
        $ict = $offices->where('acronym', 'ICT')->get()->getRowArray();

        if (! $ict) {
            $offices->insert([
                'name' => 'Information Communication Technology (ICT) Division',
                'acronym' => 'ICT',
                'office_type' => 'provincial',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $ictId = (int) $this->db->insertID();
        } else {
            $ictId = (int) $ict['id'];
        }

        $this->db->table('maps')->update(['office_id' => $ictId]);
    }

    public function down()
    {
        // The office assignment is intentionally left in place.
    }
}
