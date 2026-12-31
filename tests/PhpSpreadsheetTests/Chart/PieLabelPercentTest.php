<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Chart;

use finfo;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Renderer\MtJpGraphRenderer;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PieLabelPercentTest extends TestCase
{
    protected function tearDown(): void
    {
        Settings::unsetChartRenderer();
    }

    #[DataProvider('providerLabels')]
    public function testPercentSignInLabel(string $chartType, string $label): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['', 'Share'], [$label, 60], ['Linen', 40]]);
        $series = new DataSeries(
            $chartType,
            null,
            [0],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Worksheet!$B$1', null, 1)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Worksheet!$A$2:$A$3', null, 2)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, 'Worksheet!$B$2:$B$3', null, 2)]
        );
        $chart = new Chart(
            'pie',
            new Title('Share'),
            new Legend(Legend::POSITION_RIGHT, null, false),
            new PlotArea(null, [$series])
        );
        $chart->setTopLeftPosition('D2');
        $chart->setBottomRightPosition('K18');
        $sheet->addChart($chart);
        $chart->refresh();

        Settings::setChartRenderer(MtJpGraphRenderer::class);
        ob_start();
        $chart->render('php://output');
        $data = ob_get_clean();
        self::assertNotFalse($data);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        self::assertSame('image/png', $finfo->buffer($data));
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, string}> */
    public static function providerLabels(): array
    {
        return [
            'no percent sign' => [DataSeries::TYPE_PIECHART, 'Wool'],
            'percent sign in text' => [DataSeries::TYPE_PIECHART, '100% wool'],
            'more conversions than values' => [DataSeries::TYPE_PIECHART, '%s %s'],
            'valid conversion' => [DataSeries::TYPE_PIECHART, '%d'],
            '3D pie' => [DataSeries::TYPE_PIECHART_3D, '100% wool'],
            'doughnut' => [DataSeries::TYPE_DONUTCHART, '100% wool'],
        ];
    }
}
