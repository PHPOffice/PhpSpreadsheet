<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Style\ConditionalFormatting;

use PhpOffice\PhpSpreadsheet\Style\ConditionalFormatting\ConditionalFormattingRuleExtension;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

class ConditionalFormattingRuleExtensionTest extends TestCase
{
    public function testGeneratedId(): void
    {
        $extension = new ConditionalFormattingRuleExtension();

        self::assertMatchesRegularExpression('/^\{[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\}$/', $extension->getId());
        self::assertNotSame($extension->getId(), (new ConditionalFormattingRuleExtension())->getId());
        self::assertSame(ConditionalFormattingRuleExtension::CONDITION_EXTENSION_DATABAR, $extension->getCfRule());
    }

    public function testSetters(): void
    {
        $extension = new ConditionalFormattingRuleExtension('{id-1}');
        self::assertSame('{id-1}', $extension->getId());

        $extension->setId('{id-2}')->setCfRule('iconSet');
        self::assertSame('{id-2}', $extension->getId());
        self::assertSame('iconSet', $extension->getCfRule());
    }

    public function testParseSkipsRulesOtherThanDataBar(): void
    {
        $xml = new SimpleXMLElement(
            <<<'XML'
                <worksheet xmlns:x14="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main" xmlns:xm="http://schemas.microsoft.com/office/excel/2006/main">
                  <extLst>
                    <ext uri="{78C0D931-6437-407d-A8EE-F0AAD7539E65}">
                      <x14:conditionalFormattings>
                        <x14:conditionalFormatting>
                          <x14:cfRule type="iconSet" id="{icon}"/>
                          <xm:sqref>A1:A5</xm:sqref>
                        </x14:conditionalFormatting>
                        <x14:conditionalFormatting>
                          <x14:cfRule type="dataBar" id="{bar}">
                            <x14:dataBar minLength="5" maxLength="90">
                              <x14:cfvo type="formula"><xm:f>$C$1</xm:f></x14:cfvo>
                              <x14:cfvo type="autoMax"/>
                            </x14:dataBar>
                          </x14:cfRule>
                          <xm:sqref>B1:B5</xm:sqref>
                        </x14:conditionalFormatting>
                      </x14:conditionalFormattings>
                    </ext>
                  </extLst>
                </worksheet>
                XML
        );

        $extensions = ConditionalFormattingRuleExtension::parseExtLstXml($xml->extLst);

        self::assertSame(['{bar}'], array_keys($extensions));
        $extension = $extensions['{bar}'];
        self::assertInstanceOf(ConditionalFormattingRuleExtension::class, $extension);
        self::assertSame('B1:B5', $extension->getSqref());
        $dataBar = $extension->getDataBarExt();
        self::assertSame(5, $dataBar->getMinLength());
        self::assertSame(90, $dataBar->getMaxLength());
        self::assertSame('formula', $dataBar->getMinimumConditionalFormatValueObject()->getType());
        self::assertSame('$C$1', $dataBar->getMinimumConditionalFormatValueObject()->getCellFormula());
        self::assertSame('autoMax', $dataBar->getMaximumConditionalFormatValueObject()->getType());
    }
}
