<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\ReferenceHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReferenceHelperSheetNameTest extends TestCase
{
    private function update(
        string $formula,
        string $worksheetName = 'Sheet 1',
        int $numberOfColumns = 0,
        int $numberOfRows = 1
    ): string {
        return ReferenceHelper::getInstance()->updateFormulaReferences(
            $formula,
            'A1',
            $numberOfColumns,
            $numberOfRows,
            $worksheetName
        );
    }

    /** @return array<string, array{string, string, bool}> */
    public static function providerSupportedSheetPrefixes(): array
    {
        return [
            'quoted space' => ['Sheet 1', 'Sheet 1', true],
            'escaped apostrophes' => ["O'Brien's", "O'Brien's", true],
            'ASCII case' => ['Sheet1', 'SHEET1', false],
            'Unicode case' => ['Résumé', 'RÉSUMÉ', true],
            'expanding Unicode case' => ['Straße', 'STRASSE', true],
            'combining mark' => ["Cafe\u{0301}", "Cafe\u{0301}", false],
            'dollar sign' => ['Sales$', 'Sales$', false],
            'currency symbol' => ['Sales€', 'Sales€', false],
            'emoji' => ['📊', '📊', false],
            'unquoted punctuation' => ['Data;)}#"', 'Data;)}#"', false],
            'double quote' => ['She"et', 'She"et', true],
            'both quote types' => ["She\"et's", "She\"et's", true],
        ];
    }

    #[DataProvider('providerSupportedSheetPrefixes')]
    public function testSupportedSheetPrefixes(string $title, string $sourceTitle, bool $quoted): void
    {
        $source = $quoted ? "'" . str_replace("'", "''", $sourceTitle) . "'" : $sourceTitle;
        $destination = $quoted ? "'" . str_replace("'", "''", $title) . "'" : $title;
        foreach (['A1' => 'B2', 'A1:B2' => 'B2:C3', '3:5' => '4:6', 'C:E' => 'D:F'] as $from => $to) {
            self::assertSame($destination . '!' . $to, $this->update($source . '!' . $from, $title, 1, 1));
            self::assertSame($source . '!' . $from, $this->update($source . '!' . $from, 'Unrelated', 1, 1));
        }
    }

    public function testRowInsertionWithQuotesInSheetTitle(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $title = "She\"et's";
        $prefix = "'" . str_replace("'", "''", $title) . "'";
        $sheet->setTitle($title);
        $sheet->setCellValue('B1', 7);
        $sheet->setCellValue('D1', '=SUM(' . $prefix . '!B1)&"A1"');

        try {
            $sheet->insertNewRowBefore(1);
            self::assertSame('=SUM(' . $prefix . '!B2)&"A1"', $sheet->getCell('D2')->getValue());
            self::assertSame('7A1', $sheet->getCell('D2')->getCalculatedValue());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /** @return array<string, array{0: string, 1?: string, 2?: string}> */
    public static function providerTokenContexts(): array
    {
        return [
            'quoted sheet and escaped string literal' => [
                '="She""et!A1"&SUM(\'She"et\'!A1)&"A1"', '="She""et!A1"&SUM(\'She"et\'!A2)&"A1"', 'She"et',
            ],
            'unterminated string' => ['A1&"A1', 'A2&"A1'],
            'unpaired apostrophe' => ["A1+'Sheet 1!B2", "A2+'Sheet 1!B2", 'Sheet 1'],
            'indexed external workbook' => ['[1]Sheet1!A1'],
            'quoted external workbook' => ["'[1]Sheet1'!A1"],
            'filename workbook' => ['[Book.xlsx]Sheet1!A1'],
            'foreign sheet with common suffix' => ['ΣSheet1!A1'],
            'sheet separator in filename' => ['[Other-SHEET1!copy.xlsx]Else!B1+Sheet1!A1', '[Other-SHEET1!copy.xlsx]Else!B1+Sheet1!A2'],
            'two ranges with the same start' => ['=A1:B2+A1:C3', '=A2:B3+A2:C4'],
            'functions and a same-spelled cell' => ['=LOG10 (A1)+LOG10+BIN2DEC(A1)', '=LOG10 (A2)+LOG11+BIN2DEC(A2)'],
            'complete identifiers' => ['=A1_name+📊A1+A1📊+A1', '=A1_name+📊A1+A1📊+A2'],
            'out-of-grid names' => ['=XFE1+A0+A1', '=XFE1+A0+A2'],
            'named range endpoints' => ['=A1:A1_Name+Rate:B2+A1:ZZZ1', '=A2:A1_Name+Rate:B3+A2:ZZZ1'],
            'range and a shared scalar' => ['=SUM(A1:B2)+A1', '=SUM(A2:B3)+A2'],
            'cell calls and another sheet' => ['=A1(1)+Other!AA1(1)+A1', '=A2(1)+Other!AA1(1)+A2'],
            'structured headers' => [
                "=SUM(Table1[A1],Table1[[#All],[B2]],Table1[A1']B2])+A1",
                "=SUM(Table1[A1],Table1[[#All],[B2]],Table1[A1']B2])+A2",
            ],
            'opaque other-sheet title' => ["='Other-Sheet1!A1'!B1+Sheet1!A1", "='Other-Sheet1!A1'!B1+Sheet1!A2"],
            'cell-shaped sheet title' => ['=A1!B1+A1', '=A1!B1+A2'],
            'backslash in defined name' => ['=\Rate+A1', '=\Rate+A2'],
            'backslashes in external path' => ["='C:\\Books\\[Book.xlsx]Sheet1'!A1+A1", "='C:\\Books\\[Book.xlsx]Sheet1'!A1+A2"],
        ];
    }

    #[DataProvider('providerTokenContexts')]
    public function testTokenBoundaries(string $formula, ?string $expected = null, string $worksheetName = 'Sheet1'): void
    {
        self::assertSame($expected ?? $formula, $this->update($formula, $worksheetName));
    }

    public function testSameCoordinateWithDifferentQualifiers(): void
    {
        foreach (['A1' => 'B2', 'A1:B2' => 'B2:C3', '3:5' => '4:6', 'C:E' => 'D:F'] as $old => $new) {
            $formula = "='Sheet1'!{$old}+Sheet1!{$old}+{$old}";
            $expected = "='Sheet1'!{$new}+Sheet1!{$new}+{$new}";
            self::assertSame($expected, $this->update($formula, 'Sheet1', 1, 1));
        }
    }

    public function testDeletingRangeEndpointThatAlsoOccursAsASingleCell(): void
    {
        self::assertSame('=Rate:C2+C3', ReferenceHelper::getInstance()->updateFormulaReferences('=Rate:C3+C3', 'A4', 0, -1, 'Sheet1', true));
    }

    /** @return array<string, array{string}> */
    public static function providerLongNonReferenceRuns(): array
    {
        return [
            'word' => [str_repeat('a', 8000)],
            'word and unpaired quote' => [str_repeat('a', 8000) . "'"],
            'currency symbols' => [str_repeat('€', 8000)],
            'malformed workbook prefixes' => [str_repeat('[+', 4000)],
        ];
    }

    #[DataProvider('providerLongNonReferenceRuns')]
    public function testLongNonReferenceRuns(string $formula): void
    {
        self::assertSame($formula, $this->update($formula));
    }

    /** @return array<string, array{string, string}> */
    public static function providerFormulaContents(): array
    {
        return [
            'ASCII' => ['', 'a'],
            'Unicode' => ['', 'é'],
            'ASCII with leading equals' => ['=', 'a'],
            'Unicode with leading equals' => ['=', 'é'],
        ];
    }

    #[DataProvider('providerFormulaContents')]
    public function testFormulaLengthLimit(string $prefix, string $character): void
    {
        $formula = $prefix . str_repeat($character, 8192);
        self::assertSame($formula, $this->update($formula));

        $this->expectException(SpreadsheetException::class);
        $this->expectExceptionMessage('Formula exceeds the maximum supported length');
        $this->update($formula . $character);
    }
}
