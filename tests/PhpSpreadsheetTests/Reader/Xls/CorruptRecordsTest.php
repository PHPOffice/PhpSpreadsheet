<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Files made by mutating single BIFF records of a valid workbook.
 * Before, these hung (negative Escher record length), or failed with
 * TypeError/Error/DivisionByZeroError instead of a PhpSpreadsheet Exception.
 */
class CorruptRecordsTest extends TestCase
{
    /** @return string[][] */
    public static function providerFiles(): array
    {
        $dir = 'tests/data/Reader/XLS/corrupt/';

        return [
            'escher record length above 2^31' => [$dir . 'escher-negative-length.xls'],
            'sheet name with unknown BIFF version' => [$dir . 'boundsheet-unknown-biff.xls'],
            'defined name scope out of range' => [$dir . 'name-scope-out-of-range.xls'],
            'pane record without window2' => [$dir . 'pane-without-window2.xls'],
            'zoom with zero denominator' => [$dir . 'zoom-zero-denominator.xls'],
            'blip store index out of range' => [$dir . 'bse-index-out-of-range.xls'],
        ];
    }

    #[DataProvider('providerFiles')]
    public function testCorruptFile(string $filename): void
    {
        // iconv reports truncated multibyte names as notices
        set_error_handler(static fn (): bool => true, E_NOTICE);

        try {
            $reader = new Xls();
            $spreadsheet = $reader->load($filename);
            self::assertGreaterThanOrEqual(1, $spreadsheet->getSheetCount());
            $spreadsheet->disconnectWorksheets();
        } catch (SpreadsheetException $e) {
            self::assertNotSame('', $e->getMessage());
        } finally {
            restore_error_handler();
        }
    }
}
