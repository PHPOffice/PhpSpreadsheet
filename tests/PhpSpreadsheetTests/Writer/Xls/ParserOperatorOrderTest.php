<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use Error;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xls as XlsReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
use PhpOffice\PhpSpreadsheet\Writer\IWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xls\Parser;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class ParserOperatorOrderTest extends AbstractFunctional
{
    private ?Spreadsheet $spreadsheet = null;

    private ?Spreadsheet $reloadedSpreadsheet = null;

    protected function tearDown(): void
    {
        $this->spreadsheet?->disconnectWorksheets();
        $this->spreadsheet = null;
        $this->reloadedSpreadsheet?->disconnectWorksheets();
        $this->reloadedSpreadsheet = null;
    }

    #[DataProvider('operatorOrderProvider')]
    public function testOperatorOrder(string $expected, string $formula): void
    {
        $this->spreadsheet = new Spreadsheet();
        $parser = new Parser($this->spreadsheet);
        $parser->parse($formula);
        self::assertSame($expected, bin2hex($parser->toReversePolish()));
    }

    public static function operatorOrderProvider(): array
    {
        // The keys show the order in which the formula is stored: the values first, then the operator that uses them.
        // 1e means that an integer follows in 2 bytes, low byte first, so 1e0200 is 2.
        // 17 means that a text follows (length, encoding, characters), so 1701013500 is "5".
        // 03 is +, 04 is -, 05 is *, 06 is /, 07 is ^, 08 is &, 0b is =, 0c is >=,
        // 12 is the sign + (pos), 13 is the sign - (neg), 15 is a pair of parentheses.
        return [
            '2;3;4;^;*' => ['1e02001e03001e04000705', '2*3^4'],
            '2;3;4;^;/' => ['1e02001e03001e04000706', '2/3^4'],
            '2;3;^;4;5;^;+' => ['1e02001e0300071e04001e05000703', '2^3+4^5'],
            '2;3;^;4;*' => ['1e02001e0300071e040005', '2^3*4'],
            '2;3;^;4;^' => ['1e02001e0300071e040007', '2^3^4'],
            '2;neg;3;+' => ['1e0200131e030003', '-2+3'],
            '2;neg;3;-' => ['1e0200131e030004', '-2-3'],
            '2;neg;3;*' => ['1e0200131e030005', '-2*3'],
            '2;neg;3;^' => ['1e0200131e030007', '-2^3'],
            '2;neg;neg;3;+' => ['1e020013131e030003', '--2+3'],
            '2;pos;3;-' => ['1e0200121e030004', '+2-3'],
            '2;neg;3;&' => ['1e0200131e030008', '-2&3'],
            '2;3;neg;4;+;&' => ['1e02001e0300131e04000308', '2&-3+4'],
            '2;3;neg;4;+;=' => ['1e02001e0300131e0400030b', '2=-3+4'],
            '2;neg;3;+;()' => ['1e0200131e03000315', '(-2+3)'],
            '2;3;-;4;+' => ['1e02001e0300041e040003', '2-3+4'],
            '"5";neg' => ['170101350013', '-"5"'],
            '2;"5";neg;neg;>=' => ['1e0200170101350013130c', '2>=--"5"'],
        ];
    }

    #[DataProvider('refusedFormulaProvider')]
    public function testRefusedFormula(string $formula): void
    {
        $this->spreadsheet = new Spreadsheet();
        $parser = new Parser($this->spreadsheet);
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('after a text or an error code');
        $parser->parse($formula);
    }

    public static function refusedFormulaProvider(): array
    {
        return [
            ['SUM(-"5"*2)'],
            ['-#N/A*2'],
            ['A1&"5"^2'],
        ];
    }

    #[DataProvider('preCalculateProvider')]
    public function testCalculatedValueIsStored(bool $preCalculate): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 7);
        $sheet->setCellValue('D1', '=A1&"5"^2');
        $sheet->setCellValue('D2', '=-#N/A*2');

        $this->reloadedSpreadsheet = $this->writeAndReload(
            $this->spreadsheet,
            'Xls',
            writerCustomizer: static function (IWriter $writer) use ($preCalculate): void {
                $writer->setPreCalculateFormulas($preCalculate);
            }
        );
        $result = $this->reloadedSpreadsheet->getActiveSheet();
        self::assertSame('725', $result->getCell('D1')->getValue());
        self::assertSame('#N/A', $result->getCell('D2')->getValue());
        self::assertSame(DataType::TYPE_ERROR, $result->getCell('D2')->getDataType());
    }

    public static function preCalculateProvider(): array
    {
        return [
            'calculated before writing' => [true],
            'not calculated before writing' => [false],
        ];
    }

    #[DataProvider('notCalculatedProvider')]
    public function testFormulaIsStoredAsTextWhenCalculationFails(string $formula): void
    {
        Calculation::addFunction('XLSERROR', [
            'category' => 'custom',
            'functionCall' => [self::class, 'throwError'],
            'argumentCount' => '0',
        ]);
        $this->spreadsheet = new Spreadsheet();
        $this->spreadsheet->setExcelCalendar(Date::CALENDAR_MAC_1904);
        $this->spreadsheet->getActiveSheet()->setCellValue('A1', $formula);
        $calendar = Date::getExcelCalendar();
        $filename = File::temporaryFilename();

        try {
            $writer = new Xls($this->spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($filename);
            self::assertSame($calendar, Date::getExcelCalendar());
            $this->reloadedSpreadsheet = (new XlsReader())->load($filename);
        } finally {
            Date::setExcelCalendar($calendar);
            Calculation::removeFunction('XLSERROR');
            unlink($filename);
        }
        $cell = $this->reloadedSpreadsheet->getActiveSheet()->getCell('A1');
        self::assertSame($formula, $cell->getValue());
        self::assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }

    public static function throwError(): never
    {
        throw new Error('not an exception');
    }

    public static function notCalculatedProvider(): array
    {
        return [
            'external workbook' => ['=-"5"*[1]Sheet1!A1'],
            'PHP error in a function' => ['=-"5"*XLSERROR()'],
        ];
    }
}
