<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * One-time ownership alignment for the Basilan catalog.
 *
 * Each indicator gets one responsible office; each PDPFP/PDIP table and map
 * gets the office that supplies or owns it. PPDO remains owner where no
 * specialist provincial office exists (e.g. education, population, land use).
 */
class AlignOwnership extends BaseCommand
{
    protected $group = 'BPDD';
    protected $name = 'bpdd:align-ownership';
    protected $description = 'Align indicator, table and map ownership with the approved office matrix.';

    private const INDICATORS = [
        'BAS-AGRI' => 'OPAG',
        'BAS-CONFLICT' => 'PPDO',
        'BAS-CRIME' => 'PPDO',
        'BAS-DRRM' => 'PDRRMO',
        'BAS-ELEC' => 'PPDO',
        'BAS-ELEM' => 'PPDO',
        'BAS-EMP' => 'PPDO',
        'BAS-FISH' => 'OPAG',
        'BAS-FOREST' => 'PPDO',
        'BAS-HEALTH' => 'PHO',
        'BAS-HH' => 'PPDO',
        'BAS-IRA' => 'PTO',
        'BAS-IRRIG' => 'PEO',
        'BAS-LAND' => 'PPDO',
        'BAS-LIT' => 'PPDO',
        'BAS-LIVESTOCK' => 'PVET',
        'BAS-MALNUT' => 'PHO',
        'BAS-POP' => 'PPDO',
        'BAS-POP-DENS' => 'PPDO',
        'BAS-POP-GR' => 'PPDO',
        'BAS-POV' => 'PPDO',
        'BAS-REV' => 'PTO',
        'BAS-ROADS' => 'PEO',
        'BAS-SEC' => 'PPDO',
        'BAS-TOUR' => 'PIO',
        'BAS-UNEMP' => 'PPDO',
        'BAS-WASTE' => 'PGSO',
        'BAS-WATER' => 'PPDO',
        'NOSY' => 'PSWDO',
    ];

    private const TABLES = [
        'PDPFP-DF-01' => 'PPDO',
        'SOC-DF-001' => 'PPDO',
        'SOC-DF-002' => 'PPDO',
        'SOC-DF-003' => 'PSWDO',
        'PDPFP-T-02' => 'PPDO',
        'PDPFP-T-03' => 'PPDO',
        'PDPFP-T-04' => 'PDRRMO',
        'PDPFP-T-05' => 'PDRRMO',
        'PDPFP-T-06' => 'PDRRMO',
        'PDPFP-T-07' => 'PDRRMO',
        'PDPFP-T-08' => 'PDRRMO',
        'PDPFP-T-09' => 'PDRRMO',
        'PDPFP-T-10' => 'PDRRMO',
        'PDPFP-T-11' => 'PDRRMO',
        'PDPFP-T-13' => 'PDRRMO',
        'PDPFP-T-15' => 'PDRRMO',
        'PDPFP-T-16' => 'PDRRMO',
        'PDPFP-T-18' => 'PDRRMO',
        'PDPFP-T-19' => 'PDRRMO',
        'PDPFP-T-20' => 'PDRRMO',
        'PDPFP-T-21' => 'PDRRMO',
        'PDPFP-T-22' => 'PDRRMO',
        'PDPFP-T-23' => 'PDRRMO',
        'PDPFP-T-24' => 'PDRRMO',
        'PDPFP-T-25' => 'PDRRMO',
        'PDPFP-T-26' => 'PDRRMO',
        'PDPFP-T-27' => 'PDRRMO',
        'PDPFP-T-28' => 'OPAG',
        'PDPFP-T-29' => 'OPAG',
        'PDPFP-T-31' => 'OPAG',
        'PDPFP-T-32' => 'OPAG',
        'PDPFP-T-33' => 'OPAG',
        'PDPFP-T-34' => 'PEO',
        'PDPFP-T-35' => 'PEO',
        'PDPFP-T-36' => 'PEO',
        'PDPFP-T-37' => 'PEO',
        'PDPFP-T-38' => 'PEO',
        'PDPFP-T-39' => 'PEO',
        'PDPFP-T-40' => 'PPDO',
        'PDPFP-T-41' => 'OPAG',
        'PDPFP-T-42' => 'PVET',
        'PDPFP-T-43' => 'PIO',
        'PDPFP-T-44' => 'PIO',
        'PDPFP-T-45' => 'PTO',
        'PDPFP-T-46' => 'PHO',
        'PDPFP-T-47' => 'PPDO',
        'PDPFP-T-48' => 'PPDO',
        'PDPFP-T-49' => 'PPDO',
        'PDPFP-T-50' => 'PPDO',
        'PDPFP-T-51' => 'PPDO',
        'PDPFP-T-52' => 'PPDO',
        'PDPFP-T-53' => 'PPDO',
        'PDPFP-T-54' => 'PPDO',
        'PDPFP-T-55' => 'PPDO',
        'PDPFP-T-59' => 'PPDO',
    ];

