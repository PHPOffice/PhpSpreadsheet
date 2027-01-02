<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\TextData;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

class SubstituteTest extends AllSetupTeardown
{
    #[DataProvider('providerSUBSTITUTE')]
    public function testSUBSTITUTE(mixed $expectedResult, mixed $text = 'omitted', mixed $oldText = 'omitted', mixed $newText = 'omitted', mixed $instance = 'omitted'): void
    {
        $this->mightHaveException($expectedResult);
        $sheet = $this->getSheet();
        if ($text === 'omitted') {
            $sheet->getCell('B1')->setValue('=SUBSTITUTE()');
        } elseif ($oldText === 'omitted') {
            $this->setCell('A1', $text);
            $sheet->getCell('B1')->setValue('=SUBSTITUTE(A1)');
        } elseif ($newText === 'omitted') {
            $this->setCell('A1', $text);
            $this->setCell('A2', $oldText);
            $sheet->getCell('B1')->setValue('=SUBSTITUTE(A1, A2)');
        } elseif ($instance === 'omitted') {
            $this->setCell('A1', $text);
            $this->setCell('A2', $oldText);
            $this->setCell('A3', $newText);
            $sheet->getCell('B1')->setValue('=SUBSTITUTE(A1, A2, A3)');
        } else {
            $this->setCell('A1', $text);
            $this->setCell('A2', $oldText);
            $this->setCell('A3', $newText);
            $this->setCell('A4', $instance);
            $sheet->getCell('B1')->setValue('=SUBSTITUTE(A1, A2, A3, A4)');
        }
        $result = $sheet->getCell('B1')->getCalculatedValue();
        self::assertEquals($expectedResult, $result);
    }

    public static function providerSUBSTITUTE(): array
    {
        return require 'tests/data/Calculation/TextData/SUBSTITUTE.php';
    }

    #[DataProvider('providerInstanceByCompatibilityMode')]
    public function testInstanceByCompatibilityMode(string $excel, string $calc, string $text, string $oldText, string $newText, int $instance): void
    {
        $sheet = $this->getSheet();
        $this->setCell('A1', $text);
        $this->setCell('A2', $oldText);
        $this->setCell('A3', $newText);
        $this->setCell('A4', $instance);
        $expected = [
            Functions::COMPATIBILITY_EXCEL => $excel,
            Functions::COMPATIBILITY_OPENOFFICE => $calc,
            Functions::COMPATIBILITY_GNUMERIC => $calc,
        ];
        foreach ($expected as $mode => $expectedResult) {
            Functions::setCompatibilityMode($mode);
            $sheet->getCell('B1')->setValue('=SUBSTITUTE(A1, A2, A3, A4)');
            Calculation::getInstance($this->getSpreadsheet())->clearCalculationCache();
            self::assertSame($expectedResult, $sheet->getCell('B1')->getCalculatedValue(), $mode);
        }
    }

    /**
     * Excel counts matches that overlap. Calc and Gnumeric, which agree with each other, do not.
     *
     * @return array<string, array{string, string, string, string, string, int}>
     */
    public static function providerInstanceByCompatibilityMode(): array
    {
        return [
            'adjacent separators' => ['East:|:West', 'East::|West', 'East::::West', '::', '|', 2],
            'only an overlapping match left' => ['AX', 'AAA', 'AAA', 'AA', 'X', 2],
            'match after an overlap' => ['AB-BA', 'ABAB-', 'ABABABA', 'ABA', '-', 2],
            'past the last match that does not overlap' => ['ABAB-', 'ABABABA', 'ABABABA', 'ABA', '-', 3],
            'adjacent multibyte matches' => ['東京市東京', '東京東京市', '東京東京東京東京', '東京東京', '市', 2],
            'first match' => ['|::West', '|::West', '::::West', '::', '|', 1],
            'no overlap' => ['a-b+c', 'a-b+c', 'a-b-c', '-', '+', 2],
            'empty search string' => ['ORDER-07', 'ORDER-07', 'ORDER-07', '', '?', 2],
            'empty search past end of text' => ['A', 'A', 'A', '', '!', 3],
        ];
    }

    /** @param mixed[] $expectedResult */
    #[DataProvider('providerSubstituteArray')]
    public function testSubstituteArray(array $expectedResult, string $oldText, string $fromText, string $toText): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=SUBSTITUTE({$oldText}, {$fromText}, {$toText})";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerSubstituteArray(): array
    {
        return [
            'row vector' => [[['ElePHPant', 'EleFFant']], '"Elephant"', '"ph"', '{"PHP", "FF"}'],
        ];
    }
}
