<?php

namespace Geoto\Laravel\Data;

/**
 * An address plus the BAG characteristics of its verblijfsobject and pand.
 */
final class AddressDetails extends Address
{
    public readonly ?string $verblijfsobjectId;

    /** @var list<string> */
    public readonly array $gebruiksdoelen;

    public readonly ?int $oppervlakte;

    public readonly ?string $status;

    public readonly ?string $pandId;

    public readonly ?int $bouwjaar;

    /** @param array<string, mixed> $attributes */
    protected function __construct(array $attributes)
    {
        parent::__construct($attributes);

        $vbo = $attributes['verblijfsobject'] ?? [];
        $pand = $attributes['pand'] ?? [];

        $this->verblijfsobjectId = $vbo['id'] ?? null;
        $this->gebruiksdoelen = array_values($vbo['gebruiksdoelen'] ?? []);
        $this->oppervlakte = self::int($vbo['oppervlakte_m2'] ?? null);
        $this->status = $vbo['status'] ?? null;
        $this->pandId = $pand['id'] ?? null;
        $this->bouwjaar = self::int($pand['bouwjaar'] ?? null);
    }

    public function hasGebruiksdoel(string $gebruiksdoel): bool
    {
        return in_array($gebruiksdoel, $this->gebruiksdoelen, true);
    }

    public function isWoning(): bool
    {
        return $this->hasGebruiksdoel('woonfunctie');
    }
}
