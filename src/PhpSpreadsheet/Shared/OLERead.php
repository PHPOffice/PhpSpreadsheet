<?php

namespace PhpOffice\PhpSpreadsheet\Shared;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class OLERead
{
    private string $data = '';

    // Size of a sector = 512 bytes
    const BIG_BLOCK_SIZE = 0x200;

    // Size of a short sector = 64 bytes
    const SMALL_BLOCK_SIZE = 0x40;

    // Size of a directory entry always = 128 bytes
    const PROPERTY_STORAGE_BLOCK_SIZE = 0x80;

    // Minimum size of a standard stream = 4096 bytes, streams smaller than this are stored as short streams
    const SMALL_BLOCK_THRESHOLD = 0x1000;

    // header offsets
    const NUM_BIG_BLOCK_DEPOT_BLOCKS_POS = 0x2C;
    const ROOT_START_BLOCK_POS = 0x30;
    const SMALL_BLOCK_DEPOT_BLOCK_POS = 0x3C;
    const EXTENSION_BLOCK_POS = 0x44;
    const NUM_EXTENSION_BLOCK_POS = 0x48;
    const BIG_BLOCK_DEPOT_BLOCKS_POS = 0x4C;

    // property storage offsets (directory offsets)
    const SIZE_OF_NAME_POS = 0x40;
    const TYPE_POS = 0x42;
    const LEFT_SIBLING_POS = 0x44;
    const RIGHT_SIBLING_POS = 0x48;
    const CHILD_POS = 0x4C;
    const START_BLOCK_POS = 0x74;
    const SIZE_POS = 0x78;

    public ?int $wrkbook = null;

    public ?int $summaryInformation = null;

    public ?int $documentSummaryInformation = null;

    private int $numBigBlockDepotBlocks;

    private int $rootStartBlock;

    private int $sbdStartBlock;

    private int $extensionBlock;

    private int $numExtensionBlocks;

    private string $bigBlockChain;

    private string $smallBlockChain;

    private string $entry;

    private ?int $rootentry = null;

    /** @var mixed[][] */
    private array $props = [];

    /** @var array<int, true> */
    private array $possibleLoop = [];

    /**
     * Read the file.
     */
    public function read(string $filename): void
    {
        File::assertFile($filename);

        // Get the file identifier
        // Don't bother reading the whole file until we know it's a valid OLE file
        $this->data = (string) file_get_contents($filename, false, null, 0, 8);

        // Check OLE identifier
        $identifierOle = pack('CCCCCCCC', 0xD0, 0xCF, 0x11, 0xE0, 0xA1, 0xB1, 0x1A, 0xE1);
        if ($this->data != $identifierOle) {
            throw new ReaderException('The filename ' . $filename . ' is not recognised as an OLE file');
        }

        // Get the file data
        $this->data = (string) file_get_contents($filename);

        if (strlen($this->data) < self::BIG_BLOCK_SIZE) {
            throw new ReaderException('Truncated OLE header.');
        }
        if (substr($this->data, 28, 6) !== "\xfe\xff\x09\x00\x06\x00") {
            throw new ReaderException('Unsupported OLE sector size or byte order.');
        }
        $sectorCount = intdiv(strlen($this->data) - 1, self::BIG_BLOCK_SIZE);

        // Total number of sectors used for the SAT
        $this->numBigBlockDepotBlocks = self::getInt4d($this->data, self::NUM_BIG_BLOCK_DEPOT_BLOCKS_POS);

        // SecID of the first sector of the directory stream
        $this->rootStartBlock = self::getInt4d($this->data, self::ROOT_START_BLOCK_POS);

        // SecID of the first sector of the SSAT (or -2 if not extant)
        $this->sbdStartBlock = self::getInt4d($this->data, self::SMALL_BLOCK_DEPOT_BLOCK_POS);

        // SecID of the first sector of the MSAT (or -2 if no additional sectors are used)
        $this->extensionBlock = self::getInt4d($this->data, self::EXTENSION_BLOCK_POS);

        // Total number of sectors used by MSAT
        $this->numExtensionBlocks = self::getInt4d($this->data, self::NUM_EXTENSION_BLOCK_POS);

        $miniFatCount = self::getInt4d($this->data, 64);
        foreach ([$this->numBigBlockDepotBlocks, $this->numExtensionBlocks, $miniFatCount] as $count) {
            if ($count < 0 || $count > $sectorCount) {
                throw new ReaderException('Invalid OLE sector count.');
            }
        }
        $bigBlockDepotBlocks = [];
        $headerBlocks = min($this->numBigBlockDepotBlocks, 109);
        for ($i = 0; $i < $headerBlocks; ++$i) {
            $bigBlockDepotBlocks[] = self::getInt4d($this->data, self::BIG_BLOCK_DEPOT_BLOCKS_POS + $i * 4);
        }
        $this->possibleLoop = [];
        for ($j = 0; $j < $this->numExtensionBlocks; ++$j) {
            $this->catchLoop($this->extensionBlock);
            $sector = $this->readSector($this->extensionBlock);
            $blocksToRead = min($this->numBigBlockDepotBlocks - count($bigBlockDepotBlocks), 127);
            for ($i = 0; $i < $blocksToRead; ++$i) {
                $bigBlockDepotBlocks[] = self::getInt4d($sector, $i * 4);
            }
            $this->extensionBlock = self::getInt4d($sector, 508);
        }
        if (count($bigBlockDepotBlocks) !== $this->numBigBlockDepotBlocks) {
            throw new ReaderException('Incomplete OLE FAT sector list.');
        }
        $this->bigBlockChain = '';
        foreach ($bigBlockDepotBlocks as $block) {
            $this->bigBlockChain .= $this->readSector($block);
        }

        $sbdBlock = $this->sbdStartBlock;
        $this->smallBlockChain = '';
        $this->possibleLoop = [];
        while ($sbdBlock != -2) {
            $this->catchLoop($sbdBlock);
            $this->smallBlockChain .= $this->readSector($sbdBlock);

            $sbdBlock = self::getInt4d($this->bigBlockChain, $sbdBlock * 4);
        }

        // read the directory stream
        $block = $this->rootStartBlock;
        $this->entry = $this->readData($block);

        $this->readPropertySets();
    }

