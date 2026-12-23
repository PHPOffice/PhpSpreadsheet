<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Cell;

class StringableObject
{
    public function __construct(
        private int|string $value = 'abc',
    ) {
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
