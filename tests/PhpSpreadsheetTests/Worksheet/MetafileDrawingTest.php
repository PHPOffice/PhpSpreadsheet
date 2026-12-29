<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Shared\Metafile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MetafileDrawingTest extends TestCase
{
    private const DIRECTORY = 'tests/data/Worksheet/Metafile/';

    /** @return array<string, array{string, string, string, int, int}> */
    public static function providerMetafiles(): array
    {
        return [
            'wmf' => ['metafile.wmf', Metafile::TYPE_WMF, 'wmf', 90, 60],
            'emf' => ['metafile.emf', Metafile::TYPE_EMF, 'emf', 120, 80],
            'emf+' => ['metafile_emfplus.emf', Metafile::TYPE_EMFPLUS, 'emf', 120, 80],
        ];
    }

    #[DataProvider('providerMetafiles')]
    public function testDrawing(string $file, string $type, string $extension, int $width, int $height): void
    {
        $drawing = new Drawing();
        $drawing->setPath(self::DIRECTORY . $file);

        self::assertTrue($drawing->isMetafile());
        self::assertSame($type, $drawing->getMetafileType());
        self::assertSame($extension, $drawing->getExtension());
        self::assertSame($width, $drawing->getImageWidth());
        self::assertSame($height, $drawing->getImageHeight());
        self::assertSame($width, $drawing->getWidth());
        self::assertSame($height, $drawing->getHeight());
        self::assertSame(IMAGETYPE_UNKNOWN, $drawing->getType());
        self::assertSame(file_get_contents(self::DIRECTORY . $file), $drawing->getContents());

        // Metafiles are converted to PNG when needed (comment background, ...)
        self::assertTrue($drawing->isSupportedForSave());
        self::assertSame(IMAGETYPE_PNG, $drawing->getImageTypeForSave());
        self::assertSame('.png', $drawing->getImageFileExtensionForSave());
        self::assertSame('image/png', $drawing->getImageMimeType());
        self::assertStringEndsWith('.png', $drawing->getMediaFilename());
    }

    public function testDrawingUnsupportedMetafile(): void
    {
        // The metafile can not be rendered, but its header gives its sizes
        $drawing = new Drawing();
        $drawing->setPath(self::DIRECTORY . 'metafile_unsupported.emf');

        self::assertTrue($drawing->isMetafile());
        self::assertSame(Metafile::TYPE_EMF, $drawing->getMetafileType());
        self::assertSame('emf', $drawing->getExtension());
        self::assertSame(120, $drawing->getImageWidth());
        self::assertSame(80, $drawing->getImageHeight());
        self::assertNull(Metafile::tryToPng($drawing->getContents()));
    }

    public function testContentsWithoutPath(): void
    {
        self::assertNull((new Drawing())->getContents());
    }

    public function testDrawingNotMetafile(): void
    {
        $drawing = new Drawing();
        $drawing->setPath('tests/data/Writer/XLSX/blue_square.png');

        self::assertFalse($drawing->isMetafile());
        self::assertNull($drawing->getMetafileType());
        self::assertSame('png', $drawing->getExtension());
    }

    public function testMetafileTypeResetBySetPath(): void
    {
        $drawing = new Drawing();
        $drawing->setPath(self::DIRECTORY . 'metafile.emf');
        self::assertTrue($drawing->isMetafile());
        $drawing->setPath('tests/data/Writer/XLSX/blue_square.png');
        self::assertFalse($drawing->isMetafile());
    }

    #[DataProvider('providerMetafiles')]
    public function testMemoryDrawing(string $file, string $type, string $extension, int $width, int $height): void
    {
        $drawing = MemoryDrawing::fromString((string) file_get_contents(self::DIRECTORY . $file));

        self::assertSame(MemoryDrawing::MIMETYPE_PNG, $drawing->getMimeType());
        self::assertSame(MemoryDrawing::RENDERING_PNG, $drawing->getRenderingFunction());
        $image = $drawing->getImageResource();
        self::assertNotNull($image);
        self::assertSame($width, imagesx($image));
        self::assertSame($height, imagesy($image));
    }

    public function testCommentBackground(): void
    {
        $spreadsheet = new Spreadsheet();
        $drawing = new Drawing();
        $drawing->setPath(self::DIRECTORY . 'metafile.emf');

        $comment = $spreadsheet->getActiveSheet()->getComment('A1');
        $comment->setBackgroundImage($drawing);
        self::assertTrue($comment->hasBackgroundImage());
        $comment->setSizeAsBackgroundImage();
        self::assertSame('90pt', $comment->getWidth());
        self::assertSame('60pt', $comment->getHeight());
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * A reader calls setPath() for each picture of the file which it reads.
     * setPath() must not render a metafile: the records of a hostile file can need much memory.
     */
    public function testDrawingDoesNotRenderMetafile(): void
    {
        // Placeable WMF, 100 x 100 units at 96 units per inch,
        // with one META_DIBCREATEPATTERNBRUSH record which declares a bitmap of 2 000 000 x 1 pixels
        $dib = pack('VllvvVVllVV', 40, 2000000, 1, 1, 24, 0, 0, 0, 0, 0, 0);
        $parameters = pack('vv', 5, 0) . $dib;
        $record = pack('Vv', intdiv(6 + strlen($parameters), 2), 0x0142) . $parameters;
        $body = $record . pack('Vv', 3, 0);
        $content = pack('Vvssssv', 0x9AC6CDD7, 0, 0, 0, 100, 100, 96) . pack('Vv', 0, 0)
            . pack('vvvVvVv', 1, 9, 0x0300, intdiv(18 + strlen($body), 2), 1, intdiv(strlen($record), 2), 0)
            . $body;
        $file = File::temporaryFilename();
        file_put_contents($file, $content);

        memory_reset_peak_usage();
        $before = memory_get_peak_usage();
        $drawing = new Drawing();
        $drawing->setPath($file);
        $used = memory_get_peak_usage() - $before;
        unlink($file);

        self::assertSame(Metafile::TYPE_WMF, $drawing->getMetafileType());
        self::assertSame(75, $drawing->getImageWidth());
        self::assertSame(75, $drawing->getImageHeight());
        self::assertLessThan(8 * 1024 * 1024, $used, 'setPath() rendered the metafile');
    }
}
