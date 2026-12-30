<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xls\Escher;
use PhpOffice\PhpSpreadsheet\Shared\Escher as SharedEscher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EscherRecordLengthTest extends TestCase
{
    /** @return array<string, array{int}> */
    public static function invalidLengths(): array
    {
        return [
            'negative length' => [-1],
            'length beyond available data' => [8],
        ];
    }

    #[DataProvider('invalidLengths')]
    public function testRejectsInvalidRecordLength(int $length): void
    {
        $reader = new Escher(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher record length.');
        $reader->load(pack('vvV', 0, Escher::DGG, $length));
    }

    public function testRejectsTruncatedRecordHeader(): void
    {
        $reader = new Escher(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Truncated Escher record header.');
        $reader->load(str_repeat("\x00", 7));
    }

    public function testAcceptsZeroLengthRecord(): void
    {
        $escher = new SharedEscher();
        $reader = new Escher($escher);

        self::assertSame($escher, $reader->load(pack('vvV', 0, Escher::DGG, 0)));
    }

    public function testAcceptsRecordWithPayloadFollowedByZeroLengthRecord(): void
    {
        $escher = new SharedEscher();
        $reader = new Escher($escher);
        $records = pack('vvV', 0, Escher::DGG, 2) . "\x00\x00"
            . pack('vvV', 0, Escher::DGG, 0);

        self::assertSame($escher, $reader->load($records));
    }

    public function testRejectsInvalidRecordInContainer(): void
    {
        $child = pack('vvV', 0, Escher::DGG, 1);
        $container = pack('vvV', 0x000F, Escher::DGGCONTAINER, strlen($child)) . $child;
        $reader = new Escher(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher record length.');
        $reader->load($container);
    }
}
