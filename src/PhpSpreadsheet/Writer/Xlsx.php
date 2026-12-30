<?php

namespace PhpOffice\PhpSpreadsheet\Writer;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\HashTable;
use PhpOffice\PhpSpreadsheet\Parallel\ParallelExecutor;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Shared\Metafile;
use PhpOffice\PhpSpreadsheet\Shared\Xlsx\AgileEncryption;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Borders;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing as WorksheetDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Chart;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\ChartEx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Comments;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\ContentTypes;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\DocProps;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\PivotTable as PivotTableWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Rels;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\RelsRibbon;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\RelsVBA;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\RichDataDrawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\StringTable;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Style;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Table;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Theme;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Workbook;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Worksheet;
use ZipArchive;
use ZipStream\Exception\OverflowException;
use ZipStream\ZipStream;

class Xlsx extends BaseWriter
{
    /** Password used to encrypt the written XLSX package; an empty password disables encryption. */
    private string $encryptionPassword = '';

    private int $encryptionKeyBits = 256;

    private string $encryptionHashAlgorithm = 'SHA512';

    private int $encryptionSpinCount = 100000;

    /**
     * Office2003 compatibility.
     */
    private bool $office2003compatibility = false;

    /**
     * Private Spreadsheet.
     */
    private Spreadsheet $spreadSheet;

    /**
     * Private string table.
     *
     * @var string[]
     */
    private array $stringTable = [];

    /**
     * Generated pivot table parts, keyed by their archive path.
     *
     * @var array<string, string>
     */
    private array $pivotTableContent = [];

    /**
     * Private unique Conditional HashTable.
     *
     * @var HashTable<Conditional>
     */
    private HashTable $stylesConditionalHashTable;

    /**
     * Private unique Style HashTable.
     *
     * @var HashTable<\PhpOffice\PhpSpreadsheet\Style\Style>
     */
    private HashTable $styleHashTable;

    /**
     * Private unique Fill HashTable.
     *
     * @var HashTable<Fill>
     */
    private HashTable $fillHashTable;

    /**
     * Private unique \PhpOffice\PhpSpreadsheet\Style\Font HashTable.
     *
     * @var HashTable<Font>
     */
    private HashTable $fontHashTable;

    /**
     * Private unique Borders HashTable.
     *
     * @var HashTable<Borders>
     */
    private HashTable $bordersHashTable;

    /**
     * Private unique NumberFormat HashTable.
     *
     * @var HashTable<NumberFormat>
     */
    private HashTable $numFmtHashTable;

    /**
     * Private unique \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet\BaseDrawing HashTable.
     *
     * @var HashTable<BaseDrawing>
     */
    private HashTable $drawingHashTable;

    /**
     * Private handle for zip stream.
     */
    private ZipStream $zip;

    private Chart $writerPartChart;

    private ChartEx $writerPartChartEx;

    private Comments $writerPartComments;

    private ContentTypes $writerPartContentTypes;

    private DocProps $writerPartDocProps;

    private Drawing $writerPartDrawing;

    private Rels $writerPartRels;

    private RelsRibbon $writerPartRelsRibbon;

    private RelsVBA $writerPartRelsVBA;

    private StringTable $writerPartStringTable;

    private Style $writerPartStyle;

    private Theme $writerPartTheme;

    private Table $writerPartTable;

    private Workbook $writerPartWorkbook;

    private Worksheet $writerPartWorksheet;

    private bool $explicitStyle0 = false;

    private bool $useCSEArrays = false;

    private bool $useDynamicArray = false;

    public const DEFAULT_FORCE_FULL_CALC = false;

    // Default changed from null in PhpSpreadsheet 4.0.0.
    private ?bool $forceFullCalc = self::DEFAULT_FORCE_FULL_CALC;

    protected bool $restrictMaxColumnWidth = false;

    private bool $parallelEnabled = false;

    private ?int $maxWorkers = null;

    private int $parallelTimeout = 0;

    /**
     * Create a new Xlsx Writer.
     */
    public function __construct(Spreadsheet $spreadsheet)
    {
        // Windows Metafiles are stored as is by default
        $this->convertMetafilesToPng = false;

        // Assign PhpSpreadsheet
        $this->setSpreadsheet($spreadsheet);
        $spreadsheet->setUsesCheckboxStyle();

        $this->writerPartChart = new Chart($this);
        $this->writerPartChartEx = new ChartEx($this);
        $this->writerPartComments = new Comments($this);
        $this->writerPartContentTypes = new ContentTypes($this);
        $this->writerPartDocProps = new DocProps($this);
        $this->writerPartDrawing = new Drawing($this);
        $this->writerPartRels = new Rels($this);
        $this->writerPartRelsRibbon = new RelsRibbon($this);
        $this->writerPartRelsVBA = new RelsVBA($this);
        $this->writerPartStringTable = new StringTable($this);
        $this->writerPartStyle = new Style($this);
        $this->writerPartTheme = new Theme($this);
        $this->writerPartTable = new Table($this);
        $this->writerPartWorkbook = new Workbook($this);
        $this->writerPartWorksheet = new Worksheet($this);

        // Set HashTable variables
        $this->bordersHashTable = new HashTable();
        $this->drawingHashTable = new HashTable();
        $this->fillHashTable = new HashTable();
        $this->fontHashTable = new HashTable();
        $this->numFmtHashTable = new HashTable();
        $this->styleHashTable = new HashTable();
        $this->stylesConditionalHashTable = new HashTable();
        $this->determineUseDynamicArrays();
    }

    public function getWriterPartChart(): Chart
    {
        return $this->writerPartChart;
    }

    public function getWriterPartChartEx(): ChartEx
    {
        return $this->writerPartChartEx;
    }

    public function getWriterPartComments(): Comments
    {
        return $this->writerPartComments;
    }

    public function getWriterPartContentTypes(): ContentTypes
    {
        return $this->writerPartContentTypes;
    }

    public function getWriterPartDocProps(): DocProps
    {
        return $this->writerPartDocProps;
    }

    public function getWriterPartDrawing(): Drawing
    {
        return $this->writerPartDrawing;
    }

    public function getWriterPartRels(): Rels
    {
        return $this->writerPartRels;
    }

    public function getWriterPartRelsRibbon(): RelsRibbon
    {
        return $this->writerPartRelsRibbon;
    }

    public function getWriterPartRelsVBA(): RelsVBA
    {
        return $this->writerPartRelsVBA;
    }

    public function getWriterPartStringTable(): StringTable
    {
        return $this->writerPartStringTable;
    }

    public function getWriterPartStyle(): Style
    {
        return $this->writerPartStyle;
    }

