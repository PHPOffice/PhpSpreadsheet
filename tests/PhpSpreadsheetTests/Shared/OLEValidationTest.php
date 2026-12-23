<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Shared;

use Closure;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\OLE;
use PhpOffice\PhpSpreadsheet\Shared\OLERead;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OLEValidationTest extends TestCase
{
    /** @param Closure(string): void $assertion */
    private static function withTempFile(string $data, Closure $assertion): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ole-validation-');
        self::assertNotFalse($file);
        file_put_contents($file, $data);

        try {
            $assertion($file);
        } finally {
            unlink($file);
        }
    }

    private static function container(): string
    {
        $header = str_repeat("\0", 512);
        $header = substr_replace($header, "\xd0\xcf\x11\xe0\xa1\xb1\x1a\xe1", 0, 8);
        $header = substr_replace($header, pack('vvvvv', 0x3E, 3, 0xFFFE, 9, 6), 24, 10);
        foreach ([44 => 1, 48 => 1, 56 => 4096, 60 => -2, 68 => -2] as $offset => $value) {
            $header = substr_replace($header, pack('V', $value), $offset, 4);
        }
        $header = substr_replace($header, pack('V', 0) . str_repeat("\xff", 432), 76, 436);
        $fat = pack('VV', -3, -2) . str_repeat("\xff", 504);
        $directory = str_repeat("\0", 512);
        $directory = substr_replace($directory, "R\0o\0o\0t\0 \0E\0n\0t\0r\0y\0", 0, 20);
        $directory = substr_replace($directory, pack('vCCVVV', 22, 5, 1, -1, -1, -1), 64, 16);
        $directory = substr_replace($directory, pack('V', -2), 116, 4);

        return $header . $fat . $directory;
    }

    /** @return array<string, array{string, string, string}> */
    public static function invalidContainers(): array
    {
        $data = self::container();
        $cases = [
            'truncated header' => [substr($data, 0, 8)],
            // A real sector with fewer than four FAT bytes reaches getInt4d()/readInt4().
            'truncated FAT integer' => [substr(substr_replace($data, pack('V', 0), 48, 4), 0, 513)],
            'truncated mini-FAT integer' => [substr(substr_replace($data, pack('V', 1), 60, 4), 0, 1025)],
            'invalid byte order' => [substr_replace($data, "\xff\xfe", 28, 2)],
            'invalid sector shift' => [substr_replace($data, pack('v', 63), 30, 2)],
            'invalid mini-sector shift' => [substr_replace($data, pack('v', 7), 32, 2)],
            'oversized FAT count' => [substr_replace($data, pack('V', 0x7FFFFFFF), 44, 4)],
            'oversized mini-FAT count' => [substr_replace($data, pack('V', 0x7FFFFFFF), 64, 4)],
            'oversized DIFAT count' => [substr_replace($data, pack('V', 0x7FFFFFFF), 72, 4)],
            'negative sector count' => [substr_replace($data, pack('V', -1), 64, 4)],
            'count exceeds file by one' => [substr_replace($data, pack('V', 3), 44, 4)],
            'directory sector outside file' => [substr_replace($data, pack('V', 0x10000000), 48, 4)],
            'mini-FAT sector outside file' => [substr_replace($data, pack('V', 0x10000000), 60, 4)],
            'FAT sector outside file' => [substr_replace($data, pack('V', 2), 76, 4)],
            'special sector ID as stream start' => [substr_replace($data, pack('V', -1), 60, 4)],
            'FATSECT as FAT sector' => [substr_replace($data, pack('V', -3), 76, 4)],
            'directory FAT link outside file' => [substr_replace($data, pack('V', 0x10000000), 516, 4)],
            'truncated directory entry' => [substr($data, 0, 1024 + 127)],
            'empty directory stream' => [substr_replace($data, pack('V', -2), 48, 4)],
            'directory self-cycle' => [substr_replace($data, pack('V', 1), 516, 4)],
        ];

        $difat = substr_replace($data, pack('VV', 0, 2), 68, 8);
        $cases['DIFAT self-cycle'] = [substr_replace($difat, pack('V', 0), 1020, 4)];
        $cases['DIFAT invalid next sector'] = [substr_replace($difat, pack('V', 1000000), 1020, 4)];
        $cases['DIFAT count longer than chain'] = [substr_replace($difat, pack('V', -2), 1020, 4)];

        $missingDifat = self::fatBoundaryContainer(110);
        $cases['missing DIFAT for 110 FAT sectors'] = [substr_replace($missingDifat, pack('V', 0), 72, 4)];

        $miniFat = substr_replace($data, pack('VV', 0, 1), 60, 8);
        $cases['mini-FAT self-cycle'] = [substr_replace($miniFat, pack('V', 0), 512, 4)];

        $result = [];
        foreach ($cases as $name => [$container]) {
            $messages = match ($name) {
                'truncated header' => ['Truncated OLE header.', 'Truncated OLE header.'],
                'truncated FAT integer' => ['Truncated OLE integer.', 'Truncated OLE integer at offset 0.'],
                'truncated mini-FAT integer' => ['Truncated OLE integer.', 'Invalid OLE directory stream size.'],
                'invalid byte order' => ['Only Little-Endian encoding is supported.', 'Unsupported OLE sector size or byte order.'],
                'invalid sector shift', 'invalid mini-sector shift' => ['Invalid OLE sector size.', 'Unsupported OLE sector size or byte order.'],
                'oversized FAT count', 'oversized mini-FAT count', 'oversized DIFAT count', 'negative sector count', 'count exceeds file by one' => ['Invalid OLE sector count.', 'Invalid OLE sector count.'],
                'truncated directory entry', 'empty directory stream' => ['Invalid OLE directory stream size.', 'Invalid OLE directory stream size.'],
                'directory self-cycle', 'mini-FAT self-cycle' => ['Invalid OLE stream chain.', 'Detected loop while iterating blocks'],
                'DIFAT self-cycle' => ['Detected loop in OLE DIFAT.', 'Detected loop while iterating blocks'],
                'missing DIFAT for 110 FAT sectors' => ['Incomplete OLE FAT sector list.', 'Incomplete OLE FAT sector list.'],
                default => ['Invalid OLE sector ID.', 'Invalid OLE sector ID.'],
            };
            $result[$name] = [$container, ...$messages];
        }

        return $result;
    }

    #[DataProvider('invalidContainers')]
    public function testReadersRejectMalformedMetadata(string $data, string $oleMessage, string $xlsMessage): void
    {
        self::withTempFile($data, static function (string $file) use ($oleMessage, $xlsMessage): void {
            foreach ([new OLE(), new OLERead()] as $index => $reader) {
                try {
                    $reader->read($file);
                    self::fail('Malformed metadata was accepted.');
                } catch (SpreadsheetException $exception) {
                    self::assertSame($index === 0 ? $oleMessage : $xlsMessage, $exception->getMessage());
                }
            }
        });
    }

    /** @return array<string, array{string}> */
    public static function representativeFailures(): array
    {
        $cases = self::invalidContainers();

        return array_map(
            static fn (array $row): array => [$row[0]],
            array_intersect_key($cases, array_flip([
                'truncated header',
                'truncated FAT integer',
                'oversized FAT count',
                'mini-FAT sector outside file',
                'directory self-cycle',
                'truncated directory entry',
            ]))
        );
    }

    #[DataProvider('representativeFailures')]
    public function testDetectionRejectsMalformedContainers(string $data): void
    {
        self::withTempFile($data, static function (string $file): void {
            self::assertFalse((new Xls())->canRead($file));
            self::assertFalse((new Xlsx())->canRead($file));

            try {
                IOFactory::identify($file);
                self::fail('Automatic detection accepted malformed metadata.');
            } catch (SpreadsheetException $exception) {
                self::assertSame('Unable to identify a reader for this file', $exception->getMessage());
            }
        });
    }

    /** @return array<string, array{int, int}> */
    public static function invalidPointers(): array
    {
        return [
            'left self-cycle' => [68, 0],
            'right self-cycle' => [72, 0],
            'child self-cycle' => [76, 0],
            'pointer outside directory' => [76, 1000000],
            'pointer to unused entry' => [76, 1],
            'negative pointer' => [76, -2],
        ];
    }

    #[DataProvider('invalidPointers')]
    public function testDirectoryPointersAreRejected(int $offset, int $pointer): void
    {
        $data = substr_replace(self::container(), pack('V', $pointer), 1024 + $offset, 4);
        self::withTempFile($data, function (string $file) use ($pointer): void {
            self::assertFalse((new Xlsx())->canRead($file));
            $this->expectException(Exception::class);
            $this->expectExceptionMessage($pointer === 0 ? 'Detected loop or repeated entry in OLE directory tree.' : 'Incomplete OLE directory tree.');
            (new OLE())->read($file);
        });
    }

    private static function streamContainer(bool $mini): string
    {
        $data = self::container();
        $data = substr_replace($data, pack('V', 1), 1024 + 76, 4);
        $entry = str_repeat("\0", 128);
        $entry = substr_replace($entry, "W\0o\0r\0k\0b\0o\0o\0k\0", 0, 16);
        $entry = substr_replace($entry, pack('vCCVVV', 18, 2, 1, -1, -1, -1), 64, 16);
        $entry = substr_replace($entry, pack('VV', $mini ? 0 : 2, $mini ? 64 : 4096), 116, 8);
        $data = substr_replace($data, $entry, 1152, 128);
        if ($mini) {
            $data = substr_replace($data, pack('VV', 2, 1), 60, 8);
            $data = substr_replace($data, pack('VV', -2, -2), 520, 8);
            $data = substr_replace($data, pack('VV', 3, 512), 1024 + 116, 8);
            $data .= pack('V', -2) . str_repeat("\xff", 508) . str_repeat('m', 512);
        } else {
            for ($sector = 2; $sector <= 9; ++$sector) {
                $data = substr_replace($data, pack('V', $sector === 9 ? -2 : $sector + 1), 512 + $sector * 4, 4);
            }
            $data .= str_repeat('b', 4096);
        }

        return $data;
    }

    /** @return array<string, array{string, string, string}> */
    public static function invalidStreams(): array
    {
        $regular = self::streamContainer(false);
        $mini = self::streamContainer(true);
        $cases = [
            'regular stream start outside file' => [substr_replace($regular, pack('V', 1000000), 1152 + 116, 4)],
            'regular stream start FREESECT' => [substr_replace($regular, pack('V', -1), 1152 + 116, 4)],
            'regular stream next outside file' => [substr_replace($regular, pack('V', 10), 520, 4)],
            'regular stream next FATSECT' => [substr_replace($regular, pack('V', -3), 520, 4)],
            'root mini-stream start outside file' => [substr_replace($mini, pack('V', 10), 1024 + 116, 4)],
            'regular two-sector cycle' => [substr_replace($regular, pack('V', 2), 524, 4)],
            'root mini-stream self-cycle' => [substr_replace($mini, pack('V', 3), 524, 4)],
            'mini-stream self-cycle' => [substr_replace($mini, pack('V', 0), 1536, 4)],
            'mini-stream two-sector cycle' => [substr_replace($mini, pack('VV', 1, 0), 1536, 8)],
        ];
        $result = [];
        foreach ($cases as $name => [$data]) {
            $messages = match (true) {
                $name === 'regular two-sector cycle' => ['Invalid OLE stream chain.', 'Detected loop while iterating blocks'],
                $name === 'root mini-stream self-cycle' => ['Invalid OLE root mini-stream chain.', 'Detected loop while iterating blocks'],
                str_starts_with($name, 'mini-stream') => ['Invalid OLE mini-stream chain.', 'Detected loop while iterating blocks'],
                default => ['Invalid OLE sector ID.', 'Invalid OLE sector ID.'],
            };
            $result[$name] = [$data, ...$messages];
        }

        return $result;
    }

    #[DataProvider('invalidStreams')]
    public function testStreamExtractionRejectsInvalidChains(string $data, string $oleMessage, string $xlsMessage): void
    {
        self::withTempFile($data, static function (string $file) use ($oleMessage, $xlsMessage): void {
            foreach ([new OLE(), new OLERead()] as $index => $reader) {
                $reader->read($file);

                try {
                    if ($reader instanceof OLE) {
                        $reader->getDataByName('Workbook');
                    } else {
                        $reader->getStream($reader->wrkbook);
                    }
                    self::fail('Malformed stream was accepted.');
                } catch (SpreadsheetException $exception) {
                    self::assertSame($index === 0 ? $oleMessage : $xlsMessage, $exception->getMessage());
                }
            }
        });
    }

    /** @return array<string, array{bool}> */
    public static function streamKinds(): array
    {
        return ['mini-stream' => [true], 'regular stream' => [false]];
    }

    #[DataProvider('streamKinds')]
    public function testValidStreamPayloads(bool $mini): void
    {
        self::withTempFile(self::streamContainer($mini), static function (string $file) use ($mini): void {
            $ole = new OLE();
            $ole->read($file);
            $expected = str_repeat($mini ? 'm' : 'b', $mini ? 64 : 4096);
            self::assertSame($expected, $ole->getDataByName('Workbook'));
            $reader = new OLERead();
            $reader->read($file);
            self::assertSame($expected, $reader->getStream($reader->wrkbook));
        });
    }

    /** @return array<string, array{string, string}> */
    public static function invalidDirectoryGraphs(): array
    {
        $data = self::streamContainer(false);
        $cases = [];
        foreach ([68, 72, 76] as $offset) {
            $cases['child points to root at ' . $offset] = [substr_replace($data, pack('V', 0), 1152 + $offset, 4)];
        }
        $cases['shared child from root'] = [substr_replace($data, pack('V', 1), 1024 + 72, 4)];
        $cases['missing root'] = [substr_replace($data, "\x02", 1024 + 66, 1)];
        $cases['referenced unsupported entry type'] = [substr_replace($data, "\x03", 1152 + 66, 1)];
        $cases['referenced secondary root entry'] = [substr_replace($data, "\x05", 1152 + 66, 1)];
        $unreachable = substr_replace($data, pack('V', -1), 1024 + 76, 4);
        $unreachable = substr_replace($unreachable, "\x01", 1152 + 66, 1);
        $unreachable = substr_replace($unreachable, pack('V', 1), 1152 + 76, 4);
        $cases['unreachable storage has cyclic sibling'] = [substr_replace($unreachable, pack('V', 1), 1152 + 72, 4)];

        $result = [];
        foreach ($cases as $name => [$container]) {
            $message = match ($name) {
                'missing root', 'referenced unsupported entry type', 'referenced secondary root entry' => 'Incomplete OLE directory tree.',
                'unreachable storage has cyclic sibling' => 'Invalid OLE directory tree.',
                default => 'Detected loop or repeated entry in OLE directory tree.',
            };
            $result[$name] = [$container, $message];
        }

        return $result;
    }

    #[DataProvider('invalidDirectoryGraphs')]
    public function testDirectoryGraphsAreRejected(string $data, string $message): void
    {
        $this->assertInvalidDirectoryGraph($data, $message);
    }

    private function assertInvalidDirectoryGraph(string $data, string $message): void
    {
        self::withTempFile($data, function (string $file) use ($message): void {
            self::assertFalse((new Xlsx())->canRead($file));
            $this->expectException(Exception::class);
            $this->expectExceptionMessage($message);
            (new OLE())->read($file);
        });
    }

    /** @return array<string, array{int}> */
    public static function sharedChildPointers(): array
    {
        return ['same sibling tree' => [3], 'shared suffix of sibling tree' => [4]];
    }

    private static function orphanStorages(int $secondChild): string
    {
        $data = self::container();
        $fat = substr($data, 512, 512);
        $fat = substr_replace($fat, pack('VV', 2, -2), 4, 8);
        $directory = substr($data, 1024, 128);
        for ($id = 1; $id <= 4; ++$id) {
            $entry = str_repeat("\0", 128);
            $entry = substr_replace($entry, "S\0", 0, 2);
            $type = $id <= 2 ? OLE::OLE_PPS_TYPE_DIR : OLE::OLE_PPS_TYPE_FILE;
            $next = $id === 3 ? 4 : -1;
            $child = $id === 1 ? 3 : ($id === 2 ? $secondChild : -1);
            $entry = substr_replace($entry, pack('vCCVVV', 4, $type, 1, -1, $next, $child), 64, 16);
            $entry = substr_replace($entry, pack('V', -2), 116, 4);
            $directory .= $entry;
        }

        return substr($data, 0, 512) . $fat . str_pad($directory, 1024, "\0");
    }

    #[DataProvider('sharedChildPointers')]
    public function testUnreferencedStoragesCannotShareChildren(int $secondChild): void
    {
        $this->assertInvalidDirectoryGraph(self::orphanStorages($secondChild), 'Invalid OLE directory tree.');
    }

    /** @return array<string, array{int}> */
    public static function reachableStorageOrder(): array
    {
        return ['reachable storage first' => [1], 'reachable storage last' => [2]];
    }

    #[DataProvider('reachableStorageOrder')]
    public function testReachableAndOrphanStoragesCannotShareChildren(int $reachable): void
    {
        $data = substr_replace(self::orphanStorages(3), pack('V', $reachable), 1024 + 76, 4);
        $this->assertInvalidDirectoryGraph($data, 'Invalid OLE directory tree.');
    }

    public function testUnreferencedStorageWithUniqueChildrenIsAccepted(): void
    {
        self::withTempFile(self::orphanStorages(-1), static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame([], $ole->root->children);
            self::assertCount(2, $ole->_list[1]->children);
            self::assertSame([], $ole->_list[2]->children);
        });
    }

    private static function fatBoundaryContainer(int $fatCount): string
    {
        $base = self::container();
        $header = substr($base, 0, 512);
        $header = substr_replace($header, pack('VV', $fatCount, $fatCount), 44, 8);
        $extensionCount = $fatCount <= 109 ? 0 : intdiv($fatCount - 109 + 126, 127);
        $header = substr_replace($header, pack('VV', $extensionCount === 0 ? -2 : $fatCount + 1, $extensionCount), 68, 8);
        for ($index = 0; $index < min(109, $fatCount); ++$index) {
            $header = substr_replace($header, pack('V', $index), 76 + $index * 4, 4);
        }
        $fat = str_repeat("\xff", $fatCount * 512);
        for ($index = 0; $index < $fatCount; ++$index) {
            $fat = substr_replace($fat, pack('V', -3), $index * 4, 4);
        }
        $fat = substr_replace($fat, pack('V', -2), $fatCount * 4, 4);
        $extensions = '';
        for ($extension = 0; $extension < $extensionCount; ++$extension) {
            $sector = $fatCount + 1 + $extension;
            $fat = substr_replace($fat, pack('V', -4), $sector * 4, 4);
            $block = str_repeat("\xff", 512);
            for ($index = 0; $index < 127; ++$index) {
                $fatId = 109 + $extension * 127 + $index;
                if ($fatId < $fatCount) {
                    $block = substr_replace($block, pack('V', $fatId), $index * 4, 4);
                }
            }
            $block = substr_replace($block, pack('V', $extension + 1 === $extensionCount ? -2 : $sector + 1), 508, 4);
            $extensions .= $block;
        }

        return $header . $fat . substr($base, 1024) . $extensions;
    }

    /** @return array<string, array{int}> */
    public static function fatBoundaries(): array
    {
        return ['header full' => [109], 'first DIFAT sector' => [110], 'DIFAT full' => [236], 'second DIFAT sector' => [237]];
    }

    #[DataProvider('fatBoundaries')]
    public function testValidDifatBoundaries(int $fatCount): void
    {
        self::withTempFile(self::fatBoundaryContainer($fatCount), static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame([], $ole->root->children);
            $reader = new OLERead();
            $reader->read($file);
            self::assertNull($reader->wrkbook);
        });
    }

    /** @return array<string, array{string}> */
    public static function legacyDifatQuirks(): array
    {
        // PhpSpreadsheet <= 5.10 wrote a sector ID at offset 68 with DIFAT count 0 when exactly 109 FAT sectors were needed.
        $boundary109 = self::fatBoundaryContainer(109);
        // Third-party writers sometimes terminate the final DIFAT sector with FREESECT (-1) instead of ENDOFCHAIN (-2).
        $difat110 = self::fatBoundaryContainer(110);

        return [
            'legacy 109-FAT non-ENDOFCHAIN start with zero count' => [substr_replace($boundary109, pack('V', 110), 68, 4)],
            'zero DIFAT start with zero count' => [substr_replace($boundary109, pack('V', 0), 68, 4)],
            'FREESECT DIFAT start with zero count' => [substr_replace($boundary109, pack('V', -1), 68, 4)],
            'FREESECT terminator on final DIFAT sector' => [substr_replace($difat110, pack('V', -1), strlen($difat110) - 4, 4)],
        ];
    }

    #[DataProvider('legacyDifatQuirks')]
    public function testLegacyAndQuirkyDifatMetadataIsAccepted(string $data): void
    {
        self::withTempFile($data, static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame([], $ole->root->children);
            $reader = new OLERead();
            $reader->read($file);
            self::assertNull($reader->wrkbook);
        });
    }

    /** @return array<string, array{int}> */
    public static function quirkyMiniFatHeaderCounts(): array
    {
        return ['zero header count with chain' => [0], 'header count exceeds chain' => [2]];
    }

    #[DataProvider('quirkyMiniFatHeaderCounts')]
    public function testMismatchedMiniFatHeaderCountStillReadsMiniStream(int $declaredCount): void
    {
        $data = substr_replace(self::streamContainer(true), pack('V', $declaredCount), 64, 4);
        self::withTempFile($data, static function (string $file): void {
            $ole = new OLE();
            $ole->read($file);
            self::assertSame(str_repeat('m', 64), $ole->getDataByName('Workbook'));
            $reader = new OLERead();
            $reader->read($file);
            self::assertSame(str_repeat('m', 64), $reader->getStream($reader->wrkbook));
        });
    }

    public function testUnreferencedDirectorySlotQuirksPreserveRootAndMiniStream(): void
    {
        $data = self::streamContainer(true);
        // Slot 2: unreferenced non-zero unknown type (3); Slot 3: stale unreferenced Root (5) with startBlock -2.
        $unknownSlot = substr_replace(str_repeat("\0", 128), "\x03", 66, 1);
        $staleRoot = substr_replace(str_repeat("\0", 128), pack('vCCVVV', 22, 5, 1, -1, -1, -1), 64, 16);
        $staleRoot = substr_replace($staleRoot, pack('V', -2), 116, 4);
        $data = substr_replace($data, $unknownSlot . $staleRoot, 1280, 256);

        self::withTempFile($data, static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame(0, $ole->root->No);
            self::assertCount(1, $ole->root->children);
            self::assertSame(str_repeat('m', 64), $ole->getDataByName('Workbook'));
        });
    }

    public function testCustomNamedTypedRootAndStreamNamedRPreserveMiniStream(): void
    {
        $data = self::streamContainer(true);
        // Nameless typed Root (nameLength = 0) at slot 0, plus a sibling stream named "R" at slot 2.
        $data = substr_replace($data, str_repeat("\0", 66), 1024, 66);
        $data = substr_replace($data, pack('V', 2), 1152 + 72, 4);
        $rStream = str_repeat("\0", 128);
        $rStream = substr_replace($rStream, "R\0", 0, 2);
        $rStream = substr_replace($rStream, pack('vCCVVV', 4, 2, 1, -1, -1, -1), 64, 16);
        $rStream = substr_replace($rStream, pack('VV', -2, 0), 116, 8);
        $data = substr_replace($data, $rStream, 1280, 128);

        self::withTempFile($data, static function (string $file): void {
            $ole = new OLE();
            $ole->read($file);
            self::assertSame('', $ole->root->Name);
            self::assertSame(str_repeat('m', 64), $ole->getDataByName('Workbook'));

            $reader = new OLERead();
            $reader->read($file);
            self::assertSame(str_repeat('m', 64), $reader->getStream($reader->wrkbook));
        });

        // Without any root entry, OLERead::getStream() throws ReaderException instead of uninitialized property Error.
        $rootless = substr_replace($data, "\x01", 1024 + 66, 1);
        $rootless = substr_replace($rootless, "S\0" . str_repeat("\0", 62) . pack('v', 4), 1280, 66);
        self::withTempFile($rootless, function (string $file): void {
            $reader = new OLERead();
            $reader->read($file);
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Incomplete OLE directory tree.');
            $reader->getStream($reader->wrkbook);
        });
    }

    public function testVersion4ContainerUses4096ByteSectorOffsets(): void
    {
        $header = str_repeat("\0", 4096);
        $header = substr_replace($header, "\xd0\xcf\x11\xe0\xa1\xb1\x1a\xe1", 0, 8);
        $header = substr_replace($header, pack('vvvvv', 0x3E, 4, 0xFFFE, 12, 6), 24, 10);
        foreach ([40 => 1, 44 => 1, 48 => 1, 56 => 4096, 60 => -2, 68 => -2] as $offset => $value) {
            $header = substr_replace($header, pack('V', $value), $offset, 4);
        }
        $header = substr_replace($header, pack('V', 0) . str_repeat("\xff", 432), 76, 436);
        $fat = pack('VVV', -3, -2, -2) . str_repeat("\xff", 4084);
        $directory = str_repeat("\0", 4096);
        $directory = substr_replace($directory, "R\0o\0o\0t\0 \0E\0n\0t\0r\0y\0", 0, 20);
        $directory = substr_replace($directory, pack('vCCVVV', 22, 5, 1, -1, -1, 1), 64, 16);
        $directory = substr_replace($directory, pack('V', -2), 116, 4);
        $entry = str_repeat("\0", 128);
        $entry = substr_replace($entry, "P\0a\0y\0l\0o\0a\0d\0", 0, 14);
        $entry = substr_replace($entry, pack('vCCVVV', 16, 2, 1, -1, -1, -1), 64, 16);
        $entry = substr_replace($entry, pack('VV', 2, 4096), 116, 8);
        $directory = substr_replace($directory, $entry, 128, 128);
        $payload = str_repeat('v', 4096);

        self::withTempFile($header . $fat . $directory . $payload, static function (string $file) use ($payload): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame(4096, $ole->bigBlockSize);
            self::assertSame(8192, $ole->getBlockOffset(1));
            self::assertSame($payload, $ole->getDataByName('Payload'));
        });

        self::withTempFile(substr($header, 0, 1024), function (string $file): void {
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Truncated OLE header.');
            (new OLE())->read($file);
        });
    }

    public function testNestedStoragePreservesStreamPayload(): void
    {
        $data = self::streamContainer(false);
        $workbook = substr($data, 1152, 128);
        $storage = str_repeat("\0", 128);
        $storage = substr_replace($storage, "S\0", 0, 2);
        $storage = substr_replace($storage, pack('vCCVVV', 4, 1, 1, -1, -1, 2), 64, 16);
        $data = substr_replace($data, $storage . $workbook, 1152, 256);

        self::withTempFile($data, static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertCount(1, $ole->root->children);
            $child = $ole->root->children[0];
            self::assertInstanceOf(OLE\PPS::class, $child);
            self::assertSame(1, $child->No);
            self::assertCount(1, $child->children);
            self::assertSame(str_repeat('b', 4096), $ole->getDataByName('Workbook'));
        });
    }

    public function testDeepDirectoryWithUnusedSlotIsAcceptedInLinearTime(): void
    {
        $entryCount = 8192;
        $dirSectors = intdiv($entryCount, 4);
        $fatSectors = intdiv($dirSectors + 128, 128);
        $base = self::container();
        $header = substr($base, 0, 512);
        $header = substr_replace($header, pack('VV', $fatSectors, $fatSectors), 44, 8);
        for ($index = 0; $index < $fatSectors; ++$index) {
            $header = substr_replace($header, pack('V', $index), 76 + $index * 4, 4);
        }

        $directory = substr($base, 1024, 128);
        $directory = substr_replace($directory, pack('V', 2), 76, 4);
        $directory .= str_repeat("\0", 128);
        $template = str_repeat("\0", 128);
        $template = substr_replace($template, "S\0", 0, 2);
        $template = substr_replace($template, pack('V', -2), 116, 4);
        $entries = [$directory];
        for ($id = 2; $id < $entryCount; ++$id) {
            $entries[] = substr_replace($template, pack('vCCVVV', 4, 2, 1, -1, $id + 1 === $entryCount ? -1 : $id + 1, -1), 64, 16);
        }

        $fatEntries = array_fill(0, $fatSectors, -3);
        for ($index = 0; $index < $dirSectors; ++$index) {
            $fatEntries[] = $index + 1 === $dirSectors ? -2 : $fatSectors + $index + 1;
        }
        $fat = str_pad(pack('V*', ...$fatEntries), $fatSectors * 512, "\xff");

        self::withTempFile($header . $fat . implode('', $entries), static function (string $file) use ($entryCount): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertCount($entryCount - 2, $ole->root->children);
            self::assertSame($entryCount - 1, $ole->ppsTotal());
            self::assertArrayNotHasKey(1, $ole->_list);
            $lastChild = $ole->root->children[$entryCount - 3];
            self::assertInstanceOf(OLE\PPS::class, $lastChild);
            self::assertSame($entryCount - 1, $lastChild->No);
        });
    }

    #[DataProvider('streamKinds')]
    public function testPartialFinalPayloadSector(bool $mini): void
    {
        $data = self::streamContainer($mini);
        if ($mini) {
            $data = substr_replace($data, pack('V', 491), 1024 + 120, 4);
            $data = substr_replace($data, pack('VV', 7, 43), 1152 + 116, 8);
            $data = substr_replace($data, pack('V', -2), 1536 + 7 * 4, 4);
        }
        $data = substr($data, 0, -($mini ? 21 : 37));
        $expected = str_repeat($mini ? 'm' : 'b', $mini ? 43 : 4059);

        self::withTempFile($data, static function (string $file) use ($expected): void {
            $ole = new OLE();
            $ole->read($file);
            self::assertSame($expected, $ole->getDataByName('Workbook'));
            $reader = new OLERead();
            $reader->read($file);
            self::assertSame($expected, $reader->getStream($reader->wrkbook));
        });
    }

    public function testEmptyRootIsAccepted(): void
    {
        self::withTempFile(self::container(), static function (string $file): void {
            $ole = new OLE();
            self::assertTrue($ole->read($file));
            self::assertSame([], $ole->root->children);
            (new OLERead())->read($file);
            self::assertFalse((new Xls())->canRead($file));
            self::assertFalse((new Xlsx())->canRead($file));
        });
    }
}
