<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooter;
use PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooterDrawing;
use PHPUnit\Framework\TestCase;

class HeaderFooterTest extends TestCase
{
    public function testRemoveImage(): void
    {
        $headerFooter = new HeaderFooter();
        $left = new HeaderFooterDrawing();
        $right = new HeaderFooterDrawing();
        $headerFooter->addImage($left, HeaderFooter::IMAGE_HEADER_LEFT);
        $headerFooter->addImage($right, HeaderFooter::IMAGE_HEADER_RIGHT);

        $headerFooter->removeImage(HeaderFooter::IMAGE_FOOTER_LEFT);
        self::assertCount(2, $headerFooter->getImages());

        $headerFooter->removeImage(HeaderFooter::IMAGE_HEADER_LEFT);
        self::assertSame([HeaderFooter::IMAGE_HEADER_RIGHT => $right], $headerFooter->getImages());
    }
}
