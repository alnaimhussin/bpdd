<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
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
     * Text is written explicitly as a string, never passed through the
     * formula parser, so a value like "=cmd|..." stays text in the workbook.
     *
     * @param list<list<mixed>> $rows
     * @param list<int>         $numericColumns 0-based indexes written as numbers
     */
    public static function xlsxFromRows(array $rows, array $numericColumns = []): string
    {
        $book  = new Workbook();
        $sheet = $book->getActiveSheet();

        if ($rows !== []) {
            foreach ($rows as $rowIndex => $row) {
                foreach (array_values($row) as $columnIndex => $value) {
                    $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1) . ($rowIndex + 1);
                    $text       = $value === null ? '' : (string) $value;
                    $clean      = str_replace([',', ' '], '', $text);

                    if ($rowIndex > 0
                        && in_array($columnIndex, $numericColumns, true)
                        && $clean !== ''
                        && is_numeric($clean)
                    ) {
                        $sheet->setCellValue($coordinate, (float) $clean);
                    } else {
                        $sheet->setCellValueExplicit($coordinate, $text, DataType::TYPE_STRING);
                    }
                }
            }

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
