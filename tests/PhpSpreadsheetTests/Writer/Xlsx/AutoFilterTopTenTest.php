<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column;
use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class AutoFilterTopTenTest extends AbstractFunctional
{
    #[DataProvider('providerTopTen')]
    public function testRoundTrip(string $operator, string $grouping): void
    {
        $spreadsheetOld = new Spreadsheet();
        $sheet = $spreadsheetOld->getActiveSheet();
        $sheet->fromArray([['Header'], [1], [2], [3], [4]]);
        $sheet->getAutoFilter()->setRange('A1:A5');
        $sheet->getAutoFilter()->getColumn('A')
            ->setFilterType(Column::AUTOFILTER_FILTERTYPE_TOPTENFILTER)
            ->createRule()
            ->setRule($operator, 25, $grouping)
            ->setRuleType(Rule::AUTOFILTER_RULETYPE_TOPTENFILTER);

        $spreadsheet = $this->writeAndReload($spreadsheetOld, 'Xlsx');
        $spreadsheetOld->disconnectWorksheets();

        $column = $spreadsheet->getActiveSheet()->getAutoFilter()->getColumn('A');
        self::assertSame(Column::AUTOFILTER_FILTERTYPE_TOPTENFILTER, $column->getFilterType());
        self::assertCount(1, $column->getRules());
        $rule = $column->getRule(0);
        self::assertSame(Rule::AUTOFILTER_RULETYPE_TOPTENFILTER, $rule->getRuleType());
        self::assertSame($operator, $rule->getOperator());
        self::assertSame($grouping, $rule->getGrouping());
        self::assertEquals(25, $rule->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, string}> */
    public static function providerTopTen(): array
    {
        return [
            'top by value' => [Rule::AUTOFILTER_COLUMN_RULE_TOPTEN_BY_VALUE, Rule::AUTOFILTER_COLUMN_RULE_TOPTEN_TOP],
            'bottom by percent' => [Rule::AUTOFILTER_COLUMN_RULE_TOPTEN_PERCENT, Rule::AUTOFILTER_COLUMN_RULE_TOPTEN_BOTTOM],
        ];
    }
}
