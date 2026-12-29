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
     * @param array{table: bool, tableFormats: bool, conditionalFormatting: bool} $params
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
        $this->writer->setTableFormats($params['tableFormats']);
        $this->writer->setConditionalFormatting($params['conditionalFormatting']);
    }

    /**
     * @return array<string, array{table: bool, tableFormats: bool, conditionalFormatting: bool}>
     */
    public function provideSheets(): array
    {
        return [
            'no table' => ['table' => false, 'tableFormats' => false, 'conditionalFormatting' => false],
            'table with formatting disabled' => ['table' => true, 'tableFormats' => false, 'conditionalFormatting' => false],
            'formats enabled without tables or rules' => ['table' => false, 'tableFormats' => true, 'conditionalFormatting' => true],
            'table with only conditional formatting enabled' => ['table' => true, 'tableFormats' => false, 'conditionalFormatting' => true],
            'table with formatting enabled' => ['table' => true, 'tableFormats' => true, 'conditionalFormatting' => false],
        ];
    }

    /**
     * @param array{table: bool, tableFormats: bool, conditionalFormatting: bool} $params
     */
    public function benchGenerateHtml(array $params): void
    {
        $this->writer->generateHtmlAll();
    }
}
