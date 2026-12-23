<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Chart;

use DOMDocument;
use DOMXPath;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\TestCase;

class Issue3994Test extends TestCase
{
    public function testSeparateBarChartGroups(): void
    {
        $clustered = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0, 1],
            plotValues: [
                new DataSeriesValues(dataSource: 'Worksheet!$A$1:$A$2'),
                new DataSeriesValues(dataSource: 'Worksheet!$B$1:$B$2'),
            ]
        );
        $standard = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_STANDARD,
            [0],
            plotValues: [new DataSeriesValues(dataSource: 'Worksheet!$C$1:$C$2')]
        );
        $xpath = new DOMXPath(self::writeChart($clustered, $standard));
        self::assertSame(2.0, $xpath->evaluate('count(//c:plotArea/c:barChart)'));
        self::assertSame(1.0, $xpath->evaluate('count(//c:barChart[1]/c:barDir)'));
        self::assertSame('clustered', $xpath->evaluate('string(//c:barChart[1]/c:grouping/@val)'));
        self::assertSame(2.0, $xpath->evaluate('count(//c:barChart[1]/c:ser)'));
        self::assertSame(1.0, $xpath->evaluate('count(//c:barChart[2]/c:barDir)'));
        self::assertSame('standard', $xpath->evaluate('string(//c:barChart[2]/c:grouping/@val)'));
        self::assertSame(1.0, $xpath->evaluate('count(//c:barChart[2]/c:ser)'));
        self::assertSame('2', $xpath->evaluate('string(//c:barChart[2]/c:ser/c:idx/@val)'));
        self::assertSame('2', $xpath->evaluate('string(//c:barChart[2]/c:ser/c:order/@val)'));
        self::assertSame('Worksheet!$C$1:$C$2', $xpath->evaluate('string(//c:barChart[2]/c:ser/c:val/c:numRef/c:f)'));
    }

    public function testInterleavedGroupsKeepDistinctSeriesIndices(): void
    {
        // The Xlsx reader keys each group's values by the original series index.
        $groups = [];
        foreach ([1 => DataSeries::TYPE_BARCHART, 0 => DataSeries::TYPE_LINECHART, 2 => DataSeries::TYPE_BARCHART] as $index => $type) {
            $groups[] = new DataSeries(
                $type,
                DataSeries::GROUPING_STANDARD,
                [$index => $index],
                plotValues: [$index => new DataSeriesValues(dataSource: 'Worksheet!$A$1:$A$2')]
            );
        }

        $xml = self::writeChart(...$groups);
        $indices = [];
        foreach ($xml->getElementsByTagName('idx') as $idx) {
            $indices[] = $idx->getAttribute('val');
        }
        self::assertCount(3, array_unique($indices));
    }

    public function testRejectsEmptyPlotArea(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Chart is not yet implemented');
        self::writeChart();
    }

    private static function writeChart(DataSeries ...$groups): DOMDocument
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2, 3], [4, 5, 6]]);
        $chart = new Chart('chart1', plotArea: new PlotArea(null, $groups));
        $sheet->addChart($chart);

        $writer = new XlsxWriter\Chart(new XlsxWriter($spreadsheet));
        $xml = new DOMDocument();

        try {
            $xml->loadXML($writer->writeChart($chart));
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $xml;
    }
}
