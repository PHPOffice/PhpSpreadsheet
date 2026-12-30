<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Html;

use PhpOffice\PhpSpreadsheet\Reader\Html;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html as HtmlWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlInlineSpaceTest extends TestCase
{
    #[DataProvider('providerCell')]
    public function testSpacesInCell(string|int $expected, string $html): void
    {
        $reader = new Html();
        $spreadsheet = $reader->loadFromString("<table><tr><td>$html</td><td>next</td></tr></table>");
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame($expected, $sheet->getCell('A1')->getValue());
        self::assertSame('next', $sheet->getCell('B1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerCell(): array
    {
        return [
            'space around bold' => ['Hello big world', 'Hello <b>big</b> world'],
            'space around link' => ['see this page', 'see <a href="https://example.com">this</a> page'],
            'space inside elements' => ['a b c', '<span>a </span><b>b</b><span> c</span>'],
            'only a space between elements' => ['a b', '<b>a</b> <i>b</i>'],
            'line break in source' => ['a b c', "a\n    <b>b</b>\n    c"],
            'spaces collapse across elements' => ['a b c', 'a <b> b </b> c'],
            'no space' => ['abc', 'a<b>b</b>c'],
            'space at start and end' => ['a b', "\n  <b> a </b> b \n "],
            'number stays number' => [5, "\n  <span> 5 </span>\n  <span></span>\n"],
            'space around br' => ["a\nb", 'a <br> b'],
            'space between paragraphs' => ["a\nb", '<p> a </p> <p> b </p>'],
            'space between list items' => ["a\nb", "<ul>\n <li> a </li>\n <li> b </li>\n</ul>"],
            'non-breaking space is kept' => ["a\u{a0} b", 'a&nbsp; <b>b</b>'],
            'only a non-breaking space between elements' => ['a b', '<b>a</b> &nbsp; <b>b</b>'],
            'zero before an empty paragraph stays number' => [0, "\n  0\n  <p></p>\n"],
        ];
    }

    #[DataProvider('providerNumberWithSpace')]
    public function testNumberWithSpaceIsText(string $expected, string $html): void
    {
        $reader = new Html();
        $spreadsheet = $reader->loadFromString("<table><tr><td>$html</td></tr></table>");
        self::assertSame($expected, $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerNumberWithSpace(): array
    {
        return [
            'thousands' => ['1 000', '<b>1</b> 000'],
            'sign' => ['- 5', '<span>-</span> 5'],
        ];
    }

    public function testCellWithOnlySpacesIsEmpty(): void
    {
        $reader = new Html();
        $spreadsheet = $reader->loadFromString('<table><tr><td> &nbsp; </td><td> <b> </b> </td><td>next</td></tr></table>');
        self::assertSame([[null, null, 'next']], $spreadsheet->getActiveSheet()->toArray());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSpacesOutsideTable(): void
    {
        $reader = new Html();
        $spreadsheet = $reader->loadFromString(
            "<html><head><title> My <!-- --> title </title></head><body>\n<h1> A <i>big</i> title </h1>\n<p>one <b>two</b></p>\n</body></html>"
        );
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('My title', $sheet->getTitle());
        self::assertSame([['A big title'], ['one two']], $sheet->toArray());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRichTextWrittenByHtmlWriter(): void
    {
        $spreadsheetOut = new Spreadsheet();
        $richText = new RichText();
        $richText->createText('Total: ');
        $richText->createTextRun('12')->getFontOrThrow()->setBold(true);
        $richText->createText(' items');
        $spreadsheetOut->getActiveSheet()->setCellValue('A1', $richText);
        $html = (new HtmlWriter($spreadsheetOut))->generateHtmlAll();
        $spreadsheetOut->disconnectWorksheets();

        $spreadsheet = (new Html())->loadFromString($html);
        self::assertSame('Total: 12 items', $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }
}
