<?php

namespace PhpOffice\PhpSpreadsheet\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use SimpleXMLElement;

class Hyperlinks
{
    private readonly Worksheet $worksheet;

    /** @var string[] */
    private array $hyperlinks = [];

    private int $remainingRangeCells;

    /**
     * @param int $maxRangeCells number of cells which may be linked by expanding refs covering more than one cell
     */
    public function __construct(Worksheet $workSheet, int $maxRangeCells = PHP_INT_MAX)
    {
        $this->worksheet = $workSheet;
        $this->remainingRangeCells = $maxRangeCells;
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

    /**
     * Number of cells which may still be linked by expanding refs covering more than one cell.
     */
    public function getRemainingRangeCells(): int
    {
        return $this->remainingRangeCells;
    }

    /**
     * A ref covering more than one cell is expanded into one hyperlink per cell.
     * Count the cells first, without listing them, and reduce the ref
     * to the first cell of its first block if it would exceed the
     * remaining budget. Null if that block is not valid: no cell is linked.
     */
    private function limitRange(string $ref): ?string
    {
        if (strpbrk($ref, ':, ') === false) {
            // single cell
            return $ref;
        }
        [, $range] = Worksheet::extractSheetTitle($ref, true);
        $range = str_replace([',', '$'], [' ', ''], (string) $range);
        // each block counts at least 1, even an empty one between two
        // separators, so a ref with too many blocks is not split at all
        $blockCount = $cellCount = substr_count($range, ' ') + 1;
        if ($blockCount === 1 || $blockCount <= $this->remainingRangeCells) {
            $cellCount = 0;
            foreach (explode(' ', $range) as $block) {
                try {
                    [$width, $height] = Coordinate::rangeDimension($block);
                    $cellCount += max(1, max(0, $width) * max(0, $height));
                } catch (PhpSpreadsheetException) {
                    // not a valid block; the expansion accepts or rejects it as before
                    ++$cellCount;
                }
            }
            if ($cellCount <= 1) {
                return $ref;
            }
            if ($cellCount > $this->remainingRangeCells && $blockCount > 1) {
                // counting the blocks is work too, so a ref of several
                // blocks which does not fit uses up budget for them
                $this->remainingRangeCells -= $blockCount;
            }
        }
        if ($cellCount > $this->remainingRangeCells) {
            try {
                [$firstCell] = Coordinate::rangeBoundaries(explode(' ', ltrim($range), 2)[0]);
            } catch (PhpSpreadsheetException) {
                return null;
            }

            return Coordinate::stringFromColumnIndex($firstCell[0]) . $firstCell[1];
        }
        $this->remainingRangeCells -= $cellCount;

        return $ref;
    }

    private function setHyperlink(SimpleXMLElement $hyperlink, Worksheet $worksheet): void
    {
        // Link url
        $linkRel = Xlsx::getAttributes($hyperlink, Namespaces::SCHEMA_OFFICE_DOCUMENT);

        $attributes = Xlsx::getAttributes($hyperlink);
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
        // read the attributes once, so that the cells of a range share
        // the same strings rather than each holding a copy
        $tooltip = isset($attributes['tooltip']) ? (string) $attributes['tooltip'] : null;
        $display = isset($attributes['display']) ? (string) $attributes['display'] : null;

        $ref = $this->limitRange((string) $attributes->ref);
        if ($ref === null) {
            return;
        }
        foreach (Coordinate::extractAllCellReferencesInRange($ref) as $cellReference) {
            $cellHyperlink = $worksheet->getCell($cellReference)->getHyperlink();
            $cellHyperlink->setUrl($hyperlinkUrl);
            if ($tooltip !== null) {
                $cellHyperlink->setTooltip($tooltip);
            }
            if ($display !== null) {
                $cellHyperlink->setDisplay($display);
            }
        }
    }
}