    public function run(array $params)
    {
        $db = db_connect();
        $offices = [];
        foreach ($db->table('offices')->select('id, acronym')->get()->getResultArray() as $office) {
            $offices[strtoupper((string) $office['acronym'])] = (int) $office['id'];
        }

        $missing = [];
        $indicatorCount = 0;
        $tableCount = 0;
        $mapCount = 0;

        foreach (self::INDICATORS as $code => $acronym) {
            $indicator = $db->table('indicators')->where('code', $code)->get()->getRowArray();
            if (! $indicator) {
                $missing[] = 'indicator ' . $code;
                continue;
            }
            $officeId = $offices[$acronym] ?? null;
            if ($officeId === null) {
                $missing[] = 'office ' . $acronym;
                continue;
            }
            $db->table('indicator_office_assignments')->where('indicator_id', (int) $indicator['id'])->delete();
            $db->table('indicator_office_assignments')->insert([
                'indicator_id' => (int) $indicator['id'],
                'office_id' => $officeId,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $indicatorCount++;
        }

        foreach (self::TABLES as $code => $acronym) {
            $form = $db->table('data_forms')->where('code', $code)->get()->getRowArray();
            if (! $form) {
                $missing[] = 'table ' . $code;
                continue;
            }
            $officeId = $offices[$acronym] ?? null;
            if ($officeId === null) {
                $missing[] = 'office ' . $acronym;
                continue;
            }
            $db->table('data_forms')->where('id', (int) $form['id'])->update([
                'owner_office_id' => $officeId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $tableCount++;
        }

        foreach ($db->table('maps')->select('id, code')->get()->getResultArray() as $map) {
            if (! preg_match('/PDPFP-MAP-(\d+)$/', (string) $map['code'], $matches)) {
                continue;
            }
            $number = (int) $matches[1];
            $acronym = $this->mapOffice($number);
            $officeId = $offices[$acronym] ?? null;
            if ($officeId === null) {
                $missing[] = 'office ' . $acronym;
                continue;
            }
            $db->table('maps')->where('id', (int) $map['id'])->update([
                'office_id' => $officeId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $mapCount++;
        }

        $db->table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'align_ownership',
            'entity_type' => 'catalog',
            'entity_id' => null,
            'details_json' => json_encode([
                'indicators' => $indicatorCount,
                'tables' => $tableCount,
                'maps' => $mapCount,
                'missing' => $missing,
            ]),
            'ip_address' => 'cli',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        CLI::write("Indicators: {$indicatorCount}; tables: {$tableCount}; maps: {$mapCount}.", 'green');
        if ($missing !== []) {
            CLI::write('Missing/unmapped: ' . implode(', ', array_unique($missing)), 'yellow');
        }
        CLI::write('Ownership alignment complete. Review the office matrix with PPDO.', 'yellow');
        return EXIT_SUCCESS;
    }

    private function mapOffice(int $number): string
    {
        return match (true) {
            $number <= 7 => 'PPDO',
            $number === 8 => 'PIO',
            $number <= 16 => 'PPDO',
            $number <= 32 => 'PDRRMO',
            $number <= 35 => 'OPAG',
            $number <= 38 => 'PDRRMO',
            $number <= 44 => 'PEO',
            $number <= 48 => 'OPAG',
            $number === 49 => 'PEO',
            $number === 50 => 'PHO',
            $number === 51, $number === 52 => 'PPDO',
            $number === 53, $number === 54, $number === 56, $number === 57 => 'PEO',
            $number === 55 => 'PGSO',
            $number === 58 => 'PSWDO',
            $number >= 59 && $number <= 63 => 'PPDO',
            default => 'PPDO',
        };
    }
}
