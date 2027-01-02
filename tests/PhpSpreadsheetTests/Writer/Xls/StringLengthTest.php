<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Lengths and positions of strings are counted in UTF-16 code units.
 */
class StringLengthTest extends AbstractFunctional
{
    public function testSheetTitle(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle("\u{1f600} Sales");
        $spreadsheet->createSheet()->setTitle('Second');
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        self::assertSame(["\u{1f600} Sales", 'Second'], $reloaded->getSheetNames());
        $reloaded->disconnectWorksheets();
    }

    public function testRichText(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $richText = new RichText();
        $richText->createText("\u{1f600}\u{1f600} plain ");
        $richText->createTextRun("bold \u{1f600}")->getFont()?->setBold(true);
        $richText->createText(' end');
        $sheet->getCell('A1')->setValue($richText);
        $sheet->getCell('A2')->setValue('next');
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        $sheet = $reloaded->getActiveSheet();
        $richText = $sheet->getCell('A1')->getValue();
        self::assertInstanceOf(RichText::class, $richText);
        $actual = [];
        foreach ($richText->getRichTextElements() as $element) {
            $actual[] = [$element->getText(), (bool) $element->getFont()?->getBold()];
        }
        self::assertSame(
            [["\u{1f600}\u{1f600} plain ", false], ["bold \u{1f600}", true], [' end', false]],
            $actual
        );
        self::assertSame('next', $sheet->getCell('A2')->getValue());
        $reloaded->disconnectWorksheets();
    }

    public function testDefinedName(): void
    {
        // U+20BB7, a letter used in Japanese names
        $name = "\u{20bb7}_total";
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $spreadsheet->addNamedRange(new NamedRange($name, $sheet, '$B$2:$C$3'));
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        $namedRange = $reloaded->getNamedRange($name);
        self::assertNotNull($namedRange);
        self::assertSame('$B$2:$C$3', $namedRange->getValue());
        $reloaded->disconnectWorksheets();
    }

    #[DataProvider('providerFormulaText')]
    public function testFormulaText(string $text): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', '=LEN("' . $text . '")');
        $sheet->setCellValue('A2', 'next');
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        $sheet = $reloaded->getActiveSheet();
        self::assertSame('=LEN("' . $text . '")', $sheet->getCell('A1')->getValue());
        self::assertSame('next', $sheet->getCell('A2')->getValue());
        $reloaded->disconnectWorksheets();
    }

    public static function providerFormulaText(): array
    {
        return [
            'ASCII, maximum length' => [str_repeat('a', 255)],
            'outside BMP' => ["a\u{1f600}b"],
            'Hangul, more than 255 bytes' => [str_repeat("\u{ac00}", 86)],
            'Hangul, maximum length' => [str_repeat("\u{ac00}", 255)],
        ];
    }

    public function testFormulaTextTooLong(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', '=ISTEXT("' . str_repeat("\u{1f600}", 128) . '")');
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        // the writer stores the result if it cannot store the formula
        self::assertTrue($reloaded->getActiveSheet()->getCell('A1')->getValue());
        $reloaded->disconnectWorksheets();
    }
}
