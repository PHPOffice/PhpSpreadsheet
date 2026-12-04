<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use DateInterval;
use PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache3;
use UnexpectedValueException;

final class SerializedCellCache extends SimpleCache3
{
    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        return parent::set($key, serialize($value), $ttl);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->has($key)) {
            return $default;
        }
        $serialized = parent::get($key);
        if (!is_string($serialized)) {
            throw new UnexpectedValueException('Expected a serialized cell');
        }

        return unserialize($serialized);
    }
}
