<?php

namespace PhpOffice\PhpSpreadsheet\Writer\Ods\Cell;

use Composer\Pcre\Preg;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Shared\XMLWriter;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Content;

/**
 * @author     Alexander Pervakov <frost-nzcr4@jagmort.com>
 */
class Comment
{
    public static function write(XMLWriter $objWriter, Cell $cell): void
    {
        $comments = $cell->getWorksheet()->getComments();
        if (!isset($comments[$cell->getCoordinate()])) {
            return;
        }
        $comment = $comments[$cell->getCoordinate()];

        $objWriter->startElement('office:annotation');
        $objWriter->writeAttribute('svg:width', $comment->getWidth());
        $objWriter->writeAttribute('svg:height', $comment->getHeight());
        $objWriter->writeAttribute('svg:x', $comment->getMarginLeft());
        $objWriter->writeAttribute('svg:y', $comment->getMarginTop());
        $objWriter->writeElement('dc:creator', Preg::replace(Content::INVALID_XML_CHARACTERS, '', $comment->getAuthor()));

        $objWriter->startElement('text:p');
        $text = Preg::replace(Content::INVALID_XML_CHARACTERS, '', $comment->getText()->getPlainText());
        $textElements = explode("\n", $text);
        $newLineOwed = false;
        foreach ($textElements as $textSegment) {
            if ($newLineOwed) {
                $objWriter->writeElement('text:line-break');
            }
            $newLineOwed = true;
            if ($textSegment !== '') {
                $objWriter->writeElement('text:span', $textSegment);
            }
        }
        $objWriter->endElement(); // text:p

        $objWriter->endElement();
    }
}
