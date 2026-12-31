<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Style\ConditionalFormatting;

use PhpOffice\PhpSpreadsheet\Style\ConditionalFormatting\ConditionalFormatValueObject;
use PHPUnit\Framework\TestCase;

class ConditionalFormatValueObjectTest extends TestCase
{
    public function testSetters(): void
    {
        $valueObject = new ConditionalFormatValueObject('min');
        self::assertNull($valueObject->getValue());
        self::assertNull($valueObject->getCellFormula());

        $valueObject->setType('percent')->setValue(33)->setCellFormula('$A$1');
        self::assertSame('percent', $valueObject->getType());
        self::assertSame(33, $valueObject->getValue());
        self::assertSame('$A$1', $valueObject->getCellFormula());
    }
}
