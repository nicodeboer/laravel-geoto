<?php

namespace Geoto\Laravel\Data;

final class BagIds extends Data
{
    public readonly ?string $verblijfsobjectId;

    public readonly ?string $nummeraanduidingId;

    public readonly ?string $objectType;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->verblijfsobjectId = $attributes['verblijfsobject_id'] ?? null;
        $this->nummeraanduidingId = $attributes['nummeraanduiding_id'] ?? null;
        $this->objectType = $attributes['object_type'] ?? null;
    }

    /** @param array<string, mixed>|null $attributes */
    public static function fromArray(?array $attributes): self
    {
        return new self($attributes ?? []);
    }
}
