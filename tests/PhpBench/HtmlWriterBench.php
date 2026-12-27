<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetPhpBench;

use PhpBench\Attributes as Bench;
use PhpOffice\PhpSpreadsheet\Writer\Html;

#[Bench\BeforeMethods('setUp')]
#[Bench\ParamProviders('provideSheets')]
#[Bench\Groups(['writer'])]
class HtmlWriterBench
{
    private Html $writer;

    /**
     * @param array{table: bool} $params
     */
    public function setUp(array $params): void
    {
        $spreadsheet = SheetFactory::create(200, 20);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('A1:T1')->getFont()->setBold(true);
        $sheet->getStyle('B2:B200')->getNumberFormat()->setFormatCode('0.00');
        if ($params['table']) {
            $sheet->addTable(new \PhpOffice\PhpSpreadsheet\Worksheet\Table('A1:T200', 'Data'));
        }

        $this->writer = new Html($spreadsheet);
    }

    /**
     * @return array<string, array{table: bool}>
     */
    public function provideSheets(): array
    {
        return [
            'no table' => ['table' => false],
            'table with formatting disabled' => ['table' => true],
        ];
    }

    /**
     * @param array{table: bool} $params
     */
    public function benchGenerateHtml(array $params): void
    {
        $this->writer->generateHtmlAll();
    }
}
