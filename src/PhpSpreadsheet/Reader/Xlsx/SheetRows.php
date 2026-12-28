<?php

namespace PhpOffice\PhpSpreadsheet\Reader\Xlsx;

use Generator;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use SimpleXMLElement;
use XMLReader;

/**
 * Splits worksheet Xml so that its rows can be parsed a few at a time,
 * because a SimpleXML tree for all the cells needs many times the memory of the Xml itself.
 *
 * @internal
 */
final class SheetRows
{
    private const BATCH_BYTES = 262144;

    /** Row attributes used by ColumnAndRowAttributes, other than r. */
    private const ROW_ATTRIBUTES = ['ht', 'customFormat', 'hidden', 'collapsed', 'outlineLevel', 's'];

    /** Everything up to the end of the start tag of the root element. */
    private string $rootStart = '';

    private string $rootName = '';

    private string $sheetDataName = '';

    private string $rowName = '';

    /** Offset of the first byte after the sheetData start tag. */
    private int $rowsStart = 0;

    /** Offset of the sheetData end tag. */
    private int $rowsEnd = 0;

    private int $rowEndTags = 0;

    private string $rowSummary = '';

    private function __construct(private string $xml, private string $namespace, private int $options)
    {
    }

    /**
     * @param bool $everyRow whether the outline needs all rows, rather than only those with attributes
     *
     * @return null|self null if the Xml is malformed or unusual, so should be parsed as a whole
     */
    public static function create(string $xml, string $namespace, int $options, bool $everyRow): ?self
    {
        // Without comments, CDATA, doctype, or processing instructions,
        // the character < in well-formed Xml always starts a tag.
        if ($xml === '' || str_contains($xml, '<!') || strpos($xml, '<?', 1) !== false) {
            return null;
        }

        $rows = new self($xml, $namespace, $options);
        $previous = libxml_use_internal_errors(true);
        $errorCount = count(libxml_get_errors());

        try {
            $usable = $rows->scan($everyRow) && count(libxml_get_errors()) === $errorCount;
        } finally {
            if (!$previous) {
                libxml_clear_errors();
            }
            libxml_use_internal_errors($previous);
        }

        return ($usable && $rows->locate()) ? $rows : null;
    }

    /**
     * The worksheet without its cells. It has only the rows, and
     * the parts of them, which are needed by ColumnAndRowAttributes.
     */
    public function getOutline(): string
    {
        return substr($this->xml, 0, $this->rowsStart) . $this->rowSummary . substr($this->xml, $this->rowsEnd);
    }

    /**
     * All the rows, each complete with its cells.
     *
     * @return Generator<int, SimpleXMLElement>
     */
    public function getRows(): Generator
    {
        $before = "{$this->rootStart}<{$this->sheetDataName}>";
        $after = "</{$this->sheetDataName}></{$this->rootName}>";
        $start = $this->rowsStart;
        while ($start < $this->rowsEnd) {
            $end = $this->rowsEnd;
            if ($start + self::BATCH_BYTES < $end) {
                $rowEnd = strpos($this->xml, "</{$this->rowName}", $start + self::BATCH_BYTES);
                if ($rowEnd !== false && $rowEnd < $end) {
                    $end = (int) strpos($this->xml, '>', $rowEnd) + 1;
                }
            }
            $batch = simplexml_load_string(
                $before . substr($this->xml, $start, $end - $start) . $after,
                SimpleXMLElement::class,
                $this->options,
                $this->namespace
            );
            if ($batch === false) {
                throw new ReaderException('Unable to parse worksheet rows'); // @codeCoverageIgnore
            }
            foreach ($batch->sheetData->row as $row) {
                yield $row;
            }
            $start = $end;
        }
    }

