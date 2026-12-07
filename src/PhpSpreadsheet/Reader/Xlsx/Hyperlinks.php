<?php

namespace PhpOffice\PhpSpreadsheet\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use SimpleXMLElement;

class Hyperlinks
{
    private const MAX_EXPANDED_CELLS = 100000;

    private Worksheet $worksheet;

    /** @var string[] */
    private array $hyperlinks = [];

    public function __construct(Worksheet $workSheet)
    {
        $this->worksheet = $workSheet;
    }

    public function readHyperlinks(SimpleXMLElement $relsWorksheet): void
    {
        foreach ($relsWorksheet->children(Namespaces::RELATIONSHIPS)->Relationship as $elementx) {
            $element = Xlsx::getAttributes($elementx);
            if ($element->Type == Namespaces::HYPERLINK) {
                $this->hyperlinks[(string) $element->Id] = (string) $element->Target;
            }
        }
    }

    public function setHyperlinks(SimpleXMLElement $worksheetXml): void
    {
        foreach ($worksheetXml->children(Namespaces::MAIN)->hyperlink as $hyperlink) {
            $this->setHyperlink($hyperlink, $this->worksheet);
        }
    }

    private function setHyperlink(SimpleXMLElement $hyperlink, Worksheet $worksheet): void
    {
        // Link url
        $linkRel = Xlsx::getAttributes($hyperlink, Namespaces::SCHEMA_OFFICE_DOCUMENT);

        $attributes = Xlsx::getAttributes($hyperlink);
        foreach (self::cellReferences((string) $attributes->ref, $worksheet) as $cellReference) {
            $cell = $worksheet->getCell($cellReference);

            $hyperlinkUrl = '';
            if (isset($linkRel['id'])) {
                $hyperlinkUrl = $this->hyperlinks[(string) $linkRel['id']] ?? '';
            }
            if (isset($attributes['location'])) {
                if ($hyperlinkUrl === '') {
                    $hyperlinkUrl = 'sheet://' . (string) $attributes['location'];
                } else {
                    $hyperlinkUrl .= '#' . (string) $attributes['location'];
                }
            }
            $cell->getHyperlink()->setUrl($hyperlinkUrl);
            // Tooltip
            if (isset($attributes['tooltip'])) {
                $cell->getHyperlink()->setTooltip((string) $attributes['tooltip']);
            }

            if (isset($attributes['display'])) {
                $cell->getHyperlink()->setDisplay((string) $attributes['display']);
            }
        }
    }

    /**
     * Expand a hyperlink range into cell references. A range larger than
     * MAX_EXPANDED_CELLS (e.g. a whole-sheet range in a tiny hostile file)
     * is limited to the part of it that lies inside the sheet's used area,
     * so that reading it cannot exhaust memory.
     *
     * @return string[]
     */
    public static function cellReferences(string $range, Worksheet $worksheet): array
    {
        if (Coordinate::coordinateIsRange($range) && !str_contains($range, ',') && !str_contains($range, ' ')) {
            [$start, $end] = Coordinate::rangeBoundaries($range);
            if (($end[0] - $start[0] + 1) * ($end[1] - $start[1] + 1) > self::MAX_EXPANDED_CELLS) {
                $endColumn = min($end[0], Coordinate::columnIndexFromString($worksheet->getHighestColumn()));
                $endRow = min($end[1], $worksheet->getHighestRow());
                if ($endColumn < $start[0] || $endRow < $start[1]) {
                    return [];
                }
                $range = Coordinate::stringFromColumnIndex($start[0]) . $start[1] . ':'
                    . Coordinate::stringFromColumnIndex($endColumn) . $endRow;
            }
        }

        return Coordinate::extractAllCellReferencesInRange($range);
    }
}