    private function catchLoop(int $sbdBlock): void
    {
        if (isset($this->possibleLoop[$sbdBlock])) {
            throw new ReaderException('Detected loop while iterating blocks');
        }
        $this->possibleLoop[$sbdBlock] = true;
    }

    /**
     * Extract binary stream data.
     */
    public function getStream(?int $stream): ?string
    {
        if ($stream === null) {
            return null;
        }

        $streamData = '';

        if ($this->props[$stream]['size'] < self::SMALL_BLOCK_THRESHOLD) {
            if ($this->rootentry === null) {
                throw new ReaderException('Incomplete OLE directory tree.');
            }
            /** @var int */
            $temp = $this->props[$this->rootentry]['startBlock'];
            $rootdata = $this->readData($temp);

            /** @var int */
            $block = $this->props[$stream]['startBlock'];

            $this->possibleLoop = [];
            while ($block != -2) {
                $this->catchLoop($block);
                $pos = $block * self::SMALL_BLOCK_SIZE;
                $streamData .= substr($rootdata, $pos, self::SMALL_BLOCK_SIZE);

                $block = self::getInt4d($this->smallBlockChain, $block * 4);
            }

            return $streamData;
        }
        /** @var int */
        $temp = $this->props[$stream]['size'];
        $numBlocks = $temp / self::BIG_BLOCK_SIZE;
        if ($temp % self::BIG_BLOCK_SIZE != 0) {
            ++$numBlocks;
        }

        if ($numBlocks == 0) {
            return '';
        }

        /** @var int */
        $block = $this->props[$stream]['startBlock'];

        $this->possibleLoop = [];
        while ($block != -2) {
            $this->catchLoop($block);
            $streamData .= $this->readSector($block);
            $block = self::getInt4d($this->bigBlockChain, $block * 4);
        }

        return $streamData;
    }

    /**
     * Read a standard stream (by joining sectors using information from SAT).
     *
     * @param int $block Sector ID where the stream starts
     *
     * @return string Data for standard stream
     */
    private function readData(int $block): string
    {
        $data = '';

        $this->possibleLoop = [];
        while ($block != -2) {
            $this->catchLoop($block);
            $data .= $this->readSector($block);
            $block = self::getInt4d($this->bigBlockChain, $block * 4);
        }

        return $data;
    }

    private function readSector(int $block): string
    {
        $sectorCount = intdiv(strlen($this->data) - 1, self::BIG_BLOCK_SIZE);
        if ($block < 0 || $block >= $sectorCount) {
            throw new ReaderException('Invalid OLE sector ID.');
        }

        return substr($this->data, ($block + 1) * self::BIG_BLOCK_SIZE, self::BIG_BLOCK_SIZE);
    }