    /**
     * Read all the Xml, to confirm that it is well-formed and to summarize the rows.
     */
    private function scan(bool $everyRow): bool
    {
        $reader = new XMLReader();
        if (!$reader->XML($this->xml, null, $this->options) || !$reader->read()) {
            return false;
        }
        $this->rootName = $reader->name;
        $rowEndTags = 0;
        $more = $reader->read();
        while ($more) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'sheetData' || $reader->namespaceURI !== $this->namespace) {
                $more = $reader->next();

                continue;
            }
            if ($this->sheetDataName !== '' || $reader->isEmptyElement) {
                return false;
            }
            $this->sheetDataName = $reader->name;
            $rowEndTags = $this->scanRows($reader, $everyRow);
            if ($rowEndTags < 0) {
                return false;
            }
            $more = $reader->next();
        }

        $this->rowEndTags = $rowEndTags;

        return $this->rowName !== '';
    }

    /**
     * Leaves the reader at the end of sheetData.
     *
     * @return int number of rows with an end tag, or -1 if the rows can't be split
     */
    private function scanRows(XMLReader $reader, bool $everyRow): int
    {
        $sheetDataDepth = $reader->depth;
        $rowEndTags = 0;
        $rowIndex = 0;
        $summary = [];
        $more = $reader->read();
        while ($more && $reader->depth > $sheetDataDepth) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                $more = $reader->next();

                continue;
            }
            $this->rowName = $this->rowName ?: $reader->name;
            if ($reader->name !== $this->rowName || $reader->localName !== 'row' || $reader->namespaceURI !== $this->namespace) {
                return -1;
            }

            ++$rowIndex;
            $r = $reader->getAttribute('r');
            if ($r !== null) {
                $rowIndex = (int) $r;
            }
            $attributes = '';
            foreach (self::ROW_ATTRIBUTES as $name) {
                $value = $reader->getAttribute($name);
                if ($value !== null) {
                    $attributes .= " $name=\"" . htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '"';
                }
            }
            $rowDepth = $reader->depth;
            $hasEndTag = !$reader->isEmptyElement;
            $cell = '';
            if ($hasEndTag) {
                ++$rowEndTags;
                $more = $reader->read();
                while ($more && $reader->depth > $rowDepth) {
                    if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c' && $reader->namespaceURI === $this->namespace) {
                        $cell = "<{$reader->name}/>";

                        break;
                    }
                    $more = $reader->next();
                }
            }
            if ($everyRow || $attributes !== '') {
                $summary[] = "<{$this->rowName} r=\"$rowIndex\"$attributes>$cell</{$this->rowName}>";
            }
            // Skip the rest of the row
            while ($more && $reader->depth > $rowDepth) {
                $more = $reader->next();
            }
            $more = $more && $reader->next();
        }
        $this->rowSummary = implode('', $summary);

        return $rowEndTags;
    }

    /**
     * Find where the rows are in the Xml.
     */
    private function locate(): bool
    {
        $rootTag = '~<' . preg_quote($this->rootName, '~') . '(?:[^"\'>]|"[^"]*"|\'[^\']*\')*+>~';
        $sheetDataTag = '~<' . preg_quote($this->sheetDataName, '~') . '\s*>~';
        if (
            preg_match($rootTag, $this->xml, $root, PREG_OFFSET_CAPTURE) !== 1
            || preg_match($sheetDataTag, $this->xml, $sheetData, PREG_OFFSET_CAPTURE) !== 1
            || substr_count($this->xml, "<{$this->sheetDataName}") !== 1
        ) {
            return false;
        }
        $this->rootStart = substr($this->xml, 0, $root[0][1] + strlen($root[0][0]));
        $this->rowsStart = $sheetData[0][1] + strlen($sheetData[0][0]);
        $this->rowsEnd = (int) strpos($this->xml, "</{$this->sheetDataName}", $this->rowsStart);

        // Any other element whose name starts the same way would make it unsafe to split at row end tags
        return $this->rowsEnd > $this->rowsStart
            && substr_count($this->xml, "</{$this->rowName}", $this->rowsStart, $this->rowsEnd - $this->rowsStart) === $this->rowEndTags;
    }
}
