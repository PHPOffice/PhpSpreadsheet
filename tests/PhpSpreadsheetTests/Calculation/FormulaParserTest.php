<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalcException;
use PhpOffice\PhpSpreadsheet\Calculation\FormulaParser;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormulaParserTest extends TestCase
{
    public function testNullFormula(): void
    {
        $this->expectException(CalcException::class);
        $this->expectExceptionMessage('Invalid parameter passed: formula');
        new FormulaParser(null);
    }

    public function testInvalidTokenId(): void
    {
        $this->expectException(CalcException::class);
        $this->expectExceptionMessage('Token with id 1 does not exist.');
        $result = new FormulaParser('=2');
        $result->getToken(1);
    }

    public function testNoFormula(): void
    {
        $result = new FormulaParser('');
        self::assertSame(0, $result->getTokenCount());
    }

    /** @param mixed[][] $expectedResult */
    #[DataProvider('providerFormulaParser')]
    public function testFormulaParser(string $formula, array $expectedResult): void
    {
        $formula = "=$formula";
        $result = new FormulaParser($formula);
        self::assertSame($formula, $result->getFormula());
        self::assertSame(count($expectedResult), $result->getTokenCount());
        $tokens = $result->getTokens();
        $token0 = $result->getToken(0);
        self::assertSame($tokens[0], $token0);
        $idx = -1;
        foreach ($expectedResult as $resultArray) {
            ++$idx;
            self::assertSame($resultArray[0], $tokens[$idx]->getValue());
            self::assertSame($resultArray[1], $tokens[$idx]->getTokenType());
            self::assertSame($resultArray[2], $tokens[$idx]->getTokenSubType());
        }
    }

    public static function providerFormulaParser(): array
    {
        return [
            ['5%*(2+(-3))+A3',
                [
                    ['5', 'Operand', 'Number'],
                    ['%', 'OperatorPostfix', 'Nothing'],
                    ['*', 'OperatorInfix', 'Math'],
                    ['', 'Subexpression', 'Start'],
                    ['2', 'Operand', 'Number'],
                    ['+', 'OperatorInfix', 'Math'],
                    ['', 'Subexpression', 'Start'],
                    ['-', 'OperatorPrefix', 'Nothing'],
                    ['3', 'Operand', 'Number'],
                    ['', 'Subexpression', 'Stop'],
                    ['', 'Subexpression', 'Stop'],
                    ['+', 'OperatorInfix', 'Math'],
                    ['A3', 'Operand', 'Range'],
                ],
            ],
            ['"hello"  & "goodbye"',
                [
                    ['hello', 'Operand', 'Text'],
                    ['&', 'OperatorInfix', 'Concatenation'],
                    ['goodbye', 'Operand', 'Text'],
                ],
            ],
            ['+1.23E5',
                [
                    ['1.23E5', 'Operand', 'Number'],
                ],
            ],
            ['-5-3',
                [
                    ['-', 'OperatorPrefix', 'Nothing'],
                    ['5', 'Operand', 'Number'],
                    ['-', 'OperatorInfix', 'Math'],
                    ['3', 'Operand', 'Number'],
                ],
            ],
            ['TRUE',
                [
                    ['TRUE', 'Operand', 'Logical'],
                ],
            ],
            ['A1="x"',
                [
                    ['A1', 'Operand', 'Range'],
                    ['=', 'OperatorInfix', 'Logical'],
                    ['x', 'Operand', 'Text'],
                ],
            ],
            ['@ABS(1)',
                [
                    ['ABS', 'Function', 'Start'],
                    ['1', 'Operand', 'Number'],
                    ['', 'Function', 'Stop'],
                ],
            ],
            ['(A1 )',
                [
                    ['', 'Subexpression', 'Start'],
                    ['A1', 'Operand', 'Range'],
                    ['', 'Subexpression', 'Stop'],
                ],
            ],
            ['(A1,B1)',
                [
                    ['', 'Subexpression', 'Start'],
                    ['A1', 'Operand', 'Range'],
                    [',', 'Argument', 'Nothing'],
                    ['B1', 'Operand', 'Range'],
                    ['', 'Subexpression', 'Stop'],
                ],
            ],
            ['ab"x"',
                [
                    ['ab', 'Unknown', 'Nothing'],
                    ['x', 'Operand', 'Text'],
                ],
            ],
            ["ab'x'!A1",
                [
                    ['ab', 'Unknown', 'Nothing'],
                    ['x!A1', 'Operand', 'Range'],
                ],
            ],
            ['ab#REF!',
                [
                    ['ab', 'Unknown', 'Nothing'],
                    ['#REF!', 'Operand', 'Error'],
                ],
            ],
            ['ab{1}',
                [
                    ['ab', 'Unknown', 'Nothing'],
                    ['ARRAY', 'Function', 'Start'],
                    ['ARRAYROW', 'Function', 'Start'],
                    ['1', 'Operand', 'Number'],
                    ['', 'Function', 'Stop'],
                    ['', 'Function', 'Stop'],
                ],
            ],
            ['#DIV/0!',
                [
                    ['#DIV/0!', 'Operand', 'Error'],
                ],
            ],
            ['"HE""LLO"',
                [
                    ['HE"LLO', 'Operand', 'Text'],
                ],
            ],
            ['MINVERSE({3,1;4,2})',
                [
                    ['MINVERSE', 'Function', 'Start'],
                    ['ARRAY', 'Function', 'Start'],
                    ['ARRAYROW', 'Function', 'Start'],
                    ['3', 'Operand', 'Number'],
                    [',', 'OperatorInfix', 'Union'],
                    ['1', 'Operand', 'Number'],
                    ['', 'Function', 'Stop'],
                    [',', 'Argument', 'Nothing'],
                    ['ARRAYROW', 'Function', 'Start'],
                    ['4', 'Operand', 'Number'],
                    [',', 'OperatorInfix', 'Union'],
                    ['2', 'Operand', 'Number'],
                    ['', 'Function', 'Stop'],
                    ['', 'Function', 'Stop'],
                    ['', 'Function', 'Stop'],
                ],
            ],
            ['[1,1]*5',
                [
                    ['[1,1]', 'Operand', 'Range'],
                    ['*', 'OperatorInfix', 'Math'],
                    ['5', 'Operand', 'Number'],
                ],
            ],
            ['IF(A1>=0,2,3)',
                [
                    ['IF', 'Function', 'Start'],
                    ['A1', 'Operand', 'Range'],
                    ['>=', 'OperatorInfix', 'Logical'],
                    ['0', 'Operand', 'Number'],
                    [',', 'OperatorInfix', 'Union'],
                    ['2', 'Operand', 'Number'],
                    [',', 'OperatorInfix', 'Union'],
                    ['3', 'Operand', 'Number'],
                    ['', 'Function', 'Stop'],
                ],
            ],
            ["'Worksheet'!A1:A3",
                [
                    ['Worksheet!A1:A3', 'Operand', 'Range'],
                ],
            ],
            ["'Worksh''eet'!A1:A3",
                [
                    ['Worksh\'eet!A1:A3', 'Operand', 'Range'],
                ],
            ],
            ['1.5E+3',
                [
                    ['1.5E+3', 'Operand', 'Number'],
                ],
            ],
            ['1.5E-3',
                [
                    ['1.5E-3', 'Operand', 'Number'],
                ],
            ],
            ['1E+3',
                [
                    ['1E+3', 'Operand', 'Number'],
                ],
            ],
            ['10E+3',
                [
                    ['10E+3', 'Operand', 'Number'],
                ],
            ],
            ['0.5E-3',
                [
                    ['0.5E-3', 'Operand', 'Number'],
                ],
            ],
            ['.5E+3',
                [
                    ['.5E+3', 'Operand', 'Number'],
                ],
            ],
            ['1.5e-3',
                [
                    ['1.5e-3', 'Operand', 'Number'],
                ],
            ],
            ['1.5E+3+2E-1-A1',
                [
                    ['1.5E+3', 'Operand', 'Number'],
                    ['+', 'OperatorInfix', 'Math'],
                    ['2E-1', 'Operand', 'Number'],
                    ['-', 'OperatorInfix', 'Math'],
                    ['A1', 'Operand', 'Range'],
                ],
            ],
            ['E1+3',
                [
                    ['E1', 'Operand', 'Range'],
                    ['+', 'OperatorInfix', 'Math'],
                    ['3', 'Operand', 'Number'],
                ],
            ],
            ['AE+3',
                [
                    ['AE', 'Operand', 'Range'],
                    ['+', 'OperatorInfix', 'Math'],
                    ['3', 'Operand', 'Number'],
                ],
            ],
            ['A1E-3',
                [
                    ['A1E', 'Operand', 'Range'],
                    ['-', 'OperatorInfix', 'Math'],
                    ['3', 'Operand', 'Number'],
                ],
            ],
            ['true',
                [
                    ['true', 'Operand', 'Logical'],
                ],
            ],
        ];
    }

    public function testLongFormulaAssigned(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->returnArrayAsValue();
        $sheet = $spreadsheet->getActiveSheet();
        $numParens = 4000;
        $formula = '=' . str_repeat('(', $numParens) . '1' . str_repeat(')', $numParens);
        $sheet->getCell('A1')->setValue($formula);
        self::assertSame(DataType::TYPE_FORMULA, $sheet->getCell('A1')->getDataType());
        self::assertSame(1, $sheet->getCell('A1')->getCalculatedValue());

        $numParens = 4096;
        $formula = '=' . str_repeat('(', $numParens) . '1' . str_repeat(')', $numParens);
        $sheet->getCell('A2')->setValue($formula);
        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        self::assertSame($formula, $sheet->getCell('A2')->getCalculatedValue());

        $formula = '={' . implode(';', array_fill(0, 1000, '1')) . '}';
        $sheet->getCell('A3')->setValue($formula);
        self::assertSame(DataType::TYPE_FORMULA, $sheet->getCell('A3')->getDataType());
        self::assertSame(1, $sheet->getCell('A3')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testLongFormulaRead(): void
    {
        $reader = new XlsxReader();
        $infile = 'tests/data/Reader/XLSX/poc_8000.xlsx';
        $spreadsheet = $reader->load($infile);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(DataType::TYPE_FORMULA, $sheet->getCell('A1')->getDataType());
        self::assertSame(16002, strlen($sheet->getCell('A1')->getValue()));
        self::assertFalse(
            $sheet->getCell('A1')->getCalculatedValue(),
            'formula longer than Excel will accept so calculated value is FALSE'
        );
        $spreadsheet->disconnectWorksheets();
    }

    public function testLongWithAnchors(): void
    {
        $spreadsheet = new Spreadsheet();
        $calculation = $spreadsheet->getCalculationEngine();

        $parts = array_merge(
            array_fill(0, 16, str_repeat('x', 255)),
            array_fill(0, 16, str_repeat('x', 250)),
        );
        $formula = '=SUM(A1#)+LEN("' . implode('"&"', $parts) . '")';

        self::assertSame(8190, strlen($formula));
        self::assertIsArray($calculation->parseFormula($formula));
        $spreadsheet->disconnectWorksheets();
    }
}
