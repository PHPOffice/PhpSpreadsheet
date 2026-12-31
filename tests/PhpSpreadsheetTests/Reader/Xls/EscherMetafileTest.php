<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xls\Escher;
use PhpOffice\PhpSpreadsheet\Shared\Escher as SharedEscher;
use PhpOffice\PhpSpreadsheet\Shared\Escher\DggContainer\BstoreContainer;
use PhpOffice\PhpSpreadsheet\Shared\Escher\DggContainer\BstoreContainer\BSE;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EscherMetafileTest extends TestCase
{
    private const TEST_LIMIT = 64;

    /** @return Escher<BSE|SharedEscher> */
    private function reader(BSE|SharedEscher $object): Escher
    {
        return new /** @extends Escher<BSE|SharedEscher> */ class ($object) extends Escher {
            protected const MAX_DECOMPRESSED_METAFILE_SIZE = 64;
            protected const MAX_TOTAL_DECOMPRESSED_METAFILE_SIZE = 64;
        };
    }

    /**
     * @param int<0, 255> $compression
     * @param int<0, 255> $filter
     */
    private function blipEmfRecord(int $declaredSize, string $metafileData, int $compression, int $savedSize, int $filter = 0xFE): string
    {
        $metafileHeader = pack('V', $declaredSize)
            . str_repeat("\0", 16)
            . str_repeat("\0", 8)
            . pack('V', $savedSize)
            . chr($compression)
            . chr($filter);
        $recordData = str_repeat("\0", 32) . $metafileHeader . $metafileData;

        return pack('vvV', 0x03D5 << 4, Escher::BLIPEMF, strlen($recordData)) . $recordData;
    }

    /** @param string[] $blipRecords */
    private function nestedBseContainer(array $blipRecords): string
    {
        $bseRecords = '';
        foreach ($blipRecords as $blipRecord) {
            $bseData = str_repeat("\0", 36) . $blipRecord;
            $bseRecords .= pack('vvV', 0x02 << 4, Escher::BSE, strlen($bseData)) . $bseData;
        }
        $bstore = pack('vvV', 0x000F, Escher::BSTORECONTAINER, strlen($bseRecords)) . $bseRecords;

        return pack('vvV', 0x000F, Escher::DGGCONTAINER, strlen($bstore)) . $bstore;
    }

    public function testRejectsDeclaredOversizedMetafile(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher metafile size.');
        $reader->load($this->blipEmfRecord(self::TEST_LIMIT + 1, 'x', 0xFE, 1));
    }

    public function testRejectsDecompressedOutputOverLimit(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);
        $payload = str_repeat('A', self::TEST_LIMIT + 1);
        $compressed = (string) gzcompress($payload);

        // The declared size lies about the output, so decompression must
        // enforce the bound independently of the header.
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher metafile data.');
        $reader->load($this->blipEmfRecord(self::TEST_LIMIT, $compressed, 0x00, strlen($compressed)));
    }

    public function testRejectsDeclaredSizeMismatch(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);
        $payload = str_repeat('A', 32);
        $compressed = (string) gzcompress($payload);

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher metafile data.');
        $reader->load($this->blipEmfRecord(1, $compressed, 0x00, strlen($compressed)));
    }

    public function testRejectsUnsignedCbSaveOverflow(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher metafile payload size.');
        $reader->load($this->blipEmfRecord(32, 'x', 0xFE, 0xFFFFFFFF));
    }

    public function testRejectsUnsupportedCompression(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Unsupported Escher metafile compression.');
        $reader->load($this->blipEmfRecord(32, 'x', 0x01, 1));
    }

    public function testRejectsInvalidFilter(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher metafile filter.');
        $reader->load($this->blipEmfRecord(32, 'x', 0xFE, 1, 0x00));
    }

    public function testRejectsOddBseNameLength(): void
    {
        $bseData = str_repeat("\0", 36) . "\0";
        $bseData[33] = "\x01";
        $bseRecord = pack('vvV', 0x02 << 4, Escher::BSE, strlen($bseData)) . $bseData;
        $bstore = pack('vvV', 0x000F, Escher::BSTORECONTAINER, strlen($bseRecord)) . $bseRecord;
        $dgg = pack('vvV', 0x000F, Escher::DGGCONTAINER, strlen($bstore)) . $bstore;

        $reader = $this->reader(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Invalid Escher BSE name length.');
        $reader->load($dgg);
    }

    public function testAcceptsMetafileWithinLimit(): void
    {
        $bse = new BSE();
        $reader = $this->reader($bse);
        $payload = str_repeat('A', 32);
        $compressed = (string) gzcompress($payload);

        $reader->load($this->blipEmfRecord(strlen($payload), $compressed, 0x00, strlen($compressed)));

        $blip = $bse->getBlip();
        self::assertNotNull($blip);
        self::assertSame($payload, $blip->getData());
    }

    public function testAggregateBudgetIsSharedAcrossNestedReaders(): void
    {
        $payload = str_repeat('A', 33);
        $compressed = (string) gzcompress($payload);
        $blip = $this->blipEmfRecord(strlen($payload), $compressed, 0x00, strlen($compressed));

        $reader = $this->reader(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Escher metafile budget exceeded.');
        $reader->load($this->nestedBseContainer([$blip, $blip]));
    }

    public function testSkippedCorruptedMetafileCountsAgainstBudget(): void
    {
        $corrupt = $this->blipEmfRecord(33, 'corrupt', 0x00, 7);
        $payload = str_repeat('A', 32);
        $compressed = (string) gzcompress($payload);
        $valid = $this->blipEmfRecord(strlen($payload), $compressed, 0x00, strlen($compressed));

        $reader = $this->reader(new SharedEscher());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Escher metafile budget exceeded.');
        $reader->load($this->nestedBseContainer([$corrupt, $valid]));
    }

    private const DIRECTORY = 'tests/data/Worksheet/Metafile/';

    /** @return array<string, array{string, int<0, 255>, int, int, bool}> */
    public static function providerBlips(): array
    {
        return [
            'emf compressed' => ['metafile.emf', BSE::BLIPTYPE_EMF, 0xF01A, 0x3D4, true],
            'emf uncompressed, 2 uids' => ['metafile.emf', BSE::BLIPTYPE_EMF, 0xF01A, 0x3D5, false],
            'emf+ compressed' => ['metafile_emfplus.emf', BSE::BLIPTYPE_EMF, 0xF01A, 0x3D4, true],
            'wmf compressed' => ['metafile.wmf', BSE::BLIPTYPE_WMF, 0xF01B, 0x216, true],
            'wmf uncompressed, 2 uids' => ['metafile.wmf', BSE::BLIPTYPE_WMF, 0xF01B, 0x217, false],
        ];
    }

    /**
     * Build an OfficeArtFBSE record holding an OfficeArtBlipEMF or OfficeArtBlipWMF record ([MS-ODRAW]).
     *
     * @param int<0, 255> $blipType
     */
    private static function buildBse(string $metafile, int $blipType, int $recType, int $recInstance, bool $compressed): string
    {
        $data = $compressed ? (string) gzcompress($metafile) : $metafile;
        $uids = str_repeat("\x00", in_array($recInstance, [0x3D5, 0x217], true) ? 32 : 16);
        $metafileHeader = pack('V', strlen($metafile)) // cbSize
            . pack('V4', 0, 0, 100, 100) // rcBounds
            . pack('V2', 952500, 952500) // ptSize
            . pack('V', strlen($data)) // cbSave
            . ($compressed ? "\x00" : "\xFE") // compression
            . "\xFE"; // filter
        $blipData = $uids . $metafileHeader . $data;
        $blip = pack('vvV', $recInstance << 4, $recType, strlen($blipData)) . $blipData;

        $bseData = chr($blipType) . chr($blipType) . str_repeat("\x00", 16) // btWin32, btMacOS, rgbUid
            . pack('v', 0xFF) . pack('V', strlen($blip)) . pack('V', 1) . pack('V', 0) // tag, size, cRef, foDelay
            . "\x00\x00\x00\x00" // unused1, cbName, unused2, unused3
            . $blip;

        return pack('vvV', ($blipType << 4) | 0x2, 0xF007, strlen($bseData)) . $bseData;
    }

    /** @param int<0, 255> $blipType */
    #[DataProvider('providerBlips')]
    public function testReadMetafileBlip(string $file, int $blipType, int $recType, int $recInstance, bool $compressed): void
    {
        $metafile = (string) file_get_contents(self::DIRECTORY . $file);
        $bstoreContainer = new BstoreContainer();
        $reader = new Escher($bstoreContainer);
        $reader->load(self::buildBse($metafile, $blipType, $recType, $recInstance, $compressed));

        $collection = $bstoreContainer->getBSECollection();
        self::assertCount(1, $collection);
        self::assertSame($blipType, $collection[0]->getBlipType());
        $blip = $collection[0]->getBlip();
        self::assertNotNull($blip);
        self::assertSame($metafile, $blip->getData());
    }

    public function testReadCorruptedCompressedBlip(): void
    {
        $bse = self::buildBse('metafile', BSE::BLIPTYPE_EMF, 0xF01A, 0x3D4, false);
        // Flag the uncompressed data as compressed
        $bse = substr_replace($bse, "\x00", 8 + 36 + 8 + 16 + 32, 1);
        $bstoreContainer = new BstoreContainer();
        $reader = new Escher($bstoreContainer);
        $reader->load($bse);

        $collection = $bstoreContainer->getBSECollection();
        self::assertCount(1, $collection);
        self::assertNull($collection[0]->getBlip());
    }
}
