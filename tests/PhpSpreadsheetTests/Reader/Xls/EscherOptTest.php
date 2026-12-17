<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xls\Escher;
use PhpOffice\PhpSpreadsheet\Shared\Escher\DgContainer\SpgrContainer\SpContainer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EscherOptTest extends TestCase
{
    private function loadProperties(int $count, string $payload): SpContainer
    {
        $shape = new SpContainer();
        $record = pack('vvV', ($count << 4) | 3, Escher::OPT, strlen($payload)) . $payload;
        (new Escher($shape))->load($record);

        return $shape;
    }

    /** @return array<string, array{int, string, string}> */
    public static function malformedProperties(): array
    {
        return [
            'short table' => [2, pack('vV', 1, 0), 'Truncated Escher property table.'],
            'negative complex size' => [1, pack('vV', 0x8001, 0xFFFFFFFF) . 'x', 'Invalid Escher complex property length.'],
            'complex size exceeds payload' => [1, pack('vV', 0x8001, 2) . 'x', 'Invalid Escher complex property length.'],
            'second value exceeds remainder' => [
                2,
                pack('vVvV', 0x8001, 2, 0x8002, 3) . 'abcd',
                'Invalid Escher complex property length.',
            ],
        ];
    }

    #[DataProvider('malformedProperties')]
    public function testRejectsInvalidPropertyExtents(int $count, string $payload, string $message): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage($message);
        $this->loadProperties($count, $payload);
    }

    public function testMixedSimpleAndComplexProperties(): void
    {
        $payload = pack('vVvVvVvV', 1, 0xFFFFFFFF, 0x8002, 0, 0x8003, 3, 0x8004, 4) . 'abcTAIL';
        $shape = $this->loadProperties(4, $payload);

        self::assertSame(-1, $shape->getOPT(1));
        self::assertSame('', $shape->getOPT(2));
        self::assertSame('abc', $shape->getOPT(3));
        self::assertSame('TAIL', $shape->getOPT(4));
    }

    public function testManySmallPropertiesBeforeLargeValue(): void
    {
        $count = 4095;
        $lastValue = str_repeat('L', 65536);
        $table = '';
        for ($index = 0; $index < $count; ++$index) {
            $table .= pack('vV', 0x8000 | $index, $index === $count - 1 ? strlen($lastValue) : 1);
        }
        $shape = $this->loadProperties($count, $table . str_repeat('s', $count - 1) . $lastValue);

        self::assertCount($count, $shape->getOPTCollection());
        self::assertSame('s', $shape->getOPT(0));
        self::assertSame('s', $shape->getOPT($count - 2));
        self::assertSame($lastValue, $shape->getOPT($count - 1));
    }
}
