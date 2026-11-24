<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Reader\Xls as XlsReader;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet as Workbook;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * Reading and writing workbook files for the data-table module. CSV stays the
 * simple format; Excel is for offices that work in a spreadsheet.
 */
final class Spreadsheet
{
    public const EXTENSIONS = ['csv', 'xlsx', 'xls'];

    /**
     * Read the first worksheet as a list of rows (each row a list of values).
     *
     * @return list<list<string>>
     */
    public static function read(string $path, string $extension): array
    {
        $reader = match (strtolower($extension)) {
            'xlsx' => new XlsxReader(),
            'xls'  => new XlsReader(),
            'csv'  => new CsvReader(),
            default => throw new \RuntimeException('Unsupported spreadsheet type: ' . $extension),
        };

        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        $rows = [];
        foreach ($sheet->toArray(null, true, false, false) as $row) {
            $rows[] = array_map(static function ($value): string {
                if ($value === null) {
                    return '';
                }

                return is_string($value) ? trim($value) : (string) $value;
            }, $row);
        }

        return $rows;
    }

    /**
     * Build an .xlsx file from rows and return its bytes.
     *
     * @param list<list<mixed>> $rows
     */
    public static function xlsxFromRows(array $rows): string
    {
        $book  = new Workbook();
        $sheet = $book->getActiveSheet();

        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A1', true);

            $lastColumn = $sheet->getHighestColumn();
            $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
            $sheet->freezePane('A2');

            foreach ($sheet->getColumnIterator() as $column) {
                $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
            }
        }

        $writer = new XlsxWriter($book);
        $temp   = tempnam(sys_get_temp_dir(), 'bpdd_xlsx_');
        if ($temp === false) {
            throw new \RuntimeException('Could not create a temporary file for the workbook.');
        }
        $path = $temp . '.xlsx';
        @unlink($temp);

        $writer->save($path);
        $bytes = (string) file_get_contents($path);
        @unlink($path);
        $book->disconnectWorksheets();

        return $bytes;
    }
}
