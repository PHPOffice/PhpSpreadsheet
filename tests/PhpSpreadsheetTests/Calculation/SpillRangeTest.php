<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SpillRangeTest extends TestCase
{
    private Spreadsheet $spreadsheet;

    private Worksheet $sheet;

    private Calculation $calculation;

    protected function setUp(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet()->setTitle('Sheet1');
        $this->sheet->setCellValue('A1', '={1;2}');
        $this->sheet->getCell('A1')->setFormulaAttributes(['t' => 'array', 'ref' => 'A1:A2']);
        $this->calculation = Calculation::getInstance($this->spreadsheet);
        $this->calculation->setInstanceArrayReturnType(Calculation::RETURN_ARRAY_AS_ARRAY);
    }

    protected function tearDown(): void
    {
        $this->spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{0: string, 1?: string}> */
    public static function spillReferences(): array
    {
        return [
            'local' => ['A1'],
            'absolute' => ['$A$1'],
            'bang' => ['!A1'],
            'absolute bang' => ['!$A$1'],
            'qualified' => ['Sheet1!A1'],
            'quoted space' => ["'Sheet 1'!A1", 'Sheet 1'],
            'double quote' => ["'She\"et'!A1", 'She"et'],
            'double quotes at both ends' => ["'\"North\"'!A1", '"North"'],
            'both quote types' => ["'She\"et''s'!A1", "She\"et's"],
            'Chinese' => ['工作表!A1', '工作表'],
            'precomposed accent' => ['Résumé!A1', 'Résumé'],
            'combining accent' => ["Cafe\u{0301}!A1", "Cafe\u{0301}"],
            'emoji' => ['📊!A1', '📊'],
            'dollar' => ['Sales$!A1', 'Sales$'],
            'euro' => ['Sales€!A1', 'Sales€'],
            'section sign' => ['Data§!A1', 'Data§'],
            'summation' => ['Data∑!A1', 'Data∑'],
            'semicolon' => ['Data;!A1', 'Data;'],
            'closing parenthesis' => ['Data)!A1', 'Data)'],
            'closing brace' => ['Data}!A1', 'Data}'],
            'hash' => ['Data#!A1', 'Data#'],
        ];
    }

    #[DataProvider('spillReferences')]
    public function testSpillReference(string $reference, string $title = 'Sheet1'): void
    {
        $this->sheet->setTitle($title);
        $this->sheet->setCellValue('B1', '=' . $reference . '#');
        $formula = '=SUM(' . $reference . '#)';
        $this->sheet->setCellValue('D1', $formula);
        self::assertSame([[1], [2]], $this->calculation->calculateCellValue($this->sheet->getCell('B1')));
        self::assertSame(3, $this->calculation->calculateCellValue($this->sheet->getCell('D1')));
        self::assertSame($this->calculation->parseFormula('=SUM(ANCHORARRAY(' . $reference . '))'), $this->calculation->parseFormula($formula));
    }

    /** @return array<string, array{string, float|int|string}> */
    public static function spillContexts(): array
    {
        return [
            'literal' => ['="A1#"', 'A1#'],
            'qualified literal' => ['="Sheet1!A1#"', 'Sheet1!A1#'],
            'escaped quote' => ['="A1#""A1#"', 'A1#"A1#'],
            'literal and spill' => ['=SUM(A1#)+LEN("A1#")', 6],
            'two spill arguments' => ['=SUM(A1#,A1#)', 6],
            'IF true branch' => ['=IF(TRUE,SUM(!A1#),1/0)', 3],
            'IF false branch' => ['=IF(FALSE,1/0,SUM(!A1#))', 3],
            'missing sheet with local spill' => ['=SUM(Missing!A1#)', '#REF!'],
            'missing quoted sheet' => ["=IFERROR(SUM('Missing Sheet'!A1#),7)", 7],
            'blank anchor' => ['=SUM(C1#)', '#REF!'],
            'pruned missing sheet' => ['=IF(FALSE,SUM(Missing!A1#),7)', 7],
            'nested condition' => ['=IF(SUM(!A1#)=3,IF(TRUE,SUM(!A1#),1/0),1/0)', 3],
            'matrix row separators' => ['=SUM({1;2})+SUM(!A1#)', 6],
            'multiple spills and function boundary' => ['=SUM(LOG10(100)*!A1#)+SUM(!A1#)', 9.0],
        ];
    }

    #[DataProvider('spillContexts')]
    public function testSpillInExpression(string $formula, string|float|int $expected): void
    {
        $this->sheet->setCellValue('D1', $formula);
        self::assertSame($expected, $this->calculation->calculateCellValue($this->sheet->getCell('D1')));
    }

    public function testDoubleQuotesInsideSingleQuotedSheetName(): void
    {
        $this->sheet->setTitle('North""West');
        $otherSheet = $this->spreadsheet->createSheet()->setTitle('North"West');
        $otherSheet->setCellValue('A1', '={4;5}');
        $otherSheet->getCell('A1')->setFormulaAttributes(['t' => 'array', 'ref' => 'A1:A2']);
        $otherSheet->setCellValue('D1', "=SUM('North\"\"West'!A1#)");
        self::assertSame(3, $this->calculation->calculateCellValue($otherSheet->getCell('D1')));
    }

    /** @return array<string, array{string, string, string}> */
    public static function sameSheetPrefixes(): array
    {
        return [
            'implicit start' => ['Sheet1', '', 'Sheet1!'],
            'quoted start' => ['Sheet1', "'Sheet1'!", 'Sheet1!'],
            'quoted end' => ['Sheet1', 'Sheet1!', "'Sheet1'!"],
            'case difference' => ['Sheet1', 'SHEET1!', 'sheet1!'],
            'Unicode case' => ['Résumé', "'RÉSUMÉ'!", 'résumé!'],
            'apostrophe' => ["O'Brien", '', "'O''Brien'!"],
        ];
    }

    #[DataProvider('sameSheetPrefixes')]
    public function testSameSheetRangeWithSpillEndpoint(string $title, string $start, string $end): void
    {
        $this->sheet->setTitle($title);
        $this->sheet->setCellValue('B1', '={2}');
        $this->sheet->getCell('B1')->setFormulaAttributes(['t' => 'array', 'ref' => 'B1:B1']);
        $this->sheet->setCellValue('C1', 10);
        $this->sheet->setCellValue('D1', '=SUM(' . $start . 'C1:' . $end . 'B1#)');
        self::assertSame(12, $this->calculation->calculateCellValue($this->sheet->getCell('D1')));
    }

    public function testConsecutiveApostrophesResolveToTheCorrectSheet(): void
    {
        $this->sheet->setTitle("O''Brien");
        $other = $this->spreadsheet->createSheet()->setTitle("O'Brien");
        $other->setCellValue('A1', '={4;5}');
        $other->getCell('A1')->setFormulaAttributes(['t' => 'array', 'ref' => 'A1:A2']);

        $results = $this->spreadsheet->createSheet();
        $results->setCellValue('A1', "=SUM('O''''Brien'!A1#)");
        $results->setCellValue('A2', "=SUM(ANCHORARRAY('O''''Brien'!A1))");
        $results->setCellValue('A3', "=SUM('O''''Brien'!A1:A2)");
        $results->setCellValue('A4', "=SUM('O''Brien'!A1#)");
        self::assertSame(3, $results->getCell('A1')->getCalculatedValue());
        self::assertSame(3, $results->getCell('A2')->getCalculatedValue());
        self::assertSame(3, $results->getCell('A3')->getCalculatedValue());
        self::assertSame(9, $results->getCell('A4')->getCalculatedValue());
    }

    public function testRangePrefixIsNotDecodedTwice(): void
    {
        $tokens = $this->calculation->parseFormula("=SUM('O''''Brien'!A1:'o''''brien'!B1#)");
        self::assertIsArray($tokens);
        self::assertSame(["'O''Brien'!A1", "'O''Brien'!B1"], array_slice(array_column($tokens, 'value'), 0, 2));
    }

    public function testSpillRangeWithoutCellContext(): void
    {
        $expected = $this->calculation->parseFormula('=SUM(A1:ANCHORARRAY(Sheet1!B1))');
        self::assertIsArray($expected);
        self::assertSame($expected, $this->calculation->parseFormula('=SUM(A1:Sheet1!B1#)'));
    }

    public function testDifferentSheetRangeStillRejected(): void
    {
        $this->spreadsheet->createSheet()->setTitle('Other');
        $this->sheet->setCellValue('D1', '=SUM(Sheet1!A1:Other!B1#)');
        $this->expectException(SpreadsheetException::class);
        $this->expectExceptionMessage('3D Range references are not yet supported');
        $this->calculation->calculateCellValue($this->sheet->getCell('D1'));
    }

    public function testRowAndColumnRangesPreserveWorksheetQuotes(): void
    {
        $doubleQuoted = $this->spreadsheet->createSheet()->setTitle('North""West');
        $doubleQuoted->setCellValue('A1', 10);
        $doubleQuoted->setCellValue('A2', 20);

        $doubleApostrophe = $this->spreadsheet->createSheet()->setTitle("O''Brien");
        $doubleApostrophe->setCellValue('A1', 3);
        $doubleApostrophe->setCellValue('A2', 4);

        $results = $this->spreadsheet->createSheet()->setTitle('Results');
        $results->setCellValue('B1', "=SUM('North\"\"West'!A:A)");
        $results->setCellValue('B2', "=SUM('North\"\"West'!1:1)");
        $results->setCellValue('B3', "=SUM('O''''Brien'!A:A)");
        $results->setCellValue('B4', "=SUM('O''''Brien'!1:1)");

        self::assertSame(30, $results->getCell('B1')->getCalculatedValue());
        self::assertSame(10, $results->getCell('B2')->getCalculatedValue());
        self::assertSame(7, $results->getCell('B3')->getCalculatedValue());
        self::assertSame(3, $results->getCell('B4')->getCalculatedValue());

        $singleApostrophe = $this->spreadsheet->createSheet()->setTitle("O'Brien");
        $singleApostrophe->setCellValue('A1', 100);
        $singleApostrophe->setCellValue('A2', 200);

        $results->setCellValue('B5', "=SUM('O''Brien'!A:A)");
        $results->setCellValue('B6', "=SUM('O''Brien'!1:1)");

        self::assertSame(300, $results->getCell('B5')->getCalculatedValue());
        self::assertSame(100, $results->getCell('B6')->getCalculatedValue());
    }

    public function testDefinedNamesDecodeEscapedApostrophesInWorksheetPrefix(): void
    {
        $singleApostrophe = $this->spreadsheet->createSheet()->setTitle("O'Brien");
        $singleApostrophe->setCellValue('A1', 10);
        $doubleApostrophe = $this->spreadsheet->createSheet()->setTitle("O''Brien");
        $doubleApostrophe->setCellValue('A1', 100);
        $quoted = $this->spreadsheet->createSheet()->setTitle('"North"');
        $quoted->setCellValue('A1', 5);

        $this->spreadsheet->addNamedRange(new NamedRange('MyVal', $singleApostrophe, '$A$1', true));
        $this->spreadsheet->addNamedRange(new NamedRange('MyVal', $doubleApostrophe, '$A$1', true));
        $this->spreadsheet->addNamedRange(new NamedRange('MyVal', $quoted, '$A$1', true));

        $results = $this->spreadsheet->createSheet()->setTitle('Results');
        $results->setCellValue('A1', "='O''Brien'!MyVal");
        $results->setCellValue('A2', "='O''''Brien'!MyVal");
        $results->setCellValue('A3', "='\"North\"'!MyVal");

        self::assertSame(10, $results->getCell('A1')->getCalculatedValue());
        self::assertSame(100, $results->getCell('A2')->getCalculatedValue());
        self::assertSame(5, $results->getCell('A3')->getCalculatedValue());
    }
}
