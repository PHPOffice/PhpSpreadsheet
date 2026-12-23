<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\DateTime;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel\NetworkDays;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Calculation\Functions\FormulaArguments;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NetworkDaysIntlTest extends TestCase
{
    public function testNETWORKDAYSINTLEmptyWeekendCell(): void
    {
        // As in Excel, an omitted weekend means 1, but a reference to an empty cell counts as 0
        self::assertSame(8, NetworkDays::countIntl('1-Jan-2007', '10-Jan-2007', null));

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->getCell('A1')->setValue(39083);
        $worksheet->getCell('B1')->setValue(39092);
        $worksheet->getCell('D1')
            ->setValue('=NETWORKDAYS.INTL(A1,B1)');
        self::assertSame(8, $worksheet->getCell('D1')->getCalculatedValue());
        $worksheet->getCell('E1')
            ->setValue('=NETWORKDAYS.INTL(A1,B1,)');
        self::assertSame(8, $worksheet->getCell('E1')->getCalculatedValue(), 'null literal treated as 1');
        $worksheet->getCell('F1')
            ->setValue('=NETWORKDAYS.INTL(A1,B1,C1)');
        self::assertSame(ExcelError::NAN(), $worksheet->getCell('F1')->getCalculatedValue(), 'null cell treated as 0');
        $worksheet->getCell('G1')
            ->setValue('=NETWORKDAYS.INTL(A1,B1,{11,13})');
        self::assertSame(9, $worksheet->getCell('G1')->getCalculatedValue(), 'matrix literal handled correctly');

        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerNETWORKDAYSINTL')]
    public function testDirectCallToNETWORKDAYSINTL(mixed $expectedResult, mixed ...$args): void
    {
        $result = NetworkDays::countIntl(...$args);
        self::assertSame($expectedResult, $result);
    }

    #[DataProvider('providerNETWORKDAYSINTL')]
    public function testNETWORKDAYSINTLAsFormula(mixed $expectedResult, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $calculation = Calculation::getInstance();
        $formula = "=NETWORKDAYS.INTL({$arguments})";

        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    #[DataProvider('providerNETWORKDAYSINTL')]
    public function testNETWORKDAYSINTLInWorksheet(mixed $expectedResult, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $argumentCells = $arguments->populateWorksheet($worksheet);
        if (isset($args[2]) && is_string($args[2])) {
            // As in Excel, a weekend string such as 1000001 has to be entered as text, or the cell holds a number
            $worksheet->getCell('C2')->setValueExplicit($args[2], DataType::TYPE_STRING);
        }
        $formula = "=NETWORKDAYS.INTL({$argumentCells})";

        $result = $worksheet->setCellValue('A1', $formula)
            ->getCell('A1')
            ->getCalculatedValue();
        self::assertSame($expectedResult, $result);

        $spreadsheet->disconnectWorksheets();
    }

    public static function providerNETWORKDAYSINTL(): array
    {
        return require 'tests/data/Calculation/DateTime/NETWORKDAYSINTL.php';
    }

    #[DataProvider('providerUnhappyNETWORKDAYSINTL')]
    public function testNETWORKDAYSINTLUnhappyPath(string $expectedException, mixed ...$args): void
    {
        $arguments = new FormulaArguments(...$args);

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $argumentCells = $arguments->populateWorksheet($worksheet);
        $formula = "=NETWORKDAYS.INTL({$argumentCells})";

        $this->expectException(\PhpOffice\PhpSpreadsheet\Calculation\Exception::class);
        $this->expectExceptionMessage($expectedException);
        $worksheet->setCellValue('A1', $formula)
            ->getCell('A1')
            ->getCalculatedValue();

        $spreadsheet->disconnectWorksheets();
    }

    public static function providerUnhappyNETWORKDAYSINTL(): array
    {
        return [
            ['Formula Error: Wrong number of arguments for NETWORKDAYS.INTL() function'],
            ['Formula Error: Wrong number of arguments for NETWORKDAYS.INTL() function', '2001-01-01'],
            ['Formula Error: Wrong number of arguments for NETWORKDAYS.INTL() function', '2001-01-01', '2001-02-01', 1, ['2001-01-02'], 1],
        ];
    }

    /** @param mixed[] $expectedResult */
    #[DataProvider('providerNETWORKDAYSINTLArray')]
    public function testNETWORKDAYSINTLArray(array $expectedResult, string $formulaArguments): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=NETWORKDAYS.INTL({$formulaArguments})";
        $result = $calculation->calculateFormula($formula);
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
    }

    public static function providerNETWORKDAYSINTLArray(): array
    {
        return [
            'row vector of start dates' => [[[234, 233, 232]], '{"2022-02-01", "2022-02-02", "2022-02-03"}, "2022-12-25"'],
            'column vector of start dates' => [[[234], [233], [232]], '{"2022-02-01"; "2022-02-02"; "2022-02-03"}, "2022-12-25"'],
            'matrix of start dates' => [[[234, 233], [232, 231]], '{"2022-02-01", "2022-02-02"; "2022-02-03", "2022-02-04"}, "2022-12-25"'],
            'row vector of end dates' => [[[234, -27]], '"2022-02-01", {"2022-12-25", "2021-12-25"}'],
            'row vector with weekend and holidays' => [[[232, -27]], '"2022-02-01", {"2022-12-25", "2021-12-25"}, 1, {"2022-02-02", "2022-02-03"}'],
            'row vector with Friday and Saturday weekend' => [[[232, -28]], '"2022-02-01", {"2022-12-25", "2021-12-25"}, 7, {"2022-02-02", "2022-02-03"}'],
        ];
    }
}
