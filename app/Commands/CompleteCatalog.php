<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Complete the indicator metadata and the 2026 Annual period.
 *
 * Computation methods and ranges are the standard formulas for the named
 * measures. They are provisional until PPDO validates them against the
 * approved Basilan PDPFP/PDIP.
 */
class CompleteCatalog extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:complete-catalog';
    protected $description = 'Fill indicator computations, ranges and sub-sectors; set the annual due date.';

    private const BUILD_DATE = '2026-11-29';

    private const INDICATORS = [
        'BAS-AGRI' => [
            'sub' => 'eco-agriculture',
            'computation' => 'Sum of the gross value of crop, livestock, poultry and fishery production for the reference period, in pesos.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-CONFLICT' => [
            'sub' => 'pet-peace',
            'computation' => 'Count of recorded conflict incidents affecting the province during the reference period.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-CRIME' => [
            'sub' => 'pet-peace',
            'computation' => '(Index crimes recorded / total population) × 100,000.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-DRRM' => [
            'sub' => 'env-climate-drm',
            'computation' => 'Count of persons affected by disaster events during the reference period.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-ELEC' => [
            'sub' => 'inf-power',
            'computation' => '(Households with an electricity connection / total households) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-ELEM' => [
            'sub' => 'soc-education',
            'computation' => '(Enrolment aged 6–11 in public elementary / total children aged 6–11) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-EMP' => [
            'sub' => 'eco-trade',
            'computation' => '(Employed persons / total labor force) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-FISH' => [
            'sub' => 'eco-agriculture',
            'computation' => 'Sum of municipal and aquaculture fish production for the reference period, in metric tons.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-FOREST' => [
            'sub' => 'env-forest',
            'computation' => '(Forest-covered area / total provincial land area) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-HEALTH' => [
            'sub' => 'soc-health',
            'computation' => '(Barangays with at least one health facility / total barangays) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-HH' => [
            'sub' => 'soc-housing',
            'computation' => 'Count of households from the latest PSA census for the geographic unit.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-IRA' => [
            'sub' => 'ins-fiscal',
            'computation' => '(Internal revenue allotment received / total provincial revenue) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-IRRIG' => [
            'sub' => 'inf-flood-control',
            'computation' => 'Sum of irrigated area served by irrigation systems, in hectares.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-LAND' => [
            'sub' => 'env-forest',
            'computation' => 'Land area of the geographic unit, in hectares, from the approved land-area source.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-LIT' => [
            'sub' => 'soc-education',
            'computation' => '(Functionally literate persons aged 10 and over / total population aged 10 and over) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-LIVESTOCK' => [
            'sub' => 'eco-agriculture',
            'computation' => 'Sum of livestock and poultry production for the reference period, in heads.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-MALNUT' => [
            'sub' => 'soc-health',
            'computation' => '(Underweight children under five / total children under five weighed) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-POP' => [
            'sub' => 'soc-population',
            'computation' => 'De facto population of the geographic unit from the latest PSA census.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-POP-DENS' => [
            'sub' => 'soc-population',
            'computation' => 'Total population / land area in square kilometres.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-POP-GR' => [
            'sub' => 'soc-population',
            'computation' => '(((Population at end of period / population at start of period)^(1/number of years)) - 1) × 100.',
            'min' => -100,
            'max' => 100,
        ],
        'BAS-POV' => [
            'sub' => 'soc-welfare',
            'computation' => '(Families with income below the official poverty threshold / total families) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-REV' => [
            'sub' => 'ins-fiscal',
            'computation' => '(Locally sourced revenue / total provincial revenue) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-ROADS' => [
            'sub' => 'inf-transport',
            'computation' => '(Paved road length / total provincial road length) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-SEC' => [
            'sub' => 'soc-education',
            'computation' => '(Enrolment aged 12–15 in public secondary / total children aged 12–15) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-TOUR' => [
            'sub' => 'pet-tourism',
            'sector' => 'PET',
            'computation' => 'Count of tourist arrivals in the province during the reference period.',
            'min' => 0,
            'max' => null,
        ],
        'BAS-UNEMP' => [
            'sub' => 'eco-trade',
            'computation' => '(Unemployed persons / total labor force) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-WASTE' => [
            'sub' => 'env-waste',
            'computation' => '(Solid waste diverted from disposal / total solid waste generated) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'BAS-WATER' => [
            'sub' => 'inf-water',
            'computation' => '(Households with access to potable water / total households) × 100.',
            'min' => 0,
            'max' => 100,
        ],
        'NOSY' => [
            'code' => 'BAS-NOSY',
            'unit' => 'persons',
            'definition' => 'Number of children and youth aged 6–24 who are out of school in the province during the reference period.',
            'sub' => 'soc-education',
            'computation' => 'Count of out-of-school children and youth aged 6–24 in the geographic unit during the reference period.',
            'min' => 0,
            'max' => null,
        ],
    ];

    public function run(array $params)
    {
        $db = db_connect();
        $subSectors = [];
        foreach ($db->table('sub_sectors')->select('id, code')->get()->getResultArray() as $sub) {
            $subSectors[strtoupper((string) $sub['code'])] = (int) $sub['id'];
        }
        $sectors = [];
        foreach ($db->table('sectors')->select('id, code')->get()->getResultArray() as $sector) {
            $sectors[strtoupper((string) $sector['code'])] = (int) $sector['id'];
        }

        $updated = 0;
        $missing = [];
        foreach (self::INDICATORS as $code => $data) {
            $indicator = $db->table('indicators')->where('code', $code)->get()->getRowArray();
            if (! $indicator) {
                $missing[] = 'indicator ' . $code;
                continue;
            }

            $update = [
                'sub_sector_id' => $subSectors[strtoupper($data['sub'])] ?? null,
                'computation_method' => $data['computation'],
                'minimum_value' => $data['min'],
                'maximum_value' => $data['max'],
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            if (isset($data['code'])) {
                $update['code'] = $data['code'];
            }
            if (isset($data['unit'])) {
                $update['unit'] = $data['unit'];
            }
            if (isset($data['definition'])) {
                $update['definition'] = $data['definition'];
            }
            if (isset($data['sector'])) {
                $update['sector_id'] = $sectors[strtoupper($data['sector'])] ?? $indicator['sector_id'];
            }
            if ($update['sub_sector_id'] === null) {
                $missing[] = 'sub-sector ' . $data['sub'];
            }

            $db->table('indicators')->where('id', (int) $indicator['id'])->update($update);
            $updated++;
        }

        $period = $db->table('reporting_periods')
            ->where('label', '2026 Annual')
            ->where('is_open', 1)
            ->get()->getRowArray();
        if ($period) {
            $db->table('reporting_periods')->where('id', (int) $period['id'])->update([
                'due_on' => '2027-01-31',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            CLI::write('2026 Annual due date set to 31 January 2027.', 'green');
        } else {
            $missing[] = 'open 2026 Annual period';
        }

        $db->table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'complete_catalog',
            'entity_type' => 'catalog',
            'entity_id' => null,
            'details_json' => json_encode(['indicators' => $updated, 'missing' => $missing]),
            'ip_address' => 'cli',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        CLI::write("Indicators updated: {$updated}.", 'green');
        if ($missing !== []) {
            CLI::write('Missing: ' . implode(', ', array_unique($missing)), 'yellow');
        }
        CLI::write('Computation methods and ranges are provisional until PPDO validates them against the approved PDPFP/PDIP.', 'yellow');
        return EXIT_SUCCESS;
    }
}
