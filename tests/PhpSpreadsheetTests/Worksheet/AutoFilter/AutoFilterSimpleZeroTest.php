<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet\AutoFilter;

use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter\Column;
use PHPUnit\Framework\Attributes\DataProvider;

class AutoFilterSimpleZeroTest extends SetupTeardown
{
    protected int $maxRow = 5;

    /**
     * @param array<int|string> $filterValues
     * @param int[] $expectedVisible
     */
    #[DataProvider('providerZeroAndBlank')]
    public function testZeroIsNotBlank(array $filterValues, array $expectedVisible): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([['Stock'], [0], [1], [null], [2]], null, 'A1', true);
        $autoFilter = $sheet->getAutoFilter();
        $autoFilter->setRange('A1:A5');
        $column = $autoFilter->getColumn('A');
        $column->setFilterType(Column::AUTOFILTER_FILTERTYPE_FILTER);
        foreach ($filterValues as $filterValue) {
            $column->createRule()->setRule('equal', $filterValue);
        }

        self::assertSame($expectedVisible, $this->getVisible());
    }

    public static function providerZeroAndBlank(): array
    {
        return [
            'string zero' => [['0'], [2]],
            'integer zero' => [[0], [2]],
            'blank' => [[''], [4]],
            'zero and blank' => [['0', ''], [2, 4]],
        ];
    }
}
