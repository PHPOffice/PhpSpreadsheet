<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Chart\BoxWhisker;
use PhpOffice\PhpSpreadsheet\Chart\BoxWhiskerSeries;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReferenceHelperChartTest extends TestCase
{
    public function testChartOnAnotherSheetFollowsItsSource(): void
    {
        $spreadsheet = new Spreadsheet();
        $data = $spreadsheet->getActiveSheet()->setTitle('My Data');
        $data->fromArray([['Month', 'Sales'], ['Jan', 23], ['Feb', 52]], null, 'A2');
        $summary = $spreadsheet->createSheet()->setTitle('Summary');
        $prefix = "'My Data'!";
        $title = (new Title())->setCellReference($prefix . '$B$2');
        $label = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $prefix . '$B$2');
        $categories = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $prefix . '$A$3:$A$4');
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $prefix . '$B$3:$B$4');
        $series = new DataSeries(DataSeries::TYPE_LINECHART, null, [0], [$label], [$categories], [$values]);
        $summary->addChart(new Chart('Sales', $title, null, new PlotArea(null, [$series])));

        $data->insertNewRowBefore(2);
        $data->insertNewColumnBefore('A');
        self::assertSame($prefix . '$C$3', $title->getCellReference());
        self::assertSame($prefix . '$C$3', $label->getDataSource());
        self::assertSame($prefix . '$B$4:$B$5', $categories->getDataSource());
        self::assertSame($prefix . '$C$4:$C$5', $values->getDataSource());

        $spreadsheet->disconnectWorksheets();
    }

    public function testSharedCategoriesMoveOnceAndOnlyOnTheirOwnSheet(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $other = $spreadsheet->createSheet()->setTitle('Other');
        $categories = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, 'B2:B4');
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, 'Other!C2:C4');
        $sizes = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, '$D$2:$D$4');
        $series = new DataSeries(DataSeries::TYPE_BUBBLECHART, null, [0, 1], [], [$categories, $categories], [$values, new DataSeriesValues()]);
        $series->setPlotBubbleSizes([$sizes]);
        $sheet->addChart(new Chart('Bubbles', null, null, new PlotArea(null, [$series])));

        $sheet->insertNewRowBefore(2);
        self::assertSame('B3:B5', $categories->getDataSource());
        self::assertSame('$D$3:$D$5', $sizes->getDataSource());
        self::assertSame('Other!C2:C4', $values->getDataSource());
        $other->insertNewColumnBefore('B');
        self::assertSame('B3:B5', $categories->getDataSource());
        self::assertSame('Other!D2:D4', $values->getDataSource());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRemovingRowsAndColumnsFromBoxWhiskerSource(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Data');
        $sheet->fromArray([['Month', 'Sales'], ['Jan', 23], ['Feb', 52]], null, 'B2');
        $label = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Data!$C$2');
        $categories = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Data!$B$3:$B$4');
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, 'Data!$C$3:$C$4');
        $chart = new Chart('Sales');
        $chart->setChartEx(new BoxWhisker([new BoxWhiskerSeries($categories, $values, $label)]));
        $sheet->addChart($chart);

        $sheet->removeRow(1);
        $sheet->removeColumn('A');
        self::assertSame('Data!$B$1', $label->getDataSource());
        self::assertSame('Data!$A$2:$A$3', $categories->getDataSource());
        self::assertSame('Data!$B$2:$B$3', $values->getDataSource());
        $spreadsheet->disconnectWorksheets();
    }

    public static function deletedSources(): array
    {
        return [
            'cells' => ['Data!$A$2:$A$3', true],
            'whole rows' => ['Data!$2:$3', true],
            'whole column' => ['Data!$A:$A', false],
        ];
    }

    #[DataProvider('deletedSources')]
    public function testRemovingTheEntireSourceDoesNotReverseTheRange(string $source, bool $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Data');
        $sheet->fromArray([['Sales'], [23], [52]]);
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $source);
        $series = new DataSeries(DataSeries::TYPE_LINECHART, null, [0], [], [], [$values]);
        $sheet->addChart(new Chart('Sales', null, null, new PlotArea(null, [$series])));

        if ($rows) {
            $sheet->removeRow(2, 2);
        } else {
            $sheet->removeColumn('A');
        }
        self::assertSame(ExcelError::REF(), $values->getDataSource());
        $spreadsheet->disconnectWorksheets();
    }
}
