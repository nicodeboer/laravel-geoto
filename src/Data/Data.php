<?php

namespace Geoto\Laravel\Data;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Base for the response objects: typed properties for IDE support, plus the
 * untouched API payload via toArray() / json_encode().
 *
 * @implements Arrayable<string, mixed>
 */
abstract class Data implements Arrayable, JsonSerializable
{
    /** @param array<string, mixed> $attributes */
    protected function __construct(protected readonly array $attributes) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }

    protected static function float(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    protected static function int(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
