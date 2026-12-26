<?php

namespace PhpOffice\PhpSpreadsheet\Worksheet\Table;

use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;

class TableDxfsStyle
{
    /**
     * Header row dxfs index.
     */
    private ?int $headerRow = null;

    /**
     * First row stripe dxfs index.
     */
    private ?int $firstRowStripe = null;

    /**
     * second row stripe dxfs index.
     */
    private ?int $secondRowStripe = null;

    private ?Style $headerRowStyle = null;

    private ?Style $firstRowStripeStyle = null;

    private ?Style $secondRowStripeStyle = null;

    /**
     * Name of the style.
     */
    private string $name;

    /**
     * Create a new Table Style.
     *
     * @param string $name The name
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Set header row dxfs index.
     */
    public function setHeaderRow(int $row): self
    {
        $this->headerRow = $row;

        return $this;
    }

    /**
     * Get header row dxfs index.
     */
    public function getHeaderRow(): ?int
    {
        return $this->headerRow;
    }

    /**
     * Set first row stripe dxfs index.
     */
    public function setFirstRowStripe(int $row): self
    {
        $this->firstRowStripe = $row;

        return $this;
    }

    /**
     * Get first row stripe dxfs index.
     */
    public function getFirstRowStripe(): ?int
    {
        return $this->firstRowStripe;
    }

    /**
     * Set second row stripe dxfs index.
     */
    public function setSecondRowStripe(int $row): self
    {
        $this->secondRowStripe = $row;

        return $this;
    }

    /**
     * Get second row stripe dxfs index.
     */
    public function getSecondRowStripe(): ?int
    {
        return $this->secondRowStripe;
    }

    public function setHeaderRowStyle(Style $style): self
    {
        $this->headerRowStyle = $style;

        return $this;
    }

    public function getHeaderRowStyle(): ?Style
    {
        return $this->headerRowStyle;
    }

    public function setFirstRowStripeStyle(Style $style): self
    {
        $this->firstRowStripeStyle = $style;

        return $this;
    }

    public function getFirstRowStripeStyle(): ?Style
    {
        return $this->firstRowStripeStyle;
    }

    public function setSecondRowStripeStyle(Style $style): self
    {
        $this->secondRowStripeStyle = $style;

        return $this;
    }

    public function getSecondRowStripeStyle(): ?Style
    {
        return $this->secondRowStripeStyle;
    }
}
