<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class SharedFormulaSheetReferenceTest extends TestCase
{
    private string $outfile = '';

    protected function tearDown(): void
    {
        if ($this->outfile !== '') {
            unlink($this->outfile);
            $this->outfile = '';
        }
    }

    public function testSheetQualifiedReferencesAreShifted(): void
    {
        $this->outfile = File::temporaryFilename();
        self::createFile($this->outfile, [
            'B' => 'Data!A1*1',
            'C' => "'My Data'!A1*1",
            'D' => 'SUM(Data!A1:A2)',
            'E' => 'Data!$A$1',
            'F' => 'Data!$A1+Data!A$1',
            'G' => 'A1+Data!A1',
        ]);

        $spreadsheet = (new Xlsx())->load($this->outfile);
        $sheet = $spreadsheet->getSheetByNameOrThrow('S');
        self::assertSame([
            [1, '=Data!A1*1', "='My Data'!A1*1", '=SUM(Data!A1:A2)', '=Data!$A$1', '=Data!$A1+Data!A$1', '=A1+Data!A1'],
            [2, '=Data!A2*1', "='My Data'!A2*1", '=SUM(Data!A2:A3)', '=Data!$A$1', '=Data!$A2+Data!A$1', '=A2+Data!A2'],
            [3, '=Data!A3*1', "='My Data'!A3*1", '=SUM(Data!A3:A4)', '=Data!$A$1', '=Data!$A3+Data!A$1', '=A3+Data!A3'],
        ], $sheet->toArray(null, false, false));
        self::assertSame([
            [1, 10, 100, 30, 10, 20, 11],
            [2, 20, 200, 50, 10, 30, 22],
            [3, 30, 300, 70, 10, 40, 33],
        ], $sheet->toArray(null, true, false));
        $spreadsheet->disconnectWorksheets();
    }

    public function testTextInQuotesIsNotShifted(): void
    {
        $this->outfile = File::temporaryFilename();
        self::createFile($this->outfile, [
            'B' => 'IF(Data!A1="A1","B2","Data!C3")',
            'C' => '"12:30"&A1',
        ]);

        $spreadsheet = (new Xlsx())->load($this->outfile);
        $sheet = $spreadsheet->getSheetByNameOrThrow('S');
        self::assertSame([
            [1, '=IF(Data!A1="A1","B2","Data!C3")', '="12:30"&A1'],
            [2, '=IF(Data!A2="A1","B2","Data!C3")', '="12:30"&A2'],
            [3, '=IF(Data!A3="A1","B2","Data!C3")', '="12:30"&A3'],
        ], $sheet->toArray(null, false, false));
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * Sheet S has 1, 2, 3 in column A and, for each entry of $formulas,
     * a formula shared by rows 1 to 3 of that column, the way Excel saves
     * a formula that was filled down. Sheets Data and My Data have
     * 10, 20, 30, 40 and 100, 200, 300, 400 in column A.
     *
     * @param array<string, string> $formulas formula in row 1 by column, without the leading =
     */
    private static function createFile(string $filename, array $formulas): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('S');
        $sheet->fromArray([[1], [2], [3]]);
        foreach ($formulas as $column => $formula) {
            $sheet->setCellValue("{$column}1", "=$formula");
        }
        $spreadsheet->createSheet()->setTitle('Data')->fromArray([[10], [20], [30], [40]]);
        $spreadsheet->createSheet()->setTitle('My Data')->fromArray([[100], [200], [300], [400]]);
        $writer = new XlsxWriter($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $writer->save($filename);
        $spreadsheet->disconnectWorksheets();

        // The Writer saves every formula on its own. Make each formula in
        // row 1 the master of a shared formula and add rows 2 and 3 as the
        // cells that share it.
        $zip = new ZipArchive();
        $zip->open($filename);
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sharedIndex = 0;
        $sharingCells = ['2' => '', '3' => ''];
        foreach (array_keys($formulas) as $column) {
            $xml = (string) preg_replace(
                "~(<c r=\"{$column}1\"[^>]*>)<f>~",
                "\${1}<f t=\"shared\" ref=\"{$column}1:{$column}3\" si=\"$sharedIndex\">",
                $xml
            );
            foreach (array_keys($sharingCells) as $row) {
                $sharingCells[$row] .= "<c r=\"$column$row\"><f t=\"shared\" si=\"$sharedIndex\"/></c>";
            }
            ++$sharedIndex;
        }
        $xml = (string) preg_replace_callback(
            '~(<row r="([23])"[^>]*>.*?)</row>~',
            static fn (array $match): string => $match[1] . $sharingCells[$match[2]] . '</row>',
            $xml
        );
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
    }
}
