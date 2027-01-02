<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Ods;

use PhpOffice\PhpSpreadsheet\Reader\Ods as OdsReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods as OdsWriter;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Content;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class LongDurationTest extends TestCase
{
    private int $calendar;

    private string $filename = '';

    protected function setUp(): void
    {
        $this->calendar = Date::getExcelCalendar();
    }

    protected function tearDown(): void
    {
        Date::setExcelCalendar($this->calendar);
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    #[DataProvider('durationProvider')]
    public function testWriter(string $expected, float|int|string $value, string $format): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue($value);
        $sheet->getStyle('A1')->getNumberFormat()->setFormatCode($format);
        $content = (new Content(new OdsWriter($spreadsheet)))->write();
        $spreadsheet->disconnectWorksheets();

        self::assertStringContainsString(' office:value-type="time" office:time-value="' . $expected . '"', $content);
    }

    public function testWriterNegativeText(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(-130805 / 86400);
        $sheet->getStyle('A1')->getNumberFormat()->setFormatCode('h:mm');
        $content = (new Content(new OdsWriter($spreadsheet)))->write();
        $spreadsheet->disconnectWorksheets();

        self::assertStringContainsString('<text:p>-36:20:05</text:p>', $content);
    }

    /** @return array<string, array{string, float|int|string, string}> */
    public static function durationProvider(): array
    {
        return [
            'under a day' => ['PT10H15M01S', 36901 / 86400, '[hh]:mm:ss'],
            'one day' => ['PT24H00M00S', 1, '[h]:mm:ss'],
            'day and a half' => ['PT36H00M00S', 1.5, '[hh]:mm:ss'],
            'three digits' => ['PT168H30M00S', 168.5 / 24, '[h]:mm'],
            'four digits' => ['PT1000H00M00S', 1000 / 24, '[h]:mm:ss'],
            'formula' => ['PT40H00M00S', '=5*8/24', '[h]:mm'],
            'negative' => ['-PT36H20M05S', -130805 / 86400, '[hh]:mm:ss'],
            'date and time showing only the time' => ['PT1080018H00M00S', 45000.75, 'h:mm'],
            'rounded up to the hour' => ['PT01H00M00S', 0.041666, 'h:mm'],
        ];
    }

    #[DataProvider('timeValueProvider')]
    public function testReader(float $expectedHours, string $timeValue): void
    {
        foreach ([Date::CALENDAR_WINDOWS_1900, Date::CALENDAR_MAC_1904] as $calendar) {
            Date::setExcelCalendar($calendar);
            $spreadsheet = (new OdsReader())->load($this->createFile($timeValue));
            $value = $spreadsheet->getActiveSheet()->getCell('A1')->getValue();
            $spreadsheet->disconnectWorksheets();

            self::assertIsFloat($value);
            self::assertEqualsWithDelta($expectedHours, $value * 24, 1.0E-9, "calendar $calendar");
        }
    }

    /** @return array<string, array{float, string}> */
    public static function timeValueProvider(): array
    {
        return [
            'under a day' => [8.25, 'PT08H15M00S'],
            'one day' => [24.0, 'PT24H00M00S'],
            'under two days' => [47.75, 'PT47H45M00S'],
            'two days' => [48.0, 'PT48H00M00S'],
            'a week' => [168.5, 'PT168H30M00S'],
            'after the 1900 leap day' => [1464.0, 'PT1464H00M00S'],
            'negative' => [-60.0, '-PT60H00M00S'],
        ];
    }

    /** The cell is marked up as LibreOffice does it. */
    private function createFile(string $timeValue): string
    {
        if ($this->filename === '') {
            $this->filename = File::temporaryFilename();
        }
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->getCell('A1')->setValue(987654);
        (new OdsWriter($spreadsheet))->save($this->filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        $zip->open($this->filename);
        $content = str_replace(
            'office:value-type="float" office:value="987654"',
            'office:value-type="time" office:time-value="' . $timeValue . '"',
            (string) $zip->getFromName('content.xml'),
            $count
        );
        self::assertSame(1, $count);
        $zip->addFromString('content.xml', $content);
        $zip->close();

        return $this->filename;
    }
}
