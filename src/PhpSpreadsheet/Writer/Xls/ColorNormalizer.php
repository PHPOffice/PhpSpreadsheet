<?php

namespace PhpOffice\PhpSpreadsheet\Writer\Xls;

class ColorNormalizer
{
    /**
     * Key a color is cached and looked up under.
     *
     * Excel/Biff colors are case-insensitive, so variants such as FFFFFF and ffffff
     * share one cache entry, and therefore one palette slot.
     *
     * @param string $rgb E.g. 'FF00AA'
     */
    public static function normalize(string $rgb): string
    {
        return strtoupper($rgb);
    }
}