    /**
     * Read entries in the directory stream.
     */
    private function readPropertySets(): void
    {
        $offset = 0;
        $this->props = [];
        $this->rootentry = null;
        $this->wrkbook = null;
        $this->summaryInformation = null;
        $this->documentSummaryInformation = null;

        // loop through entries, each entry is 128 bytes
        $entryLen = strlen($this->entry);
        if ($entryLen === 0 || $entryLen % self::PROPERTY_STORAGE_BLOCK_SIZE !== 0) {
            throw new ReaderException('Invalid OLE directory stream size.');
        }
        $topLevel = $this->getTopLevelEntries();
        while ($offset < $entryLen) {
            // entry data (128 bytes)
            $d = substr($this->entry, $offset, self::PROPERTY_STORAGE_BLOCK_SIZE);

            // size in bytes of name
            $nameSize = ord($d[self::SIZE_OF_NAME_POS]) | (ord($d[self::SIZE_OF_NAME_POS + 1]) << 8);

            // type of entry
            $type = ord($d[self::TYPE_POS]);

            // sectorID of first sector or short sector, if this entry refers to a stream (the case with workbook)
            // sectorID of first sector of the short-stream container stream, if this entry is root entry
            $startBlock = self::getInt4d($d, self::START_BLOCK_POS);

            $size = self::getInt4d($d, self::SIZE_POS);

            $name = str_replace("\x00", '', substr($d, 0, min($nameSize, 64)));

            $this->props[] = [
                'name' => $name,
                'type' => $type,
                'startBlock' => $startBlock,
                'size' => $size,
            ];

            // tmp helper to simplify checks
            $upName = strtoupper($name);

            if ($offset === 0 && $type === OLE::OLE_PPS_TYPE_ROOT) {
                $this->rootentry = 0;
            }
            // Workbook directory entry (BIFF5 uses Book, BIFF8 uses Workbook)
            if (($upName === 'WORKBOOK') || ($upName === 'BOOK')) {
                $this->wrkbook = self::preferTopLevel($this->wrkbook, count($this->props) - 1, $topLevel);
            } elseif ($this->rootentry === null && ($upName === 'ROOT ENTRY' || $upName === 'R')) {
                // Root entry
                $this->rootentry = count($this->props) - 1;
            }

            // Summary information
            if ($name == chr(5) . 'SummaryInformation') {
                $this->summaryInformation = self::preferTopLevel($this->summaryInformation, count($this->props) - 1, $topLevel);
            }

            // Additional Document Summary information
            if ($name == chr(5) . 'DocumentSummaryInformation') {
                $this->documentSummaryInformation = self::preferTopLevel($this->documentSummaryInformation, count($this->props) - 1, $topLevel);
            }

            $offset += self::PROPERTY_STORAGE_BLOCK_SIZE;
        }
    }

    /**
     * Find the entries directly below the root entry. An embedded object is stored
     * in a storage of its own, and can have streams with the same names as the file itself.
     *
     * @return array<int, true>
     */
    private function getTopLevelEntries(): array
    {
        $entryCount = intdiv(strlen($this->entry), self::PROPERTY_STORAGE_BLOCK_SIZE);
        $topLevel = [];
        $pending = [self::getInt4d($this->entry, self::CHILD_POS)];
        while ($pending !== []) {
            $index = array_pop($pending);
            if ($index <= 0 || $index >= $entryCount || isset($topLevel[$index])) {
                continue;
            }
            $topLevel[$index] = true;
            $offset = $index * self::PROPERTY_STORAGE_BLOCK_SIZE;
            $pending[] = self::getInt4d($this->entry, $offset + self::LEFT_SIBLING_POS);
            $pending[] = self::getInt4d($this->entry, $offset + self::RIGHT_SIBLING_POS);
        }

        return $topLevel;
    }

    /**
     * Choose between two entries with the same name. The later one is used
     * unless only the earlier one is directly below the root entry.
     *
     * @param array<int, true> $topLevel
     */
    private static function preferTopLevel(?int $current, int $new, array $topLevel): int
    {
        if ($current !== null && isset($topLevel[$current]) && !isset($topLevel[$new])) {
            return $current;
        }

        return $new;
    }

    /**
     * Read 4 bytes of data at specified position.
     */
    private static function getInt4d(string $data, int $pos): int
    {
        if ($pos < 0) {
            // Invalid position
            throw new ReaderException('Parameter pos=' . $pos . ' is invalid.');
        }

        $len = strlen($data);
        if ($len < $pos + 4) {
            throw new ReaderException('Truncated OLE integer at offset ' . $pos . '.');
        }

        // FIX: represent numbers correctly on 64-bit system
        // http://sourceforge.net/tracker/index.php?func=detail&aid=1487372&group_id=99160&atid=623334
        // Changed by Andreas Rehm 2006 to ensure correct result of the <<24 block on 32 and 64bit systems
        $_or_24 = ord($data[$pos + 3]);
        if ($_or_24 >= 128) {
            // negative number
            $_ord_24 = -abs((256 - $_or_24) << 24);
        } else {
            $_ord_24 = ($_or_24 & 127) << 24;
        }

        return ord($data[$pos]) | (ord($data[$pos + 1]) << 8) | (ord($data[$pos + 2]) << 16) | $_ord_24;
    }
}
