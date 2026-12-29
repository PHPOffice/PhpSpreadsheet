<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Html;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Html as HtmlWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlTableFormatTest extends TestCase
{
    private string $data = '';

    private function extractCell(string $coordinate): string
    {
        [$column, $row] = Coordinate::indexesFromString($coordinate);
        --$column;
        --$row;
        // extract row into $matches
        $match = preg_match('~<tr class="row' . $row . '".+?</tr>~s', $this->data, $matches);
        if ($match !== 1) {
            return 'unable to match row';
        }
        $rowData = $matches[0];
        // extract cell into $matches
        $match = preg_match('~<td class="column' . $column . ' .+?</td>~s', $rowData, $matches);
        if ($match !== 1) {
            return 'unable to match column';
        }

        return $matches[0];
    }

    public function testHtmlTableFormatOutput(): void
    {
        $file = 'samples/templates/TableFormat.xlsx';
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($file);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setTableFormats(true);
        self::assertTrue($writer->getTableFormats());
        $this->data = $writer->generateHtmlAll();
        $spreadsheet->disconnectWorksheets();
        $expectedMatches = [
            ['J1', 'background-color:#145F82;">Sep<', 'table style for header row cell J1'],
            ['J2', 'background-color:#C0E4F5;">110<', 'table style for cell J2'],
            ['I3', 'background-color:#82CAEB;">70<', 'table style for cell I3'],
            ['J3', 'background-color:#82CAEB;">70<', 'table style for cell J3'], // as conditional calculations are off
            ['K3', 'background-color:#82CAEB;">70<', 'table style for cell K3'],
            ['J4', 'background-color:#C0E4F5;">1<', 'table style for cell J4'],
            ['J5', 'background-color:#82CAEB;">1<', 'table style for cell J5'],
        ];
        foreach ($expectedMatches as $expected) {
            [$coordinate, $expectedString, $message] = $expected;
            $string = $this->extractCell($coordinate);
            self::assertStringContainsString($expectedString, $string, $message);
        }
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{bool, bool, bool, ?bool, bool}> */
    public static function providerSkipStyleExport(): array
    {
        return [
            'all formats disabled' => [true, true, false, null, false],
            'formats enabled without tables or rules' => [false, false, true, null, true],
            'builtin styles enabled without tables' => [false, false, false, true, false],
            'only conditional formatting enabled on a sheet with just a table' => [true, false, false, null, true],
            'only table formatting enabled on a sheet with just a rule' => [false, true, true, null, false],
        ];
    }

    #[DataProvider('providerSkipStyleExport')]
    public function testSkipStyleExport(
        bool $hasTable,
        bool $hasRule,
        bool $tableFormats,
        ?bool $tableFormatsBuiltin,
        bool $conditionalFormatting
    ): void {
        $spreadsheet = $this->getMockBuilder(Spreadsheet::class)
            ->onlyMethods(['getCellXfSupervisor'])
            ->getMock();
        $supervisor = $this->getMockBuilder(\PhpOffice\PhpSpreadsheet\Style\Style::class)
            ->setConstructorArgs([true])
            ->onlyMethods(['exportArray1'])
            ->getMock();
        $supervisor->bindParent($spreadsheet);
        $spreadsheet->method('getCellXfSupervisor')->willReturn($supervisor);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Year', 'Sales'], [2025, 125]]);
        if ($hasTable) {
            $sheet->addTable(new Table('A1:B2', 'Sales_Data'));
        }
        if ($hasRule) {
            $rule = new Conditional();
            $rule->setConditionType(Conditional::CONDITION_CELLIS)
                ->setOperatorType(Conditional::OPERATOR_GREATERTHAN)
                ->addCondition('100');
            $rule->getStyle()->getFont()->setItalic(true);
            $sheet->setConditionalStyles('B2', [$rule]);
        }
        $sheet->getStyle('B2')->getFont()->setBold(true);
        $sheet->setSelectedCells('A1');
        $writer = new HtmlWriter($spreadsheet);
        $writer->setUseInlineCss(true);
        $writer->setTableFormats($tableFormats, $tableFormatsBuiltin);
        $writer->setConditionalFormatting($conditionalFormatting);

        $supervisor->expects(self::never())->method('exportArray1');
        $html = $writer->generateHtmlAll();
        self::assertSame('A1', $sheet->getSelectedCells());
        self::assertMatchesRegularExpression('/<td [^>]*font-weight:bold[^>]*>125<\/td>/', $html);
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{bool, ?bool}> */
    public static function providerBuiltinApplied(): array
    {
        return [
            'default for unstyled tables' => [true, null],
            'only builtin styles' => [false, true],
        ];
    }

    #[DataProvider('providerBuiltinApplied')]
    public function testBuiltinApplied(bool $tableFormats, ?bool $tableFormatsBuiltin): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $dataArray = [
            ['Year', 'Quarter', 'Country', 'Sales'],
            ['2010', 'Q1', 'United States', 790],
            ['2010', 'Q2', 'United States', 730],
            ['2010', 'Q3', 'United States', 860],
            ['2010', 'Q4', 'United States', 850],
        ];
        $sheet->fromArray($dataArray);
        $table = new Table('A1:D5', 'Sales_Data');
        $tableStyle = new TableStyle();
        $tableStyle->setTheme(TableStyle::TABLE_STYLE_MEDIUM2);
        $tableStyle->setShowRowStripes(true);
        $tableStyle->setShowColumnStripes(true);
        $tableStyle->setShowFirstColumn(true);
        $tableStyle->setShowLastColumn(true);
        $table->setStyle($tableStyle);
        $sheet->addTable($table);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setTableFormats($tableFormats, $tableFormatsBuiltin);
        $this->data = $writer->generateHtmlAll();
        $expectedMatches = [
            ['A1', '<td class="column0 style0 s" style="color:#FFFFFF;background-color:#000000;">Year</td>', 'table style for header row cell A1'],
            ['B2', '<td class="column1 style0 s" style="color:#000000;background-color:#D9D9D9;">Q1</td>', 'table style for cell B2'],
            ['C3', '<td class="column2 style0 s">United States</td>', 'table style for cell C3'],
        ];
        foreach ($expectedMatches as $expected) {
            [$coordinate, $expectedString, $message] = $expected;
            $string = $this->extractCell($coordinate);
            self::assertStringContainsString($expectedString, $string, $message);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testBuiltinNotApplied(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $dataArray = [
            ['Year', 'Quarter', 'Country', 'Sales'],
            ['2010', 'Q1', 'United States', 790],
            ['2010', 'Q2', 'United States', 730],
            ['2010', 'Q3', 'United States', 860],
            ['2010', 'Q4', 'United States', 850],
        ];
        $sheet->fromArray($dataArray);
        $table = new Table('A1:D5', 'Sales_Data');
        $tableStyle = new TableStyle();
        $tableStyle->setTheme(TableStyle::TABLE_STYLE_MEDIUM2);
        $tableStyle->setShowRowStripes(true);
        $tableStyle->setShowColumnStripes(true);
        $tableStyle->setShowFirstColumn(true);
        $tableStyle->setShowLastColumn(true);
        $table->setStyle($tableStyle);
        $sheet->addTable($table);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setTableFormats(true, false); // format styled tables but not unstyled
        $this->data = $writer->generateHtmlAll();
        $expectedMatches = [
            ['A1', '<td class="column0 style0 s">Year</td>', 'table style for header row cell A1'],
            ['B2', '<td class="column1 style0 s">Q1</td>', 'table style for cell B2'],
            ['C3', '<td class="column2 style0 s">United States</td>', 'table style for cell C3'],
        ];
        foreach ($expectedMatches as $expected) {
            [$coordinate, $expectedString, $message] = $expected;
            $string = $this->extractCell($coordinate);
            self::assertStringContainsString($expectedString, $string, $message);
        }
        $spreadsheet->disconnectWorksheets();
    }
}
