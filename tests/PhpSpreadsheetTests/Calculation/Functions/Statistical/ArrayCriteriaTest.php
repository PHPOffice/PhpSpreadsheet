<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PHPUnit\Framework\Attributes\DataProvider;

class ArrayCriteriaTest extends AllSetupTeardown
{
    private const DATA = [
        ['North', 1, 10],
        ['South', 2, 20],
        ['North', 3, 30],
        ['East', 4, 40],
        ['West', 5, 50],
        ['East', 6, 60],
    ];

    #[DataProvider('providerArrayCriteria')]
    public function testArrayCriteria(float|int $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray(self::DATA);
        $sheet->getCell('E1')->setValue($formula);
        self::assertEqualsWithDelta($expectedResult, $sheet->getCell('E1')->getCalculatedValue(), 1.0e-8);
    }

    /** @return array<string, array{float|int, string}> */
    public static function providerArrayCriteria(): array
    {
        return [
            'COUNTIF' => [4, '=SUM(COUNTIF(A1:A6,{"North","East"}))'],
            'COUNTIF, criteria in a column' => [4, '=SUM(COUNTIF(A1:A6,{"North";"East"}))'],
            'COUNTIF, wildcards' => [3, '=SUM(COUNTIF(A1:A6,{"N*","*u*"}))'],
            'COUNTIF, number of different values' => [4, '=SUMPRODUCT(1/COUNTIF(A1:A6,A1:A6))'],
            'COUNTIF, one criterion' => [2, '=COUNTIF(A1:A6,{"East"})'],
            'COUNTIFS' => [3, '=SUM(COUNTIFS(A1:A6,{"North","East"},B1:B6,">1"))'],
            'COUNTIFS, pairs of criteria' => [2, '=SUM(COUNTIFS(A1:A6,{"North","East"},B1:B6,{">1",">4"}))'],
            'COUNTIFS, all combinations' => [4, '=SUM(COUNTIFS(A1:A6,{"North","East"},B1:B6,{"<4";">3"}))'],
            'SUMIF' => [140, '=SUM(SUMIF(A1:A6,{"North","East"},C1:C6))'],
            'SUMIF without a sum range' => [13, '=SUM(SUMIF(B1:B6,{2,5,6}))'],
            'SUMIFS' => [140, '=SUM(SUMIFS(C1:C6,A1:A6,{"North","East"}))'],
            'SUMIFS, two conditions' => [130, '=SUMPRODUCT(SUMIFS(C1:C6,A1:A6,{"North","East"},B1:B6,">1"))'],
            'AVERAGEIF' => [70, '=SUM(AVERAGEIF(A1:A6,{"North","East"},C1:C6))'],
            'AVERAGEIFS' => [80, '=SUM(AVERAGEIFS(C1:C6,A1:A6,{"North","East"},B1:B6,">1"))'],
            'MAXIFS' => [90, '=SUM(MAXIFS(C1:C6,A1:A6,{"North","East"}))'],
            'MINIFS' => [50, '=SUM(MINIFS(C1:C6,A1:A6,{"North","East"}))'],
        ];
    }

    public function testShapeOfResult(): void
    {
        $sheet = $this->getSheet();
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType(Calculation::RETURN_ARRAY_AS_ARRAY);
        $sheet->fromArray(self::DATA);
        $sheet->getCell('E1')->setValue('=COUNTIF(A1:A6,{"North","West"})');
        self::assertSame([[2, 1]], $sheet->getCell('E1')->getCalculatedValue());
        $sheet->getCell('E3')->setValue('=COUNTIF(A1:A6,{"North";"West"})');
        self::assertSame([[2], [1]], $sheet->getCell('E3')->getCalculatedValue());
    }

    public function testCriteriaOfDifferentSize(): void
    {
        $sheet = $this->getSheet();
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType(Calculation::RETURN_ARRAY_AS_ARRAY);
        $sheet->fromArray(self::DATA);
        $sheet->getCell('E1')->setValue('=COUNTIFS(A1:A6,{"North","South","West"},B1:B6,{">1",">1"})');
        self::assertSame([[1, 1, ExcelError::NA()]], $sheet->getCell('E1')->getCalculatedValue());
    }
}
