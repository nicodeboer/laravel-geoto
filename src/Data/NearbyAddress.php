<?php

namespace Geoto\Laravel\Data;

/**
 * An address returned by reverse geocoding or a radius search, with its
 * distance in metres to the search point.
 */
final class NearbyAddress extends Address
{
    public readonly float $afstand;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $this->afstand = (float) ($attributes['afstand_m'] ?? 0);
    }
}
