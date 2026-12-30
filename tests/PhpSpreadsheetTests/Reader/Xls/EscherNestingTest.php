<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xls\Escher;
use PhpOffice\PhpSpreadsheet\Shared\Escher\DgContainer\SpgrContainer;
use PHPUnit\Framework\Attributes;
use PHPUnit\Framework\TestCase;

// All tests must run in separate process due to ini_set,
// which is needed because xdebug may fail the test prematurely.
#[Attributes\RunTestsInSeparateProcesses]
class EscherNestingTest extends TestCase
{
    private const INI_NESTING = 'xdebug.max_nesting_level';
    private const NEW_VALUE = '1024';

    private function nestedContainers(int $levels): string
    {
        $data = '';
        for ($i = 0; $i < $levels; ++$i) {
            $data = pack('vvV', 0x000F, Escher::SPCONTAINER, strlen($data)) . $data;
        }

        return $data;
    }

    public function testNormalNestingIsAccepted(): void
    {
        $object = new SpgrContainer();
        $reader = new Escher($object);

        $originalLimit = ini_get(self::INI_NESTING);

        try {
            ini_set(self::INI_NESTING, self::NEW_VALUE);
            self::assertSame($object, $reader->load($this->nestedContainers(200)));
        } finally {
            if ($originalLimit !== false) {
                ini_set('xdebug.max_nesting_level', $originalLimit);
            }
        }
    }

    public function testExcessiveNestingIsRejected(): void
    {
        $reader = new Escher(new SpgrContainer());

        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Escher container nesting is too deep.');
        $originalLimit = ini_get(self::INI_NESTING);

        try {
            ini_set(self::INI_NESTING, self::NEW_VALUE);
            $reader->load($this->nestedContainers(258));
        } finally {
            if ($originalLimit !== false) {
                ini_set('xdebug.max_nesting_level', $originalLimit);
            }
        }
    }
}
