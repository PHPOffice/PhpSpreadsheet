<?php

namespace PhpOffice\PhpSpreadsheet\RichText;

use PhpOffice\PhpSpreadsheet\Style\Font;

interface ITextElement
{
    public function getText(): string;

    /**
     * @param string $text Text
     *
     * @return $this
     */
    public function setText(string $text): self;

    public function getFont(): ?Font;

    /**
     * @return string Hash code
     */
    public function getHashCode(): string;
}
