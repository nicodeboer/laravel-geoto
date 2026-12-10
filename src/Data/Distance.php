<?php

namespace Geoto\Laravel\Data;

/**
 * Straight-line ("hemelsbreed") distance between two addresses.
 */
final class Distance extends Data
{
    public readonly Address $van;

    public readonly Address $naar;

    public readonly float $meters;

    public readonly string $methode;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->van = Address::fromArray($attributes['van'] ?? []);
        $this->naar = Address::fromArray($attributes['naar'] ?? []);
        $this->meters = (float) ($attributes['afstand_m'] ?? 0);
        $this->methode = (string) ($attributes['methode'] ?? 'hemelsbreed');
    }

    /** @param array<string, mixed> $attributes */
    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    public function kilometers(int $precision = 1): float
    {
        return round($this->meters / 1000, $precision);
    }
}