    public function getWriterPartTheme(): Theme
    {
        return $this->writerPartTheme;
    }

    public function getWriterPartTable(): Table
    {
        return $this->writerPartTable;
    }

    public function getWriterPartWorkbook(): Workbook
    {
        return $this->writerPartWorkbook;
    }

    public function getWriterPartWorksheet(): Worksheet
    {
        return $this->writerPartWorksheet;
    }

    public function createStyleDictionaries(): void
    {
        $this->styleHashTable->addFromSource(
            $this->getWriterPartStyle()->allStyles(
                $this->spreadSheet
            )
        );
        $this->stylesConditionalHashTable->addFromSource(
            $this->getWriterPartStyle()->allConditionalStyles(
                $this->spreadSheet
            )
        );
        $this->fillHashTable->addFromSource(
            $this->getWriterPartStyle()->allFills(
                $this->spreadSheet
            )
        );
        $this->fontHashTable->addFromSource(
            $this->getWriterPartStyle()->allFonts(
                $this->spreadSheet
            )
        );
        $this->bordersHashTable->addFromSource(
            $this->getWriterPartStyle()->allBorders(
                $this->spreadSheet
            )
        );
        $this->numFmtHashTable->addFromSource(
            $this->getWriterPartStyle()->allNumberFormats(
                $this->spreadSheet
            )
        );
    }

    /**
     * @return (RichText|string)[] $stringTable
     */
    public function createStringTable(): array
    {
        $this->stringTable = [];
        for ($i = 0; $i < $this->spreadSheet->getSheetCount(); ++$i) {
            $this->stringTable = $this->getWriterPartStringTable()->createStringTable($this->spreadSheet->getSheet($i), $this->stringTable);
        }

        return $this->stringTable;
    }

