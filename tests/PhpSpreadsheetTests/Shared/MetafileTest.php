<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Shared;

use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Shared\Metafile;
use PhpOffice\WMF\Exception\WMFException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MetafileTest extends TestCase
{
    private const DIRECTORY = 'tests/data/Worksheet/Metafile/';

    /** @return array<string, array{string, string, string, string}> */
    public static function providerMetafiles(): array
    {
        return [
            'wmf' => ['metafile.wmf', Metafile::TYPE_WMF, 'wmf', 'image/x-wmf'],
            'emf' => ['metafile.emf', Metafile::TYPE_EMF, 'emf', 'image/x-emf'],
            'emf+' => ['metafile_emfplus.emf', Metafile::TYPE_EMFPLUS, 'emf', 'image/x-emf'],
        ];
    }

    #[DataProvider('providerMetafiles')]
    public function testDetect(string $file, string $type, string $extension, string $mimeType): void
    {
        $path = self::DIRECTORY . $file;
        self::assertSame($type, Metafile::detect((string) file_get_contents($path)));
        self::assertSame($type, Metafile::detectFile($path));
        self::assertSame($extension, Metafile::getExtension($type));
        self::assertSame($mimeType, Metafile::getMimeType($type));
    }

    public function testDetectNotMetafile(): void
    {
        self::assertNull(Metafile::detect('not a metafile'));
        self::assertNull(Metafile::detectFile('tests/data/Writer/XLSX/blue_square.png'));
        self::assertNull(Metafile::detectFile(self::DIRECTORY . 'missing.emf'));
    }

    #[DataProvider('providerMetafiles')]
    public function testToPng(string $file): void
    {
        $png = Metafile::toPng((string) file_get_contents(self::DIRECTORY . $file));
        $size = getimagesizefromstring($png);
        self::assertNotFalse($size);
        self::assertSame(IMAGETYPE_PNG, $size[2]);
        self::assertGreaterThan(0, $size[0]);
        self::assertGreaterThan(0, $size[1]);
    }

    public function testEmfPlusRecordsAreRendered(): void
    {
        // The EMF+ records draw a green rectangle, the EMF fallback records a blue one
        $image = Metafile::toGdImage((string) file_get_contents(self::DIRECTORY . 'metafile_emfplus.emf'));
        self::assertSame(0x00AA00, imagecolorat($image, 5, 5) & 0xFFFFFF);
    }

    public function testInvalidMetafile(): void
    {
        self::assertNull(Metafile::tryToGdImage(null));
        self::assertNull(Metafile::tryToGdImage('not a metafile'));
        self::assertNull(Metafile::tryToPng(null));
        self::assertNull(Metafile::tryToPng('not a metafile'));

        $this->expectException(PhpSpreadsheetException::class);
        $this->expectExceptionMessage('Unable to render metafile');
        Metafile::toGdImage('not a metafile');
    }

    public function testTryToGdImage(): void
    {
        $image = Metafile::tryToGdImage((string) file_get_contents(self::DIRECTORY . 'metafile.emf'));
        self::assertNotNull($image);
        self::assertSame(120, imagesx($image));
        self::assertSame(80, imagesy($image));
    }

    /**
     * A EMF file with a record not implemented by phpoffice/wmf.
     */
    public function testUnsupportedRecord(): void
    {
        $content = (string) file_get_contents(self::DIRECTORY . 'metafile_unsupported.emf');
        self::assertSame(Metafile::TYPE_EMF, Metafile::detect($content));
        self::assertNull(Metafile::tryToGdImage($content));
        self::assertNull(Metafile::tryToPng($content));

        try {
            Metafile::toGdImage($content);
            self::fail('An exception should be thrown');
        } catch (PhpSpreadsheetException $e) {
            self::assertSame('Unable to render metafile: Reader : Function not implemented : 0x0072', $e->getMessage());
            self::assertInstanceOf(WMFException::class, $e->getPrevious());
        }
    }

    /** A standard WMF (no placeable header) whose window is set by its records. */
    private static function standardWmf(int $mapMode, int $originX, int $originY, int $extentX, int $extentY): string
    {
        $records = pack('Vvv', 4, 0x0103, $mapMode)
            . pack('Vvss', 5, 0x020B, $originY, $originX)
            . pack('Vvss', 5, 0x020C, $extentY, $extentX)
            . pack('Vv', 3, 0x0000);

        return pack('vvvVvVv', 1, 9, 0x0300, intdiv(18 + strlen($records), 2), 0, 5, 0) . $records;
    }

    /** An EMF with an empty frame: its size comes from the bounds. */
    private static function emfWithBounds(int $left, int $top, int $right, int $bottom): string
    {
        $eof = pack('V5', 14, 20, 0, 16, 20);
        $header = pack('V2', 1, 88) . pack('l4', $left, $top, $right, $bottom) . pack('l4', 0, 0, 0, 0)
            . pack('V4', 0x464D4520, 0x10000, 88 + strlen($eof), 2) . pack('vv', 1, 0) . pack('V3', 0, 0, 0)
            . pack('l4', 1920, 1080, 508, 286);

        return $header . $eof;
    }

    /** @return array<string, array{string}> */
    public static function providerSizes(): array
    {
        return [
            'placeable wmf' => [(string) file_get_contents(self::DIRECTORY . 'metafile.wmf')],
            'emf' => [(string) file_get_contents(self::DIRECTORY . 'metafile.emf')],
            'emf+' => [(string) file_get_contents(self::DIRECTORY . 'metafile_emfplus.emf')],
            'standard wmf, MM_TEXT' => [self::standardWmf(1, 0, 0, 200, 100)],
            'standard wmf, MM_HIMETRIC' => [self::standardWmf(3, 10, 20, 5080, -2540)],
            'standard wmf, MM_ANISOTROPIC' => [self::standardWmf(8, 0, 0, 2880, 1440)],
            'emf without frame' => [self::emfWithBounds(0, 0, 199, 99)],
        ];
    }

    /**
     * The size from the header is the size of the rendered image.
     */
    #[DataProvider('providerSizes')]
    public function testGetSize(string $content): void
    {
        $image = Metafile::toGdImage($content);
        self::assertSame([imagesx($image), imagesy($image)], Metafile::getSize($content));
    }

    public function testGetSizeOfLargeImage(): void
    {
        // 32000 units at 1 unit per inch: the renderer scales the image down to 16 000 000 pixels
        $content = pack('Vvssssv', 0x9AC6CDD7, 0, 0, 0, 32000, 32000, 1) . pack('Vv', 0, 0)
            . pack('vvvVvVv', 1, 9, 0x0300, 12, 0, 3, 0) . pack('Vv', 3, 0);
        self::assertSame([4000, 4000], Metafile::getSize($content));
    }

    public function testGetSizeWithoutSize(): void
    {
        self::assertNull(Metafile::getSize('not a metafile'));
        // A standard WMF which defines no window
        $records = pack('Vv', 3, 0x0000);
        self::assertNull(Metafile::getSize(pack('vvvVvVv', 1, 9, 0x0300, 12, 0, 3, 0) . $records));
    }
}
