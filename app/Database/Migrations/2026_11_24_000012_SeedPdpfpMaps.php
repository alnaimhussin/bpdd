<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The 61 map captions extracted from the PDPFP 2017-2025 document. Images are
 * added later through Administration -> Maps.
 */
class SeedPdpfpMaps extends Migration
{
    private const MAPS = [
        [1, 22, 'Regional Location Map'],
        [2, 23, 'Basilan Provincial Map'],
        [3, 24, 'Average Growth Rate 2000-2010'],
        [4, 26, 'Population Density: 2015'],
        [5, 28, 'Population Rural-Urban by Municipality'],
        [6, 32, 'Tourism Circuit, Growth Center and Area of Influence'],
        [7, 35, 'Slope Map'],
        [8, 36, 'Major Rivers in Basilan'],
        [9, 37, 'Drainage Map'],
        [10, 39, 'Non-Metallic Mineral Reserves'],
        [11, 43, 'Climate Map'],
        [12, 46, 'Coastal Municipalities'],
        [13, 47, 'Land Classification'],
        [14, 48, 'Land Suitability'],
        [15, 50, 'Flooding Map'],
        [16, 55, 'Rain-Induced Landslide Hazard Map'],
        [17, 58, 'Storm Surge Hazard Map'],
        [18, 60, 'Ground Shaking Hazard Map'],
        [19, 62, 'Liquefaction Hazard Map'],
        [20, 63, 'Earthquake-Induced Landslide Hazard Map'],
        [21, 65, 'Tsunami Hazard Map'],
        [22, 68, 'Population Exposure to Flooding'],
        [23, 70, 'Population Exposure to Rain-Induced Landslide'],
        [24, 72, 'Population Exposure to Storm Surge'],
        [25, 75, 'Population Exposure to Earthquake'],
        [26, 76, 'Population Exposure to Tsunami'],
        [27, 78, 'Population Exposure to Ground Shaking'],
        [28, 80, 'Risk to Built-Up Areas from Flooding'],
        [29, 81, 'Risk to Built-Up Areas from Rain-Induced Landslide'],
        [30, 83, 'Risk to Built-Up Areas from Storm Surge'],
        [31, 85, 'Risk to Agriculture from Flooding'],
        [32, 86, 'Risk to Agriculture from Rain-Induced Landslide'],
        [33, 88, 'Risk to Agriculture from Storm Surge'],
        [34, 91, 'Risk to Critical Infrastructures from Flooding'],
        [35, 92, 'Risk to Critical Infrastructures from Rain-Induced Landslide'],
        [36, 94, 'Risk to Critical Infrastructures from Storm Surge'],
        [37, 96, 'Exposed Roads from Flooding'],
        [38, 98, 'Exposed Roads from Rain-Induced Landslide'],
        [39, 99, 'Exposed Roads from Storm Surge'],
        [40, 100, 'Exposed Roads from Earthquake-Induced Landslide'],
        [41, 102, 'Exposed Roads from Liquefaction'],
        [42, 103, 'Exposed Roads from Tsunami'],
        [43, 105, 'Location of Industries'],
        [44, 108, 'SAFDZ Map'],
        [45, 109, 'Production Area'],
        [46, 116, 'One Town One Product (OTOP)'],
        [47, 122, 'Road and Transportation Facilities'],
        [48, 129, 'Health Facilities'],
        [49, 138, 'Educational Facilities'],
        [50, 144, 'Security Facilities'],
        [51, 147, 'Water Supply Area'],
        [52, 149, 'Irrigation and Flood Control'],
        [53, 150, 'Solid Waste Facilities'],
        [54, 153, 'Power Facilities'],
        [55, 154, 'Communication Facilities'],
        [56, 158, 'Senior Citizen Center/Centers for Elderly'],
        [57, 162, 'Poverty Map'],
        [58, 166, 'Existing Land Use'],
        [59, 167, 'Protection Area'],
        [60, 170, 'Physical Framework'],
        [61, 171, 'Major Projects'],
    ];

    public function up()
    {
        $db = db_connect();
        foreach (self::MAPS as [$number, $page, $title]) {
            $code = sprintf('PDPFP-MAP-%02d', $number);
            if ($db->table('maps')->where('code', $code)->countAllResults() > 0) {
                continue;
            }
            $sectorCode = match (true) {
                $number <= 5 => 'SOC',
                $number === 6 => 'PET',
                $number <= 42 => 'ENV',
                $number <= 46 => 'ECO',
                $number === 47 => 'INF',
                $number <= 49 => 'SOC',
                $number === 50 => 'PET',
                $number <= 55 => 'INF',
                $number <= 57 => 'SOC',
                $number <= 60 => 'ENV',
                default => 'ECO',
            };
            $sector = $db->table('sectors')->where('code', $sectorCode)->get()->getRowArray();
            $mapType = match (true) {
                $number <= 2 => 'location',
                $number >= 15 && $number <= 21 => 'hazard',
                $number >= 22 && $number <= 27 => 'exposure',
                $number >= 28 && $number <= 42 => 'risk',
                $number >= 47 && $number <= 56 => 'facilities',
                $number >= 58 && $number <= 60 => 'land_use',
                default => 'thematic',
            };

            $db->table('maps')->insert([
                'code' => $code,
                'title' => $title,
                'description' => 'PDPFP reference map. Upload the Basilan version.',
                'map_type' => $mapType,
                'sector_id' => $sector['id'] ?? null,
                'source_document' => 'PDPFP 2017-2025',
                'source_page' => $page,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        db_connect()->table('maps')->where('code LIKE', 'PDPFP-MAP-%')->delete();
    }
}