    /**
     * Save PhpSpreadsheet to file.
     *
     * @param resource|string $filename
     *
     * @psalm-taint-sink file $filename
     */
    public function save($filename, int $flags = 0): void
    {
        if ($this->encryptionPassword !== '') {
            $this->saveEncrypted($filename, $flags);

            return;
        }
        $this->processFlags($flags);
        $this->determineUseDynamicArrays();

        // garbage collect
        $this->pathNames = [];
        $this->metafilePngs = [];
        $this->spreadSheet->garbageCollect();

        $saveDebugLog = Calculation::getInstance($this->spreadSheet)->getDebugLog()->getWriteDebugLog();
        Calculation::getInstance($this->spreadSheet)->getDebugLog()->setWriteDebugLog(false);
        $saveDateReturnType = Functions::getReturnDateType();
        Functions::setReturnDateType(Functions::RETURNDATE_EXCEL);

        // Create string lookup table
        $this->createStringTable();

        // Create styles dictionaries
        $this->createStyleDictionaries();

        // Generate OOXML parts for any in-memory pivot tables and register them
        // in the unparsed loaded data, so the relationship, workbook and
        // content-type writers emit the correct wiring for them.
        $this->pivotTableContent = $this->prepareGeneratedPivotTables();

        // Create drawing dictionary
        $this->drawingHashTable->addFromSource($this->getWriterPartDrawing()->allDrawings($this->spreadSheet));

        /** @var array<string, string> */
        $zipContent = [];
        // Parts which the reader preserved, by their names in the loaded file.
        /** @var array<string, string> */
        $preservedParts = [];
        $richDataCount = 0;

        if ($this->spreadSheet->hasInCellDrawings()) {
            $richDataDrawing = new RichDataDrawing($this);
            $richDataFiles = $richDataDrawing->generateFiles($this->spreadSheet);
            $richDataCount = count($richDataDrawing->getDrawings());

            // Add all Rich Data files to ZIP
            foreach ($richDataFiles as $path => $content) {
                $zipContent[$path] = $content;
            }
        }

        // Add [Content_Types].xml to ZIP file
        $zipContent['[Content_Types].xml'] = $this->getWriterPartContentTypes()->writeContentTypes($this->spreadSheet, $this->includeCharts);
        $metadataData = (new Xlsx\Metadata($this))->writeMetadata($richDataCount);
        if ($metadataData !== '') {
            $zipContent['xl/metadata.xml'] = $metadataData;
        }
        $propertyBagData = (new Xlsx\FeaturePropertyBag($this))->writeFeaturePropertyBag($this->spreadSheet);
        if ($propertyBagData !== '') {
            $zipContent['xl/featurePropertyBag/featurePropertyBag.xml'] = $propertyBagData;
        }

        //if hasMacros, add the vbaProject.bin file, Certificate file(if exists)
        if ($this->spreadSheet->hasMacros()) {
            $macrosCode = $this->spreadSheet->getMacrosCode();
            if ($macrosCode !== null) {
                // we have the code ?
                $zipContent['xl/vbaProject.bin'] = $macrosCode; //allways in 'xl', allways named vbaProject.bin
                if ($this->spreadSheet->hasMacrosCertificate()) {
                    //signed macros ?
                    // Yes : add the certificate file and the related rels file
                    $zipContent['xl/vbaProjectSignature.bin'] = $this->spreadSheet->getMacrosCertificate();
                    $zipContent['xl/_rels/vbaProject.bin.rels'] = $this->getWriterPartRelsVBA()->writeVBARelationships();
                }
            }
        }
        //a custom UI in this workbook ? add it ("base" xml and additional objects (pictures) and rels)
        if ($this->spreadSheet->hasRibbon()) {
            $tmpRibbonTarget = $this->spreadSheet->getRibbonXMLData('target');
            $tmpRibbonTarget = is_string($tmpRibbonTarget) ? $tmpRibbonTarget : '';
            $tmpRibbonData = $this->spreadSheet->getRibbonXMLData('data');
            $preservedParts[$tmpRibbonTarget] = is_string($tmpRibbonData) ? $tmpRibbonData : '';
            if ($this->spreadSheet->hasRibbonBinObjects()) {
                $tmpRootPath = in_array(dirname($tmpRibbonTarget), ['.', '/', '\\'], true) ? '' : (dirname($tmpRibbonTarget) . '/');
                $ribbonBinObjects = $this->spreadSheet->getRibbonBinObjects('data'); //the files to write
                if (is_array($ribbonBinObjects)) {
                    foreach ($ribbonBinObjects as $aPath => $aContent) {
                        $preservedParts[$tmpRootPath . $aPath] = is_string($aContent) ? $aContent : '';
                    }
                }
                //the rels for files
                $preservedParts[$tmpRootPath . '_rels/' . basename($tmpRibbonTarget) . '.rels'] = $this->getWriterPartRelsRibbon()->writeRibbonRelationships($this->spreadSheet);
            }
        }

        // Add relationships to ZIP file
        $zipContent['_rels/.rels'] = $this->getWriterPartRels()->writeRelationships($this->spreadSheet);
        $zipContent['xl/_rels/workbook.xml.rels'] = $this->getWriterPartRels()->writeWorkbookRelationships($this->spreadSheet);

        // Add document properties to ZIP file
        $zipContent['docProps/app.xml'] = $this->getWriterPartDocProps()->writeDocPropsApp($this->spreadSheet);
        $zipContent['docProps/core.xml'] = $this->getWriterPartDocProps()->writeDocPropsCore($this->spreadSheet);
        $customPropertiesPart = $this->getWriterPartDocProps()->writeDocPropsCustom($this->spreadSheet);
        if ($customPropertiesPart !== null) {
            $zipContent['docProps/custom.xml'] = $customPropertiesPart;
        }

        // Add theme to ZIP file
        $zipContent['xl/theme/theme1.xml'] = $this->getWriterPartTheme()->writeTheme($this->spreadSheet);

        // Add string table to ZIP file
        $zipContent['xl/sharedStrings.xml'] = $this->getWriterPartStringTable()->writeStringTable($this->stringTable);

        // Add styles to ZIP file
        $zipContent['xl/styles.xml'] = $this->getWriterPartStyle()->writeStyles($this->spreadSheet);

        // Add workbook to ZIP file
        $zipContent['xl/workbook.xml'] = $this->getWriterPartWorkbook()->writeWorkbook($this->spreadSheet, $this->preCalculateFormulas, $this->forceFullCalc);

        $chartCount = 0;
        $sheetCount = $this->spreadSheet->getSheetCount();
        // Add worksheets
        if ($this->parallelEnabled && $sheetCount > 1) {
            $executor = new ParallelExecutor(null, $this->maxWorkers, $this->parallelTimeout);
            /** @var list<string> $sheetXmls */
            $sheetXmls = $executor->map(
                range(0, $sheetCount - 1),
                fn (int $i): string => $this->getWriterPartWorksheet()->writeWorksheet(
                    $this->spreadSheet->getSheet($i),
                    $this->stringTable,
                    $this->includeCharts
                ),
                // Changes that writing a worksheet makes to the model would
                // stay in the child, so make them first, in sheet order
                function () use ($sheetCount): void {
                    for ($i = 0; $i < $sheetCount; ++$i) {
                        $this->getWriterPartWorksheet()->prepareWorksheet($this->spreadSheet->getSheet($i));
                    }
                }
            );
        } else {
            $sheetXmls = [];
            for ($i = 0; $i < $sheetCount; ++$i) {
                $sheetXmls[] = $this->getWriterPartWorksheet()->writeWorksheet(
                    $this->spreadSheet->getSheet($i),
                    $this->stringTable,
                    $this->includeCharts
                );
            }
        }
        for ($i = 0; $i < $sheetCount; ++$i) {
            $zipContent['xl/worksheets/sheet' . ($i + 1) . '.xml'] = $sheetXmls[$i];
            if ($this->includeCharts) {
                $charts = $this->spreadSheet->getSheet($i)->getChartCollection();
                if (count($charts) > 0) {
                    foreach ($charts as $chart) {
                        ++$chartCount;

                        if ($chart->getChartEx() === null) {
                            $zipContent['xl/charts/chart' . $chartCount . '.xml'] = $this->getWriterPartChart()->writeChart($chart, $this->preCalculateFormulas);
                        } else {
                            $zipContent['xl/charts/chartEx' . $chartCount . '.xml'] = $this->getWriterPartChartEx()->writeChart($chart, $this->preCalculateFormulas);
                            $zipContent['xl/charts/_rels/chartEx' . $chartCount . '.xml.rels'] = $this->writeChartExRelationships($chartCount);
                            $zipContent['xl/charts/style' . $chartCount . '.xml'] = $this->writeChartExStyle();
                            $zipContent['xl/charts/colors' . $chartCount . '.xml'] = $this->writeChartExColorStyle();
                        }
                    }
                }
            }
        }

        $chartRef1 = 0;
        $tableRef1 = 1;
        // Add worksheet relationships (drawings, ...)
        for ($i = 0; $i < $this->spreadSheet->getSheetCount(); ++$i) {
            // Add relationships
            /** @var array<string, string> $zipContent */
            $zipContent['xl/worksheets/_rels/sheet' . ($i + 1) . '.xml.rels'] = $this->getWriterPartRels()->writeWorksheetRelationships($this->spreadSheet->getSheet($i), ($i + 1), $this->includeCharts, $tableRef1, $zipContent);

            // Add unparsedLoadedData
            $sheetCodeName = $this->spreadSheet->getSheet($i)->getCodeNameString();
            /** @var mixed[][][] */
            $unparsedLoadedData = $this->spreadSheet->getUnparsedLoadedData();
            /** @var mixed[][] */
            $unparsedSheet = $unparsedLoadedData['sheets'][$sheetCodeName] ?? [];
            foreach (($unparsedSheet['ctrlProps'] ?? []) as $ctrlProp) {
                /** @var string[] $ctrlProp */
                $preservedParts[$ctrlProp['filePath']] = $ctrlProp['content'];
            }
            foreach (($unparsedSheet['printerSettings'] ?? []) as $ctrlProp) {
                /** @var string[] $ctrlProp */
                $preservedParts[$ctrlProp['filePath']] = $ctrlProp['content'];
            }

            $drawings = $this->spreadSheet->getSheet($i)->getDrawingCollection();
            $drawingCount = count($drawings);
            if ($this->includeCharts) {
                $chartCount = $this->spreadSheet->getSheet($i)->getChartCount();
            }

            // Add drawing and image relationship parts
            /** @var bool $hasPassThroughDrawing */
            $hasPassThroughDrawing = $unparsedSheet['drawingPassThroughEnabled'] ?? false;
            if (($drawingCount > 0) || ($chartCount > 0) || $hasPassThroughDrawing) {
                // Drawing relationships
                $zipContent['xl/drawings/_rels/drawing' . ($i + 1) . '.xml.rels'] = $this->getWriterPartRels()->writeDrawingRelationships($this->spreadSheet->getSheet($i), $chartRef1, $this->includeCharts);

                // Drawings
                $zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'] = $this->getWriterPartDrawing()->writeDrawings($this->spreadSheet->getSheet($i), $this->includeCharts);
            } elseif (isset($unparsedSheet['drawingAlternateContents'])) {
                // Drawings
                $zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'] = $this->getWriterPartDrawing()->writeDrawings($this->spreadSheet->getSheet($i), $this->includeCharts);
            }

            // Add unparsed drawings
            if (isset($unparsedSheet['Drawings']) && !isset($zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'])) {
                foreach ($unparsedSheet['Drawings'] as $relId => $drawingXml) {
                    $drawingFile = array_search($relId, $unparsedSheet['drawingOriginalIds']);
                    if ($drawingFile !== false) {
                        //$drawingFile = ltrim($drawingFile, '.');
                        //$zipContent['xl' . $drawingFile] = $drawingXml;
                        $zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'] = $drawingXml;
                    }
                }
            }
            if (isset($unparsedSheet['drawingOriginalIds']) && !isset($zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'])) {
                $zipContent['xl/drawings/drawing' . ($i + 1) . '.xml'] = '<xml></xml>';
            }

            // Add comment relationship parts
            /** @var mixed[][] */
            $legacyTemp = $unparsedLoadedData['sheets'] ?? [];
            $legacyTemp = $legacyTemp[$this->spreadSheet->getSheet($i)->getCodeNameString()] ?? [];
            $legacy = $legacyTemp['legacyDrawing'] ?? null;
            if (count($this->spreadSheet->getSheet($i)->getComments()) > 0 || $legacy !== null) {
                // VML Comments relationships
                $zipContent['xl/drawings/_rels/vmlDrawing' . ($i + 1) . '.vml.rels'] = $this->getWriterPartRels()->writeVMLDrawingRelationships($this->spreadSheet->getSheet($i));

                // VML Comments
                $zipContent['xl/drawings/vmlDrawing' . ($i + 1) . '.vml'] = $legacy ?? $this->getWriterPartComments()->writeVMLComments($this->spreadSheet->getSheet($i));
            }

            // Comments
            if (count($this->spreadSheet->getSheet($i)->getComments()) > 0) {
                $zipContent['xl/comments' . ($i + 1) . '.xml'] = $this->getWriterPartComments()->writeComments($this->spreadSheet->getSheet($i));

                // Media
                foreach ($this->spreadSheet->getSheet($i)->getComments() as $comment) {
                    if ($comment->hasBackgroundImage()) {
                        $image = $comment->getBackgroundImage();
                        $zipContent['xl/media/' . $image->getMediaFilename()] = $this->processDrawing($image);
                    }
                }
            }

            // Add unparsed relationship parts
            if (isset($unparsedSheet['vmlDrawings'])) {
                foreach ($unparsedSheet['vmlDrawings'] as $vmlDrawing) {
                    /** @var string[] $vmlDrawing */
                    $preservedParts[$vmlDrawing['filePath']] ??= $vmlDrawing['content'];
                }
            }

            // Add header/footer relationship parts
            if (count($this->spreadSheet->getSheet($i)->getHeaderFooter()->getImages()) > 0) {
                // VML Drawings
                $zipContent['xl/drawings/vmlDrawingHF' . ($i + 1) . '.vml'] = $this->getWriterPartDrawing()->writeVMLHeaderFooterImages($this->spreadSheet->getSheet($i));

                // VML Drawing relationships
                $zipContent['xl/drawings/_rels/vmlDrawingHF' . ($i + 1) . '.vml.rels'] = $this->getWriterPartRels()->writeHeaderFooterDrawingRelationships($this->spreadSheet->getSheet($i));

                // Media for header/footer
                foreach ($this->spreadSheet->getSheet($i)->getHeaderFooter()->getImages() as $image) {
                    if ($image->getPath() !== '') {
                        $zipContent['xl/media/' . $this->getDrawingMediaFilename($image)] = $this->getMetafilePng($image) ?? $image->getContents();
                    }
                }
            }

            // Add Table parts
            $tables = $this->spreadSheet->getSheet($i)->getTableCollection();
            foreach ($tables as $table) {
                $zipContent['xl/tables/table' . $tableRef1 . '.xml'] = $this->getWriterPartTable()->writeTable($table, $tableRef1++);
            }
        }

        // Add media
        foreach ($this->getDrawingHashTable()->toArray() as $drawing) {
            if ($drawing instanceof WorksheetDrawing) {
                $imagePath = $drawing->getPath();
                if ($imagePath === '') {
                    continue;
                }
                $metafilePng = $this->getMetafilePng($drawing);
                if ($metafilePng !== null) {
                    $imageContents = $metafilePng;
                } elseif (str_contains($imagePath, 'zip://')) {
                    $imagePath = substr($imagePath, 6);
                    $imagePathSplitted = explode('#', $imagePath);

                    $imageZip = new ZipArchive();
                    $imageZip->open($imagePathSplitted[0]);
                    $imageContents = $imageZip->getFromName($imagePathSplitted[1]);
                    $imageZip->close();
                    unset($imageZip);
                } else {
                    $imageContents = $drawing->getContents();
                }

                $zipContent['xl/media/' . $this->getDrawingMediaFilename($drawing)] = $imageContents;
            } elseif ($drawing instanceof MemoryDrawing) {
                ob_start();
                $callable = $drawing->getRenderingFunction();
                call_user_func(
                    $callable,
                    $drawing->getImageResource()
                );
                $imageContents = ob_get_contents();
                ob_end_clean();

                $zipContent['xl/media/' . $drawing->getIndexedFilename()] = $imageContents;
            }
        }

        // Add the preserved parts after all the parts which the writer makes
        /** @var array<string, string> $zipContent */
        self::addPreservedParts($zipContent, $preservedParts);

        // Add pass-through media files (original media that may not be in the drawing collection)
        /** @var array<string, string> $zipContent */
        $this->addPassThroughMediaFiles($zipContent);

        // Add preserved pivot table parts (pivot tables, caches and their rels)
        /** @var array<string, string> $zipContent */
        $this->addPivotTableFiles($zipContent);

        Functions::setReturnDateType($saveDateReturnType);
        Calculation::getInstance($this->spreadSheet)->getDebugLog()->setWriteDebugLog($saveDebugLog);

        $this->openFileHandle($filename);

        $this->zip = ZipStream0::newZipStream($this->fileHandle);

        /** @var string[] $zipContent */
        $this->addZipFiles($zipContent);

        // Close file
        try {
            $this->zip->finish();
        } catch (OverflowException) {
            throw new WriterException('Could not close resource.');
        }

        $this->maybeCloseFileHandle();
    }

    /**
     * Write relationships for a ChartEx part.
     */
    private function writeChartExRelationships(int $chartIndex): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId2" Type="http://schemas.microsoft.com/office/2011/relationships/chartColorStyle" Target="colors' . $chartIndex . '.xml"/>'
            . '<Relationship Id="rId1" Type="http://schemas.microsoft.com/office/2011/relationships/chartStyle" Target="style' . $chartIndex . '.xml"/>'
            . '</Relationships>';
    }

    /**
     * Write the ChartEx style part.
     */
    private function writeChartExStyle(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cs:chartStyle xmlns:cs="http://schemas.microsoft.com/office/drawing/2012/chartStyle" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" id="406">'
            . '<cs:axisTitle><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="900"/></cs:axisTitle>'
            . '<cs:categoryAxis><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr><cs:defRPr sz="900"/></cs:categoryAxis>'
            . '<cs:chartArea mods="allowNoFillOverride allowNoLineOverride"><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="bg1"/></a:solidFill><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr><cs:defRPr sz="1000"/></cs:chartArea>'
            . '<cs:dataLabel><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="900"/></cs:dataLabel>'
            . '<cs:dataLabelCallout><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="dk1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="lt1"/></a:solidFill><a:ln><a:solidFill><a:schemeClr val="dk1"><a:lumMod val="25000"/><a:lumOff val="75000"/></a:schemeClr></a:solidFill></a:ln></cs:spPr><cs:defRPr sz="900"/><cs:bodyPr rot="0" spcFirstLastPara="1" vertOverflow="clip" horzOverflow="clip" vert="horz" wrap="square" lIns="36576" tIns="18288" rIns="36576" bIns="18288" anchor="ctr" anchorCtr="1"><a:spAutoFit/></cs:bodyPr></cs:dataLabelCallout>'
            . '<cs:dataPoint><cs:lnRef idx="0"><cs:styleClr val="auto"/></cs:lnRef><cs:fillRef idx="0"><cs:styleClr val="auto"/></cs:fillRef><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:ln><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></cs:spPr></cs:dataPoint>'
            . '<cs:dataPoint3D><cs:lnRef idx="0"/><cs:fillRef idx="0"><cs:styleClr val="auto"/></cs:fillRef><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></cs:spPr></cs:dataPoint3D>'
            . '<cs:dataPointLine><cs:lnRef idx="0"><cs:styleClr val="auto"/></cs:lnRef><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="28575" cap="rnd"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:round/></a:ln></cs:spPr></cs:dataPointLine>'
            . '<cs:dataPointMarker><cs:lnRef idx="0"/><cs:fillRef idx="0"><cs:styleClr val="auto"/></cs:fillRef><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:ln w="9525"><a:solidFill><a:schemeClr val="lt1"/></a:solidFill></a:ln></cs:spPr></cs:dataPointMarker>'
            . '<cs:dataPointMarkerLayout symbol="circle" size="5"/>'
            . '<cs:dataPointWireframe><cs:lnRef idx="0"><cs:styleClr val="auto"/></cs:lnRef><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="28575" cap="rnd"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:round/></a:ln></cs:spPr></cs:dataPointWireframe>'
            . '<cs:dataTable><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:spPr><a:ln w="9525"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill></a:ln></cs:spPr><cs:defRPr sz="900"/></cs:dataTable>'
            . '<cs:downBar><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="dk1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="dk1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></a:solidFill><a:ln w="9525"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></a:solidFill></a:ln></cs:spPr></cs:downBar>'
            . '<cs:dropLine><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="35000"/><a:lumOff val="65000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:dropLine>'
            . '<cs:errorBar><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:errorBar>'
            . '<cs:floor><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef></cs:floor>'
            . '<cs:gridlineMajor><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:gridlineMajor>'
            . '<cs:gridlineMinor><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:gridlineMinor>'
            . '<cs:hiLoLine><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="75000"/><a:lumOff val="25000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:hiLoLine>'
            . '<cs:leaderLine><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="35000"/><a:lumOff val="65000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr></cs:leaderLine>'
            . '<cs:legend><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="900"/></cs:legend>'
            . '<cs:plotArea mods="allowNoFillOverride allowNoLineOverride"><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef></cs:plotArea>'
            . '<cs:plotArea3D mods="allowNoFillOverride allowNoLineOverride"><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef></cs:plotArea3D>'
            . '<cs:seriesAxis><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill><a:round/></a:ln></cs:spPr><cs:defRPr sz="900"/></cs:seriesAxis>'
            . '<cs:seriesLine><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="9525" cap="flat"><a:solidFill><a:srgbClr val="D9D9D9"/></a:solidFill><a:round/></a:ln></cs:spPr></cs:seriesLine>'
            . '<cs:title><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="1400"/></cs:title>'
            . '<cs:trendline><cs:lnRef idx="0"><cs:styleClr val="auto"/></cs:lnRef><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef><cs:spPr><a:ln w="19050" cap="rnd"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:prstDash val="sysDash"/></a:ln></cs:spPr></cs:trendline>'
            . '<cs:trendlineLabel><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="900"/></cs:trendlineLabel>'
            . '<cs:upBar><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="dk1"/></cs:fontRef><cs:spPr><a:solidFill><a:schemeClr val="lt1"/></a:solidFill><a:ln w="9525"><a:solidFill><a:schemeClr val="tx1"><a:lumMod val="15000"/><a:lumOff val="85000"/></a:schemeClr></a:solidFill></a:ln></cs:spPr></cs:upBar>'
            . '<cs:valueAxis><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"><a:lumMod val="65000"/><a:lumOff val="35000"/></a:schemeClr></cs:fontRef><cs:defRPr sz="900"/></cs:valueAxis>'
            . '<cs:wall><cs:lnRef idx="0"/><cs:fillRef idx="0"/><cs:effectRef idx="0"/><cs:fontRef idx="minor"><a:schemeClr val="tx1"/></cs:fontRef></cs:wall>'
            . '</cs:chartStyle>';
    }

    /**
     * Write the ChartEx colour style part.
     */
    private function writeChartExColorStyle(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cs:colorStyle xmlns:cs="http://schemas.microsoft.com/office/drawing/2012/chartStyle"'
            . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            . ' meth="cycle" id="10">'
            . '<a:schemeClr val="accent1"/>'
            . '<a:schemeClr val="accent2"/>'
            . '<a:schemeClr val="accent3"/>'
            . '<a:schemeClr val="accent4"/>'
            . '<a:schemeClr val="accent5"/>'
            . '<a:schemeClr val="accent6"/>'
            . '<cs:variation/>'
            . '<cs:variation><a:lumMod val="60000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="80000"/><a:lumOff val="20000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="80000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="60000"/><a:lumOff val="40000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="50000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="70000"/><a:lumOff val="30000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="70000"/></cs:variation>'
            . '<cs:variation><a:lumMod val="50000"/><a:lumOff val="50000"/></cs:variation>'
            . '</cs:colorStyle>';
    }

    /**
     * Set the password required to open a written XLSX file.
     */
    public function setEncryptionPassword(string $encryptionPassword): self
    {
        $this->encryptionPassword = $encryptionPassword;

        return $this;
    }

    public function setEncryptionProfile(int $keyBits, string $hashAlgorithm, int $spinCount = 100000): self
    {
        $this->encryptionKeyBits = $keyBits;
        $this->encryptionHashAlgorithm = $hashAlgorithm;
        $this->encryptionSpinCount = $spinCount;

        return $this;
    }

    /**
     * Write the normal OOXML ZIP to a temporary file, then wrap it in an
     * Agile-encrypted CFB container.
     *
     * @param resource|string $filename
     */
    private function saveEncrypted($filename, int $flags): void
    {
        $temporaryFilename = File::temporaryFilename();
        $password = $this->encryptionPassword;
        $this->encryptionPassword = '';

        try {
            $this->save($temporaryFilename, $flags);
            $package = AgileEncryption::encryptFile($temporaryFilename, $password, $this->encryptionKeyBits, $this->encryptionHashAlgorithm, $this->encryptionSpinCount);

            try {
                $this->openFileHandle($filename);

                try {
                    AgileEncryption::writeContainerFromFile($this->fileHandle, $package['encryptionInfo'], $package['encryptedPackageFilename']);
                } finally {
                    $this->maybeCloseFileHandle();
                }
            } finally {
                @unlink($package['encryptedPackageFilename']);
            }
        } finally {
            $this->encryptionPassword = $password;
            if (file_exists($temporaryFilename)) {
                unlink($temporaryFilename);
            }
        }
    }

    /**
     * Get Spreadsheet object.
     */
    public function getSpreadsheet(): Spreadsheet
    {
        return $this->spreadSheet;
    }

    /**
     * Set Spreadsheet object.
     *
     * @param Spreadsheet $spreadsheet PhpSpreadsheet object
     *
     * @return $this
     */
    public function setSpreadsheet(Spreadsheet $spreadsheet): static
    {
        $this->spreadSheet = $spreadsheet;

        return $this;
    }

    /**
     * Get string table.
     *
     * @return string[]
     */
    public function getStringTable(): array
    {
        return $this->stringTable;
    }

    /**
     * Get Style HashTable.
     *
     * @return HashTable<\PhpOffice\PhpSpreadsheet\Style\Style>
     */
    public function getStyleHashTable(): HashTable
    {
        return $this->styleHashTable;
    }

    /**
     * Get Conditional HashTable.
     *
     * @return HashTable<Conditional>
     */
    public function getStylesConditionalHashTable(): HashTable
    {
        return $this->stylesConditionalHashTable;
    }

    /**
     * Get Fill HashTable.
     *
     * @return HashTable<Fill>
     */
    public function getFillHashTable(): HashTable
    {
        return $this->fillHashTable;
    }

    /**
     * Get \PhpOffice\PhpSpreadsheet\Style\Font HashTable.
     *
     * @return HashTable<Font>
     */
    public function getFontHashTable(): HashTable
    {
        return $this->fontHashTable;
    }

    /**
     * Get Borders HashTable.
     *
     * @return HashTable<Borders>
     */
    public function getBordersHashTable(): HashTable
    {
        return $this->bordersHashTable;
    }

    /**
     * Get NumberFormat HashTable.
     *
     * @return HashTable<NumberFormat>
     */
    public function getNumFmtHashTable(): HashTable
    {
        return $this->numFmtHashTable;
    }

    /**
     * Get \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet\BaseDrawing HashTable.
     *
     * @return HashTable<BaseDrawing>
     */
    public function getDrawingHashTable(): HashTable
    {
        return $this->drawingHashTable;
    }

    /**
     * Get Office2003 compatibility.
     */
    public function getOffice2003Compatibility(): bool
    {
        return $this->office2003compatibility;
    }

    /**
     * Set Office2003 compatibility.
     *
     * @param bool $office2003compatibility Office2003 compatibility?
     *
     * @return $this
     */
    public function setOffice2003Compatibility(bool $office2003compatibility): static
    {
        $this->office2003compatibility = $office2003compatibility;

        return $this;
    }

    /** @var string[] */
    private array $pathNames = [];

    private function addZipFile(string $path, string $content): void
    {
        if (!in_array($path, $this->pathNames)) {
            $this->pathNames[] = $path;
            $this->zip->addFile($path, $content);
        }
    }

    /** @param string[] $zipContent */
    private function addZipFiles(array $zipContent): void
    {
        foreach ($zipContent as $path => $content) {
            $this->addZipFile($path, $content);
        }
    }

    /** @var array<string, ?string> PNG renderings of the Windows Metafiles, by path */
    private array $metafilePngs = [];

    /**
     * Get the PNG rendering of a drawing, if it is a Windows Metafile which is written as PNG.
     *
     * Returns null if the drawing is not a metafile, if metafiles are stored as is,
     * or if the metafile can not be rendered (it is then stored as is).
     */
    public function getMetafilePng(BaseDrawing $drawing): ?string
    {
        if (!$this->convertMetafilesToPng || !$drawing instanceof WorksheetDrawing || !$drawing->isMetafile()) {
            return null;
        }
        $path = $drawing->getPath();
        if (!array_key_exists($path, $this->metafilePngs)) {
            $this->metafilePngs[$path] = Metafile::tryToPng($drawing->getContents());
        }

        return $this->metafilePngs[$path];
    }

    /**
     * Get the name of the file of a drawing in xl/media.
     */
    public function getDrawingMediaFilename(WorksheetDrawing|MemoryDrawing $drawing): string
    {
        $filename = $drawing->getIndexedFilename();
        if ($this->getMetafilePng($drawing) !== null) {
            $filename = pathinfo($filename, PATHINFO_FILENAME) . '.png';
        }

        return $filename;
    }

    private function processDrawing(WorksheetDrawing $drawing): string|null|false
    {
        $data = null;
        $contents = $drawing->getContents();
        if ($contents === null) {
            return null;
        }
        if ($drawing->isMetafile()) {
            // Windows Metafiles are converted to PNG
            return Metafile::tryToPng($contents);
        }
        $imageData = getimagesizefromstring($contents);

        if (!empty($imageData)) {
            switch ($imageData[2]) {
                case 1: // GIF, not supported by BIFF8, we convert to PNG
                case 6: // Windows DIB (BMP), we convert to PNG
                    $image = imagecreatefromstring($contents);
                    if ($image !== false) {
                        ob_start();
                        imagepng($image);
                        $data = ob_get_contents();
                        ob_end_clean();
                    }

                    break;

                case 2: // JPEG
                case 3: // PNG
                    $data = $contents;

                    break;
            }
        }

        return $data;
    }

    public function getExplicitStyle0(): bool
    {
        return $this->explicitStyle0;
    }

    /**
     * This may be useful if non-default Alignment is part of default style
     * and you think you might want to open the spreadsheet
     * with LibreOffice or Gnumeric.
     */
    public function setExplicitStyle0(bool $explicitStyle0): self
    {
        $this->explicitStyle0 = $explicitStyle0;

        return $this;
    }

    public function setUseCSEArrays(?bool $useCSEArrays): void
    {
        if ($useCSEArrays !== null) {
            $this->useCSEArrays = $useCSEArrays;
        }
        $this->determineUseDynamicArrays();
    }

    public function useDynamicArrays(): bool
    {
        return $this->useDynamicArray;
    }

    private function determineUseDynamicArrays(): void
    {
        $this->useDynamicArray = $this->preCalculateFormulas && Calculation::getInstance($this->spreadSheet)->getInstanceArrayReturnType() === Calculation::RETURN_ARRAY_AS_ARRAY && !$this->useCSEArrays;
    }

    /**
     * If this is set when a spreadsheet is opened,
     * values may not be automatically re-calculated,
     * and a button will be available to force re-calculation.
     * This may apply to all spreadsheets open at that time.
     * If null, this will be set to the opposite of $preCalculateFormulas.
     * It is likely that false is the desired setting, although
     * cases have been reported where true is required (issue #456).
     * Nevertheless, default is set to false in PhpSpreadsheet 4.0.0.
     */
    public function setForceFullCalc(?bool $forceFullCalc): self
    {
        $this->forceFullCalc = $forceFullCalc;

        return $this;
    }

    /**
     * Excel has a nominal width limint of 255 for a column.
     * Surprisingly, Xlsx can read and write larger values,
     * and the file will appear as desired,
     * but the User Interface does not allow you to set the width beyond 255,
     * either directly or though auto-fit width.
     * Xls sets its own value when the width is beyond 255.
     * This method gets whether PhpSpreadsheet should restrict the
     * column widths which it writes to the Excel limit, for formats
     * which allow it to exceed 255.
     */
    public function setRestrictMaxColumnWidth(bool $restrictMaxColumnWidth): self
    {
        $this->restrictMaxColumnWidth = $restrictMaxColumnWidth;

        return $this;
    }

    public function getRestrictMaxColumnWidth(): bool
    {
        return $this->restrictMaxColumnWidth;
    }

    public function setParallelEnabled(bool $enabled): self
    {
        $this->parallelEnabled = $enabled;

        return $this;
    }

    public function isParallelEnabled(): bool
    {
        return $this->parallelEnabled;
    }

    /**
     * Set the maximum number of parallel workers.
     * Pass null to auto-detect based on CPU count.
     */
    public function setMaxWorkers(?int $maxWorkers): self
    {
        $this->maxWorkers = $maxWorkers;

        return $this;
    }

    public function getMaxWorkers(): ?int
    {
        return $this->maxWorkers;
    }

    /**
     * Set the maximum number of seconds a parallel worker may run.
     * Pass 0 (the default) for no time limit.
     */
    public function setParallelTimeout(int $seconds): self
    {
        $this->parallelTimeout = $seconds;

        return $this;
    }

    public function getParallelTimeout(): int
    {
        return $this->parallelTimeout;
    }

    /**
     * Is this a plain name for a part inside the package?
     * The name of a preserved part comes from the loaded file,
     * so it can have segments like '..' which point outside the package.
     */
    private static function isPlainPartName(string $path): bool
    {
        if (preg_match('/[\x00-\x1F\x7F\\\:]/', $path) === 1) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }

    /**
     * Add a part which the reader preserved from the loaded file.
     * Its name must stay inside the package, and it never replaces a part which is already there.
     * Some packages give the name with a leading slash (/xl/...), which the name of a zip entry does not have.
     *
     * @param array<string, string> $zipContent
     */
    private static function addPreservedPart(array &$zipContent, string $path, string $content): void
    {
        if (str_starts_with($path, '/')) {
            $path = substr($path, 1);
        }
        if (!isset($zipContent[$path]) && self::isPlainPartName($path)) {
            $zipContent[$path] = $content;
        }
    }

    /**
     * @param array<string, string> $zipContent
     * @param array<string, string> $preservedParts
     */
    private static function addPreservedParts(array &$zipContent, array $preservedParts): void
    {
        foreach ($preservedParts as $path => $content) {
            self::addPreservedPart($zipContent, $path, $content);
        }
    }

    /**
     * Add pass-through media files from original spreadsheet.
     * This copies media files that are referenced in pass-through drawing XML
     * but may not be in the drawing collection (e.g., unsupported formats like SVG).
     *
     * @param array<string, string> $zipContent
     */
    private function addPassThroughMediaFiles(array &$zipContent): void
    {
        /** @var array<string, array<string, mixed>> $sheets */
        $sheets = $this->spreadSheet->getUnparsedLoadedData()['sheets'] ?? [];
        foreach ($sheets as $sheetData) {
            /** @var string[] $mediaFiles */
            $mediaFiles = $sheetData['drawingMediaFiles'] ?? [];
            /** @var ?string $sourceFile */
            $sourceFile = $sheetData['drawingSourceFile'] ?? null;
            if (($sheetData['drawingPassThroughEnabled'] ?? false) !== true || $mediaFiles === [] || !is_string($sourceFile) || !file_exists($sourceFile)) {
                continue;
            }

            $sourceZip = new ZipArchive();
            if ($sourceZip->open($sourceFile) !== true) {
                continue; // @codeCoverageIgnore
            }

            foreach ($mediaFiles as $mediaPath) {
                $zipPath = 'xl/media/' . basename($mediaPath);
                if (!isset($zipContent[$zipPath])) {
                    $mediaContent = $sourceZip->getFromName($mediaPath);
                    if ($mediaContent !== false) {
                        self::addPreservedPart($zipContent, $zipPath, $mediaContent);
                    }
                }
            }

            $sourceZip->close();
        }
    }

    /**
     * Re-add the raw pivot table parts that were preserved on load, so pivot
     * tables survive a load/save round-trip. Each part is keyed by its original
     * path within the archive, keeping the relationships between the pivot
     * table, its cache definition and cache records intact.
     *
     * @param array<string, string> $zipContent
     */
    private function addPivotTableFiles(array &$zipContent): void
    {
        $unparsedLoadedData = $this->spreadSheet->getUnparsedLoadedData();

        // Pivot table parts, referenced from each worksheet's relationships.
        /** @var array<string, array<string, mixed>> $sheets */
        $sheets = $unparsedLoadedData['sheets'] ?? [];
        foreach ($sheets as $sheetData) {
            /** @var array<array<string, string>> $pivotTables */
            $pivotTables = $sheetData['pivotTables'] ?? [];
            foreach ($pivotTables as $pivotTable) {
                self::addPreservedPart($zipContent, $pivotTable['path'], $pivotTable['content']);
            }
        }

        // Pivot cache definitions, referenced from the workbook relationships.
        /** @var array<string, array<string, string>> $cacheDefinitions */
        $cacheDefinitions = $unparsedLoadedData['pivotCacheDefinitions'] ?? [];
        foreach ($cacheDefinitions as $cacheDefinition) {
            self::addPreservedPart($zipContent, $cacheDefinition['path'], $cacheDefinition['content']);
        }

        // Remaining pivot parts (cache records, and the rels for the pivot
        // table and cache definition parts).
        /** @var array<string, string> $pivotParts */
        $pivotParts = $unparsedLoadedData['pivotCacheParts'] ?? [];
        foreach ($pivotParts as $path => $content) {
            self::addPreservedPart($zipContent, $path, $content);
        }

        // Parts for pivot tables that were generated in memory.
        foreach ($this->pivotTableContent as $path => $content) {
            $zipContent[$path] = $content;
        }
    }

    /**
     * Generate OOXML parts for every in-memory (built) pivot table, register
     * the resulting wiring in the spreadsheet's unparsed loaded data so the
     * existing relationship/workbook/content-type writers emit it, and return
     * the generated part contents keyed by their archive path.
     *
     * @return array<string, string>
     */
    private function prepareGeneratedPivotTables(): array
    {
        /** @var array<string, mixed> $unparsedLoadedData */
        $unparsedLoadedData = $this->spreadSheet->getUnparsedLoadedData();

        // Continue indices after any pivot parts that were preserved on load,
        // so generated file names never collide with preserved ones.
        /** @var array<string, array<string, string>> $existingCaches */
        $existingCaches = $unparsedLoadedData['pivotCacheDefinitions'] ?? [];
        $tableIndex = $this->countPreservedPivotTables($unparsedLoadedData);
        $cacheIndex = count($existingCaches);

        $content = [];
        /** @var array<int, array{cacheId: string, cacheDefinitionPath: string}> $workbookPivotCaches */
        $workbookPivotCaches = $unparsedLoadedData['workbookPivotCaches'] ?? [];
        /** @var array<string, string> $overrideContentTypes */
        $overrideContentTypes = $unparsedLoadedData['override_content_types'] ?? [];
        // Pivot table relationship data to merge into the per-sheet unparsed
        // data, keyed by sheet code name.
        /** @var array<string, array<int, array<string, string>>> $sheetPivotTables */
        $sheetPivotTables = [];

        foreach ($this->spreadSheet->getWorksheetIterator() as $worksheet) {
            foreach ($worksheet->getPivotTableCollection() as $pivotTable) {
                if (!$pivotTable->isGenerated()) {
                    continue;
                }

                ++$tableIndex;
                ++$cacheIndex;
                $cacheId = $cacheIndex;
                $pivotTable->getCacheDefinition()?->setCacheId($cacheId);

                $tablePath = "xl/pivotTables/pivotTable{$tableIndex}.xml";
                $tableRelsPath = "xl/pivotTables/_rels/pivotTable{$tableIndex}.xml.rels";
                $cachePath = "xl/pivotCache/pivotCacheDefinition{$cacheIndex}.xml";
                $cacheRelsPath = "xl/pivotCache/_rels/pivotCacheDefinition{$cacheIndex}.xml.rels";
                $recordsPath = "xl/pivotCache/pivotCacheRecords{$cacheIndex}.xml";

                $content[$tablePath] = PivotTableWriter::writeDefinition($pivotTable, $cacheId);
                $content[$tableRelsPath] = PivotTableWriter::writeTableRelationships($cacheIndex);
                $content[$cachePath] = PivotTableWriter::writeCacheDefinition($pivotTable);
                $content[$cacheRelsPath] = PivotTableWriter::writeCacheRelationships($cacheIndex);
                $content[$recordsPath] = PivotTableWriter::writeCacheRecords();

                // Worksheet -> pivot table relationship data.
                $sheetCode = $worksheet->getCodeNameString();
                $sheetPivotTables[$sheetCode][] = [
                    'relFilePath' => "../pivotTables/pivotTable{$tableIndex}.xml",
                    'path' => $tablePath,
                    'content' => $content[$tablePath],
                ];

                // Workbook <pivotCaches> registry + workbook relationship.
                $workbookPivotCaches[] = [
                    'cacheId' => (string) $cacheId,
                    'cacheDefinitionPath' => $cachePath,
                ];
                $existingCaches[$cachePath] = ['path' => $cachePath, 'content' => $content[$cachePath]];

                // Content types for the three new parts.
                $overrideContentTypes['/' . $tablePath] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.pivotTable+xml';
                $overrideContentTypes['/' . $cachePath] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.pivotCacheDefinition+xml';
                $overrideContentTypes['/' . $recordsPath] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.pivotCacheRecords+xml';
            }
        }

        if ($content === []) {
            return [];
        }

        // Merge the generated pivot table relationships into each sheet's data.
        /** @var array<string, array<string, mixed>> $sheets */
        $sheets = $unparsedLoadedData['sheets'] ?? [];
        foreach ($sheetPivotTables as $sheetCode => $pivotTables) {
            /** @var array<int, array<string, string>> $existing */
            $existing = $sheets[$sheetCode]['pivotTables'] ?? [];
            $sheets[$sheetCode]['pivotTables'] = array_merge($existing, $pivotTables);
        }

        $unparsedLoadedData['sheets'] = $sheets;
        $unparsedLoadedData['workbookPivotCaches'] = $workbookPivotCaches;
        $unparsedLoadedData['pivotCacheDefinitions'] = $existingCaches;
        $unparsedLoadedData['override_content_types'] = $overrideContentTypes;
        /** @var array<array<array<array<string>|string>>> $unparsedLoadedData */
        $this->spreadSheet->setUnparsedLoadedData($unparsedLoadedData);

        return $content;
    }

    /**
     * @param array<string, mixed> $unparsedLoadedData
     */
    private function countPreservedPivotTables(array $unparsedLoadedData): int
    {
        $count = 0;
        /** @var array<string, array<string, mixed>> $sheets */
        $sheets = $unparsedLoadedData['sheets'] ?? [];
        foreach ($sheets as $sheetData) {
            /** @var array<mixed> $pivotTables */
            $pivotTables = $sheetData['pivotTables'] ?? [];
            $count += count($pivotTables);
        }

        return $count;
    }
}
