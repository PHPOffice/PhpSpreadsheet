<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Tells whether the calculation engine hands a reference on to functions whose
 * first argument it passes by reference, when that argument is a call to a
 * function which returns a reference, such as INDIRECT().
 *
 * Some cases of issue 4403 cannot be asserted against an engine which lacks the
 * fix: SINGLE() of a reference which does not contain the formula cell recurses
 * until PHP exhausts memory, and exhausting memory is a fatal error, so it
 * cannot be caught and turned into a failed assertion. Those cases skip while
 * the fix is absent, and assert normally once it is present.
 *
 * The probe uses ROW(), which is also passed its argument by reference but does
 * not recurse, so it is safe to calculate on either engine. It answers the row
 * of the cell it was written in while no reference is handed on, and the row of
 * the cell INDIRECT() named once one is.
 */
final class ReferenceSupportProbe
{
    private static ?bool $resolves = null;

    public static function resolvesReferencesThroughIndirect(): bool
    {
        if (self::$resolves !== null) {
            return self::$resolves;
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('C5', 'target');
        $sheet->setCellValue('H1', '=ROW(INDIRECT("C5"))');

        $row = $sheet->getCell('H1')->getCalculatedValue();
        $spreadsheet->disconnectWorksheets();

        return self::$resolves = $row === 5;
    }
}
