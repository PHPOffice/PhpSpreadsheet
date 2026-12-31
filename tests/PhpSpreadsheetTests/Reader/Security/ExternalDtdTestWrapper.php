<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Security;

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

/**
 * Records every open; serves an empty DTD.
 */
class ExternalDtdTestWrapper
{
    /** @var string[] */
    public static array $opened = [];

    /** @var resource */
    public $context;

    public function stream_open(string $path): bool
    {
        self::$opened[] = $path;

        return true;
    }

    public function stream_read(int $count): string
    {
        return '';
    }

    public function stream_eof(): bool
    {
        return true;
    }

    /** @return array{size: int} */
    public function stream_stat(): array
    {
        return ['size' => 0];
    }

    /** @return array{size: int} */
    public function url_stat(string $path, int $flags): array
    {
        self::$opened[] = $path;

        return ['size' => 0];
    }

    public function stream_close(): void
    {
    }
}
