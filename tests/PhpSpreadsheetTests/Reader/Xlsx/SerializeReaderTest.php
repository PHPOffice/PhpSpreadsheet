<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PHPUnit\Framework\TestCase;

/**
 * ZipArchive cannot be serialized as of Php8.6,
 * so a reader must not keep one after it has finished with a file.
 */
class SerializeReaderTest extends TestCase
{
    private const FILENAME = 'tests/data/Reader/XLSX/1900_Calendar.xlsx';

    private static function assertSerializable(Xlsx $reader): void
    {
        $copy = unserialize(serialize($reader));
        self::assertInstanceOf(Xlsx::class, $copy);
        self::assertSame(['Sheet1'], $copy->listWorksheetNames(self::FILENAME));
    }

    public function testSerializeAfterCanRead(): void
    {
        $reader = new Xlsx();
        self::assertTrue($reader->canRead(self::FILENAME));
        self::assertSerializable($reader);
    }

    public function testSerializeAfterListWorksheetNames(): void
    {
        $reader = new Xlsx();
        self::assertSame(['Sheet1'], $reader->listWorksheetNames(self::FILENAME));
        self::assertSerializable($reader);
    }

    public function testSerializeAfterListWorksheetInfo(): void
    {
        $reader = new Xlsx();
        self::assertCount(1, $reader->listWorksheetInfo(self::FILENAME));
        self::assertSerializable($reader);
    }
}
