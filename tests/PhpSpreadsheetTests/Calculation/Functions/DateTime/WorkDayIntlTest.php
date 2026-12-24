<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\DateTime;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel\WorkDay;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Calculation\Functions\FormulaArguments;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WorkDayIntlTest extends TestCase
{
    public function testWORKDAYINTLEmptyWeekendCell(): void
    {
        // As in Excel, an omitted weekend means 1, but a reference to an empty cell counts as 0
        self::assertSame(39094.0, WorkDay::dateIntl('1-Jan-2007', 9, null));

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->getCell('A1')->setValue(39083);
        $worksheet->getCell('B1')->setValue(9);
        $worksheet->getCell('D1')
            ->setValue('=WORKDAY.INTL(A1,B1)');
        self::assertSame(39094.0, $worksheet->getCell('D1')->getCalculatedValue());
        $worksheet->getCell('E1')
            ->setValue('=WORKDAY.INTL(A1,B1,)');
        self::assertSame(39094.0, $worksheet->getCell('E1')->getCalculatedValue(), 'null literal treated as 1');
        $worksheet->getCell('F1')
            ->setValue('=WORKDAY.INTL(A1,B1,C1)');
        self::assertSame(ExcelError::NAN(), $worksheet->getCell('F1')->getCalculatedValue(), 'null cell treated as 0');
        $worksheet->getCell('G1')
            ->setValue('=WORKDAY.INTL(A1,B1,{11,13})');
        self::assertSame(39093.0, $worksheet->getCell('G1')->getCalculatedValue(), 'literal matrix handled correctly');

        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerWORKDAYINTL')]
    public function testDirectCallToWORKDAYINTL(mixed $expectedResult, mixed ...$args): void
    {
        $result = WorkDay::dateIntl(...$args);
        self::assertSame($expectedResult, $result);
    }

    #[DataProvider('providerWORKDAYINTL')]
    public function testWORKDAYINTLAsFormula(mixed $expectedResult, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $calculation = Calculation::getInstance();
        $formula = "=WORKDAY.INTL({$arguments})";

        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    #[DataProvider('providerWORKDAYINTL')]
    public function testWORKDAYINTLInWorksheet(mixed $expectedResult, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $argumentCells = $arguments->populateWorksheet($worksheet);
        if (isset($args[2]) && is_string($args[2])) {
            // As in Excel, a weekend string such as 1000001 has to be entered as text, or the cell holds a number
            $worksheet->getCell('C2')->setValueExplicit($args[2], DataType::TYPE_STRING);
        }
        $formula = "=WORKDAY.INTL({$argumentCells})";

        $result = $worksheet->setCellValue('A1', $formula)
            ->getCell('A1')
            ->getCalculatedValue();
        self::assertSame($expectedResult, $result);

        $spreadsheet->disconnectWorksheets();
    }

    public static function providerWORKDAYINTL(): array
    {
        return require 'tests/data/Calculation/DateTime/WORKDAYINTL.php';
    }

    #[DataProvider('providerUnhappyWORKDAYINTL')]
    public function testWORKDAYINTLUnhappyPath(string $expectedException, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $argumentCells = $arguments->populateWorksheet($worksheet);
        $formula = "=WORKDAY.INTL({$argumentCells})";

        $this->expectException(\PhpOffice\PhpSpreadsheet\Calculation\Exception::class);
        $this->expectExceptionMessage($expectedException);
        $worksheet->setCellValue('A1', $formula)
            ->getCell('A1')
            ->getCalculatedValue();

        $spreadsheet->disconnectWorksheets();
    }

    public static function providerUnhappyWORKDAYINTL(): array
    {
        return [
            ['Formula Error: Wrong number of arguments for WORKDAY.INTL() function'],
            ['Formula Error: Wrong number of arguments for WORKDAY.INTL() function', '2001-01-01'],
            ['Formula Error: Wrong number of arguments for WORKDAY.INTL() function', '2001-01-01', 3, 1, ['2001-01-02'], 1],
        ];
    }

    /** @param mixed[] $expectedResult */
    #[DataProvider('providerWORKDAYINTLArray')]
    public function testWORKDAYINTLArray(array $expectedResult, string $formulaArguments): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=WORKDAY.INTL({$formulaArguments})";
        $result = $calculation->calculateFormula($formula);
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
    }

    public static function providerWORKDAYINTLArray(): array
    {
        return [
            'row vector of start dates' => [[[44595, 44596, 44599]], '{"2022-02-01", "2022-02-02", "2022-02-03"}, 2'],
            'column vector of start dates' => [[[44595], [44596], [44599]], '{"2022-02-01"; "2022-02-02"; "2022-02-03"}, 2'],
            'matrix of start dates' => [[[44595, 44596], [44599, 44600]], '{"2022-02-01", "2022-02-02"; "2022-02-03", "2022-02-04"}, 2'],
            'row vector of days' => [[[44595, 44596]], '"2022-02-01", {2, 3}'],
            'row vector with weekend and holidays' => [[[44599, 44600]], '"2022-02-01", {2, 3}, 1, {"2022-02-02", "2022-02-03"}'],
            'row vector with Sunday only weekend' => [[[44597, 44599]], '"2022-02-01", {2, 3}, 11, {"2022-02-02", "2022-02-03"}'],
        ];
    }
}
