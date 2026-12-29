<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * Some applications write absolute targets (/xl/drawings/...) in the relationships.
 */
class AbsoluteCommentTargetsTest extends TestCase
{
    private const RELATIONSHIPS = 'xl/worksheets/_rels/sheet1.xml.rels';

    private string $infile = '';

    private string $outfile = '';

    protected function tearDown(): void
    {
        foreach ([$this->infile, $this->outfile] as $file) {
            if ($file !== '') {
                unlink($file);
            }
        }
        $this->infile = $this->outfile = '';
    }

    public function testAbsoluteTargets(): void
    {
        $spreadsheet = new Spreadsheet();
        $comment = $spreadsheet->getActiveSheet()->getComment('B2');
        $comment->getText()->createText('A comment');
        $comment->setWidth('300pt')->setHeight('150pt')->setVisible(true);
        $comment->getFillColor()->setRGB('FF0000');
        $this->infile = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->infile);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->infile));
        $relationships = str_replace('Target="../', 'Target="/xl/', (string) $zip->getFromName(self::RELATIONSHIPS), $count);
        self::assertSame(2, $count, 'comments and VML drawing');
        $zip->addFromString(self::RELATIONSHIPS, $relationships);
        $zip->close();

        $loaded = (new XlsxReader())->load($this->infile);
        self::assertComment($loaded);
        $this->outfile = File::temporaryFilename();
        (new XlsxWriter($loaded))->save($this->outfile);
        $loaded->disconnectWorksheets();

        $reloaded = (new XlsxReader())->load($this->outfile);
        self::assertComment($reloaded);
        $reloaded->disconnectWorksheets();
    }

    private static function assertComment(Spreadsheet $spreadsheet): void
    {
        $comment = $spreadsheet->getActiveSheet()->getComment('B2');
        self::assertSame('A comment', $comment->getText()->getPlainText());
        self::assertSame('300pt', $comment->getWidth());
        self::assertSame('150pt', $comment->getHeight());
        self::assertTrue($comment->getVisible());
        self::assertSame('FF0000', $comment->getFillColor()->getRGB());
    }
}
