<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Chart;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;

class NonAdjacentRangesTest extends AbstractFunctional
{
    public function testNonAdjacentRanges(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $sheet->fromArray([
            ['Jan', 1],
            ['Feb', 2],
            ['Subtotal', 3],
            ['Mar', 4],
            ['Apr', 5],
        ]);
        // Excel stores the ranges this way
        $categories = '(Data!$A$1:$A$2,Data!$A$4:$A$5)';
        $values = '(Data!$B$1:$B$2,Data!$B$4:$B$5)';
        $series = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0],
            [],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $categories)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $values)]
        );
        $chart = new Chart('chart1', plotArea: new PlotArea(null, [$series]));
        $chart->setTopLeftPosition('D1')->setBottomRightPosition('K15');
        $sheet->addChart($chart);

        $reloaded = $this->writeAndReload(
            $spreadsheet,
            'Xlsx',
            fn (XlsxReader $reader) => $reader->setIncludeCharts(true),
            fn (XlsxWriter $writer) => $writer->setIncludeCharts(true)
        );
        $spreadsheet->disconnectWorksheets();

        $chart = $reloaded->getActiveSheet()->getChartByIndex('0');
        self::assertNotFalse($chart);
        $series = $chart->getPlotArea()?->getPlotGroupByIndex(0);
        self::assertNotNull($series);
        $plotValues = $series->getPlotValuesByIndex(0);
        self::assertNotFalse($plotValues);
        self::assertSame($values, $plotValues->getDataSource());
        self::assertEquals([1, 2, 4, 5], $plotValues->getDataValues());
        $plotCategories = $series->getPlotCategoryByIndex(0);
        self::assertNotFalse($plotCategories);
        self::assertSame($categories, $plotCategories->getDataSource());
        self::assertSame(['Jan', 'Feb', 'Mar', 'Apr'], $plotCategories->getDataValues());
        $reloaded->disconnectWorksheets();
    }
}
