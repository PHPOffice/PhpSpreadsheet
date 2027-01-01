<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\MatrixFunctions;
use PHPUnit\Framework\Attributes\DataProvider;

class MdeTermTest extends AllSetupTeardown
{
    /** @param array<mixed>|float|int|string $matrix */
    #[DataProvider('providerMDETERM')]
    public function testMDETERM2(float|int|string $expectedResult, array|int|float|string $matrix): void
    {
        $this->mightHaveException($expectedResult);
        $sheet = $this->getSheet();
        if (is_array($matrix)) {
            $sheet->fromArray($matrix, null, 'A1', true);
            $maxCol = $sheet->getHighestColumn();
            $maxRow = $sheet->getHighestRow();
            $sheet->getCell('Z1')->setValue("=MDETERM(A1:$maxCol$maxRow)");
        } else {
            $sheet->getCell('Z1')->setValue("=MDETERM($matrix)");
        }
        $result = $sheet->getCell('Z1')->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerMDETERM(): array
    {
        return require 'tests/data/Calculation/MathTrig/MDETERM.php';
    }

    /** @param array<array<float|int>> $matrix */
    #[DataProvider('providerLargeMatrix')]
    public function testLargeMatrix(float|int $expectedResult, array $matrix): void
    {
        self::assertEqualsWithDelta($expectedResult, MatrixFunctions::determinant($matrix), abs($expectedResult) * 1E-12);
    }

    /** @return array<string, array{float|int, array<array<float|int>>}> */
    public static function providerLargeMatrix(): array
    {
        $diagonal = static function (float|int $value): array {
            $matrix = array_fill(0, 6, array_fill(0, 6, 0));
            for ($i = 0; $i < 6; ++$i) {
                $matrix[$i][$i] = $value;
            }

            return $matrix;
        };
        $singularFloats = $diagonal(0.5);
        $singularFloats[3][3] = 0;
        $singularIntegers = $diagonal(2);
        $singularIntegers[3][3] = 0;

        return [
            'floats' => [0.015625, $diagonal(0.5)],
            'singular floats' => [0.0, $singularFloats],
            'singular integers' => [0, $singularIntegers],
            'integer overflow' => [1.0E+36, $diagonal(1000000)],
        ];
    }
}
