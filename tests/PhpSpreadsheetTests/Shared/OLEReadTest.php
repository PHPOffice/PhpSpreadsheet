<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Shared;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Shared\OLE;
use PhpOffice\PhpSpreadsheet\Shared\OLERead;
use PHPUnit\Framework\TestCase;

class OLEReadTest extends TestCase
{
    public function testReadOleStreams(): void
    {
        $dataDir = 'tests/data/Shared/OLERead/';
        $ole = new OLERead();
        $ole->read('tests/data/Reader/XLS/sample.xls');
        self::assertEquals(
            file_get_contents($dataDir . 'wrkbook'),
            $ole->getStream($ole->wrkbook)
        );
        self::assertEquals(
            file_get_contents($dataDir . 'summary'),
            $ole->getStream($ole->summaryInformation)
        );
        self::assertEquals(
            file_get_contents($dataDir . 'document'),
            $ole->getStream($ole->documentSummaryInformation)
        );
    }

    public function testReadRootStream(): void
    {
        $ole = new OLE();
        $ole->read('tests/data/Reader/XLS/sample.xls');
        $stream = $ole->getStream($ole->root);

        try {
            self::assertNotEmpty(stream_get_contents($stream));
        } finally {
            fclose($stream);
        }
    }

    public function testHeaderSectorCountLargerThanFile(): void
    {
        $data = (string) file_get_contents('tests/data/Reader/XLS/sample.xls', false, null, 0, 1024);
        // Number of SAT sectors (offset 0x2c); the file cannot hold this many.
        $data = substr_replace($data, pack('V', 3145729), 0x2C, 4);
        $filename = (string) tempnam(sys_get_temp_dir(), 'ole');
        file_put_contents($filename, $data);

        try {
            $this->expectException(ReaderException::class);
            $this->expectExceptionMessage('Invalid OLE header');
            (new OLERead())->read($filename);
        } finally {
            unlink($filename);
        }
    }

    public function testHeaderBlockFarPastEndOfFile(): void
    {
        $data = (string) file_get_contents('tests/data/Reader/XLS/sample.xls', false, null, 0, 1024);
        // Directory start sector (offset 0x30) far past the end of the file.
        $data = substr_replace($data, pack('V', 0x30000000), 0x30, 4);
        $filename = (string) tempnam(sys_get_temp_dir(), 'ole');
        file_put_contents($filename, $data);
        $memory = memory_get_usage();

        try {
            $this->expectException(ReaderException::class);
            (new OLERead())->read($filename);
        } finally {
            unlink($filename);
            // Reading past the end must not allocate memory up to the claimed offset.
            self::assertLessThan(64 * 1024 * 1024, memory_get_peak_usage() - $memory);
        }
    }
}
