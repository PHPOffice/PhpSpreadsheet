<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet\AutoFilter;

use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column;
use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column\Rule;
use PHPUnit\Framework\Attributes\DataProvider;

class AutoFilterFormattedValueTest extends SetupTeardown
{
    protected int $maxRow = 5;

    /**
     * @param mixed[] $cellValues
     * @param array<int|string> $filterValues
     * @param int[] $expectedVisible
     */
    #[DataProvider('providerFormattedValues')]
    public function testFormattedValues(string $formatCode, array $cellValues, array $filterValues, array $expectedVisible): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray(array_chunk(['Header', ...$cellValues], 1), null, 'A1', true);
        $sheet->getStyle('A2:A5')->getNumberFormat()->setFormatCode($formatCode);
        $autoFilter = $sheet->getAutoFilter();
        $autoFilter->setRange('A1:A5');
        $column = $autoFilter->getColumn('A');
        $column->setFilterType(Column::AUTOFILTER_FILTERTYPE_FILTER);
        foreach ($filterValues as $filterValue) {
            $column->createRule()->setRule(Rule::AUTOFILTER_COLUMN_RULE_EQUAL, $filterValue);
        }

        self::assertSame($expectedVisible, $this->getVisible());
    }

    public static function providerFormattedValues(): array
    {
        $percents = [0.5, 0.6, 0.75, null];

        return [
            'percent' => ['0%', $percents, ['50%'], [2]],
            'two percents' => ['0%', $percents, ['50%', '75%'], [2, 4]],
            'percent and blanks' => ['0%', $percents, ['50%', ''], [2, 5]],
            'blanks only' => ['0%', $percents, [''], [5]],
            'percent not in the column' => ['0%', $percents, ['55%'], []],
            'rounded to the same text' => ['0%', [0.5, 0.501, 0.51, 0.496], ['50%'], [2, 3, 5]],
            'currency' => ['$#,##0.00', [5, 5.5, 1000, 'free'], ['$5.00', '$1,000.00'], [2, 4]],
            'thousands separator' => ['#,##0', [1000, 100, 10000, 1], ['1,000'], [2]],
            'date' => ['yyyy-mm-dd', [46023, 46024, 46024.5, 'n/a'], ['2026-01-02'], [3, 4]],
            'formula' => ['0%', ['=1/2', '=3/5', '=1/4+1/4', 1], ['50%'], [2, 4]],
            'formula using other cells' => ['0%', [0.5, 0.6, '=SUM(A2:A2)', '=A3-A2'], ['50%'], [2, 4]],
            'text next to formatted numbers' => ['0%', ['50%', 0.5, 'half', 0.6], ['half', '50%'], [2, 3, 4]],
            'stored value as string' => ['0%', $percents, ['0.5'], [2]],
            'number is not compared with the text' => ['0', [5, 5.4, 6, 5], [5], [2, 5]],
            'text must match exactly' => ['0.00', [5, 5.001, 6, 5], ['5'], [2, 5]],
            'unformatted numbers' => ['General', [1, 2, 3, 2], ['2'], [3, 5]],
        ];
    }
}
