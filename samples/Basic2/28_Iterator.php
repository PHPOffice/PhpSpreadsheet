<?php

use PhpOffice\PhpSpreadsheet\Worksheet\CellIterator;

require __DIR__ . '/../Header.php';
/** @var PhpOffice\PhpSpreadsheet\Spreadsheet */
$spreadsheet = require __DIR__ . '/../templates/sampleSpreadsheet.php';
$spreadsheet->getActiveSheet()->setCellValue('G1', 'added');
/** @var PhpOffice\PhpSpreadsheet\Helper\Sample $helper */
$helper->log('Iterate all worksheets all cells, default (all cells, create if not existing');
foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
    $helper->log('Worksheet - ' . $worksheet->getTitle());

    foreach ($worksheet->getRowIterator() as $row) {
        $helper->log('    Row number - ' . $row->getRowIndex());

        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false); // Loop all cells, even if it is not set
        foreach ($cellIterator as $cell) {
            $helper->log('        Cell - ' . $cell->getCoordinate() . ' - ' . $cell->getValueString());
        }
    }
}
$spreadsheet->disconnectWorksheets();

$helper->log('***************************************************');
/** @var PhpOffice\PhpSpreadsheet\Spreadsheet */
$spreadsheet = require __DIR__ . '/../templates/sampleSpreadsheet.php';
$spreadsheet->getActiveSheet()->setCellValue('G1', 'added');
$helper->log('Iterate all worksheets existing cells only');
foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
    $helper->log('Worksheet - ' . $worksheet->getTitle());

    foreach ($worksheet->getRowIterator() as $row) {
        $helper->log('    Row number - ' . $row->getRowIndex());

        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(true); // Loop only existing cells
        foreach ($cellIterator as $cell) {
            $helper->log('        Cell - ' . $cell->getCoordinate() . ' - ' . $cell->getValueString());
        }
    }
}
$spreadsheet->disconnectWorksheets();

$helper->log('***************************************************');
/** @var PhpOffice\PhpSpreadsheet\Spreadsheet */
$spreadsheet = require __DIR__ . '/../templates/sampleSpreadsheet.php';
$spreadsheet->getActiveSheet()->setCellValue('G1', 'added');
$helper->log('Iterate all worksheets all cells but do not create new ones');
foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
    $helper->log('Worksheet - ' . $worksheet->getTitle());

    foreach ($worksheet->getRowIterator() as $row) {
        $rowIndex = $row->getRowIndex();
        $helper->log('    Row number - ' . $rowIndex);

        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false); // Loop all cells, even if it is not set
        $cellIterator->setIfNotExists(
            CellIterator::IF_NOT_EXISTS_RETURN_NULL
        );
        foreach ($cellIterator as $key => $cell) {
            $value = ($cell === null) ? 'Does not exist' : $cell->getValueString();
            $helper->log('        Cell - ' . $key . $rowIndex . ' - ' . $value);
        }
    }
}
$spreadsheet->disconnectWorksheets();
