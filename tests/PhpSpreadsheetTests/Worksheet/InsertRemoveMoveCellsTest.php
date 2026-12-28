<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use DateInterval;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache3;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InsertRemoveMoveCellsTest extends TestCase
{
    protected function tearDown(): void
    {
        Settings::setCache(null);
    }

    private static function populate(Worksheet $sheet): void
    {
        $sheet->setCellValue('A1', 'heading');
        $sheet->setCellValue('A2', 12.5);
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->setCellValue('A3', true);
        $sheet->setCellValue('A4', 'text');
        $sheet->getCell('A4')->getHyperlink()->setUrl('https://example.com/');
        $sheet->setCellValueExplicit('A5', '=quoted', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A6', '#N/A', DataType::TYPE_ERROR);
        $sheet->setCellValue('B2', '=A2*2');
        $sheet->setCellValue('B3', '=SUM(A2:A3)');
        $richText = new RichText();
        $richText->createTextRun('rich');
        $sheet->setCellValue('B4', $richText);
    }

    private static function check(Worksheet $sheet, int $offset): void
    {
        $row = fn (int $original): int => $original + $offset;
        self::assertSame(12.5, $sheet->getCell('A' . $row(2))->getValue());
        self::assertTrue($sheet->getStyle('A' . $row(2))->getFont()->getBold());
        self::assertTrue($sheet->getCell('A' . $row(3))->getValue());
        self::assertSame('text', $sheet->getCell('A' . $row(4))->getValue());
        self::assertSame('https://example.com/', $sheet->getCell('A' . $row(4))->getHyperlink()->getUrl());
        self::assertSame('=quoted', $sheet->getCell('A' . $row(5))->getValue());
        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('A' . $row(5))->getDataType());
        self::assertTrue($sheet->getStyle('A' . $row(5))->getQuotePrefix());
        self::assertSame('#N/A', $sheet->getCell('A' . $row(6))->getValue());
        self::assertSame('=A' . $row(2) . '*2', $sheet->getCell('B' . $row(2))->getValue());
        self::assertSame('=SUM(A' . $row(2) . ':A' . $row(3) . ')', $sheet->getCell('B' . $row(3))->getValue());
        self::assertSame(25.0, $sheet->getCell('B' . $row(2))->getCalculatedValue());
        self::assertSame('rich', (string) $sheet->getCell('B' . $row(4)));
        self::assertSame($row(6), $sheet->getHighestDataRow());
    }

    /** @return array<string, array{bool}> */
    public static function providerCache(): array
    {
        return ['default cache' => [false], 'cache which serializes cells' => [true]];
    }

    #[DataProvider('providerCache')]
    public function testInsertAndRemoveRows(bool $serialize): void
    {
        if ($serialize) {
            Settings::setCache(new class () extends SimpleCache3 {
                public function get(string $key, mixed $default = null): mixed
                {
                    $value = parent::get($key);

                    return is_string($value) ? unserialize($value) : $default;
                }

                public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
                {
                    return parent::set($key, serialize($value), $ttl);
                }
            });
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        self::populate($sheet);
        $sheet->insertNewRowBefore(2, 3);
        self::check($sheet, 3);
        self::assertNull($sheet->getCell('A2')->getValue());
        $sheet->removeRow(2, 3);
        self::check($sheet, 0);
        self::assertSame('heading', $sheet->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRemoveMoreRowsThanExist(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1], [2], [3], [4]]);
        $sheet->removeRow(3, 50);
        self::assertSame([[1], [2]], $sheet->toArray(null, false, false));
        $sheet->removeRow(10, 2);
        self::assertSame([[1], [2]], $sheet->toArray(null, false, false));
        $spreadsheet->disconnectWorksheets();
    }
}
