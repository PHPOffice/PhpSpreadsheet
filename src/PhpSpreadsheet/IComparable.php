<?php

namespace PhpOffice\PhpSpreadsheet;

interface IComparable
{
    /**
     * @return string Hash code
     */
    public function getHashCode(): string;
}
